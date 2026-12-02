<?php

namespace App\Observers;

use App\Models\Refund;
use App\Services\Customer\LoyaltyService;

/**
 * M1-02: when an online refund/return completes, take back the loyalty points earned on the refunded share.
 * Runs for every refund path (return inspection, cancellation, admin manual refund, wallet tender) because they all
 * create a `refunds` row. Idempotent per refund; a failure never blocks the refund itself.
 */
class RefundLoyaltyObserver
{
    public function saved(Refund $refund): void
    {
        $status = $refund->status instanceof \BackedEnum ? $refund->status->value : $refund->status;
        if ($status !== 'completed' || ! ($refund->wasRecentlyCreated || $refund->wasChanged('status'))) {
            return;
        }

        try {
            app(LoyaltyService::class)->reverseForRefund($refund);
        } catch (\Throwable $e) {
            LoyaltyService::logFailure('reverseForRefund', $e, ['refund_id' => $refund->id]);
        }
    }
}
