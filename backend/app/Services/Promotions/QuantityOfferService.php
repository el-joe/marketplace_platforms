<?php

namespace App\Services\Promotions;

use App\Models\ListingQuantityOffer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Quantity offers on a listing (client note M2-03, PROMO-ENGINE P-6): "buy 2 get 15% off", "buy 3 get the 4th
 * free". Same-product tiers only (client default: multi-product bundles later). The best tier the cart quantity
 * reaches wins; `campaigns_only` tiers apply only while a live quantity campaign includes the listing.
 */
class QuantityOfferService
{
    /** @var array<string, Collection<int, ListingQuantityOffer>> */
    private array $cache = [];

    /** @return Collection<int, ListingQuantityOffer> */
    public function offersFor(string $listingType, string $listingId, bool $activeOnly = true): Collection
    {
        $key = $listingType.':'.$listingId.':'.($activeOnly ? 1 : 0);

        return $this->cache[$key] ??= ListingQuantityOffer::where('listing_type', $listingType)
            ->where('listing_id', $listingId)
            ->when($activeOnly, fn ($q) => $q->where('is_active', true)
                ->where(fn ($w) => $w->whereNull('valid_from')->orWhere('valid_from', '<=', now()))
                ->where(fn ($w) => $w->whereNull('valid_until')->orWhere('valid_until', '>', now())))
            ->orderBy('min_qty')
            ->get();
    }

    /** @return Collection<int, ListingQuantityOffer> */
    public function offersForListing(Model $listing, bool $activeOnly = true): Collection
    {
        return $this->offersFor(ListingRef::typeOf($listing), (string) $listing->getKey(), $activeOnly);
    }

    /**
     * Best tier for $quantity units at $unitPrice. $campaignActive unlocks campaigns_only tiers.
     *
     * @return array{offer: ListingQuantityOffer, discount: float}|null line discount (total, not per unit)
     */
    public function bestOffer(Model $listing, int $quantity, float $unitPrice, bool $campaignActive): ?array
    {
        $best = null;
        foreach ($this->offersForListing($listing) as $offer) {
            if ($offer->availability === 'campaigns_only' && ! $campaignActive) {
                continue;
            }
            $discount = $this->lineDiscount($offer, $quantity, $unitPrice);
            if ($discount > 0 && ($best === null || $discount > $best['discount'])) {
                $best = ['offer' => $offer, 'discount' => $discount];
            }
        }

        return $best;
    }

    /** Total discount the tier gives on a line of $quantity units at $unitPrice (0 when not reached). */
    public function lineDiscount(ListingQuantityOffer $offer, int $quantity, float $unitPrice): float
    {
        if ($quantity < $offer->qualifyingQuantity() || $unitPrice <= 0) {
            return 0.0;
        }

        $discount = match ($offer->offer_type) {
            ListingQuantityOffer::TYPE_PERCENT_OFF => $unitPrice * $quantity * min(100, (float) $offer->value) / 100,
            ListingQuantityOffer::TYPE_AMOUNT_OFF => min($unitPrice, (float) $offer->value) * $quantity,
            ListingQuantityOffer::TYPE_FREE_UNITS => intdiv($quantity, $offer->qualifyingQuantity()) * max(1, (int) $offer->free_units) * $unitPrice,
            default => 0,
        };

        return round(min($discount, $unitPrice * $quantity), 2);
    }

