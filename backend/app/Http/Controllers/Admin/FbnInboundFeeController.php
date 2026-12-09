<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\FbnInboundFee;
use App\Models\FbnInboundFeeSetting;
use App\Services\ActivityLoggerService;
use App\Services\Fbn\InboundProcessingFeeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * M1-04: FBN inbound processing fee — per-country settings (basis, amount, monthly free window) and the list of
 * charged fees with the admin reversal (audit-logged, ledger-posted, credited back on the next payout when needed).
 */
class FbnInboundFeeController extends Controller
{
    public function __construct(private readonly InboundProcessingFeeService $fees) {}

    public function index(Request $request): View
    {
        $query = FbnInboundFee::query()
            ->with(['vendor:id,store_name', 'warehouse:id,name,code', 'inboundRequest:id,request_number,quantity_received,received_at', 'payout:id,payout_number', 'reversedByAdmin:id,name'])
            ->latest('charged_at');

        if ($request->filled('status')) {
            $request->string('status')->toString() === 'free_window'
                ? $query->whereIn('waive_reason', [FbnInboundFee::WAIVE_FREE_WINDOW, FbnInboundFee::WAIVE_FREE_PERIOD, FbnInboundFee::WAIVE_FREE_QUANTITY])
                : $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('country_id')) {
            $query->where('country_id', $request->string('country_id')->toString());
        }
        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(fn ($q) => $q->whereHas('inboundRequest', fn ($r) => $r->where('request_number', 'like', $term))
                ->orWhereHas('vendor', fn ($v) => $v->where('store_name', 'like', $term)));
        }

        $totals = FbnInboundFee::query()
            ->whereIn('status', [FbnInboundFee::STATUS_PENDING, FbnInboundFee::STATUS_INVOICED, FbnInboundFee::STATUS_PAID])
            ->selectRaw('currency, status, SUM(amount) as total')
            ->groupBy('currency', 'status')
            ->get();

        return view('admin.fbn.inbound-fees.index', [
            'fees' => $query->paginate(25)->withQueryString(),
            'totals' => $totals,
            'countries' => Country::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'breadcrumbs' => [
                ['label' => __('admin.nav.dashboard'), 'url' => route('admin.dashboard')],
                ['label' => 'FBN'],
                ['label' => __('admin.fbn_inbound_fees.title')],
            ],
        ]);
    }

    public function settings(): View
    {
        $countries = Country::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'currency_code']);
        $settings = FbnInboundFeeSetting::with('updatedByAdmin:id,name')->get()->keyBy('country_id');

        return view('admin.fbn.inbound-fees.settings', [
            'countries' => $countries,
            'settings' => $settings,
            'summaries' => $settings->map(fn (FbnInboundFeeSetting $s) => $this->fees->describe($s)),
            'breadcrumbs' => [
                ['label' => __('admin.nav.dashboard'), 'url' => route('admin.dashboard')],
                ['label' => 'FBN'],
                ['label' => __('admin.fbn_inbound_fees.settings_title')],
            ],
        ]);
    }

    public function updateSettings(Request $request, Country $country, ActivityLoggerService $activity): RedirectResponse
    {
        $data = $request->validate([
            'is_enabled' => ['nullable', 'boolean'],
            'fee_basis' => ['required', Rule::in(FbnInboundFeeSetting::BASES)],
            'fee_amount' => ['required', 'numeric', 'min:0', 'max:999999'],
            'min_fee' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'max_fee' => ['nullable', 'numeric', 'min:0', 'max:999999', 'gte:min_fee'],
            'free_units_per_shipment' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'free_day_from' => ['nullable', 'integer', 'between:1,31', 'required_with:free_day_to'],
            'free_day_to' => ['nullable', 'integer', 'between:1,31', 'required_with:free_day_from'],
            'free_period_enabled' => ['nullable', 'boolean'],
            'free_period_from' => ['nullable', 'date', 'required_if_accepted:free_period_enabled'],
            'free_period_to' => ['nullable', 'date', 'required_if_accepted:free_period_enabled', 'after_or_equal:free_period_from'],
            'free_window_date' => ['required', Rule::in([FbnInboundFeeSetting::WINDOW_RECEIVED_AT, FbnInboundFeeSetting::WINDOW_SUBMITTED_AT])],
        ]);

        $setting = FbnInboundFeeSetting::firstOrNew(['country_id' => $country->id]);
        $before = $setting->exists ? $setting->only(['is_enabled', 'fee_basis', 'fee_amount', 'min_fee', 'max_fee', 'free_units_per_shipment', 'free_day_from', 'free_day_to', 'free_window_date', 'free_period_enabled', 'free_period_from', 'free_period_to']) : null;

        $setting->fill([
            'is_enabled' => $request->boolean('is_enabled'),
            'fee_basis' => $data['fee_basis'],
            'fee_amount' => round((float) $data['fee_amount'], 2),
            'min_fee' => isset($data['min_fee']) ? round((float) $data['min_fee'], 2) : null,
            'max_fee' => isset($data['max_fee']) ? round((float) $data['max_fee'], 2) : null,
            'free_units_per_shipment' => $data['free_units_per_shipment'] ?? null,
            'currency' => $country->currency_code,
            'free_day_from' => $data['free_day_from'] ?? null,
            'free_day_to' => $data['free_day_to'] ?? null,
            'free_window_date' => $data['free_window_date'],
            'free_period_enabled' => $request->boolean('free_period_enabled'),
            'free_period_from' => $data['free_period_from'] ?? null,
            'free_period_to' => $data['free_period_to'] ?? null,
            'updated_by_admin_id' => Auth::guard('admin')->id(),
        ])->save();

        $activity->log(
            description: 'FBN inbound processing fee settings updated ('.$country->name_en.')',
            subject: $setting,
            causer: Auth::guard('admin')->user(),
            properties: ['country' => $country->name_en, 'before' => $before, 'after' => $setting->only(['is_enabled', 'fee_basis', 'fee_amount', 'min_fee', 'max_fee', 'free_units_per_shipment', 'free_day_from', 'free_day_to', 'free_window_date', 'free_period_enabled', 'free_period_from', 'free_period_to'])],
            logName: 'fbn',
            event: 'updated',
        );

        return redirect()
            ->route('admin.fbn.inbound-fees.settings', ['country' => $country->id])
            ->with('success', __('admin.fbn_inbound_fees.settings_saved', ['country' => $country->localized_name ?? $country->name_en]));
    }

    public function reverse(Request $request, FbnInboundFee $fee): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:1000']]);

        try {
            $this->fees->reverse($fee, Auth::guard('admin')->user(), $data['reason']);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('admin.fbn_inbound_fees.reversed'));
    }
}
