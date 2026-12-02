<?php

namespace App\Services\Checkout;

use App\Enums\CouponCustomerEligibility;
use App\Enums\CouponScope;
use App\Enums\CouponShippingTypeRestriction;
use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\CategoryCommissionTier;
use App\Models\Commission;
use App\Models\Country;
use App\Models\CountryCategory;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Customer;
use App\Models\FlashSale;
use App\Models\FlashSaleSubmission;
use App\Models\ListingQuantityOffer;
use App\Models\MarketerCampaign;
use App\Models\Order;
use App\Models\ProductLinkCommissionRule;
use App\Models\Vendor;
use App\Models\WarrantyPlan;
use App\Services\Shared\CommissionCalculator;
use App\Services\WarrantyPlanService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Single source of truth for checkout coupon discount math, warranty
 * selection resolution and per-line/sub-order/order tax computation
 * (enhancement.md P-01).
 *
 * Money is DECIMAL(19,4) base-currency amounts carried as int|float (whole -> int), rounded half up to 2 dp
 * wherever a percentage is applied; never multiply/divide by 100 here except when converting a percentage into a fraction.
 *
 * D1: platform commission is computed on the gross line price before the
 * coupon discount (not implemented here — see commission services); the
 * discount amount produced by this engine is what P-03 needs to work out
 * the vendor-funded coupon share.
 * D2: tax = round((line_subtotal - line_discount) * vat%), applied
 * consistently at line, sub-order and order level (order/sub-order tax is
 * always the sum of line tax, by construction).
 */
class CheckoutPricingEngine
{
    /** @var array<string, FlashSale|null> campaign id => coupon switches (per request) */
    private array $campaignCouponRules = [];

    public function __construct(
        private readonly WarrantyPlanService $warrantyPlanService,
    ) {}

    public function calculateTax(int|float $amountCents, Country $country): int|float
    {
        if ($amountCents <= 0) {
            return 0;
        }

        return $this->wholeIfPossible(round($amountCents * ((float) $country->vat_rate / 100), 2));
    }

    /**
     * Validate and price a coupon against a set of cart lines. $items may
     * be an array of App\Models\CartItem (with vendorListing/adminListing
     * loaded) or the plain associative-array shape produced by
     * App\Services\CheckoutCalculationService::resolveCartItems().
     *
     * @param  array<int, mixed>  $items
     * @return array{discount: int|float, error: ?string, type: ?string, allocations: array<string, int|float>, free_shipping_seller_parties: array<int, string>, max_discount: int|float|null, funded_by: ?string}
     */
    public function applyCoupon(
        Coupon $coupon,
        ?Customer $customer,
        int|float $subtotalCents,
        string $currency,
        array $items,
        ?string $countryId = null,
        bool $stackedWithOtherDiscount = false,
    ): array {
        $this->campaignCouponRules = [];
        $empty = ['discount' => 0, 'error' => null, 'type' => null, 'allocations' => [], 'free_shipping_seller_parties' => [], 'max_discount' => $coupon->max_discount, 'funded_by' => $coupon->funded_by];

        $error = $this->validateCouponEligibility($coupon, $customer, $subtotalCents, $currency, $items, $countryId, $stackedWithOtherDiscount);
        if ($error !== null) {
            return array_merge($empty, ['error' => $error]);
        }

        $lines = $this->normalizeAll($items);
        $applicableLines = array_filter($lines, fn (array $l) => $this->lineMatchesScope($l, $coupon));

        // PROMO-ENGINE §7 step 4: campaign lines take a coupon only when their campaign allows that coupon's
        // funding (platform → allow_platform_coupons; vendor / shared → allow_vendor_coupons). A BOGO coupon
        // never applies on a line that already has a "get N free" quantity offer.
        $scopeMatched = $applicableLines;
        $applicableLines = array_filter($applicableLines, fn (array $l) => $this->campaignAllowsCoupon($l, $coupon));
        $applicableSubtotal = $this->wholeIfPossible(array_sum(array_map(fn (array $l) => $l['line_subtotal'], $applicableLines)));

        if ($applicableSubtotal <= 0) {
            return array_merge($empty, ['error' => $scopeMatched !== [] && $applicableLines === []
                ? __('common.exceptions.checkout.coupon.not_allowed_on_campaign_items')
                : __('common.exceptions.checkout.coupon.no_applicable_items')]);
        }

        $inScopeSellerParties = array_values(array_unique(array_map(
            fn (array $l) => $l['vendor_id'] ?? 'platform',
            $applicableLines
        )));

        $type = $coupon->type instanceof CouponType ? $coupon->type->value : (string) $coupon->type;

        if ($type === 'bogo') {
            $cheapest = null;
            foreach ($applicableLines as $l) {
                if ($cheapest === null || $l['unit_price'] < $cheapest['unit_price']) {
                    $cheapest = $l;
                }
            }

            $discount = $cheapest ? $cheapest['unit_price'] : 0;
            $discount = min($discount, $applicableSubtotal);

            return array_merge($empty, [
                'discount' => $discount,
                'type' => $type,
                'allocations' => $cheapest ? [$cheapest['key'] => $discount] : [],
            ]);
        }

        if ($type === 'free_shipping') {
            return array_merge($empty, [
                'discount' => 0,
                'type' => $type,
                'free_shipping_seller_parties' => $inScopeSellerParties,
            ]);
        }

        $discount = match ($type) {
            'percentage' => $this->wholeIfPossible(round($applicableSubtotal * ((float) $coupon->value / 100), 2)),
            'fixed_amount' => $this->wholeIfPossible(round((float) $coupon->value, 2)),
            default => 0,
        };

        if ($coupon->max_discount !== null && $discount > $coupon->max_discount) {
            $discount = $coupon->max_discount;
        }

        $discount = min($discount, $applicableSubtotal);

        $weights = [];
        foreach ($applicableLines as $l) {
            $weights[$l['key']] = $l['line_subtotal'];
        }

        $allocations = $this->allocateProRata($discount, $weights);

        return array_merge($empty, ['discount' => $discount, 'type' => $type, 'allocations' => $allocations]);
    }