    /**
     * Replace the listing's tiers.
     *
     * @param  array<int, array{min_qty: mixed, offer_type: string, value?: mixed, free_units?: mixed, availability?: string, is_active?: mixed}>  $tiers
     * @return Collection<int, ListingQuantityOffer>
     */
    public function sync(Model $listing, array $tiers): Collection
    {
        app(CampaignLockService::class)->assertSellerMayEdit($listing);

        $max = (int) setting('quantity_offer_max_tiers', 5);
        $tiers = array_values(array_filter($tiers, fn ($t) => isset($t['min_qty']) && $t['min_qty'] !== ''));
        if (count($tiers) > $max) {
            throw ValidationException::withMessages(['tiers' => __('promotions.quantity_offer.too_many', ['max' => $max])]);
        }

        $seen = [];
        foreach ($tiers as $i => $tier) {
            $minQty = (int) $tier['min_qty'];
            $type = (string) ($tier['offer_type'] ?? '');
            if ($minQty < 1 || ($type !== ListingQuantityOffer::TYPE_FREE_UNITS && $minQty < 2)) {
                throw ValidationException::withMessages(["tiers.$i.min_qty" => __('promotions.quantity_offer.min_qty_invalid')]);
            }
            if (! in_array($type, ListingQuantityOffer::TYPES, true)) {
                throw ValidationException::withMessages(["tiers.$i.offer_type" => __('promotions.quantity_offer.type_invalid')]);
            }
            $value = (float) ($tier['value'] ?? 0);
            if ($type === ListingQuantityOffer::TYPE_PERCENT_OFF && ($value <= 0 || $value >= 100)) {
                throw ValidationException::withMessages(["tiers.$i.value" => __('promotions.quantity_offer.percent_invalid')]);
            }
            if ($type === ListingQuantityOffer::TYPE_AMOUNT_OFF && ($value <= 0 || $value >= ListingRef::regularPrice($listing))) {
                throw ValidationException::withMessages(["tiers.$i.value" => __('promotions.quantity_offer.amount_invalid')]);
            }
            if ($type === ListingQuantityOffer::TYPE_FREE_UNITS && (int) ($tier['free_units'] ?? 0) < 1) {
                throw ValidationException::withMessages(["tiers.$i.free_units" => __('promotions.quantity_offer.free_units_invalid')]);
            }
            $signature = $type.'|'.$minQty;
            if (isset($seen[$signature])) {
                throw ValidationException::withMessages(["tiers.$i.min_qty" => __('promotions.quantity_offer.duplicate_tier')]);
            }
            $seen[$signature] = true;
        }

        $type = ListingRef::typeOf($listing);
        ListingQuantityOffer::where('listing_type', $type)->where('listing_id', $listing->getKey())->delete();

        foreach ($tiers as $tier) {
            $offerType = (string) $tier['offer_type'];
            ListingQuantityOffer::create([
                'listing_type' => $type,
                'listing_id' => $listing->getKey(),
                'min_qty' => (int) $tier['min_qty'],
                'offer_type' => $offerType,
                'value' => $offerType === ListingQuantityOffer::TYPE_FREE_UNITS ? null : (float) $tier['value'],
                'free_units' => $offerType === ListingQuantityOffer::TYPE_FREE_UNITS ? (int) $tier['free_units'] : null,
                'availability' => ($tier['availability'] ?? 'always') === 'campaigns_only' ? 'campaigns_only' : 'always',
                'is_active' => filter_var($tier['is_active'] ?? true, FILTER_VALIDATE_BOOL),
                'currency' => $listing->currency,
            ]);
        }

        $this->cache = [];

        return $this->offersForListing($listing, false);
    }

    /**
     * Customer-facing chips for a listing (PDP, cards): one per active tier.
     *
     * @return list<array{id: string, min_qty: int, qualifying_qty: int, offer_type: string, value: float|null, free_units: int|null, availability: string, label: string}>
     */
    public function present(Model $listing, bool $campaignActive = false): array
    {
        return $this->offersForListing($listing)
            ->filter(fn (ListingQuantityOffer $o) => $o->availability === 'always' || $campaignActive)
            ->map(fn (ListingQuantityOffer $o) => [
                'id' => $o->id,
                'min_qty' => (int) $o->min_qty,
                'qualifying_qty' => $o->qualifyingQuantity(),
                'offer_type' => $o->offer_type,
                'value' => $o->value !== null ? (float) $o->value : null,
                'free_units' => $o->free_units,
                'availability' => $o->availability,
                'label' => $o->label(null, $listing->currency),
            ])
            ->values()
            ->all();
    }

    public function flush(): void
    {
        $this->cache = [];
    }
}
