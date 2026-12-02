<?php

namespace App\Models\Concerns;

use App\Services\Promotions\CampaignLockService;
use Illuminate\Validation\ValidationException;

/**
 * Model-level guard for the campaign lock (client note M2-15): a seller request that changes a listing inside a
 * live, locking campaign is refused with a 422 naming the campaign; system columns (sales counters, scores, buy
 * box, stock-driven status) still update. Admin edits go through and are written to the activity log.
 */
trait GuardsCampaignLock
{
    /** Columns the platform keeps updating while a listing is locked. */
    private static array $campaignLockSystemColumns = [
        'updated_at', 'total_sold', 'rating_avg', 'rating_count', 'score', 'price_score', 'fulfillment_score',
        'rating_score', 'availability_score', 'calculated_at', 'next_recalculate_at', 'buy_box_eligible',
        'buy_box_won_at', 'is_ad_boosted', 'ad_boost_expires_at', 'score_calculated_at', 'first_price',
        'first_price_locked_at', 'referral_code', 'referral_link',
    ];

    public static function bootGuardsCampaignLock(): void
    {
        static::updating(function (self $listing) {
            $dirty = array_diff(array_keys($listing->getDirty()), self::$campaignLockSystemColumns);

            // Stock-driven status flips (out of stock ↔ active) are made by the platform.
            if (in_array('status', $dirty, true)) {
                $new = $listing->status?->value ?? $listing->status;
                $old = $listing->getOriginal('status');
                $old = is_object($old) ? $old->value : $old;
                if (in_array($new, ['active', 'out_of_stock'], true) && in_array($old, ['active', 'out_of_stock'], true)) {
                    $dirty = array_values(array_diff($dirty, ['status']));
                }
            }

            if ($dirty === []) {
                return;
            }

            $locks = app(CampaignLockService::class);

            if ($locks->adminActorPresent()) {
                $locks->logAdminOverride($listing, array_intersect_key($listing->getDirty(), array_flip($dirty)));

                return;
            }

            $locks->assertSellerMayEdit($listing);
        });

        static::deleting(function (self $listing) {
            $locks = app(CampaignLockService::class);
            if ($locks->sellerActorPresent() && ($campaign = $locks->lockingCampaign($listing)) !== null) {
                throw ValidationException::withMessages(['campaign_lock' => $locks->message($campaign)]);
            }
        });
    }
}