    /**
     * Largest-remainder pro-rata allocation of $total across $weights so the
     * allocations sum to exactly $total (P-01 task 2). Whole totals over whole
     * weights are split in whole units; anything fractional is split in 1/100
     * units (the precision money is charged at), so the parts still sum exactly.
     *
     * @param  array<string, int|float>  $weights
     * @return array<string, int|float>
     */
    public function allocateProRata(int|float $total, array $weights): array
    {
        $weights = array_filter($weights, fn ($w) => $w > 0);

        if ($total <= 0 || empty($weights)) {
            return array_fill_keys(array_keys($weights), 0);
        }

        $allWhole = floor((float) $total) == $total;
        foreach ($weights as $w) {
            if (floor((float) $w) != $w) {
                $allWhole = false;
                break;
            }
        }
        $scale = $allWhole ? 1 : 100;

        $totalUnits = (int) round($total * $scale);
        $sumWeights = array_sum($weights);
        $result = [];
        $remainders = [];
        $floorSum = 0;

        foreach ($weights as $key => $weight) {
            $exact = ($totalUnits * $weight) / $sumWeights;
            $floor = (int) floor($exact + 1e-9);
            $result[$key] = $floor;
            $remainders[$key] = max(0.0, $exact - $floor);
            $floorSum += $floor;
        }

        $remainderToDistribute = $totalUnits - $floorSum;

        $keysByRemainder = array_keys($remainders);
        usort($keysByRemainder, function ($a, $b) use ($remainders) {
            return $remainders[$b] <=> $remainders[$a];
        });

        for ($i = 0; $i < $remainderToDistribute && $i < count($keysByRemainder); $i++) {
            $result[$keysByRemainder[$i]] += 1;
        }

        if ($scale === 1) {
            return $result;
        }

        return array_map(fn (int $units) => $this->wholeIfPossible($units / $scale), $result);
    }

    /**
     * allocateProRata() for amounts that may carry up to 4 decimals (fractional fixed fees such as 1.9):
     * allocates in 1/10000 units so the parts still sum to exactly $total.
     *
     * @param  array<string, int|float>  $weights
     * @return array<string, int|float>
     */
    public function allocateProRataDecimal(int|float $total, array $weights): array
    {
        if (floor((float) $total) == $total) {
            return $this->allocateProRata($total, $weights);
        }

        $scaled = $this->allocateProRata((int) round($total * 10000), array_map(fn ($w) => (int) round($w * 10000), $weights));

        return array_map(fn ($v) => $this->wholeIfPossible($v / 10000), $scaled);
    }

    /**
     * @param  array<int, mixed>  $items
     * @param  array<int|string, array{listing_id?: string, warranty_plan_id: string}>  $warrantySelections  keyed either
     *                                                                                                       by cart item id (Customer\CheckoutCalculationService shape) or numeric index (Api\CheckoutCalculationService shape)
     * @return array{selections: array<string, array{plan: WarrantyPlan, price: int|float}>, total: int|float}
     */
    public function resolveWarrantySelections(array $items, array $warrantySelections, Country $country, string $currency): array
    {
        $lines = $this->normalizeAll($items);
        $byKey = [];
        foreach ($lines as $l) {
            $byKey[$l['key']] = $l;
        }

        $selections = [];
        $total = 0;

        foreach ($warrantySelections as $selectionKey => $selection) {
            $warrantyPlanId = is_array($selection) ? ($selection['warranty_plan_id'] ?? null) : $selection;

            $lineKey = is_array($selection) && isset($selection['listing_id'])
                ? $this->keyForListingId($lines, $selection['listing_id'])
                : (string) $selectionKey;

            $line = $byKey[$lineKey] ?? null;
            if (! $line) {
                throw ValidationException::withMessages([
                    'warranty_selections' => 'No cart item found for this warranty selection.',
                ]);
            }

            $plan = WarrantyPlan::active()->find($warrantyPlanId);
            if (! $plan) {
                throw ValidationException::withMessages([
                    'warranty_selections' => "Warranty plan {$warrantyPlanId} is not available.",
                ]);
            }

            $product = $line['product'];
            if ($product) {
                $applicablePlanIds = collect($this->warrantyPlanService->getPlansForProduct($product, $country->id, $currency, $line['unit_price']))
                    ->pluck('id')
                    ->all();

                if (! in_array($plan->id, $applicablePlanIds, true)) {
                    throw ValidationException::withMessages([
                        'warranty_selections' => "Warranty plan {$warrantyPlanId} is not applicable to this product.",
                    ]);
                }
            } elseif ($plan->category_id !== null && $plan->category_id !== $line['category_id']) {
                throw ValidationException::withMessages([
                    'warranty_selections' => "Warranty plan {$warrantyPlanId} is not applicable to this product.",
                ]);
            }

            if ($plan->country_ids !== null && ! in_array($country->id, $plan->country_ids, true)) {
                throw ValidationException::withMessages([
                    'warranty_selections' => "Warranty plan {$warrantyPlanId} is not available in your country.",
                ]);
            }

            if ($plan->currency !== $currency) {
                throw ValidationException::withMessages([
                    'warranty_selections' => "Warranty plan {$warrantyPlanId} currency does not match order currency.",
                ]);
            }

            $resolvedPrice = $plan->resolvePrice($line['unit_price']);

            $selections[$lineKey] = ['plan' => $plan, 'price' => $resolvedPrice];
            $total = $this->wholeIfPossible($total + $resolvedPrice);
        }

        return ['selections' => $selections, 'total' => $total];
    }

