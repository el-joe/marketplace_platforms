<?php

namespace App\Observers;

use App\Models\MarketerListing;
use App\Models\OrderItem;
use App\Models\SubOrder;
use App\Models\VendorListing;
use Illuminate\Support\Facades\Log;

/**
 * M2-07: when an order line comes from a listing priced below the FBN minimum (the owner accepted to pay delivery):
 *  - label its sub-order's vendor contribution with the reason `fbn_below_min`, so statements show the line
 *    "Delivery fees borne (below FBN minimum)" (the amount is sub_orders.vendor_contribution_amount, set by the FBN
 *    branch of CheckoutController::resolveVendorShipping via FbnMinimumPriceService::deliveryChargeForBelowMinimum);
 *  - cap it: the seller's payout for the sub-order never goes negative because of this charge. Any excess is moved
 *    to admin_subsidy_amount (the platform absorbs it) and logged.
 */
class FbnMinimumPriceOrderItemObserver
{
    public function created(OrderItem $item): void
    {
        if (! $item->sub_order_id) {
            return;
        }

        $flagged = ($item->vendor_listing_id && VendorListing::whereKey($item->vendor_listing_id)->where('fbn_below_min', true)->exists())
            || ($item->marketer_listing_id && MarketerListing::whereKey($item->marketer_listing_id)->where('fbn_below_min', true)->exists());
        if (! $flagged) {
            return;
        }

        $subOrder = SubOrder::whereKey($item->sub_order_id)->first();
        if (! $subOrder) {
            return;
        }

        $updates = [];
        if ($subOrder->vendor_delivery_charge_reason === null) {
            $updates['vendor_delivery_charge_reason'] = 'fbn_below_min';
        }

        $payout = (float) $subOrder->getRawOriginal('vendor_payout');
        $contribution = (float) $subOrder->getRawOriginal('vendor_contribution_amount');
        if ($payout < 0 && $contribution > 0) {
            $excess = round(min(-$payout, $contribution), 2);
            $updates['vendor_contribution_amount'] = round($contribution - $excess, 2);
            $updates['vendor_payout'] = round($payout + $excess, 2);
            $updates['admin_subsidy_amount'] = round((float) $subOrder->getRawOriginal('admin_subsidy_amount') + $excess, 2);

            Log::warning('FBN minimum: delivery charge capped so the seller payout does not go negative', [
                'sub_order_id' => $subOrder->id,
                'charge' => $contribution,
                'capped_to' => $updates['vendor_contribution_amount'],
                'absorbed_by_platform' => $excess,
            ]);
        }

        if ($updates !== []) {
            SubOrder::whereKey($subOrder->id)->update($updates);
        }
    }
}
