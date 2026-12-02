<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Country;
use App\Models\FbnMinimumPriceRule;
use App\Services\ActivityLoggerService;
use App\Services\Fbn\FbnMinimumPriceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * M2-07: FBN minimum mandatory price rules (country default + category rules, policy reject / vendor pays delivery)
 * and the report of live FBN listings priced below their current minimum (never delisted automatically).
 */
class FbnMinimumPriceController extends Controller
{
    public function __construct(
        private readonly FbnMinimumPriceService $minimumPrices,
        private readonly ActivityLoggerService $activity,
    ) {}

    public function index(Request $request): View
    {
        $countries = Country::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'currency_code']);
        $countryId = $request->string('country_id')->toString() ?: $countries->firstWhere('currency_code', 'AED')?->id ?? $countries->first()?->id;

        $rules = FbnMinimumPriceRule::query()
            ->where('country_id', $countryId)
            ->with(['category:id,name_en,name_ar,parent_id', 'updatedByAdmin:id,name'])
            ->orderByRaw('category_id IS NOT NULL')
            ->latest('updated_at')
            ->get();

        return view('admin.fbn.minimum-prices.index', [
            'countries' => $countries,
            'countryId' => $countryId,
            'country' => $countries->firstWhere('id', $countryId),
            'rules' => $rules,
            'categories' => Category::orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'parent_id']),
            'editing' => $request->filled('edit') ? $rules->firstWhere('id', $request->string('edit')->toString()) : null,
            'belowCount' => $this->minimumPrices->belowMinimumReport($countryId)->count(),
            'breadcrumbs' => [
                ['label' => __('admin.nav.dashboard'), 'url' => route('admin.dashboard')],
                ['label' => 'FBN'],
                ['label' => __('admin.fbn_min_price.title')],
            ],
        ]);
    }

    public function report(Request $request): View
    {
        $countries = Country::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'currency_code']);
        $countryId = $request->string('country_id')->toString() ?: null;

        return view('admin.fbn.minimum-prices.report', [
            'countries' => $countries,
            'countryId' => $countryId,
            'rows' => $this->minimumPrices->belowMinimumReport($countryId),
            'breadcrumbs' => [
                ['label' => __('admin.nav.dashboard'), 'url' => route('admin.dashboard')],
                ['label' => __('admin.fbn_min_price.title'), 'url' => route('admin.fbn.minimum-prices.index')],
                ['label' => __('admin.fbn_min_price.report_title')],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $country = Country::findOrFail($data['country_id']);

        $rule = FbnMinimumPriceRule::create($data + [
            'currency' => $country->currency_code,
            'updated_by_admin_id' => Auth::guard('admin')->id(),
        ]);
        $this->log($rule, 'created');

        return redirect()->route('admin.fbn.minimum-prices.index', ['country_id' => $country->id])
            ->with('success', __('admin.fbn_min_price.saved'));
    }

    public function update(Request $request, FbnMinimumPriceRule $rule): RedirectResponse
    {
        $data = $this->validated($request, $rule);
        $before = $rule->only(['category_id', 'min_price', 'policy', 'is_active']);

        $rule->update($data + [
            'currency' => Country::whereKey($data['country_id'])->value('currency_code') ?? $rule->currency,
            'updated_by_admin_id' => Auth::guard('admin')->id(),
        ]);
        $this->log($rule, 'updated', $before);

        return redirect()->route('admin.fbn.minimum-prices.index', ['country_id' => $rule->country_id])
            ->with('success', __('admin.fbn_min_price.saved'));
    }

    public function destroy(FbnMinimumPriceRule $rule): RedirectResponse
    {
        $countryId = $rule->country_id;
        $this->log($rule, 'deleted');
        $rule->delete();

        return redirect()->route('admin.fbn.minimum-prices.index', ['country_id' => $countryId])
            ->with('success', __('admin.fbn_min_price.deleted'));
    }

    /**
     * @return array{country_id: string, category_id: ?string, min_price: float, policy: string, is_active: bool}
     */
    private function validated(Request $request, ?FbnMinimumPriceRule $rule = null): array
    {
        $validated = $request->validate([
            'country_id' => ['required', 'uuid', 'exists:countries,id'],
            'category_id' => ['nullable', 'uuid', 'exists:categories,id'],
            'min_price' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'policy' => ['required', Rule::in(FbnMinimumPriceRule::POLICIES)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // One rule per country + category (the country default is the rule without a category).
        $duplicate = FbnMinimumPriceRule::where('country_id', $validated['country_id'])
            ->where(fn ($q) => empty($validated['category_id']) ? $q->whereNull('category_id') : $q->where('category_id', $validated['category_id']))
            ->when($rule, fn ($q) => $q->whereKeyNot($rule->id))
            ->exists();
        if ($duplicate) {
            validator([], [])->after(fn (Validator $v) => $v->errors()->add('category_id', __('admin.fbn_min_price.duplicate')))->validate();
        }

        return [
            'country_id' => $validated['country_id'],
            'category_id' => $validated['category_id'] ?? null,
            'min_price' => round((float) $validated['min_price'], 2),
            'policy' => $validated['policy'],
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function log(FbnMinimumPriceRule $rule, string $event, ?array $before = null): void
    {
        $this->activity->log(
            description: 'FBN minimum price rule '.$event,
            subject: $rule,
            causer: Auth::guard('admin')->user(),
            properties: ['before' => $before, 'after' => $rule->only(['country_id', 'category_id', 'min_price', 'policy', 'is_active'])],
            logName: 'fbn',
            event: $event,
        );
    }
}
