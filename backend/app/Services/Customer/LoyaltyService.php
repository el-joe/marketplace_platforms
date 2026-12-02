<?php

namespace App\Services\Customer;

use App\Models\Country;
use App\Models\Customer;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\Refund;
use App\Models\SubOrder;
use App\Services\Loyalty\LoyaltyEarnCalculator;
use App\Services\Loyalty\LoyaltyLedgerService;
use App\Services\Loyalty\LoyaltyProgramResolver;
use App\Support\Money;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Online loyalty (earn on delivered sub-orders, redeem at checkout).
 *
 * M1-02 phase 1: every mutation now goes through App\Services\Loyalty\LoyaltyLedgerService, and every rate comes
 * from the order country's LoyaltyProgram (per currency) instead of the old global settings:
 * - earn: pending when the sub-order is delivered, available when it is completed (or after the program's
 *   pending days), reversed proportionally on refund/return (Refund observer → reverseForRefund());
 * - redeem: capped by the program's minimum and max % of the order; only the points the discount actually needs
 *   are debited; a rollback / cancellation restores the consumed lots with their original expiry.
 * Public signatures are unchanged (CheckoutController / CheckoutRollbackService / OrderCancellationService call
 * them); $country on calculateRedemptionDiscount() is optional and defaults to the customer's country.
 */
class LoyaltyService
{
    private readonly LoyaltyLedgerService $ledger;

    private readonly LoyaltyProgramResolver $programs;

    private readonly LoyaltyEarnCalculator $calculator;

    /** Optional arguments: several callers still build this service with `new LoyaltyService`. */
    public function __construct(
        ?LoyaltyLedgerService $ledger = null,
        ?LoyaltyProgramResolver $programs = null,
        ?LoyaltyEarnCalculator $calculator = null,
    ) {
        $this->ledger = $ledger ?? app(LoyaltyLedgerService::class);
        $this->programs = $programs ?? app(LoyaltyProgramResolver::class);
        $this->calculator = $calculator ?? app(LoyaltyEarnCalculator::class);
    }

    // ── Earn ──────────────────────────────────────────────────────────────────

    /** Called from SubOrderObserver when the sub-order becomes 'delivered': creates a pending earn lot. */
    public function earnForSubOrder(SubOrder $subOrder): void
    {
        $order = $subOrder->order;
        $customer = $order?->customer;
        $program = $this->programs->forCountryId($order?->country_id);
        if (! $customer || ! $program?->is_enabled) {
            return;
        }

        $key = 'earn:sub_order:'.$subOrder->id;
        if (LoyaltyTransaction::where('idempotency_key', $key)->exists()) {
            return;
        }

        $lines = $subOrder->items()->with('productVariant.product')->get()->map(fn ($item) => [
            'amount' => max(0, (float) $item->line_subtotal - (float) $item->line_discount),
            'category_id' => $item->commission_category_id ?? $item->productVariant?->product?->category_id,
            'product_id' => $item->productVariant?->product_id,
            'brand_id' => $item->productVariant?->product?->brand_id,
        ])->all();
        if ($lines === []) {
            $lines = [['amount' => (float) $subOrder->subtotal]];
        }

        $result = $this->calculator->calculate($program, $customer, LoyaltyTransaction::CHANNEL_ONLINE, $lines);
        if ($result['points'] <= 0) {
            return;
        }

        $this->ledger->credit($customer, $program->country_id, $result['points'], [
            'idempotency_key' => $key,
            'pending' => true,
            'available_at' => $program->pending_days_online > 0 ? now()->addDays($program->pending_days_online) : null,
            'source_type' => 'sub_order',
            'source_id' => $subOrder->id,
            'channel' => LoyaltyTransaction::CHANNEL_ONLINE,
            'base_amount' => array_sum(array_column($lines, 'amount')),
            'currency' => $order->currency,
            'note' => $order->order_number,
        ]);

        $order->increment('loyalty_points_earned', $result['points']);
    }

    /** The sub-order completed (return window over): its pending points become spendable. */
    public function releaseForSubOrder(SubOrder $subOrder): void
    {
        $this->ledger->releaseBySource('sub_order', $subOrder->id);
    }

    /**
     * A refund/return completed: take back the points earned on the refunded share, proportionally
     * (refund amount ÷ the sub-order's or order's total). Idempotent per refund.
     */
    public function reverseForRefund(Refund $refund): void
    {
        $order = $refund->order;
        if (! $order) {
            return;
        }

        $subOrders = $refund->sub_order_id
            ? SubOrder::whereKey($refund->sub_order_id)->get()
            : $order->subOrders()->get();
        $denominator = $refund->sub_order_id
            ? (float) $subOrders->sum(fn (SubOrder $s) => (float) $s->subtotal + (float) $s->tax + (float) $s->shipping)
            : (float) $order->total;
        if ($denominator <= 0) {
            return;
        }
        $fraction = min(1, (float) $refund->amount / $denominator);

        $lots = LoyaltyTransaction::where('source_type', 'sub_order')
            ->whereIn('source_id', $subOrders->pluck('id'))
            ->where('type', LoyaltyTransaction::TYPE_EARN)
            ->get();

        foreach ($lots as $lot) {
            $points = round((float) $lot->points * $fraction, 2);
            if ($points <= 0) {
                continue;
            }
            $this->ledger->reverseEarn($lot, $points, [
                'idempotency_key' => 'reverse_earn:refund:'.$refund->id.':'.$lot->id,
                'source_type' => 'refund',
                'source_id' => $refund->id,
                'note' => $order->order_number,
            ]);
        }
    }

    // ── Redeem ────────────────────────────────────────────────────────────────

