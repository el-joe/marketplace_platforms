<?php

namespace App\Services\Promotions;

use App\Models\ListingQuantityOffer;
use App\Models\OrderItem;
use App\Models\ReturnRequestItem;
use App\Support\Money;

/**
 * Partial return of a quantity-offer line (PROMO-ENGINE §8, client note M2-03): the offer is recomputed on the
 * units the customer keeps, so the refund is what the returned units really cost — never more than was paid.
 * Example: buy 3 get 1 free (4 units, 300 paid), return 1 → the 3 kept units cost 300 without the offer → refund 0.
 *
 * Works on the line subtotal (before coupon / tax) and converts the result to a share of the persisted line_total,
 * so coupon, tax and ledger reversal stay pro-rata exactly as for any other partial refund.
 */
class QuantityOfferRefundCalculator
{
    public function __construct(private readonly QuantityOfferService $offers) {}

    /**
     * Refund for returning $qty units of $item, or null when the line has no quantity offer (caller pro-rates).
     */
    public function refundShare(OrderItem $item, int $qty): int|float|null
    {
        $quantity = (int) $item->quantity;
        if ($item->quantity_offer_id === null || $quantity <= 0 || $qty <= 0 || (float) $item->line_subtotal <= 0) {
            return null;
        }

        $offer = ListingQuantityOffer::find($item->quantity_offer_id);
        $preOffer = ((float) $item->line_subtotal + (float) $item->quantity_offer_discount_amount) / $quantity;

        $alreadyReturned = $this->alreadyRefundedQuantity($item);
        $keptBefore = max(0, $quantity - $alreadyReturned);
        $keptAfter = max(0, $keptBefore - $qty);

        $paidBefore = $this->paidFor($offer, $keptBefore, $quantity, $preOffer, (float) $item->line_subtotal);
        $paidAfter = $this->paidFor($offer, $keptAfter, $quantity, $preOffer, (float) $item->line_subtotal);
        // Never more than the returned units' pro-rata share of what was paid (the line may carry a capped offer).
        $refundSubtotal = max(0.0, min($paidBefore - $paidAfter, (float) $item->line_subtotal * $qty / $quantity));

        return Money::number(round((float) $item->line_total * $refundSubtotal / (float) $item->line_subtotal, 2));
    }

    /** Subtotal the customer pays for $kept units under the offer (the full line keeps the persisted amount). */
    private function paidFor(?ListingQuantityOffer $offer, int $kept, int $quantity, float $preOffer, float $lineSubtotal): float
    {
        if ($kept >= $quantity) {
            return $lineSubtotal;
        }
        if ($kept <= 0) {
            return 0.0;
        }

        $discount = $offer ? $this->offers->lineDiscount($offer, $kept, $preOffer) : 0.0;

        return min($lineSubtotal, round($preOffer * $kept - $discount, 2));
    }

    /** Units of the line already refunded through completed returns. */
    private function alreadyRefundedQuantity(OrderItem $item): int
    {
        return (int) ReturnRequestItem::query()
            ->where('order_item_id', $item->id)
            ->whereHas('returnRequest', fn ($q) => $q->whereNotNull('refund_id'))
            ->sum('quantity');
    }
}
