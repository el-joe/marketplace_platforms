<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CommissionVertical;
use App\Enums\MarketerType;
use App\Enums\MarketingFeeType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Country;
use App\Models\MarketingFeeCategorySetting;
use App\Models\MarketingFeeCountrySetting;
use App\Models\MarketingFeeVerticalSetting;
use App\Services\MarketingFeeReportService;
use App\Services\MarketingFeeService;
use App\Support\Bilingual;
use App\Traits\HasExport;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin "Marketing Fees": fixed fee per country, variable fee per country x category x type, calculator. */
class MarketingFeeController extends Controller
{
    use HasExport;

    public function index(Request $request): View
    {
        $countries = Country::where('is_active', true)->orderBy('name_ar')->get();
        $countrySettings = MarketingFeeCountrySetting::get()->keyBy('country_id');

        $variableQuery = MarketingFeeCategorySetting::with(['country', 'category'])->latest('updated_at');
        if ($request->filled('country_id')) {
            $variableQuery->where('country_id', $request->query('country_id'));
        }
        $variableSettings = $variableQuery->get();

        // Classified and travel campaign fees: one variable fee per country and vertical.
        $verticalSettings = MarketingFeeVerticalSetting::get()->keyBy(fn ($row) => $row->country_id.'|'.$row->vertical);
        $verticals = MarketingFeeVerticalSetting::VERTICALS;

        $types = MarketingFeeType::cases();
        $tab = in_array($request->query('tab'), ['fixed', 'variable', 'verticals', 'report'], true) ? $request->query('tab') : 'fixed';

        $report = $this->reportData($request);
        $currencies = Country::where('is_active', true)->whereNotNull('currency_code')->distinct()->orderBy('currency_code')->pluck('currency_code');

        return view('admin.marketing_fees.index', compact('countries', 'countrySettings', 'variableSettings', 'verticalSettings', 'verticals', 'types', 'tab', 'report', 'currencies'));
    }

    /** Report tab CSV: the per-vertical campaign-fee table, then the commission table per vertical and marketer type. */
    public function exportReport(Request $request): StreamedResponse
    {
        $data = $this->reportData($request);
        $rows = collect();

        $m = fn ($v) => number_format((float) $v, 2, '.', '');

        foreach ($data['campaigns'] as $r) {
            $rows->push([
                __('marketing_fees.reports.section_campaign_fees'), $r['country_name'], $r['currency'], $r['vertical_label'], '',
                (int) $r['campaigns'], $m($r['subtotal']), $m($r['fixed_fee']), $m($r['variable_fee']), $m($r['campaign_fee']),
                $m($r['grand_total']), $m($r['collected']), $m($r['pending']), '', '', '', '', '',
            ]);
        }
        foreach ($data['commissions'] as $r) {
            $rows->push([
                __('marketing_fees.reports.section_commissions'), $r['country_name'], $r['currency'], $r['vertical_label'], $r['marketer_type_label'],
                '', '', '', '', '', '', '', '',
                $m($r['commission_pending']), $m($r['commission_approved']), $m($r['commission_reversed']), $m($r['commission_fee_earned']), $m($r['commission_paid_net']),
            ]);
        }

        $headers = [
            'Section', 'Country', 'Currency', 'Vertical', 'Marketer type',
            'Campaigns', 'Commission budget (subtotal)', 'Fixed fee', 'Variable fee', 'Campaign fee',
            'Grand total', 'Collected', 'Pending',
            'Commissions pending', 'Commissions approved / paid', 'Commissions reversed', 'Commission fees earned', 'Net paid to marketers',
        ];

        return $this->exportCsv('marketing-fees-report-'.$data['from']->toDateString().'-to-'.$data['to']->toDateString(), $headers, $rows);
    }

