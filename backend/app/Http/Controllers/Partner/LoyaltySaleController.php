<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\StoreSale;
use App\Models\Vendor;
use App\Models\VendorAdmin;
use App\Services\Loyalty\LoyaltyProgramResolver;
use App\Services\Loyalty\VendorInstoreSaleService;
use App\Services\Pos\PosCustomerLookupService;
use App\Services\Pos\PosOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Nawy loyalty sale" (in person) in the vendor panel: identify the customer like the Nawy POS (card QR / phone +
 * OTP, kept in the session), enter the amount, earn / spend points. Only for vendors the admin enabled.
 */
class LoyaltySaleController extends Controller
{
    public function __construct(
        private readonly VendorInstoreSaleService $sales,
        private readonly PosCustomerLookupService $lookup,
        private readonly PosOtpService $otp,
    ) {}

    public function index(Request $request): View
    {
        $vendor = $this->vendor();
        $store = $this->sales->storeFor($vendor);
        $current = $this->lookup->current($request);
        $customer = $current ? Customer::find($current['id']) : null;

        return view('partner.loyalty-sales.index', [
            'program' => app(LoyaltyProgramResolver::class)->forCountryId($store->country_id),
            'currency' => $store->country?->currency_code,
            'customerCard' => $customer ? $this->lookup->cardPayload($customer, $store, $current) : null,
            'sales' => StoreSale::with('customer:id,name')->where('store_id', $store->id)->latest()->paginate(20),
        ]);
    }

    /** Card QR token (scanner types it) or phone number. */
    public function identify(Request $request): RedirectResponse
    {
        $data = $request->validate(['identifier' => ['required', 'string', 'min:6', 'max:500']]);
        $vendor = $this->vendor();
        $value = trim($data['identifier']);

        $customer = str_starts_with($value, 'NWY1.')
            ? $this->lookup->byToken($request, $value)
            : $this->lookup->byPhone($request, $this->sales->storeFor($vendor), $this->admin(), $value);

        if (! $customer) {
            $this->lookup->forget($request);

            return back()->with('error', str_starts_with($value, 'NWY1.') ? __('pos.customer.qr_invalid') : __('pos.customer.not_found'));
        }

        return back();
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $store = $this->sales->storeFor($this->vendor());
        $customer = $this->currentCustomer($request);
        $this->otp->send($customer, $store, $this->admin());

        return back()->with('success', __('pos.otp.sent', ['phone' => PosCustomerLookupService::maskPhone($customer->phone)]));
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $this->vendor();
        $customer = $this->currentCustomer($request);
        $this->otp->verify($customer, $this->admin(), $data['code']);
        $this->lookup->markVerified($request, $customer->id);

        return back();
    }

    public function clear(Request $request): RedirectResponse
    {
        $this->lookup->forget($request);

        return back();
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'points_to_use' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        $sale = $this->sales->complete($this->vendor(), $this->admin(), $data, $this->lookup->current($request), $data['idempotency_key'] ?? null);
        $this->lookup->forget($request);

        return redirect()->route('partner.loyalty-sales.index')->with('success', __('loyalty.vendor_instore.done', [
            'number' => $sale->sale_number,
            'earned' => (float) $sale->points_earned,
            'redeemed' => (float) $sale->points_redeemed,
        ]));
    }

    private function vendor(): Vendor
    {
        $vendor = $this->admin()->vendor;
        abort_unless(VendorInstoreSaleService::isAvailable($vendor), 403, __('loyalty.vendor_instore.not_enabled'));

        return $vendor;
    }

    private function admin(): VendorAdmin
    {
        return auth('vendor')->user();
    }

    private function currentCustomer(Request $request): Customer
    {
        $current = $this->lookup->current($request);
        abort_unless($current, 422, __('pos.errors.no_customer'));

        return Customer::findOrFail($current['id']);
    }
}