    /**
     * Price a normalized cart into an immutable PricedCart. Every figure at
     * line/sub-order/order level is derived bottom-up from the same line
     * data, so the sums always reconcile exactly (P-01 acceptance criteria).
     *
     * @param  array<int, mixed>  $items
     * @param  array<string, int|float>  $couponAllocations  line key => coupon discount amount
     * @param  array<string, int|float>  $loyaltyAllocations  line key => loyalty discount amount
     * @param  array<string, array{plan: WarrantyPlan, price: int|float}>  $warrantySelections  line key => resolved warranty
     * @param  array<string, int|float>  $shippingByGroup  vendor key (or 'platform') => shipping fee for that sub-order
     */
    public function priceCart(
        array $items,
        Country $country,
        int|float $shippingFeeCents,
        int|float $codFeeCents,
        int|float $couponDiscountCents,
        array $couponAllocations,
        int|float $loyaltyDiscountCents,
        array $loyaltyAllocations,
        int|float $giftCardAppliedCents,
        array $warrantySelections,
        array $shippingByGroup = [],
        int|float $customsDutyCents = 0,
    ): PricedCart {
        $lines = $this->normalizeAll($items);

        $pricedLines = [];
        $groups = [];
        $orderSubtotal = 0;
        $orderTax = 0;
        $orderWarrantyTotal = 0;

        foreach ($lines as $l) {
            $key = $l['key'];
            $lineSubtotal = $l['line_subtotal'];
            $lineDiscount = $this->wholeIfPossible($couponAllocations[$key] ?? 0);
            $lineLoyalty = $this->wholeIfPossible($loyaltyAllocations[$key] ?? 0);
            $taxable = $this->wholeIfPossible(max(0, $lineSubtotal - $lineDiscount - $lineLoyalty));
            $lineTax = $this->calculateTax($taxable, $country);

            $warranty = $warrantySelections[$key] ?? null;
            $warrantyPrice = $warranty['price'] ?? 0;
            $warrantyTax = $this->calculateTax($warrantyPrice, $country);

            // Kept consistent with what CheckoutController::placeOrder() persists to
            // order_items.line_total (line_subtotal - line_discount + line_tax); loyalty
            // and warranty are intentionally NOT folded in here even though they are
            // computed above — they are surfaced separately (lineLoyaltyDiscount,
            // warrantyPrice/warrantyTax, and the order/sub-order level totals) so the
            // frontend can still show them, without this specific field diverging from
            // the persisted value (see docs/formula.md §1).
            $lineTotal = $this->wholeIfPossible($lineSubtotal - $lineDiscount + $lineTax);

            $pricedLines[] = new PricedLine(
                id: $key,
                vendorId: $l['vendor_id'],
                unitPrice: $l['unit_price'],
                quantity: $l['quantity'],
                lineSubtotal: $lineSubtotal,
                lineDiscount: $lineDiscount,
                lineLoyaltyDiscount: $lineLoyalty,
                taxable: $taxable,
                lineTax: $lineTax,
                warrantyPrice: $warrantyPrice,
                warrantyTax: $warrantyTax,
                lineTotal: $lineTotal,
            );

            $groupKey = $l['vendor_id'] ?? 'platform';
            $groups[$groupKey]['subtotal'] = ($groups[$groupKey]['subtotal'] ?? 0) + $lineSubtotal;
            $groups[$groupKey]['discount'] = ($groups[$groupKey]['discount'] ?? 0) + $lineDiscount;
            $groups[$groupKey]['loyalty_discount'] = ($groups[$groupKey]['loyalty_discount'] ?? 0) + $lineLoyalty;
            $groups[$groupKey]['tax'] = ($groups[$groupKey]['tax'] ?? 0) + $lineTax + $warrantyTax;
            $groups[$groupKey]['warranty_total'] = ($groups[$groupKey]['warranty_total'] ?? 0) + $warrantyPrice;

            $orderSubtotal += $lineSubtotal;
            $orderTax += $lineTax + $warrantyTax;
            $orderWarrantyTotal += $warrantyPrice;
        }

        $orderSubtotal = $this->wholeIfPossible($orderSubtotal);
        $orderTax = $this->wholeIfPossible($orderTax);
        $orderWarrantyTotal = $this->wholeIfPossible($orderWarrantyTotal);

        $subOrders = [];
        foreach ($groups as $vendorKey => $g) {
            $subOrders[$vendorKey] = new PricedSubOrder(
                vendorId: $vendorKey === 'platform' ? null : $vendorKey,
                subtotal: $this->wholeIfPossible($g['subtotal']),
                discount: $this->wholeIfPossible($g['discount']),
                loyaltyDiscount: $this->wholeIfPossible($g['loyalty_discount']),
                tax: $this->wholeIfPossible($g['tax']),
                warrantyTotal: $this->wholeIfPossible($g['warranty_total']),
                shipping: $this->wholeIfPossible($shippingByGroup[$vendorKey] ?? 0),
            );
        }

        $total = $this->wholeIfPossible(max(0, $orderSubtotal
            - $couponDiscountCents
            - $loyaltyDiscountCents
            + $shippingFeeCents
            + $codFeeCents
            + $orderTax
            + $orderWarrantyTotal
            + $customsDutyCents
            - $giftCardAppliedCents));

        return new PricedCart(
            lines: $pricedLines,
            subOrders: $subOrders,
            subtotal: $orderSubtotal,
            discount: $couponDiscountCents,
            loyaltyDiscount: $loyaltyDiscountCents,
            shipping: $shippingFeeCents,
            codFee: $codFeeCents,
            tax: $orderTax,
            warrantyTotal: $orderWarrantyTotal,
            giftCardApplied: $giftCardAppliedCents,
            total: $total,
            currency: $country->currency_code,
            customsDuty: $customsDutyCents,
        );
    }