    /**
     * Discount (in the order currency) for redeeming $pointsToUse. Does NOT mutate balances.
     *
     * @throws ValidationException
     */
    public function calculateRedemptionDiscount(Customer $customer, float $pointsToUse, int|float $orderTotal, ?Country $country = null): int|float
    {
        $program = $country ? $this->programs->forCountryId($country->id) : $this->programs->forCustomer($customer);
        if (! $program?->is_enabled) {
            throw ValidationException::withMessages(['loyalty_points_to_use' => [__('loyalty.errors.disabled')]]);
        }

        if ($pointsToUse < $program->min_redeem_points) {
            throw ValidationException::withMessages(['loyalty_points_to_use' => [__('loyalty.errors.min_redeem', ['points' => $program->min_redeem_points])]]);
        }

        if ($this->ledger->availableBalance($customer->id, $program->country_id) + 1e-6 < $pointsToUse) {
            throw ValidationException::withMessages(['loyalty_points_to_use' => [__('loyalty.errors.insufficient_balance')]]);
        }

        $cap = $this->maxDiscountFor($program, (float) $orderTotal);

        return Money::number(min($program->valueOf($pointsToUse), $cap));
    }

    /**
     * Debit the points of an order inside the checkout transaction. Only the points the (possibly capped)
     * discount needs are taken; orders.loyalty_points_used records that number.
     */
    public function debitPointsForOrder(Customer $customer, Order $order, float $pointsToUse, int|float $discountAmount): void
    {
        $program = $this->programs->forCountryId($order->country_id) ?? $this->programs->forCustomer($customer);
        if (! $program) {
            throw new \DomainException('No loyalty program for this country.');
        }

        $points = min($pointsToUse, max($program->min_redeem_points, $program->pointsFor((float) $discountAmount)));

        try {
            $this->ledger->redeem($customer, $program->country_id, $points, [
                'idempotency_key' => 'redeem:order:'.$order->id,
                'source_type' => 'order',
                'source_id' => $order->id,
                'channel' => LoyaltyTransaction::CHANNEL_ONLINE,
                'base_amount' => $discountAmount,
                'currency' => $order->currency,
                'note' => $order->order_number,
            ]);
        } catch (\DomainException) {
            throw new \DomainException('Insufficient loyalty points at time of order placement.');
        }

        $order->update([
            'loyalty_discount' => $discountAmount,
            'loyalty_points_used' => $points,
        ]);
    }

    /** Payment failed / rolled back: restore every point of the order's redemption. */
    public function creditPointsBackForOrder(Order $order): void
    {
        $this->restoreForOrder($order, null, 'rollback');
    }

    /**
     * Restore (part of) the points an order redeemed. $points null = everything not yet restored.
     * Legacy orders redeemed before the ledger existed get the points back as a new lot.
     */
    public function restoreForOrder(Order $order, ?float $points, string $reason): void
    {
        if ((float) $order->loyalty_points_used <= 0 || ! $order->customer) {
            return;
        }

        $redeem = LoyaltyTransaction::where('idempotency_key', 'redeem:order:'.$order->id)->first();
        $suffix = $reason.':'.($points === null ? 'all' : number_format($points, 2, '.', '')).':'.LoyaltyTransaction::where('source_type', 'order')->where('source_id', $order->id)->where('type', LoyaltyTransaction::TYPE_REVERSE_REDEEM)->count();

        if ($redeem) {
            $this->ledger->reverseRedeem($redeem, $points, [
                'idempotency_key' => 'reverse_redeem:order:'.$order->id.':'.$suffix,
                'note' => $order->order_number,
            ]);

            return;
        }

        $countryId = $order->country_id ?? $this->programs->countryIdForCustomer($order->customer);
        if ($countryId) {
            $this->ledger->credit($order->customer, $countryId, $points ?? (float) $order->loyalty_points_used, [
                'idempotency_key' => 'legacy_restore:order:'.$order->id.':'.$suffix,
                'type' => LoyaltyTransaction::TYPE_ADJUST,
                'source_type' => 'order',
                'source_id' => $order->id,
                'channel' => LoyaltyTransaction::CHANNEL_SYSTEM,
                'note' => $order->order_number,
            ]);
        }
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** Global kill switch (Admin → Settings) — each country program has its own toggle too. */
    public function isEnabled(): bool
    {
        return (bool) setting('loyalty_enabled', true);
    }

    /** Customer-facing loyalty info for the checkout preview (rates of the order currency's country). */
    public function previewInfo(Customer $customer, string $currency): array
    {
        $program = $this->programs->forCurrency($currency) ?? $this->programs->forCustomer($customer);
        $enabled = $this->isEnabled() && (bool) $program?->is_enabled;
        $balance = $program ? $this->ledger->availableBalance($customer->id, $program->country_id) : 0.0;

        return [
            'enabled' => $enabled,
            'balance' => $balance,
            'min_redeem' => (int) ($program?->min_redeem_points ?? 0),
            'redeem_rate' => (float) ($program?->point_value ?? 0),
            'max_redeem_pct' => (int) ($program?->max_redeem_pct ?? 0),
            'max_discount' => $enabled && $balance > 0 ? $program->valueOf($balance) : 0,
            'currency' => $currency,
            'applicable' => $enabled && $balance >= (int) $program->min_redeem_points,
        ];
    }

    private function maxDiscountFor(LoyaltyProgram $program, float $orderTotal): float
    {
        $pct = $program->max_redeem_pct > 0 ? min(100, $program->max_redeem_pct) : 100;

        return floor($orderTotal * $pct + 1e-9) / 100;
    }

    public static function logFailure(string $what, \Throwable $e, array $context = []): void
    {
        Log::error("LoyaltyService: {$what} failed", $context + ['error' => $e->getMessage()]);
    }
}
