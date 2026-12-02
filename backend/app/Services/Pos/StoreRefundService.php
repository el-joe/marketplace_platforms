<?php

namespace App\Services\Pos;

use App\Models\Store;
use App\Models\StoreRefund;
use App\Models\StoreSale;
use App\Models\StoreShift;
use App\Models\StoreStaff;
use App\Services\ActivityLoggerService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * M1-02: refund some or all units of an in-store sale (supervisor PIN unless the actor may refund).
 * Proportional by value: the points earned on the refunded share are taken back, the points-paid share is given
 * back as points (never cash), the rest goes back in cash/card; stock returns to the exact warehouse rows and the
 * ledger is mirrored for the refunded share. Each refund is numbered R-{store}-{seq}.
 */
class StoreRefundService
{
    public function __construct(
        private readonly StoreSaleService $sales,
        private readonly PosApprovalService $approvals,
        private readonly ActivityLoggerService $activity,
    ) {}

    /**
     * @param  array<string, int>  $quantities  store_sale_item_id => qty to refund
     */
    public function refund(StoreSale $sale, Store $store, StoreStaff $staff, ?StoreShift $shift, array $quantities, string $method, ?string $pin, ?string $reason): StoreRefund
    {
        $approver = $this->approvals->authorize($staff, $store, 'pos.refund', $pin);
        if (! in_array($method, ['cash', 'card'], true)) {
            $method = 'cash';
        }

        return DB::transaction(function () use ($sale, $store, $staff, $shift, $quantities, $method, $approver, $reason) {
            $sale = StoreSale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if (! in_array($sale->status, [StoreSale::STATUS_COMPLETED, StoreSale::STATUS_PARTIALLY_REFUNDED], true) || $sale->store_id !== $store->id) {
                throw ValidationException::withMessages(['sale' => __('pos.errors.cannot_refund')]);
            }

            $value = 0.0;
            $rows = [];
            foreach ($sale->items as $item) {
                $qty = min((int) ($quantities[$item->id] ?? 0), $item->refundableQty());
                if ($qty <= 0) {
                    continue;
                }
                $amount = Money::round((float) $item->line_total / max(1, $item->qty) * $qty);
                $rows[] = [$item, $qty, $amount];
                $value += $amount;
            }
            if ($rows === [] || $value <= 0) {
                throw ValidationException::withMessages(['items' => __('pos.errors.nothing_to_refund')]);
            }

            $fraction = min(1, $value / max(0.01, (float) $sale->total));
            $pointsShareValue = Money::round((float) $sale->points_discount * $fraction);
            $moneyBack = Money::round($value - $pointsShareValue);

            $lockedStore = Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
            $lockedStore->increment('refund_sequence');

            $refund = StoreRefund::create([
                'store_sale_id' => $sale->id,
                'store_shift_id' => $shift?->id,
                'refund_number' => sprintf('R-%s-%06d', strtoupper($lockedStore->code), $lockedStore->refund_sequence),
                'store_staff_id' => $staff->id,
                'supervisor_id' => $approver->id !== $staff->id ? $approver->id : null,
                'amount' => $moneyBack,
                'method' => $method,
                'reason' => $reason,
            ]);

            foreach ($rows as [$item, $qty, $amount]) {
                $refund->items()->create(['store_sale_item_id' => $item->id, 'qty' => $qty, 'amount' => $amount]);
                $item->increment('refunded_qty', $qty);
                $this->sales->restockItem($item, $qty, $refund->id, 'store_refund', 'In-store refund '.$refund->refund_number);
            }

            $this->sales->reverseLedger($sale, $fraction, 'refund:'.$refund->id, 'Refund '.$refund->refund_number, $moneyBack, $method);
            [$reversed, $returned] = $this->sales->reverseLoyalty($sale, $fraction, 'refund:'.$refund->id, $refund->refund_number);
            $refund->update(['points_reversed' => $reversed, 'points_returned' => $returned]);

            $fullyRefunded = $sale->items()->get()->every(fn ($item) => $item->refundableQty() === 0);
            $sale->update(['status' => $fullyRefunded ? StoreSale::STATUS_REFUNDED : StoreSale::STATUS_PARTIALLY_REFUNDED]);

            $this->activity->log('pos_sale_refunded', $sale, $staff, [
                'refund_id' => $refund->id,
                'amount' => $moneyBack,
                'approved_by' => $approver->id,
                'reason' => $reason,
                'ip' => request()->ip(),
            ], 'pos', 'sale_refunded');

            return $refund->fresh(['items', 'sale']);
        });
    }
}
