<?php

namespace App\Services\Fbn;

use App\Enums\FulfillmentModel;
use App\Enums\VendorListingStatus;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\FbnMinimumPriceRule;
use App\Models\MarketerListing;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\VendorListing;
use App\Services\Checkout\CartLineSource;
use App\Services\ShippingCalculationService;
use App\Services\ShippingFeeCalculator;
use App\Services\ShippingWeightService;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * M2-07: FBN minimum mandatory price.
 *
 * The admin sets a minimum selling price per country, optionally per category (a sub-category inherits the nearest
 * ancestor's rule, then the country default). Only FBN listings (fulfillment_model = fbn) are checked; FBP/FBM never.
 *
 * Policy per rule:
 *  - reject (default): saving or activating a listing below the minimum fails with a clear AR/EN message.
 *  - vendor_pays_delivery: the listing is accepted once the vendor acknowledges; the system then switches on
 *    vendor_covers_delivery, so the existing ShippingFeeCalculator flow charges the vendor the delivery fee of each order
 *    for the customer's delivery zone (customer sees free delivery). Raising the price back above the minimum clears it.
 *
 * Listings already live when a rule is added or raised are never delisted automatically: they appear in the admin
 * "below minimum" report (belowMinimumReport()).
 */
class FbnMinimumPriceService
{
    public const ACCEPT_FIELD = 'fbn_below_min_accepted';

    public function isFbn(FulfillmentModel|string|null $fulfillmentModel): bool
    {
        $value = $fulfillmentModel instanceof FulfillmentModel ? $fulfillmentModel->value : $fulfillmentModel;

        return $value === FulfillmentModel::Fbn->value;
    }

    /** The active rule for a country + category: the nearest category up the tree, then the country default. */
    public function ruleFor(string $countryId, ?string $categoryId): ?FbnMinimumPriceRule
    {
        $chain = [];
        if ($categoryId) {
            $chain = Category::withTrashed()->whereKey($categoryId)->exists()
                ? Category::ancestorsAndSelf($categoryId)->sortByDesc('_lft')->pluck('id')->all()
                : [$categoryId];
        }

        $rules = FbnMinimumPriceRule::query()
            ->where('country_id', $countryId)
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('category_id')->when($chain !== [], fn ($q2) => $q2->orWhereIn('category_id', $chain)))
            ->get();

        foreach ($chain as $id) {
            $rule = $rules->firstWhere('category_id', $id);
            if ($rule) {
                return $rule;
            }
        }

        return $rules->firstWhere('category_id', null);
    }

    public function categoryIdForVariant(?string $variantId): ?string
    {
        return $variantId ? ProductVariant::whereKey($variantId)->with('product:id,category_id')->first()?->product?->category_id : null;
    }

    /**
     * @return array{applies: bool, below: bool, rule: ?FbnMinimumPriceRule, min_price: ?float, currency: ?string, policy: ?string}
     */
    public function evaluate(string $countryId, ?string $categoryId, FulfillmentModel|string|null $fulfillmentModel, float $price): array
    {
        $rule = $this->isFbn($fulfillmentModel) ? $this->ruleFor($countryId, $categoryId) : null;

        return [
            'applies' => $rule !== null,
            'below' => $rule !== null && round($price, 2) < round((float) $rule->min_price, 2),
            'rule' => $rule,
            'min_price' => $rule ? (float) $rule->min_price : null,
            'currency' => $rule?->currency,
            'policy' => $rule?->policy,
        ];
    }

    /**
     * Enforce the rule for a listing being created / edited / re-priced by the vendor and return the listing
     * attributes to save with it. Throws a ValidationException (key `price`) when the policy rejects the price, or
     * (key `fbn_below_min_accepted`) when the vendor has not yet accepted to pay delivery.
     *
     * @return array<string, mixed>
     */
    public function enforce(string $countryId, ?string $categoryId, FulfillmentModel|string|null $fulfillmentModel, float $price, bool $accepted, ?Model $current = null): array
    {
        $result = $this->evaluate($countryId, $categoryId, $fulfillmentModel, $price);

        if (! $result['below']) {
            return $current?->fbn_below_min ? $this->clearedAttributes() : [];
        }

        $rule = $result['rule'];
        $params = ['min' => Money::format($rule->min_price), 'currency' => $rule->currency];

        if ($rule->policy === FbnMinimumPriceRule::POLICY_REJECT) {
            throw ValidationException::withMessages(['price' => __('partner.fbn_min_price.rejected', $params)]);
        }

        $alreadyAccepted = $current?->fbn_below_min && $current->fbn_below_min_accepted_at !== null;
        if (! $accepted && ! $alreadyAccepted) {
            throw ValidationException::withMessages([self::ACCEPT_FIELD => __('partner.fbn_min_price.confirm_required', $params)]);
        }

        return [
            'fbn_below_min' => true,
            'fbn_min_price_snapshot' => (float) $rule->min_price,
            'fbn_min_rule_id' => $rule->id,
            'fbn_below_min_accepted_at' => $alreadyAccepted ? $current->fbn_below_min_accepted_at : now(),
            'vendor_covers_delivery' => true,
        ];
    }

    /**
     * Owner-side enforcement for an existing vendor or marketer listing at a new price (update / update-price /
     * resubmit). For a marketer listing "vendor pays delivery" means the listing owner (the marketer) pays.
     */
    public function enforceForListing(VendorListing|MarketerListing $listing, float $price, bool $accepted, FulfillmentModel|string|null $fulfillmentModel = null): array
    {
        $categoryId = $listing->productVariant?->product?->category_id ?? $this->categoryIdForVariant($listing->product_variant_id);

        if ($listing instanceof MarketerListing && ($listing->listing_category ?? 'product') !== 'product') {
            return [];
        }

        return $this->enforce($listing->country_id, $categoryId, $fulfillmentModel ?? $listing->fulfillment_model ?? FulfillmentModel::Fbn->value, $price, $accepted, $listing);
    }

    /**
     * Admin approval / activation: the rule may have changed since the vendor submitted, so check again.
     *
     * @throws ValidationException
     */
    public function assertCanGoLive(VendorListing|MarketerListing $listing): void
    {
        if ($listing instanceof MarketerListing && ($listing->listing_category ?? 'product') !== 'product') {
            return;
        }

        $categoryId = $listing->productVariant?->product?->category_id ?? $this->categoryIdForVariant($listing->product_variant_id);
        $result = $this->evaluate($listing->country_id, $categoryId, $listing->fulfillment_model ?? FulfillmentModel::Fbn->value, (float) $listing->price);
        if (! $result['below']) {
            return;
        }

        $params = ['min' => Money::format($result['min_price']), 'currency' => $result['currency'], 'price' => Money::format($listing->price)];

        if ($result['policy'] === FbnMinimumPriceRule::POLICY_REJECT) {
            throw ValidationException::withMessages(['status' => __('admin.fbn_min_price.cannot_activate_reject', $params)]);
        }
        if (! $listing->fbn_below_min || $listing->fbn_below_min_accepted_at === null) {
            throw ValidationException::withMessages(['status' => __('admin.fbn_min_price.cannot_activate_not_accepted', $params)]);
        }
    }

    /**
     * Live (active) FBN listings priced below their current rule — the admin report. Never delisted automatically.
     *
     * @return Collection<int, array{listing: VendorListing, rule: FbnMinimumPriceRule, accepted: bool}>
     */
    public function belowMinimumReport(?string $countryId = null): Collection
    {
        $countryIds = FbnMinimumPriceRule::where('is_active', true)
            ->when($countryId, fn ($q) => $q->where('country_id', $countryId))
            ->distinct()
            ->pluck('country_id');

        if ($countryIds->isEmpty()) {
            return collect();
        }

        $rows = collect();
        VendorListing::query()
            ->whereIn('country_id', $countryIds)
            ->where('fulfillment_model', FulfillmentModel::Fbn->value)
            ->where('status', VendorListingStatus::Active->value)
            ->with(['vendor:id,store_name', 'productVariant.product:id,name_en,name_ar,category_id', 'country:id,name_en,name_ar'])
            ->chunkById(500, function ($listings) use ($rows) {
                foreach ($listings as $listing) {
                    $result = $this->evaluate($listing->country_id, $listing->productVariant?->product?->category_id, $listing->fulfillment_model, (float) $listing->price);
                    if ($result['below']) {
                        $rows->push([
                            'listing' => $listing,
                            'rule' => $result['rule'],
                            'accepted' => $listing->fbn_below_min && $listing->fbn_below_min_accepted_at !== null,
                        ]);
                    }
                }
            });

        // Marketer-owned FBN product listings (client: «من البائع او المسوق»).
        MarketerListing::query()
            ->whereIn('country_id', $countryIds)
            ->where('listing_category', 'product')
            ->where('status', 'active')
            ->with(['marketer:id,name', 'productVariant.product:id,name_en,name_ar,category_id', 'country:id,name_en,name_ar'])
            ->chunkById(500, function ($listings) use ($rows) {
                foreach ($listings as $listing) {
                    $result = $this->evaluate($listing->country_id, $listing->productVariant?->product?->category_id, FulfillmentModel::Fbn->value, (float) $listing->price);
                    if ($result['below']) {
                        $rows->push([
                            'listing' => $listing,
                            'rule' => $result['rule'],
                            'accepted' => $listing->fbn_below_min && $listing->fbn_below_min_accepted_at !== null,
                        ]);
                    }
                }
            });

        return $rows;
    }

    /**
     * Pricing hook for checkout (FBN branch of CheckoutController::resolveVendorShipping).
     *
     * Returns the delivery fee the customer would normally have paid for the seller group's lines whose listing is
     * priced below the FBN minimum with the owner paying delivery: ONE group fee for the zone × method rate (base fee
     * + rate_per_kg over min weight on the summed billable weight + weight slab), 0 when the group reaches the rate's
     * free-shipping threshold — the same formula as ShippingCalculationService::calculate(). Amounts are in the
     * country/order currency major units, exactly as stored on shipping_rates (DECIMAL). The customer is charged 0
     * for these lines; the amount goes to the seller's vendor_contribution (capped at payout time, see
     * FbnMinimumPriceOrderItemObserver).
     *
     * @param  Collection<int, CartItem>  $cartItems  one seller group
     */
    public function deliveryChargeForBelowMinimum(Collection $cartItems, ?ShippingZone $zone, ?ShippingMethod $method): float
    {
        if (! $zone || ! $method || $cartItems->isEmpty()) {
            return 0.0;
        }

        $weights = app(ShippingWeightService::class);
        $billableGrams = 0;
        $flagged = false;
        foreach ($cartItems as $item) {
            $source = CartLineSource::resolve($item);
            $owner = $source?->sellable;
            if (! $owner || ! ($owner->fbn_below_min ?? false)) {
                continue;
            }
            $flagged = true;
            $listing = $source->fulfilmentListing ?? $owner;
            $declared = (int) ($listing->declared_weight_grams ?? 0) ?: (int) ($listing->productVariant?->weight_grams ?? 0);
            $billableGrams += $weights->billableWeightGrams(
                $declared,
                $listing->declared_length_cm !== null ? (float) $listing->declared_length_cm : null,
                $listing->declared_width_cm !== null ? (float) $listing->declared_width_cm : null,
                $listing->declared_height_cm !== null ? (float) $listing->declared_height_cm : null,
            ) * max(1, (int) $item->quantity);
        }
        if (! $flagged) {
            return 0.0;
        }

        $rate = ShippingRate::where('destination_zone_id', $zone->id)
            ->where('shipping_method_id', $method->id)
            ->where('is_active', true)
            ->orderByRaw('CASE WHEN origin_zone_id IS NULL THEN 0 ELSE 1 END')
            ->first();
        if (! $rate) {
            return 0.0;
        }

        $groupSubtotal = round((float) $cartItems->sum(fn ($i) => $i->unit_price * $i->quantity), 2);
        if ($rate->free_shipping_threshold !== null && (float) $rate->free_shipping_threshold > 0 && $groupSubtotal >= (float) $rate->free_shipping_threshold) {
            return 0.0;
        }

        $fee = (float) $rate->base_fee;
        if ($billableGrams > (int) $rate->min_weight_grams) {
            $fee += round(($billableGrams - (int) $rate->min_weight_grams) / 1000 * (float) $rate->rate_per_kg, 2);
        }
        $fee += (float) app(ShippingCalculationService::class)->getWeightSlabFee($method->id, $zone->country_id, $billableGrams);

        return Money::round($fee);
    }

    /** @return array<string, mixed> */
    private function clearedAttributes(): array
    {
        return [
            'fbn_below_min' => false,
            'fbn_min_price_snapshot' => null,
            'fbn_min_rule_id' => null,
            'fbn_below_min_accepted_at' => null,
            'vendor_covers_delivery' => false,
        ];
    }
}