    /**
     * The vendor/platform/marketer/shipping money split (enhancement.md
     * P-03), computed per line and rolled up per sub-order group. Operates
     * on the same normalized lines priceCart() uses, plus the extra
     * context priceCart() doesn't need: the coupon (for D1's vendor-funded
     * share), the selected gateway's fee config (D4), and the per-group
     * shipping/subsidy/carrier figures already resolved elsewhere in
     * checkout.
     *
     * D4: fee_fixed is charged once per ORDER (not per sub-order) — computed
     * once here as part of $gatewayFeeTotal, then split pro-rata across
     * every sub-order (vendor or platform) by that sub-order's share of
     * $amountDueGatewayCents, via the same largest-remainder allocator
     * priceCart() uses for coupons. That is how a 3-vendor card order ends
     * up paying fee_fixed exactly once in total.
     *
     * @param  array<int, mixed>  $items  same shape priceCart() accepts
     * @param  array<string, int|float>  $couponAllocations  line key => coupon discount (from applyCoupon())
     * @param  array<string, int|float>  $vendorContributionByGroup  vendor key (or 'platform') => vendor_contribution_amount
     * @param  array<string, int|float>  $adminSubsidyByGroup  vendor key (or 'platform') => admin_subsidy_amount
     * @param  array<string, int|float>  $carrierRawFeeByGroup  vendor key (or 'platform') => the shipping resolver's raw (pre-subsidy) carrier fee for that group; falls back to the group's charged shipping when no resolver ran (e.g. FBN/admin — see enhancement.md P-03 task 3 note)
     * @param  array<string, int|float>  $chargedShippingByGroup  vendor key (or 'platform') => shipping fee charged to the customer for that group (same values priceCart() was given as $shippingByGroup)
     * @param  array<string, array{rule: ProductLinkCommissionRule}>  $productLinkAttributions  line key => the vendor product-link rule that lowers this line's platform commission (WS12 #24, ProductLinkAttributionService)
     * @return array{
     *   lines: array<string, array{vendor_coupon_cost:int|float, platform_coupon_cost:int|float, platform_commission_after_discount:int|float, marketer_commission:int|float}>,
     *   sub_orders: array<string, array{
     *     vendor_coupon_cost:int, platform_coupon_cost:int, platform_commission:int, platform_commission_after_discount:int,
     *     marketer_commission:int, marketer_commission_owner:?string, warranty_revenue:int, gateway_fee:int,
     *     carrier_shipping_cost:int, shipping_gap:int, vendor_payout:int
     *   }>,
     *   gateway_fee_total:int, marketer_commission_total:int, carrier_cost_covered_total:int, platform_net:int, commission_vat_total:int|float, tax_total:int
     * }
     */
    public function computeMoneySplit(
        array $items,
        Country $country,
        ?Coupon $coupon,
        array $couponAllocations,
        array $vendorContributionByGroup,
        array $adminSubsidyByGroup,
        array $carrierRawFeeByGroup,
        array $chargedShippingByGroup,
        float $gatewayFeePct,
        int|float $gatewayFeeFixed,
        int|float $amountDueGatewayCents,
        bool $isCod,
        int|float $codFeeCents,
        int|float $warrantyTotalCents,
        array $productLinkAttributions = [],
    ): array {
        $lines = $this->normalizeAll($items);

        $vendorSharePct = 0.0;
        if ($coupon !== null) {
            $vendorSharePct = match ((string) ($coupon->funded_by ?? 'platform')) {
                'vendor' => 100.0,
                'shared' => (float) ($coupon->vendor_share_pct ?? 0),
                default => 0,
            };
        }

        $lineResults = [];
        $groups = [];

        // Eager-load categories with their commission tiers to avoid N+1 queries
        // (one query per line item) inside resolveCommission().
        $categoryIds = collect($lines)->pluck('category_id')->filter()->unique()->values();
        $categoriesWithTiers = Category::with('commissionTiers')
            ->whereIn('id', $categoryIds)
            ->get()
            ->keyBy('id');

        foreach ($lines as $l) {
            $key = $l['key'];
            $groupKey = $l['vendor_id'] ?? 'platform';
            $isPlatformLine = $l['vendor_id'] === null;

            $lineDiscount = $this->wholeIfPossible($couponAllocations[$key] ?? 0);
            $vendorCouponCost = $this->wholeIfPossible(round($lineDiscount * $vendorSharePct / 100, 2));
            $platformCouponCost = $this->wholeIfPossible($lineDiscount - $vendorCouponCost);

            if ($isPlatformLine) {
                // The platform is the seller for admin-listing lines — there
                // is no vendor payout to compute, the full gross is the
                // platform's own "commission" (enhancement.md P-03: a
                // documented design decision, see CheckoutController).
                $rawCommission = $l['line_subtotal'];
                $commissionCategoryId = null;
            } else {
                $vendor = Vendor::find($l['vendor_id']);
                $base = $l['commission_base_unit_price'] * $l['quantity']; // D1 + marketer-listing fix: gross, before coupon, vendor listing price
                [$rawCommission, $commissionCategoryId] = $this->resolveCommission($vendor, $l['category_id'], $l['fulfillment_model'], $country, $base, $l['quantity'], $categoriesWithTiers);

                // M2-16: a flash sale's commission_override_pct replaces the platform rate for its
                // flash-priced lines (base is still the flash price).
                if (($l['flash_commission_override_pct'] ?? null) !== null) {
                    $rawCommission = $this->wholeIfPossible(round($base * (float) $l['flash_commission_override_pct'] / 100, 2));
                }
            }

            // WS12 #24: the customer came through this vendor's own product link / QR code. The discount comes off
            // this line's platform commission first; the vendor's own commission discount then applies to the rest.
            $sourceLinkDiscount = 0;
            if (! $isPlatformLine && isset($productLinkAttributions[$key]['rule'])) {
                $sourceLinkDiscount = $productLinkAttributions[$key]['rule']->discountOn($rawCommission, $l['quantity']);
            }

            // Marketer commission (D5): owner pays; base is the vendor
            // listing price, not the marketer's resale price.
            $marketerCommission = 0;
            if ($l['is_marketer'] && in_array($l['marketer_commission_type'], ['fixed', MarketerCampaign::COMMISSION_TYPE], true)) {
                $marketerCommission = $this->wholeIfPossible($l['marketer_commission_raw'] * $l['quantity']);
            }

            $groups[$groupKey]['vendor_id'] = $isPlatformLine ? null : $l['vendor_id'];
            $groups[$groupKey]['gross'] = ($groups[$groupKey]['gross'] ?? 0) + $l['line_subtotal'];
            $groups[$groupKey]['discount'] = ($groups[$groupKey]['discount'] ?? 0) + $lineDiscount;
            $groups[$groupKey]['vendor_coupon_cost'] = ($groups[$groupKey]['vendor_coupon_cost'] ?? 0) + $vendorCouponCost;
            $groups[$groupKey]['platform_coupon_cost'] = ($groups[$groupKey]['platform_coupon_cost'] ?? 0) + $platformCouponCost;
            $groups[$groupKey]['raw_commission'] = ($groups[$groupKey]['raw_commission'] ?? 0) + $rawCommission;
            $groups[$groupKey]['source_link_discount'] = ($groups[$groupKey]['source_link_discount'] ?? 0) + $sourceLinkDiscount;
            $groups[$groupKey]['marketer_commission'] = ($groups[$groupKey]['marketer_commission'] ?? 0) + $marketerCommission;
            $groups[$groupKey]['marketer_owner'] = $l['marketer_owner'] ?? ($groups[$groupKey]['marketer_owner'] ?? null);
            $groups[$groupKey]['lines'][$key] = [
                'vendor_coupon_cost' => $vendorCouponCost,
                'platform_coupon_cost' => $platformCouponCost,
                'raw_commission' => $rawCommission,
                'source_link_discount' => $sourceLinkDiscount,
                'marketer_commission' => $marketerCommission,
            ];

            $lineResults[$key] = [
                'group_key' => $groupKey,
                'vendor_coupon_cost' => $vendorCouponCost,
                'platform_coupon_cost' => $platformCouponCost,
                'raw_commission' => $rawCommission,
                'source_link_discount' => $sourceLinkDiscount,
                'marketer_commission' => $marketerCommission,
                'commission_category_id' => $commissionCategoryId,
            ];
        }

        // ── Gateway fee: computed once for the whole order (D4), then split
        //    pro-rata across every group by its share of the card-paid
        //    amount. fee_fixed is included exactly once in the total below.
        $gatewayFeeTotal = $isCod || $amountDueGatewayCents <= 0
            ? 0
            : $this->wholeIfPossible(round($amountDueGatewayCents * $gatewayFeePct / 100, 2) + $gatewayFeeFixed);

        $groupGrossWeights = [];
        foreach ($groups as $groupKey => $g) {
            $groupGrossWeights[$groupKey] = max(0, $g['gross']);
        }
        $gatewayFeeByGroup = $this->allocateProRata($gatewayFeeTotal, $groupGrossWeights);

        $platformNet = 0;
        $commissionVatTotal = 0;
        $marketerCommissionTotal = 0;
        $carrierCostCoveredTotal = 0;
        $subOrders = [];

        foreach ($groups as $groupKey => $g) {
            $isPlatformGroup = $groupKey === 'platform';

            $commissionAfterSourceLink = $this->wholeIfPossible(max(0, round($g['raw_commission'] - ($g['source_link_discount'] ?? 0), 4)));
            $platformCommissionAfterDiscount = $commissionAfterSourceLink;
            if (! $isPlatformGroup && $g['vendor_id'] !== null) {
                $vendor = Vendor::find($g['vendor_id']);
                $platformCommissionAfterDiscount = $vendor?->applyCommissionDiscount($commissionAfterSourceLink) ?? $commissionAfterSourceLink;
            }

            // VAT on the platform commission, at the order country's rate. It is billed to the seller
            // (deducted from vendor_payout below) and owed to the tax authority, so it is not platform income.
            $commissionVatRate = (! $isPlatformGroup && (bool) setting('commission_vat_enabled', true)) ? (float) $country->vat_rate : 0.0;
            $commissionVat = $this->wholeIfPossible(round($platformCommissionAfterDiscount * $commissionVatRate / 100, 4));
            $commissionVatTotal = $this->wholeIfPossible($commissionVatTotal + $commissionVat);

            $gatewayFee = $this->wholeIfPossible($gatewayFeeByGroup[$groupKey] ?? 0);
            $vendorContribution = $this->wholeIfPossible($vendorContributionByGroup[$groupKey] ?? 0);
            $adminSubsidy = $this->wholeIfPossible($adminSubsidyByGroup[$groupKey] ?? 0);
            $chargedShipping = $this->wholeIfPossible($chargedShippingByGroup[$groupKey] ?? 0);
            $carrierShippingCost = $this->wholeIfPossible($carrierRawFeeByGroup[$groupKey] ?? $chargedShipping);
            $shippingGap = $this->wholeIfPossible(max(0, $carrierShippingCost - $chargedShipping - $vendorContribution - $adminSubsidy));
            // shipping_revenue = shipping_charged - carrier_cost (see
            // enhancement.md P-03 report for the full derivation of why
            // vendor_contribution/admin_subsidy are added back into
            // platform_net separately rather than folded in here).
            $shippingRevenue = $this->wholeIfPossible($chargedShipping - $carrierShippingCost);

            $marketerOwner = $g['marketer_owner'];
            $marketerCommission = $g['marketer_commission'];
            $marketerCommissionTotal = $this->wholeIfPossible($marketerCommissionTotal + $marketerCommission);
            $carrierCostCoveredTotal = $this->wholeIfPossible($carrierCostCoveredTotal + $carrierShippingCost);

            if ($isPlatformGroup) {
                $vendorPayout = 0;
            } else {
                $vendorPayout = $this->wholeIfPossible($g['gross']
                    - $g['vendor_coupon_cost']
                    - $platformCommissionAfterDiscount
                    - $commissionVat
                    - $gatewayFee
                    - $vendorContribution
                    - (in_array($marketerOwner, ['vendor', 'marketer'], true) ? $marketerCommission : 0));
            }

            // cod_fee and warranty_revenue are order-level (added once,
            // after the loop below) — they are not per-group here. The
            // gateway fee is only subtracted from platform_net for the
            // platform's OWN sub-orders (admin-listing groups) — a vendor
            // group's gateway_fee share is already paid by that vendor via
            // vendor_payout above, so subtracting it again here would
            // double-count it (D4: "gateway_fee(platform share)").
            $platformNet = $this->wholeIfPossible($platformNet + $platformCommissionAfterDiscount
                + $shippingRevenue
                - $g['platform_coupon_cost']
                - $adminSubsidy
                - ($marketerOwner === 'platform' ? $marketerCommission : 0)
                - ($isPlatformGroup ? $gatewayFee : 0));

            // Allocate the group's after-discount commission back across its
            // lines (weighted by each line's raw commission), so
            // Sigma(order_items.platform_commission_after_discount) ==
            // sub_orders.platform_commission_after_discount exactly.
            $lineCommissionWeights = array_map(fn ($l) => max(0, $l['raw_commission'] - ($l['source_link_discount'] ?? 0)), $g['lines']);
            $lineCommissionAfterDiscount = $this->allocateProRataDecimal($platformCommissionAfterDiscount, $lineCommissionWeights);
            $groupLines = $g['lines'];
            foreach ($groupLines as $lineKey => $lineData) {
                $groupLines[$lineKey]['platform_commission_after_discount'] = $lineCommissionAfterDiscount[$lineKey] ?? 0;
            }

            $subOrders[$groupKey] = [
                'vendor_id' => $g['vendor_id'],
                'vendor_coupon_cost' => $this->wholeIfPossible($g['vendor_coupon_cost']),
                'platform_coupon_cost' => $this->wholeIfPossible($g['platform_coupon_cost']),
                'platform_commission' => $this->wholeIfPossible($g['raw_commission']),
                'platform_commission_after_discount' => $platformCommissionAfterDiscount,
                'commission_vat' => $commissionVat,
                'commission_vat_rate' => $commissionVatRate,
                'marketer_commission' => $this->wholeIfPossible($marketerCommission),
                'marketer_commission_owner' => $marketerOwner,
                'gateway_fee' => $gatewayFee,
                'carrier_shipping_cost' => $carrierShippingCost,
                'shipping_gap' => $shippingGap,
                'vendor_payout' => $vendorPayout,
                'lines' => $groupLines,
            ];
        }

        // cod_fee and warranty revenue are order-level, credited once here
        // (not per sub-order group, to avoid double counting when there are
        // several vendor groups). Warranty is 100% underwritten by the
        // platform (documented simplification — D3's coverage-start timing
        // is not implemented here, only revenue attribution).
        $platformNet = $this->wholeIfPossible($platformNet + $codFeeCents + $warrantyTotalCents);

        return [
            'sub_orders' => $subOrders,
            'gateway_fee_total' => $gatewayFeeTotal,
            'marketer_commission_total' => $marketerCommissionTotal,
            'carrier_cost_covered_total' => $carrierCostCoveredTotal,
            'platform_net' => $platformNet,
            'commission_vat_total' => $commissionVatTotal,
            'warranty_revenue_total' => $warrantyTotalCents,
        ];
    }

