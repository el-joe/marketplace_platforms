<?php

namespace App\Services\Promotions;

use App\Models\ListingPromoConsent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Seller opt-in to Nawy promotions per listing (client note M2-12, PROMO-ENGINE P-5): "Nawy may discount this
 * listing by up to X% / X amount during a campaign". Auto-enrolment never goes above that maximum.
 */
class ListingPromoConsentService
{
    public function for(Model $listing): ?ListingPromoConsent
    {
        return ListingPromoConsent::where('listing_type', ListingRef::typeOf($listing))->where('listing_id', $listing->getKey())->first();
    }

    /** @return array{opted_in: bool, max_discount_type: string, max_discount_value: float|int} */
    public function present(Model $listing): array
    {
        $consent = $this->for($listing);

        return [
            'opted_in' => (bool) $consent?->opted_in,
            'max_discount_type' => $consent?->max_discount_type ?? 'percent',
            'max_discount_value' => $consent ? (float) $consent->max_discount_value : 0,
        ];
    }

    /**
     * @param  array{opted_in?: mixed, max_discount_type?: ?string, max_discount_value?: mixed}  $data
     */
    public function save(Model $listing, array $data, ?Model $actor = null): ListingPromoConsent
    {
        app(CampaignLockService::class)->assertSellerMayEdit($listing);

        $optedIn = filter_var($data['opted_in'] ?? false, FILTER_VALIDATE_BOOL);
        $type = ($data['max_discount_type'] ?? 'percent') === 'amount' ? 'amount' : 'percent';
        $value = (float) ($data['max_discount_value'] ?? 0);
        $regular = ListingRef::regularPrice($listing);

        if ($optedIn) {
            $maxPercent = (float) setting('promo_consent_max_percent', 90);
            if ($value <= 0) {
                throw ValidationException::withMessages(['max_discount_value' => __('promotions.consent.value_required')]);
            }
            if ($type === 'percent' && $value > $maxPercent) {
                throw ValidationException::withMessages(['max_discount_value' => __('promotions.consent.percent_too_high', ['max' => $maxPercent])]);
            }
            if ($type === 'amount' && $value >= $regular) {
                throw ValidationException::withMessages(['max_discount_value' => __('promotions.consent.amount_too_high')]);
            }
        }

        return ListingPromoConsent::updateOrCreate(
            ['listing_type' => ListingRef::typeOf($listing), 'listing_id' => $listing->getKey()],
            [
                'opted_in' => $optedIn,
                'max_discount_type' => $type,
                'max_discount_value' => $optedIn ? $value : 0,
                'currency' => $listing->currency,
                'updated_by_type' => $actor ? class_basename($actor) : null,
                'updated_by_id' => $actor?->getKey(),
            ]
        );
    }
}
