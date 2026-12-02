<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\FlashSale;
use App\Models\FlashSaleTarget;
use App\Models\Marketer;
use App\Models\Vendor;
use App\Services\Promotions\CampaignDiscountFloor;
use App\Services\Promotions\CampaignEnrolmentService;
use App\Services\Promotions\CampaignScopeService;
use App\Support\Scope\ScopeMatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Admin "Campaign engine" tab of a campaign (PROMO-ENGINE §10): type, targeting (categories / fulfillment /
 * vendors, each all / selected / all except), minimum discount per category, auto-enrolment, coupon stacking,
 * listing lock and the seller dashboard popup. Client notes M2-03, M2-12, M2-13, M2-15, M2-16, M2-17.
 */
class CampaignEngineController extends Controller
{
    public function __construct(
        private readonly CampaignScopeService $scope,
        private readonly CampaignDiscountFloor $floor,
        private readonly CampaignEnrolmentService $enrolment,
    ) {}

    public function update(Request $request, FlashSale $flashSale): JsonResponse
    {
        if (in_array($flashSale->status?->value, ['ended', 'cancelled'], true)) {
            return response()->json(['message' => __('promotions.admin.not_editable')], 422);
        }

        $modes = CampaignScopeService::MODES;
        $popupModes = ['none', ...$modes];

        $validated = $request->validate([
            'campaign_type' => ['required', Rule::in(FlashSale::CAMPAIGN_TYPES)],
            'category_scope_mode' => ['required', Rule::in($modes)],
            'eligible_categories' => ['nullable', 'array'],
            'eligible_categories.*' => ['exists:categories,id'],
            'fulfillment_scope_mode' => ['required', Rule::in($modes)],
            'eligible_fulfillment_models' => ['nullable', 'array'],
            'eligible_fulfillment_models.*' => [Rule::in(CampaignScopeService::FULFILLMENT_MODELS)],
            'vendor_scope_mode' => ['required', Rule::in($modes)],
            'vendor_ids' => ['nullable', 'array'],
            'vendor_ids.*' => ['exists:vendors,id'],
            'min_discount_type' => ['required', Rule::in(['percent', 'amount'])],
            'min_discount_pct' => ['required_if:min_discount_type,percent', 'nullable', 'numeric', 'min:0', 'max:95'],
            'min_discount_amount' => ['required_if:min_discount_type,amount', 'nullable', 'numeric', 'min:0'],
            'category_rules' => ['nullable', 'array'],
            'category_rules.*.category_id' => ['required', 'distinct', 'exists:categories,id'],
            'category_rules.*.min_discount_type' => ['required', Rule::in(['percent', 'amount'])],
            'category_rules.*.min_discount_value' => ['required', 'numeric', 'min:0'],
            'auto_enrol_opted_in' => ['boolean'],
            'target_discount_type' => ['nullable', Rule::in(['percent', 'amount'])],
            'target_discount_value' => ['nullable', 'numeric', 'min:0'],
            'allow_platform_coupons' => ['boolean'],
            'allow_vendor_coupons' => ['boolean'],
            'lock_listings' => ['boolean'],
            'popup_enabled' => ['boolean'],
            'popup_image_en' => ['nullable', 'image', 'max:4096'],
            'popup_image_ar' => ['nullable', 'image', 'max:4096'],
            'popup_link_url' => ['nullable', 'string', 'max:500'],
            'popup_vendor_mode' => ['required', Rule::in($popupModes)],
            'popup_vendor_ids' => ['nullable', 'array'],
            'popup_vendor_ids.*' => ['exists:vendors,id'],
            'popup_marketer_mode' => ['required', Rule::in($popupModes)],
            'popup_marketer_ids' => ['nullable', 'array'],
            'popup_marketer_ids.*' => ['exists:marketers,id'],
            'popup_only_in_scope_sellers' => ['boolean'],
        ]);

        foreach (($validated['category_rules'] ?? []) as $i => $rule) {
            if ($rule['min_discount_type'] === 'percent' && (float) $rule['min_discount_value'] > 95) {
                return response()->json(['message' => __('promotions.admin.rule_percent_too_high'), 'errors' => ["category_rules.$i.min_discount_value" => [__('promotions.admin.rule_percent_too_high')]]], 422);
            }
        }

        if (($validated['auto_enrol_opted_in'] ?? false) && empty($validated['target_discount_type'])) {
            $validated['target_discount_type'] = null;
        }

        DB::transaction(function () use ($request, $validated, $flashSale) {
            $columns = [
                'campaign_type' => $validated['campaign_type'],
                'category_scope_mode' => $validated['category_scope_mode'],
                'eligible_categories' => $validated['category_scope_mode'] === ScopeMatcher::ALL ? null : array_values($validated['eligible_categories'] ?? []),
                'fulfillment_scope_mode' => $validated['fulfillment_scope_mode'],
                'eligible_fulfillment_models' => $validated['fulfillment_scope_mode'] === ScopeMatcher::ALL ? null : array_values($validated['eligible_fulfillment_models'] ?? []),
                'vendor_scope_mode' => $validated['vendor_scope_mode'],
                'min_discount_type' => $validated['min_discount_type'],
                'min_discount_pct' => $validated['min_discount_type'] === 'percent' ? (float) ($validated['min_discount_pct'] ?? 0) : 0,
                'min_discount_amount' => $validated['min_discount_type'] === 'amount' ? (float) ($validated['min_discount_amount'] ?? 0) : null,
                'auto_enrol_opted_in' => (bool) ($validated['auto_enrol_opted_in'] ?? false),
                'target_discount_type' => $validated['target_discount_type'] ?? null,
                'target_discount_value' => isset($validated['target_discount_value']) && $validated['target_discount_value'] !== '' ? (float) $validated['target_discount_value'] : null,
                'allow_platform_coupons' => (bool) ($validated['allow_platform_coupons'] ?? false),
                'allow_vendor_coupons' => (bool) ($validated['allow_vendor_coupons'] ?? false),
                'lock_listings' => (bool) ($validated['lock_listings'] ?? false),
                'popup_enabled' => (bool) ($validated['popup_enabled'] ?? false),
                'popup_link_url' => $validated['popup_link_url'] ?? null,
                'popup_vendor_mode' => $validated['popup_vendor_mode'],
                'popup_marketer_mode' => $validated['popup_marketer_mode'],
                'popup_only_in_scope_sellers' => (bool) ($validated['popup_only_in_scope_sellers'] ?? false),
                'updated_by_admin_id' => auth('admin')->id(),
            ];

            foreach (['en', 'ar'] as $locale) {
                if ($request->hasFile('popup_image_'.$locale)) {
                    $old = $flashSale->{'popup_image_'.$locale.'_path'};
                    $columns['popup_image_'.$locale.'_path'] = $request->file('popup_image_'.$locale)->store('campaign-popups', 'public');
                    if ($old) {
                        Storage::disk('public')->delete($old);
                    }
                }
            }

            $flashSale->update($columns);

            $this->scope->syncTargets($flashSale, FlashSaleTarget::PURPOSE_VENDOR_SCOPE, 'vendor', $validated['vendor_scope_mode'] === ScopeMatcher::ALL ? [] : ($validated['vendor_ids'] ?? []));
            $this->scope->syncTargets($flashSale, FlashSaleTarget::PURPOSE_POPUP_VENDOR, 'vendor', in_array($validated['popup_vendor_mode'], [ScopeMatcher::SELECTED, ScopeMatcher::ALL_EXCEPT], true) ? ($validated['popup_vendor_ids'] ?? []) : []);
            $this->scope->syncTargets($flashSale, FlashSaleTarget::PURPOSE_POPUP_MARKETER, 'marketer', in_array($validated['popup_marketer_mode'], [ScopeMatcher::SELECTED, ScopeMatcher::ALL_EXCEPT], true) ? ($validated['popup_marketer_ids'] ?? []) : []);
            $this->floor->syncRules($flashSale, array_values($validated['category_rules'] ?? []));
        });

        return response()->json([
            'success' => true,
            'message' => __('promotions.admin.saved'),
            'preview' => $this->enrolment->preview($flashSale->fresh()),
        ]);
    }