    /**
     * Platform commission for one vendor line. Read ONLY from the category edit page settings:
     * country_categories override → category chain (walking ancestors) with price tiers. FBN/FBP is read
     * from the sub-order's own fulfillment_model.
     *
     * @param  Collection<string, Category>|null  $categoryCache  pre-loaded categories keyed by id (with commissionTiers eager-loaded)
     * @return array{0: int|float, 1: ?string} [commission amount, category id used]
     */
    private function resolveCommission(?Vendor $vendor, ?string $categoryId, string $fulfillmentModel, Country $country, int|float $baseAmountCents, int $quantity = 1, ?Collection $categoryCache = null): array
    {
        return $this->resolveDynamicCommission($vendor, $categoryId, $fulfillmentModel, $country, $baseAmountCents, $quantity, $categoryCache);
    }

    /**
     * The category chain with country overrides and price tiers.
     *
     * @param  Collection<string, Category>|null  $categoryCache
     * @return array{0: int|float, 1: ?string}
     */
    private function resolveDynamicCommission(?Vendor $vendor, ?string $categoryId, string $fulfillmentModel, Country $country, int|float $baseAmountCents, int $quantity = 1, ?Collection $categoryCache = null): array
    {
        $category = $categoryId
            ? ($categoryCache?->get($categoryId) ?? Category::find($categoryId))
            : null;

        // Category chain fallback: walk up to the nearest ancestor (self first)
        // that has a per-country override or a non-zero base rate, then apply
        // the country_categories override (if any) on top of the resolved node.
        // All rates are now stored in country_categories; the base-table columns
        // on `categories` serve only as a last-resort fallback for categories
        // that pre-date per-country rates or were bulk-imported.
        $resolved = null;
        $resolvedCountryCategory = null;
        $walker = $category;
        $levels = 0;

        while ($walker !== null && $levels < 6) {
            // Prefer the country-specific override for this walker node
            $cc = CountryCategory::where('country_id', $country->id)
                ->where('category_id', $walker->id)
                ->first();

            [$effectivePct, $effectiveFixed] = $this->commissionPairFor($fulfillmentModel, $cc, $walker);

            if ((float) $effectivePct > 0 || (float) $effectiveFixed > 0) {
                $resolved = $walker;
                $resolvedCountryCategory = $cc;
                break;
            }

            $walker = $walker->parent;
            $levels++;
        }

        if ($resolved === null) {
            return [0, null];
        }

        [$pct, $fixed] = $this->commissionPairFor($fulfillmentModel, $resolvedCountryCategory, $resolved);
        $pct = (float) $pct;
        $fixed = (float) $fixed;

        // Price tiers: a tier matching the unit price overrides the FBP/FBN pct and adds a per-unit floor.
        // commissionTiers is eager-loaded via $categoryCache in computeMoneySplit() to avoid N+1.
        // Country-specific tiers (country_id = $country->id) take precedence over global tiers (country_id IS NULL).
        $safeQty = max(1, $quantity);
        $unitPrice = round($baseAmountCents / $safeQty, 4);
        $allTiers = $resolved->relationLoaded('commissionTiers')
            ? $resolved->commissionTiers
            : CategoryCommissionTier::where('category_id', $resolved->id)->orderBy('price_from')->get();

        // Try country-specific tiers first, then fall back to global tiers
        $countryTiers = $allTiers->where('country_id', $country->id)->sortBy('price_from')->values();
        $tier = $countryTiers->isNotEmpty()
            ? CategoryCommissionTier::resolveForUnitPrice($countryTiers, $unitPrice)
            : null;

        if ($tier === null) {
            $globalTiers = $allTiers->whereNull('country_id')->sortBy('price_from')->values();
            $tier = CategoryCommissionTier::resolveForUnitPrice($globalTiers, $unitPrice);
        }

        $amount = CommissionCalculator::calculate(
            baseAmount: $baseAmountCents,
            standardRate: $tier !== null ? (float) $tier->commission_rate : $pct,
            minCommission: $tier !== null ? $this->wholeIfPossible((float) $tier->min_commission) : 0,
            quantity: $quantity,
            flatAmount: $fixed,
            includeFlat: true,
        );

        return [$amount, $resolved->id];
    }

