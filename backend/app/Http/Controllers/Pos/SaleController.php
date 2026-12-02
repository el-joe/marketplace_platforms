<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Middleware\PosAuth;
use App\Models\Customer;
use App\Models\StoreSale;
use App\Services\Loyalty\LoyaltyLedgerService;
use App\Services\Loyalty\LoyaltyProgramResolver;
use App\Services\Pos\PosCustomerLookupService;
use App\Services\Pos\StoreRefundService;
use App\Services\Pos\StoreSaleService;
use App\Services\Pos\StoreShiftService;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/** M1-02: the sale screen, completing a sale, today's sales, receipts, voids and refunds. */
class SaleController extends Controller
{
    public function __construct(
        private readonly StoreSaleService $sales,
        private readonly StoreRefundService $refunds,
        private readonly StoreShiftService $shifts,
        private readonly PosCustomerLookupService $lookup,
    ) {}

    public function screen(Request $request): View|RedirectResponse
    {
        $store = PosAuth::store($request);
        $staff = $request->user('store_staff');
        $shift = $this->shifts->current($store, $staff);
        if (! $shift) {
            return redirect()->route('pos.shift.create');
        }

        $current = $this->lookup->current($request);
        $customer = $current ? Customer::find($current['id']) : null;
        $program = app(LoyaltyProgramResolver::class)->forCountryId($store->country_id);

        return view('pos.sale', [
            'shift' => $shift,
            'program' => $program,
            'customerCard' => $customer ? $this->lookup->cardPayload($customer, $store, $current) : null,
            'canManual' => $staff->canDo('pos.manual_line'),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.listing_id' => ['nullable', 'uuid'],
            'lines.*.qty' => ['required', 'integer', 'min:1', 'max:999'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'lines.*.line_discount' => ['nullable', 'numeric', 'min:0'],
            'payments' => ['nullable', 'array', 'max:5'],
            'payments.*.method' => ['required', 'in:cash,card'],
            'payments.*.amount' => ['required', 'numeric', 'min:0'],
            'payments.*.tendered' => ['nullable', 'numeric', 'min:0'],
            'payments.*.reference' => ['nullable', 'string', 'max:100'],
            'points_to_use' => ['nullable', 'numeric', 'min:0'],
            'supervisor_pin' => ['nullable', 'string', 'max:12'],
            'external_receipt_no' => ['nullable', 'string', 'max:60'],
        ]);

        $store = PosAuth::store($request);
        $staff = $request->user('store_staff');
        $shift = $this->shifts->current($store, $staff);
        abort_unless($shift, 409, __('pos.errors.no_shift'));

        $sale = $this->sales->complete($store, $staff, $shift, $data, $this->lookup->current($request), $request->header('Idempotency-Key'));
        $this->lookup->forget($request);
        $balance = $sale->customer ? app(LoyaltyLedgerService::class)->availableBalance($sale->customer_id, $store->country_id) : null;

        return response()->json([
            'sale' => [
                'id' => $sale->id,
                'sale_number' => $sale->sale_number,
                'total' => (float) $sale->total,
                'currency' => $sale->currency,
                'points_earned' => (float) $sale->points_earned,
                'points_redeemed' => (float) $sale->points_redeemed,
                'new_balance' => $balance,
                'change' => (float) collect($sale->payments)->where('method', 'cash')->sum(fn ($p) => max(0, (float) $p->tendered - (float) $p->amount)),
                'receipt_url' => route('pos.sales.receipt', $sale),
            ],
        ]);
    }

    public function index(Request $request): View
    {
        $store = PosAuth::store($request);
        $staff = $request->user('store_staff');
        $shift = $this->shifts->current($store, $staff);
        $sales = StoreSale::with(['customer:id,name', 'staff:id,name'])
            ->where('store_id', $store->id)
            ->whereDate('created_at', now()->toDateString())
            ->latest()
            ->paginate(30);

        return view('pos.sales.index', ['sales' => $sales, 'shift' => $shift]);
    }

    public function receipt(Request $request, StoreSale $sale): View
    {
        abort_unless($sale->store_id === PosAuth::store($request)->id, 404);

        return view('pos.sales.receipt', ['sale' => $sale->load(['items', 'payments', 'store.country', 'staff', 'customer', 'refunds']), 'public' => false]);
    }

    /** Signed link sent to the customer (WhatsApp) — no login needed. */
    public function publicReceipt(StoreSale $sale): View
    {
        return view('pos.sales.receipt', ['sale' => $sale->load(['items', 'payments', 'store.country', 'staff', 'refunds']), 'public' => true]);
    }

    public function sendReceipt(Request $request, StoreSale $sale): JsonResponse
    {
        abort_unless($sale->store_id === PosAuth::store($request)->id && $sale->customer?->phone, 404);
        $url = URL::temporarySignedRoute('pos.receipt.public', now()->addDays(90), ['sale' => $sale->id]);
        $sent = app(WhatsAppService::class)->send($sale->customer->phone, __('pos.receipt.whatsapp', ['number' => $sale->sale_number, 'url' => $url], $sale->customer->locale ?: null));
        if ($sent) {
            $sale->update(['receipt_sent_to' => PosCustomerLookupService::maskPhone($sale->customer->phone)]);
        }

        return response()->json(['sent' => $sent, 'message' => $sent ? __('pos.receipt.sent') : __('pos.receipt.not_sent')]);
    }

    public function void(Request $request, StoreSale $sale): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500'], 'supervisor_pin' => ['nullable', 'string', 'max:12']]);
        $store = PosAuth::store($request);
        abort_unless($sale->store_id === $store->id, 404);
        $this->sales->void($sale, $store, $request->user('store_staff'), $data['supervisor_pin'] ?? null, $data['reason']);

        return response()->json(['voided' => true, 'message' => __('pos.sales.voided', ['number' => $sale->sale_number])]);
    }

    public function refundForm(Request $request, StoreSale $sale): View
    {
        abort_unless($sale->store_id === PosAuth::store($request)->id, 404);

        return view('pos.sales.refund', ['sale' => $sale->load(['items', 'payments', 'refunds'])]);
    }

    public function refund(Request $request, StoreSale $sale): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*' => ['integer', 'min:0'],
            'method' => ['required', 'in:cash,card'],
            'reason' => ['required', 'string', 'max:500'],
            'supervisor_pin' => ['nullable', 'string', 'max:12'],
        ]);
        $store = PosAuth::store($request);
        abort_unless($sale->store_id === $store->id, 404);
        $staff = $request->user('store_staff');
        $refund = $this->refunds->refund($sale, $store, $staff, $this->shifts->current($store, $staff), $data['items'], $data['method'], $data['supervisor_pin'] ?? null, $data['reason']);

        return response()->json([
            'refunded' => true,
            'message' => __('pos.refund.done', ['number' => $refund->refund_number]),
            'refund' => ['number' => $refund->refund_number, 'amount' => (float) $refund->amount, 'points_reversed' => (float) $refund->points_reversed, 'points_returned' => (float) $refund->points_returned],
            'receipt_url' => route('pos.sales.receipt', $sale),
        ]);
    }
}