    public function preview(FlashSale $flashSale): JsonResponse
    {
        return response()->json(['preview' => $this->enrolment->preview($flashSale)]);
    }

    /** Run auto-enrolment + quantity-offer pull now (A3). */
    public function enrol(FlashSale $flashSale): JsonResponse
    {
        if (in_array($flashSale->status?->value, ['ended', 'cancelled'], true)) {
            return response()->json(['message' => __('promotions.admin.not_editable')], 422);
        }

        $optIn = $flashSale->auto_enrol_opted_in ? $this->enrolment->autoEnrol($flashSale) : ['enrolled' => 0, 'skipped' => 0];
        $offers = $this->enrolment->pullQuantityOffers($flashSale);

        return response()->json([
            'success' => true,
            'message' => __('promotions.admin.enrol_done', [
                'opt_in' => $optIn['enrolled'],
                'offers' => $offers['enrolled'],
                'skipped' => $optIn['skipped'] + $offers['skipped'],
            ]),
        ]);
    }

    /**
     * Data the edit tab needs (selected vendors / marketers with names, rules, image urls).
     *
     * @return array<string, mixed>
     */
    public static function viewData(FlashSale $sale): array
    {
        $scope = app(CampaignScopeService::class);
        $names = fn (array $ids, string $class, string $column) => $ids === [] ? [] : $class::whereIn('id', $ids)->pluck($column, 'id')->all();

        return [
            'vendorScopeIds' => $names($scope->targetIds($sale, FlashSaleTarget::PURPOSE_VENDOR_SCOPE), Vendor::class, 'store_name'),
            'popupVendorIds' => $names($scope->targetIds($sale, FlashSaleTarget::PURPOSE_POPUP_VENDOR), Vendor::class, 'store_name'),
            'popupMarketerIds' => $names($scope->targetIds($sale, FlashSaleTarget::PURPOSE_POPUP_MARKETER), Marketer::class, 'name'),
            'categoryRules' => $sale->categoryRules()->get(['category_id', 'min_discount_type', 'min_discount_value'])
                ->map(fn ($r) => ['category_id' => $r->category_id, 'min_discount_type' => $r->min_discount_type, 'min_discount_value' => (float) $r->min_discount_value])->values()->all(),
            'popupImageEn' => $sale->popup_image_en_path ? Storage::disk('public')->url($sale->popup_image_en_path) : null,
            'popupImageAr' => $sale->popup_image_ar_path ? Storage::disk('public')->url($sale->popup_image_ar_path) : null,
            'categoryOptions' => Category::orderBy('lft')->get(['id', 'name_en', 'name_ar', 'depth'])
                ->mapWithKeys(fn ($c) => [$c->id => str_repeat('— ', (int) $c->depth).localized($c)])->all(),
        ];
    }
}