    private function wholeIfPossible(int|float $value): int|float
    {
        $rounded = round((float) $value, 4);

        return floor($rounded) == $rounded ? (int) $rounded : $rounded;
    }

    /**
     * [pct, fixed] for a fulfilment model at one category node: country override first, then the
     * category's own columns. FBM has its own pair; when neither level has an FBM value it uses FBP.
     *
     * @return array{0: float|string|null, 1: float|string|null}
     */
    private function commissionPairFor(string $fulfillmentModel, ?CountryCategory $override, Category $node): array
    {
        $pair = fn (string $model) => [
            $override?->{"commission_{$model}_pct"} ?? $node->{"commission_{$model}_pct"},
            $override?->{"commission_{$model}_fixed"} ?? $node->{"commission_{$model}_fixed"},
        ];

        if ($fulfillmentModel === 'fbn') {
            return $pair('fbn');
        }

        if ($fulfillmentModel === 'fbm') {
            [$pct, $fixed] = $pair('fbm');
            if ((float) $pct > 0 || (float) $fixed > 0) {
                return [$pct, $fixed];
            }
        }

        return $pair('fbp');
    }

    // ── Coupon eligibility (non-money) ──────────────────────────────────

    private function validateCouponEligibility(
        Coupon $coupon,
        ?Customer $customer,
        int|float $subtotalCents,
        string $currency,
        array $items,
        ?string $countryId = null,
        bool $stackedWithOtherDiscount = false,
    ): ?string {
        if (! $coupon->is_active) {
            return __('common.exceptions.checkout.coupon.not_active');
        }

        $now = Carbon::now();
        if (($coupon->valid_from && $now->lt($coupon->valid_from))
            || ($coupon->valid_until && $now->gt($coupon->valid_until))) {
            return __('common.exceptions.checkout.coupon.not_valid_now');
        }

        if ($countryId !== null && $coupon->country_ids !== null && ! in_array($countryId, $coupon->country_ids, true)) {
            return __('common.exceptions.checkout.coupon.country_not_eligible');
        }

        if ($coupon->currency !== null && $coupon->currency !== $currency) {
            return __('common.exceptions.checkout.coupon.currency_mismatch');
        }

        if ($coupon->min_order_amount !== null && $subtotalCents < $coupon->min_order_amount) {
            return __('common.exceptions.checkout.coupon.min_order_not_reached');
        }

        if ($stackedWithOtherDiscount && ! $coupon->is_stackable) {
            return __('common.exceptions.checkout.coupon.not_stackable');
        }

        $eligibility = $coupon->customer_eligibility instanceof CouponCustomerEligibility
            ? $coupon->customer_eligibility->value
            : (string) $coupon->customer_eligibility;

        // Coupons are customer-identity-aware by design: customer_eligibility
        // ('new_customers'/'specific_users'/'specific_segment') and
        // usage_limit_per_customer / max_orders_per_customer_per_month all
        // require a stable customer identity to enforce, and every coupon row
        // in this schema carries a (non-nullable, default 1) per-customer
        // usage limit. A guest cart (session_token, no customer_id) has no
        // identity CouponUsage can be tied to, so its usage could never be
        // tracked or capped reliably across sessions/devices. Product
        // decision: coupons require a logged-in account; guests are rejected
        // here with a clear, actionable error instead of silently computing
        // (or failing to compute) a discount.
        if ($customer === null) {
            return __('common.exceptions.checkout.coupon.account_required');
        }

        if ($eligibility === 'new_customers') {
            $hasCompletedOrder = Order::where('customer_id', $customer->id)
                ->where('status', OrderStatus::Completed)
                ->exists();
            if ($hasCompletedOrder) {
                return __('common.exceptions.checkout.coupon.new_customers_only');
            }
        }

        if ($eligibility === 'specific_users' || $eligibility === 'specific_segment') {
            // No separate customer-segment table exists yet; specific_segment
            // is approximated by the same eligible_customer_ids membership
            // list as specific_users (both are "only these customers").
            $eligibleIds = $coupon->eligible_customer_ids ?? [];
            if (! in_array($customer->id, $eligibleIds, true)) {
                return __('common.exceptions.checkout.coupon.not_eligible');
            }
        }

        if ($coupon->usage_limit_total !== null && $coupon->times_used >= $coupon->usage_limit_total) {
            return __('common.exceptions.checkout.coupon.usage_limit_reached');
        }

        if ($coupon->usage_limit_per_customer !== null) {
            $used = CouponUsage::where('coupon_id', $coupon->id)
                ->where('customer_id', $customer->id)
                ->whereIn('status', [CouponUsage::STATUS_RESERVED, CouponUsage::STATUS_CONSUMED])
                ->count();
            if ($used >= $coupon->usage_limit_per_customer) {
                return __('common.exceptions.checkout.coupon.per_customer_limit_reached');
            }
        }

        if ($coupon->max_orders_per_customer_per_month !== null) {
            $usedThisMonth = CouponUsage::where('coupon_id', $coupon->id)
                ->where('customer_id', $customer->id)
                ->whereIn('status', [CouponUsage::STATUS_RESERVED, CouponUsage::STATUS_CONSUMED])
                ->where('used_at', '>=', $now->copy()->startOfMonth())
                ->count();
            if ($usedThisMonth >= $coupon->max_orders_per_customer_per_month) {
                return __('common.exceptions.checkout.coupon.monthly_limit_reached');
            }
        }

        if ($coupon->shipping_type_restriction !== null
            && $coupon->shipping_type_restriction !== CouponShippingTypeRestriction::All) {
            $lines = $this->normalizeAll($items);
            $mismatched = collect($lines)->contains(fn (array $l) => $l['shipping_type'] !== $coupon->shipping_type_restriction->value);

            if ($mismatched) {
                return __('common.exceptions.checkout.coupon.shipping_type_restricted', [
                    'type' => strtoupper($coupon->shipping_type_restriction->value),
                ]);
            }
        }

        return null;
    }

