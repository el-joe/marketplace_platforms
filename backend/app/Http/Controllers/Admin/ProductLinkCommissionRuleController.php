<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveProductLinkCommissionRuleRequest;
use App\Models\Category;
use App\Models\ClassifiedCategory;
use App\Models\Country;
use App\Models\ProductLinkCommissionRule;
use App\Models\ShareLinkClick;
use App\Services\ActivityLoggerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * WS12 #24: Admin → Vendors → "Product link / QR commission". One rule per country: which sale models it covers, the
 * discount on the platform commission (percent / fixed / both / zero) and the attribution window. Applies only to
 * orders placed after the change; existing orders keep the commission they were charged.
 */
class ProductLinkCommissionRuleController extends Controller
{
    public function __construct(private readonly ActivityLoggerService $activity) {}

    public function index(): View
    {
        $countries = Country::query()->where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'currency_code']);
        $all = ProductLinkCommissionRule::query()->whereIn('country_id', $countries->pluck('id'))->get();
        // The country default (today's one rule per country) is the product row without a section.
        $rules = $all->filter(fn ($r) => $r->category_id === null && ($r->category_type ?: 'product') === 'product')->keyBy('country_id');
        // M2-22: section rules, per country, product and classified.
        $sectionRules = $all->whereNotNull('category_id')->groupBy('country_id');

        $scans = ShareLinkClick::query()
            ->where('subject_type', 'classified_listing')
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('country_id, category_id, channel, count(*) as total')
            ->groupBy('country_id', 'category_id', 'channel')
            ->get();

        return view('admin.product-link-commission.index', [
            'countries' => $countries,
            'rules' => $rules,
            'sectionRules' => $sectionRules,
            'productSections' => $this->sectionOptions(Category::class),
            'classifiedSections' => $this->sectionOptions(ClassifiedCategory::class),
            'scans' => $scans,
            'types' => ProductLinkCommissionRule::TYPES,
            'models' => ProductLinkCommissionRule::FULFILLMENT_MODELS,
            'canManage' => (bool) auth('admin')->user()?->can('product_link_commission.manage'),
        ]);
    }

    public function update(SaveProductLinkCommissionRuleRequest $request, Country $country): RedirectResponse
    {
        $validated = $request->validated();
        $type = $validated['discount_type'];

        $rule = ProductLinkCommissionRule::firstOrNew(['country_id' => $country->id, 'category_type' => ProductLinkCommissionRule::CATEGORY_PRODUCT, 'category_id' => null]);
        $before = $rule->exists ? $rule->only(['discount_type', 'discount_percent', 'discount_fixed', 'attribution_window_days', 'fulfillment_models', 'is_active']) : null;

        $rule->fill([
            'fulfillment_models' => array_values(array_unique($validated['fulfillment_models'] ?? [])),
            'discount_type' => $type,
            'discount_percent' => in_array($type, [ProductLinkCommissionRule::TYPE_PERCENT, ProductLinkCommissionRule::TYPE_BOTH], true) ? round((float) $validated['discount_percent'], 4) : 0,
            'discount_fixed' => in_array($type, [ProductLinkCommissionRule::TYPE_FIXED, ProductLinkCommissionRule::TYPE_BOTH], true) ? round((float) $validated['discount_fixed'], 4) : 0,
            'attribution_window_days' => (int) $validated['attribution_window_days'],
            'is_active' => $request->boolean('is_active'),
            'updated_by_admin_id' => auth('admin')->id(),
        ])->save();

        $this->activity->log(
            description: 'product_link_commission_rule_saved',
            subject: $rule,
            causer: auth('admin')->user(),
            properties: ['country_id' => $country->id, 'before' => $before, 'after' => $rule->only(array_keys($before ?? $rule->getAttributes()))],
            logName: 'commission',
            event: 'product_link_commission_rule_saved',
        );

        return redirect()->route('admin.product-link-commission.index')
            ->with('success', __('product_link.admin.saved', ['country' => localized($country)]));
    }

    /**
     * M2-22: add or replace the rule of one section (product category or classified category) in a country.
     * A section rule overrides the country default for that section and its sub-sections.
     */
    public function storeSection(SaveProductLinkCommissionRuleRequest $request, Country $country): RedirectResponse
    {
        $request->validate([
            'category_type' => ['required', Rule::in([ProductLinkCommissionRule::CATEGORY_PRODUCT, ProductLinkCommissionRule::CATEGORY_CLASSIFIED])],
            'category_id' => ['required', 'uuid', $request->input('category_type') === ProductLinkCommissionRule::CATEGORY_CLASSIFIED ? 'exists:classified_categories,id' : 'exists:categories,id'],
        ]);
        $validated = $request->validated();
        $type = $validated['discount_type'];
        $categoryType = (string) $request->input('category_type');

        $rule = ProductLinkCommissionRule::firstOrNew([
            'country_id' => $country->id,
            'category_type' => $categoryType,
            'category_id' => (string) $request->input('category_id'),
        ]);
        $rule->fill([
            // Classified barcodes have no sale model (off-platform sale): the rule covers the section as a whole.
            'fulfillment_models' => $categoryType === ProductLinkCommissionRule::CATEGORY_CLASSIFIED
                ? ProductLinkCommissionRule::FULFILLMENT_MODELS
                : array_values(array_unique($validated['fulfillment_models'] ?? [])),
            'discount_type' => $type,
            'discount_percent' => in_array($type, [ProductLinkCommissionRule::TYPE_PERCENT, ProductLinkCommissionRule::TYPE_BOTH], true) ? round((float) $validated['discount_percent'], 4) : 0,
            'discount_fixed' => in_array($type, [ProductLinkCommissionRule::TYPE_FIXED, ProductLinkCommissionRule::TYPE_BOTH], true) ? round((float) $validated['discount_fixed'], 4) : 0,
            'attribution_window_days' => (int) $validated['attribution_window_days'],
            'is_active' => $request->boolean('is_active'),
            'updated_by_admin_id' => auth('admin')->id(),
        ])->save();

        $this->activity->log(
            description: 'product_link_commission_section_rule_saved',
            subject: $rule,
            causer: auth('admin')->user(),
            properties: ['country_id' => $country->id, 'category_type' => $categoryType, 'category_id' => $rule->category_id, 'after' => $rule->snapshot()],
            logName: 'commission',
            event: 'product_link_commission_rule_saved',
        );

        return redirect()->route('admin.product-link-commission.index')
            ->with('success', __('product_link.admin.section_saved', ['country' => localized($country)]));
    }

    public function destroySection(ProductLinkCommissionRule $rule): RedirectResponse
    {
        abort_unless((bool) auth('admin')->user()?->can('product_link_commission.manage'), 403);
        abort_if($rule->category_id === null, 422);

        $rule->delete();

        return redirect()->route('admin.product-link-commission.index')->with('success', __('product_link.admin.section_deleted'));
    }

    /**
     * id => "Parent › Child" labels of a category tree, sorted by path.
     *
     * @param  class-string<Model>  $modelClass
     * @return array<string, string>
     */
    private function sectionOptions(string $modelClass): array
    {
        $rows = $modelClass::query()->get(['id', 'parent_id', 'name_en', 'name_ar'])->keyBy('id');
        $labels = [];
        foreach ($rows as $row) {
            $names = [];
            $current = $row;
            $guard = 0;
            while ($current && $guard++ < 8) {
                array_unshift($names, localized($current));
                $current = $current->parent_id ? $rows->get($current->parent_id) : null;
            }
            $labels[(string) $row->id] = implode(' › ', $names);
        }
        asort($labels);

        return $labels;
    }
}
