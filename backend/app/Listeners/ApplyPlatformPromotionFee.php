<?php

namespace App\Listeners;

use App\Events\SubOrderPlaced;
use App\Services\ProductLink\PlatformPromotionFeeService;

/**
 * M2-20: charge the Nawy promotion fee on the lines of a just-placed sub-order that Nawy's promotion link brought.
 * Runs inside the checkout request (the visitor's session id is the one checkout attributes with). Never breaks
 * the order: failures are reported and the sub-order keeps its payout.
 */
class ApplyPlatformPromotionFee
{
    public function __construct(private readonly PlatformPromotionFeeService $fees) {}

    public function handle(SubOrderPlaced $event): void
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return;
        }

        $request = request();
        $sessionId = $request->header('X-Session-Id') ?? $request->cookie('session_id');
        if (! $sessionId && $request->hasSession()) {
            $sessionId = $request->session()->getId();
        }

        try {
            $this->fees->applyToSubOrder($event->subOrder, is_string($sessionId) ? $sessionId : null);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