    private function lineMatchesScope(array $line, Coupon $coupon): bool
    {
        if (! $this->lineMatchesMultiTargeting($line, $coupon)) {
            return false;
        }

        $scope = $coupon->scope instanceof CouponScope ? $coupon->scope->value : $coupon->scope;

        return match ($scope) {
            'vendor' => $line['vendor_id'] === $coupon->vendor_id,
            'category' => $line['category_id'] !== null && $this->categoryMatches($line['category_id'], $coupon->category_id),
            'product' => $line['product_id'] !== null
                && $line['vendor_id'] === $coupon->vendor_id
                && $coupon->products()->where('products.id', $line['product_id'])->exists(),
            default => true,
        };
    }

    /**
     * Client feature request #3.1: multi-vendor/marketer targeting via the
     * `coupon_vendors`/`coupon_marketers` pivot tables, layered on top of
     * (and independent from) the existing single vendor_id/scope system.
     * If a coupon has rows in either pivot, it is restricted to those
     * vendors/marketers; if both are empty, legacy/default behavior
     * (applies to everyone) is preserved.
     */
    private function lineMatchesMultiTargeting(array $line, Coupon $coupon): bool
    {
        $allowedVendorIds = $coupon->relationLoaded('vendors')
            ? $coupon->vendors->pluck('id')
            : $coupon->vendors()->pluck('vendors.id');

        if ($allowedVendorIds->isNotEmpty() && ! in_array($line['vendor_id'], $allowedVendorIds->all(), true)) {
            return false;
        }

        $allowedMarketerIds = $coupon->relationLoaded('marketers')
            ? $coupon->marketers->pluck('id')
            : $coupon->marketers()->pluck('marketers.id');

        if ($allowedMarketerIds->isNotEmpty()) {
            $marketerId = $line['marketer_id'] ?? null;

            if ($marketerId === null || ! in_array($marketerId, $allowedMarketerIds->all(), true)) {
                return false;
            }
        }

        // Admin-managed coupons (platform/category scope) can carry a product
        // pivot from the form; it was previously never enforced because only
        // the vendor-owned 'product' scope read it. Non-empty => only those products.
        $scope = $coupon->scope instanceof CouponScope ? $coupon->scope->value : $coupon->scope;
        if ($scope !== 'product') {
            $allowedProductIds = $coupon->relationLoaded('products')
                ? $coupon->products->pluck('id')
                : $coupon->products()->pluck('products.id');

            if ($allowedProductIds->isNotEmpty()
                && ($line['product_id'] === null || ! in_array($line['product_id'], $allowedProductIds->all(), true))) {
                return false;
            }
        }

        return true;
    }

    private function categoryMatches(string $itemCategoryId, ?string $couponCategoryId): bool
    {
        if ($couponCategoryId === null) {
            return false;
        }

        if ($itemCategoryId === $couponCategoryId) {
            return true;
        }

        $category = Category::find($itemCategoryId);

        return $category !== null && $category->ancestors()->where('id', $couponCategoryId)->exists();
    }

    // ── Line normalization: accepts App\Models\CartItem or the plain-array
    //    shape used by App\Services\CheckoutCalculationService ──────────

    /**
     * @return array<int, array{key: string, vendor_id: ?string, category_id: ?string, product_id: ?string, unit_price: int|float, quantity: int, line_subtotal: int|float, shipping_type: string, product: mixed}>
     */
    private function normalizeAll(array $items): array
    {
        $lines = [];
        foreach ($items as $index => $item) {
            $lines[] = $this->normalize($item, $index);
        }

        return $lines;
    }

