<?php

namespace App\Services\ProductLink;

use App\Models\Category;
use App\Models\LedgerEntry;
use App\Models\OrderItem;
use App\Models\PlatformPromotionFeeRule;
use App\Models\SubOrder;
use App\Services\LastClickAttributionService;
use App\Services\LedgerService;
use App\Support\Money;
use App\Support\Scope\ScopeMatcher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * M2-20: when a placed vendor sub-order contains lines Nawy brought through a promotion link, each such line pays
 * the platform promotion fee of its section (country x section rule, nearest ancestor, else the country default).
 *
 * A line qualifies when it is the vendor's own listing, no marketer referral is attached to it, no vendor
 * product-link discount was applied to it (that click was newer), and no marketer link was clicked after the
 * Nawy click (newest click wins).
 *
 * Money: the fee is deducted from sub_orders.vendor_payout (so statements and payouts carry it) and recorded on
 * order_items / sub_orders.platform_promotion_fee. Ledger: credited to `platform_promotion_fee` inside the order
 * capture group (LedgerService::postOrderCapture), or — when the capture was already posted — in its own group
 * Dr seller_payable (vendor) / Cr platform_promotion_fee. Idempotent per sub-order.
 */
class PlatformPromotionFeeService
{
    public function __construct(
        private readonly PlatformPromoAttributionService $attribution,
        private readonly LastClickAttributionService $marketerAttribution,
        private readonly LedgerService $ledger,
    ) {}

    /** @return float the fee charged on this sub-order (0 when nothing qualifies or it was already applied) */
    public function applyToSubOrder(SubOrder $subOrder, ?string $sessionId): float
    {
        if (! $sessionId || $subOrder->vendor_id === null || (float) $subOrder->platform_promotion_fee > 0) {
            return 0.0;
        }

        $subOrder->loadMissing(['order', 'items.vendorListing.productVariant.product']);
        $order = $subOrder->order;
        if (! $order || $subOrder->items->contains(fn (OrderItem $i) => $i->platform_promo_link_id !== null)) {
            return 0.0;
        }

        $rules = PlatformPromotionFeeRule::query()
            ->where('country_id', $order->country_id)
            ->where('category_type', 'product')
            ->where('is_active', true)
            ->get();
        $marketerClickAt = $this->marketerClickAt($sessionId);

        $remaining = (float) $subOrder->vendor_payout;
        $total = 0.0;
        $lines = [];

        foreach ($subOrder->items as $item) {
            if (! $item->vendor_listing_id || $item->marketer_campaign_invitation_id || $item->marketer_listing_id || $item->source_link_rule_id) {
                continue;
            }

            $product = $item->vendorListing?->productVariant?->product;
            $click = $this->attribution->clickFor($sessionId, (string) $subOrder->vendor_id, $product?->id);
            if (! $click || ($marketerClickAt && $marketerClickAt->gt($click['clicked_at']))) {
                continue;
            }

            $rule = PlatformPromotionFeeRule::resolveFrom($rules, ScopeMatcher::chain(Category::class, $product?->category_id));
            $fee = $rule ? (float) $rule->feeOn((float) $item->line_subtotal, (int) $item->quantity, max(0.0, $remaining)) : 0.0;
            $remaining -= $fee;
            $total += $fee;

            $lines[] = [$item, $click, $rule, $fee];
        }

        if ($lines === []) {
            return 0.0;
        }

        $total = round($total, 2);

        DB::transaction(function () use ($lines, $subOrder, $total, $order) {
            foreach ($lines as [$item, $click, $rule, $fee]) {
                OrderItem::whereKey($item->id)->update([
                    'platform_promo_link_id' => $click['link_id'],
                    'platform_promotion_fee' => $fee,
                    'platform_promotion_fee_snapshot' => json_encode(($rule?->snapshot() ?? []) + [
                        'channel' => $click['channel'],
                        'clicked_at' => $click['clicked_at']->toISOString(),
                    ]),
                ]);
            }

            if ($total <= 0) {
                return;
            }

            SubOrder::whereKey($subOrder->id)->update([
                'platform_promotion_fee' => $total,
                'vendor_payout' => Money::number(round((float) $subOrder->vendor_payout - $total, 2)),
            ]);

            // The capture already credited the vendor the full payout: move the fee from seller_payable to platform.
            $captured = LedgerEntry::where('transaction_group_id', $order->id)->where('reference_type', 'order_capture')->exists();
            if ($captured) {
                $this->ledger->record($this->ledger->newGroupId(), [
                    [
                        'account_type' => 'seller_payable', 'account_holder_type' => 'vendor', 'account_holder_id' => $subOrder->vendor_id,
                        'debit' => $total, 'credit' => 0, 'currency' => $order->currency,
                        'reference_type' => 'platform_promotion_fee', 'reference_id' => (string) $subOrder->id,
                        'description' => "Nawy promotion fee for sub-order {$subOrder->sub_order_number}",
                    ],
                    [
                        'account_type' => 'platform_promotion_fee', 'account_holder_type' => null, 'account_holder_id' => null,
                        'debit' => 0, 'credit' => $total, 'currency' => $order->currency,
                        'reference_type' => 'platform_promotion_fee', 'reference_id' => (string) $subOrder->id,
                        'description' => "Nawy promotion fee for sub-order {$subOrder->sub_order_number}",
                    ],
                ]);
            }
        });

        return $total;
    }

    private function marketerClickAt(string $sessionId): ?Carbon
    {
        $click = $this->marketerAttribution->clickFor($sessionId, 'product');
        if (! $click || empty($click['clicked_at'])) {
            return null;
        }

        $at = Carbon::parse($click['clicked_at']);
        $windowDays = (int) setting('marketer_attribution_window_days', LastClickAttributionService::DEFAULT_ATTRIBUTION_WINDOW_DAYS);

        return $at->gte(now()->subDays($windowDays)) ? $at : null;
    }
}