    /** @return array{from: Carbon, to: Carbon, campaigns: array, commissions: array} */
    private function reportData(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'vertical' => ['nullable', Rule::enum(CommissionVertical::class)],
            'marketer_type' => ['nullable', Rule::enum(MarketerType::class)],
            'country_id' => ['nullable', 'uuid'],
            'currency' => ['nullable', 'string', 'size:3'],
        ]);

        $from = $request->filled('from') ? Carbon::parse($request->query('from')) : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->query('to')) : now();
        $filters = array_filter($request->only(['country_id', 'currency', 'vertical', 'marketer_type']));

        $service = app(MarketingFeeReportService::class);

        return [
            'from' => $from,
            'to' => $to,
            'campaigns' => $service->campaignFeeReport($from, $to, array_diff_key($filters, ['marketer_type' => 1])),
            'commissions' => $service->commissionReport($from, $to, $filters),
        ];
    }

    public function updateFixed(Request $request): RedirectResponse
    {
        $typeValues = array_map(fn (MarketingFeeType $t) => $t->value, MarketingFeeType::cases());
        $validated = $request->validate([
            'country_id' => ['required', 'uuid', 'exists:countries,id'],
            'fixed_amount' => $this->amountRules(),
            'fixed_percentage' => $this->percentRules(),
            // M2-06: which billing types (FBM / FBN / FBP) the fixed fee applies to.
            'applies_to_mode' => ['nullable', Rule::in(['all', 'selected', 'all_except'])],
            'applies_to_types' => ['nullable', 'array'],
            'applies_to_types.*' => [Rule::in($typeValues)],
            'verticals_scoped' => ['nullable', 'boolean'],
            'applies_to_verticals' => ['nullable', 'array'],
            'applies_to_verticals.*' => [Rule::in(array_map(fn ($v) => $v->value, MarketingFeeVerticalSetting::VERTICALS))],
        ]);

        $mode = $validated['applies_to_mode'] ?? 'all';
        $types = $mode === 'all' ? null : array_values(array_unique($validated['applies_to_types'] ?? []));
        if ($mode !== 'all' && $types === []) {
            return back()->withInput()->withErrors(['applies_to_types' => __('marketing_fees.scope.types_required')]);
        }

        MarketingFeeCountrySetting::updateOrCreate(
            ['country_id' => $validated['country_id']],
            [
                'fixed_amount' => $validated['fixed_amount'],
                'fixed_percentage' => $validated['fixed_percentage'],
                'applies_to_mode' => $mode,
                'applies_to_types' => $types,
                // Unscoped (the default) = every vertical; scoped = only the ticked ones (possibly none).
                'applies_to_verticals' => $request->boolean('verticals_scoped') ? array_values($validated['applies_to_verticals'] ?? []) : null,
                'updated_by_admin_id' => auth('admin')->id(),
            ]
        );

        return redirect()->route('admin.marketing-fees.index', ['tab' => 'fixed'])
            ->with('success', __('marketing_fees.fixed_saved'));
    }

    public function updateVariable(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'country_id' => ['required', 'uuid', 'exists:countries,id'],
            'category_id' => ['required', 'uuid', 'exists:categories,id'],
            'fulfillment_type' => ['nullable', Rule::enum(MarketingFeeType::class)],
            'all_types' => ['nullable', 'boolean'],
            // M2-06: all / selected / all except over the three billing types.
            'types_mode' => ['nullable', Rule::in(['all', 'selected', 'all_except'])],
            'types' => ['nullable', 'array'],
            'types.*' => [Rule::enum(MarketingFeeType::class)],
            'fixed_amount' => $this->amountRules(),
            'percentage' => $this->percentRules(),
        ]);

        $mode = $validated['types_mode'] ?? (! empty($validated['all_types']) ? 'all' : null);
        $picked = array_map(fn ($v) => MarketingFeeType::from($v), array_values(array_unique($validated['types'] ?? [])));
        if ($mode === null && ! empty($validated['fulfillment_type'])) {
            $mode = 'selected';
            $picked = [MarketingFeeType::from($validated['fulfillment_type'])];
        }

        if ($mode === null || ($mode !== 'all' && $picked === [])) {
            return back()->withInput()->withErrors(['fulfillment_type' => __('marketing_fees.type_required')]);
        }

        // "All except X": a fee row for every other type and an excluded row for X, so a parent category's
        // fee can never leak into the excluded type through the ancestor fallback.
        $rows = match ($mode) {
            'all' => array_map(fn ($t) => [$t, false], MarketingFeeType::cases()),
            'selected' => array_map(fn ($t) => [$t, false], $picked),
            'all_except' => array_map(fn ($t) => [$t, in_array($t, $picked, true)], MarketingFeeType::cases()),
        };

        DB::transaction(function () use ($rows, $validated) {
            foreach ($rows as [$type, $excluded]) {
                MarketingFeeCategorySetting::updateOrCreate(
                    [
                        'country_id' => $validated['country_id'],
                        'category_id' => $validated['category_id'],
                        'fulfillment_type' => $type->value,
                    ],
                    [
                        'fixed_amount' => $excluded ? 0 : $validated['fixed_amount'],
                        'percentage' => $excluded ? 0 : $validated['percentage'],
                        'is_excluded' => $excluded,
                        'updated_by_admin_id' => auth('admin')->id(),
                    ]
                );
            }
        });

        return redirect()->route('admin.marketing-fees.index', ['tab' => 'variable'])
            ->with('success', __('marketing_fees.variable_saved'));
    }

    /** Variable campaign fee of the classified / travel verticals for one country (fixed amount + % of the budget). */
    public function updateVertical(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'country_id' => ['required', 'uuid', 'exists:countries,id'],
            'vertical' => ['required', Rule::in(array_map(fn ($v) => $v->value, MarketingFeeVerticalSetting::VERTICALS))],
            'fixed_amount' => $this->amountRules(),
            'percentage' => $this->percentRules(),
        ]);

        MarketingFeeVerticalSetting::updateOrCreate(
            ['country_id' => $validated['country_id'], 'vertical' => $validated['vertical']],
            [
                'fixed_amount' => $validated['fixed_amount'],
                'percentage' => $validated['percentage'],
                'updated_by_admin_id' => auth('admin')->id(),
            ]
        );

        return redirect()->route('admin.marketing-fees.index', ['tab' => 'verticals'])
            ->with('success', __('marketing_fees.vertical_saved'));
    }

    public function destroyVariable(MarketingFeeCategorySetting $setting): RedirectResponse
    {
        $setting->delete();

        return redirect()->route('admin.marketing-fees.index', ['tab' => 'variable'])
            ->with('success', __('marketing_fees.variable_deleted'));
    }

    /** Category search for the select (id + breadcrumb path label), suitable for large trees. */
    public function searchCategories(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $rows = Category::query()
            ->when($q !== '', fn ($query) => Bilingual::whereLike($query, 'name', $q))
            ->orderBy(Bilingual::column('name'))
            ->limit(30)
            ->get();

        return response()->json([
            'results' => $rows->map(fn (Category $c) => ['id' => $c->id, 'text' => $this->categoryPath($c)])->values(),
        ]);
    }

    /** Live calculator: same service the flows use, so the page can verify the formula. */
    public function calculate(Request $request, MarketingFeeService $service): JsonResponse
    {
        $validated = $request->validate([
            'subtotal' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'country_id' => ['required', 'uuid', 'exists:countries,id'],
            'category_id' => ['nullable', 'uuid', 'exists:categories,id'],
            'fulfillment_type' => ['required', Rule::enum(MarketingFeeType::class)],
        ]);

        $subtotal = round((float) $validated['subtotal'], 2);

        $fee = $service->calculate(
            $subtotal,
            $validated['country_id'],
            $validated['category_id'] ?? null,
            MarketingFeeType::from($validated['fulfillment_type']),
        );

        return response()->json([
            'subtotal' => $subtotal,
            'fixed_fee' => $fee['fixed_fee'],
            'variable_fee' => $fee['variable_fee'],
            'marketing_fees' => $fee['total_fee'],
            'grand_total' => round($subtotal + $fee['total_fee'], 2),
            'type_label' => MarketingFeeType::from($validated['fulfillment_type'])->label(),
        ]);
    }

    private function categoryPath(Category $category): string
    {
        $names = [$category->name];
        $seen = [$category->id => true];
        $parent = $category->parent_id ? Category::find($category->parent_id) : null;
        while ($parent && ! isset($seen[$parent->id]) && count($names) < 6) {
            $seen[$parent->id] = true;
            array_unshift($names, $parent->name);
            $parent = $parent->parent_id ? Category::find($parent->parent_id) : null;
        }

        return implode(' › ', $names);
    }

    /** @return array<int, string> */
    private function amountRules(): array
    {
        return ['required', 'numeric', 'min:0', 'max:999999999', 'decimal:0,4'];
    }

    /** @return array<int, string> */
    private function percentRules(): array
    {
        return ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,4'];
    }
}