    private function normalize(mixed $item, int|string $index): array
    {
        if (is_array($item)) {
            $listing = $item['listing'] ?? null;
            $variant = $listing?->productVariant;
            $product = $variant?->product;

            return [
                'key' => (string) $index,
                'vendor_id' => $item['is_admin'] ?? false ? null : ($item['vendor_id'] ?? null),
                'category_id' => $product?->category_id,
                'product_id' => $variant?->product_id,
                'unit_price' => $this->wholeIfPossible((float) $item['unit_price']),
                'quantity' => (int) $item['quantity'],
                'line_subtotal' => $this->wholeIfPossible(round((float) $item['unit_price'] * (int) $item['quantity'], 2)),
                'shipping_type' => ($item['is_admin'] ?? false) ? 'fbn' : match ($listing?->fulfillment_model?->value ?? $listing?->fulfillment_model ?? null) {
                    'fbn' => 'fbn',
                    'cross_dock' => 'fbp',
                    default => 'fbm',
                },
                'product' => $product,
                'listing_id' => $listing?->id,
                'fulfillment_model' => ($item['is_admin'] ?? false) ? 'fbn' : (string) ($listing?->fulfillment_model?->value ?? $listing?->fulfillment_model ?? 'fbm'),
                'commission_base_unit_price' => $this->wholeIfPossible((float) $item['unit_price']),
                'is_marketer' => false,
                'marketer_id' => null,
                'marketer_owner' => null,
                'marketer_commission_type' => null,
                'marketer_commission_raw' => 0,
            ];
        }

        // App\Models\CartItem (or any object exposing the same shape).
        //
        // Resolved through CartLineSource rather than `$item->vendorListing`
        // directly, so vendor/admin/campaign-marketer/independent-marketer
        // lines are all normalized correctly (enhancement.md P-02 — P-01
        // left this engine assuming vendor-listing-only cart items).
        $source = $item instanceof CartItem ? CartLineSource::resolve($item) : null;
        $listing = $source?->fulfilmentListing;
        $variant = $listing?->productVariant;
        $product = $variant?->product;

        // Marketer-commission owner (D5) and campaign fields, resolved once
        // here so computeMoneySplit() never has to re-touch CartLineSource.
        $isMarketer = $source?->marketerListingIdForOrderItem !== null;
        $marketerOwner = null;
        $marketerCommissionType = null;
        $marketerCommissionRaw = 0;
        if ($isMarketer && $item instanceof CartItem) {
            $campaign = $item->marketerListing?->invitation?->campaign;
            if ($campaign) {
                // D5: the owner pays. P13 peer promotion: the owner influencer (the seller) pays the promoter.
                $marketerOwner = $campaign->vendor_listing_id ? 'vendor' : ($campaign->marketer_listing_id ? 'marketer' : 'platform');
                $marketerCommissionType = (string) $campaign->commission_type;
                $marketerCommissionRaw = $this->wholeIfPossible((float) ($campaign->marketer_commission_amount ?? 0));
            }
        }

        return [
            'key' => (string) ($item->id ?? $index),
            'vendor_id' => ($source && ! $source->isAdminSeller()) ? $source->sellerParty : null,
            'category_id' => $product?->category_id,
            'product_id' => $variant?->product_id,
            'unit_price' => $this->wholeIfPossible((float) $item->unit_price),
            'quantity' => (int) $item->quantity,
            'line_subtotal' => $this->wholeIfPossible(round((float) $item->unit_price * (int) $item->quantity, 2)),
            'shipping_type' => ($source === null || $source->isAdminSeller()) ? 'fbn' : match ($source->fulfillmentModel) {
                'fbn' => 'fbn',
                'cross_dock' => 'fbp',
                default => 'fbm',
            },
            'product' => $product,
            'listing_id' => $source?->sellable->id ?? $listing?->id,
            // D1/bug-fix: commission for marketer-sold lines is taken on the
            // vendor's own listing price (fulfilment listing), never the
            // marketer's resale price.
            'fulfillment_model' => $source?->isAdminSeller() ? 'fbn' : (string) ($source?->fulfillmentModel ?? 'fbm'),
            // M2-16: a line charged at a live flash-sale price pays commission on that
            // discounted price, not on the listing's regular price.
            // M2-03: the same holds for a line priced down by a quantity offer (P-3: commission on the price
            // actually charged after the campaign layer, before coupons).
            'commission_base_unit_price' => $this->wholeIfPossible((float) (
                (! $isMarketer && (($item->flash_sale_submission_id ?? null) !== null || ($item->quantity_offer_id ?? null) !== null))
                    ? $item->unit_price
                    : ($listing?->price ?? $item->unit_price)
            )),
            'campaign_flash_sale_id' => $item->campaign_flash_sale_id ?? null,
            'quantity_offer_id' => $item->quantity_offer_id ?? null,
            'flash_commission_override_pct' => $isMarketer ? null : $this->flashCommissionOverridePct($item->flash_sale_submission_id ?? null),
            'is_marketer' => $isMarketer,
            'marketer_id' => ($isMarketer && $item instanceof CartItem) ? $item->marketerListing?->marketer_id : null,
            'marketer_owner' => $marketerOwner,
            'marketer_commission_type' => $marketerCommissionType,
            'marketer_commission_raw' => $marketerCommissionRaw,
        ];
    }

    /**
     * The commission_override_pct of the flash sale pricing a cart line, or null (none set / not a flash line).
     */
    private function flashCommissionOverridePct(?string $flashSaleSubmissionId): ?float
    {
        if ($flashSaleSubmissionId === null) {
            return null;
        }

        $override = FlashSaleSubmission::query()
            ->join('flash_sales', 'flash_sales.id', '=', 'flash_sale_submissions.flash_sale_id')
            ->where('flash_sale_submissions.id', $flashSaleSubmissionId)
            ->value('flash_sales.commission_override_pct');

        return $override !== null ? (float) $override : null;
    }

    /**
     * Whether the line's live campaign (if any) lets $coupon discount it.
     *
     * @param  array<string, mixed>  $line
     */
    private function campaignAllowsCoupon(array $line, Coupon $coupon): bool
    {
        $type = $coupon->type instanceof CouponType ? $coupon->type->value : (string) $coupon->type;

        if ($type === 'bogo' && ($line['quantity_offer_id'] ?? null) !== null
            && ListingQuantityOffer::whereKey($line['quantity_offer_id'])->value('offer_type') === ListingQuantityOffer::TYPE_FREE_UNITS) {
            return false;
        }

        $campaignId = $line['campaign_flash_sale_id'] ?? null;
        if ($campaignId === null) {
            return true;
        }

        $this->campaignCouponRules[$campaignId] ??= FlashSale::whereKey($campaignId)->first(['id', 'allow_platform_coupons', 'allow_vendor_coupons']);
        $campaign = $this->campaignCouponRules[$campaignId];
        if ($campaign === null) {
            return true;
        }

        return (string) ($coupon->funded_by ?? 'platform') === 'platform'
            ? (bool) $campaign->allow_platform_coupons
            : (bool) $campaign->allow_vendor_coupons;
    }

    private function keyForListingId(array $lines, string $listingId): ?string
    {
        foreach ($lines as $l) {
            if (($l['listing_id'] ?? null) === $listingId) {
                return $l['key'];
            }
        }

        return null;
    }
}
