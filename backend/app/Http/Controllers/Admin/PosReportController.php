<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Store;
use App\Models\StoreSale;
use App\Services\Pos\PosReportService;
use App\Services\Pos\StoreShiftService;
use App\Support\Money;
use App\Traits\HasExport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** M1-02: Admin → In-store & Loyalty → Reports (sales, shifts, points liability, exceptions) with exports. */
class PosReportController extends Controller
{
    use HasExport;

    public const TABS = ['sales', 'shifts', 'liability', 'exceptions'];

    public function __construct(
        private readonly PosReportService $reports,
        private readonly StoreShiftService $shifts,
    ) {}

    public function index(Request $request): View|Response
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'sales';
        $filters = [
            'from' => Carbon::parse($request->query('from', now()->startOfMonth()->toDateString()))->startOfDay(),
            'to' => Carbon::parse($request->query('to', now()->toDateString()))->endOfDay(),
            'country_id' => $request->query('country_id') ?: null,
            'store_id' => $request->query('store_id') ?: null,
        ];

        $data = ['tab' => $tab, 'filters' => $filters];
        match ($tab) {
            'sales' => $data += ['summary' => $this->reports->salesSummary($filters), 'sales' => $this->reports->salesQuery($filters)->with(['store', 'staff', 'customer:id,name'])->latest()->paginate(30)->withQueryString()],
            'shifts' => $data += ['shiftRows' => $this->reports->shifts($filters)],
            'liability' => $data += ['liability' => $this->reports->liability()],
            'exceptions' => $data += ['exceptions' => $this->reports->exceptions($filters)],
        };

        if ($format = $request->query('export')) {
            return $this->export($format, $tab, $data);
        }

        return view('admin.pos-reports.index', $data + [
            'countries' => Country::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'stores' => Store::orderBy('name_en')->get(['id', 'code', 'name_en', 'name_ar']),
            'shiftService' => $this->shifts,
        ]);
    }

    public function sale(StoreSale $sale): View
    {
        return view('admin.pos-reports.sale', ['sale' => $sale->load(['items', 'payments', 'refunds.items', 'store', 'staff', 'customer'])]);
    }

    private function export(string $format, string $tab, array $data): Response
    {
        [$headers, $rows] = match ($tab) {
            'sales' => [
                [__('pos.sales.number'), __('loyalty.admin.reports.date'), __('loyalty.admin.reports.store'), __('pos.sales.cashier'), __('pos.sale.customer'), __('pos.sales.status'), __('pos.sale.total'), __('loyalty.admin.reports.currency'), __('loyalty.admin.reports.points_earned'), __('loyalty.admin.reports.points_redeemed')],
                $this->reports->salesQuery($data['filters'])->with(['store', 'staff', 'customer:id,name'])->latest()->limit(20000)->get()->map(fn (StoreSale $s) => [
                    $s->sale_number, $s->created_at->format('Y-m-d H:i'), $s->store?->code, $s->staff?->name, $s->customer ? Customer::maskName($s->customer->name) : '', __('pos.sale_statuses.'.$s->status), Money::number($s->total), $s->currency, (float) $s->points_earned, (float) $s->points_redeemed,
                ]),
            ],
            'shifts' => [
                [__('loyalty.admin.reports.store'), __('pos.sales.cashier'), __('pos.shift.opened_at'), __('pos.shift.closed_at'), __('pos.shift.opening_cash'), __('pos.shift.expected_cash'), __('pos.shift.counted_cash'), __('pos.shift.variance'), __('loyalty.admin.reports.currency')],
                collect($data['shiftRows']->items())->map(fn ($s) => [$s->store?->code, $s->staff?->name, $s->opened_at?->format('Y-m-d H:i'), $s->closed_at?->format('Y-m-d H:i'), (float) $s->opening_cash, (float) ($s->expected_cash ?? $this->shifts->expectedCash($s)), $s->counted_cash !== null ? (float) $s->counted_cash : '', $s->variance !== null ? (float) $s->variance : '', $s->currency]),
            ],
            'liability' => [
                [__('loyalty.admin.reports.country'), __('loyalty.admin.reports.currency'), __('loyalty.admin.reports.outstanding_points'), __('loyalty.admin.reports.point_value'), __('loyalty.admin.reports.liability'), __('loyalty.admin.reports.pending_points'), __('loyalty.admin.reports.expiring_30d'), __('loyalty.admin.reports.negative'), __('loyalty.admin.reports.members')],
                $data['liability']->map(fn ($r) => [localized($r['country']), $r['currency'], $r['outstanding_points'], $r['point_value'], $r['liability'], $r['pending_points'], $r['expiring_30d'], $r['negative_balances'], $r['members']]),
            ],
            default => [
                [__('loyalty.admin.reports.kind'), __('loyalty.admin.reports.date'), __('loyalty.admin.reports.store'), __('pos.sales.cashier'), __('loyalty.admin.reports.reference'), __('pos.sale.total'), __('loyalty.admin.reports.currency'), __('loyalty.admin.reports.note')],
                $data['exceptions']->map(fn ($r) => [__('loyalty.admin.reports.kinds.'.$r['kind']), optional($r['at'])->format('Y-m-d H:i'), $r['store'], $r['staff'], $r['reference'], $r['amount'], $r['currency'], $r['note']]),
            ],
        };
        $rows = $rows instanceof Collection ? $rows : collect($rows);
        $filename = 'in-store-'.$tab.'-'.now()->format('Ymd-His');
        $title = __('loyalty.admin.reports.tabs.'.$tab);

        return match ($format) {
            'csv' => $this->exportCsv($filename, $headers, $rows),
            'word' => $this->exportWord($filename, $title, $rows->map(fn ($r) => array_combine($headers, $r))),
            'pdf' => $this->exportPdf($filename, $title, $rows, $headers),
            default => $this->exportExcel($filename, $headers, $rows),
        };
    }
}
