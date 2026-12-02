<?php

namespace App\Services\Pos;

use App\Models\Store;
use App\Models\StoreRefund;
use App\Models\StoreSale;
use App\Models\StoreSalePayment;
use App\Models\StoreShift;
use App\Models\StoreStaff;
use App\Services\ActivityLoggerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * M1-02: cashier shifts. Expected cash = opening float + cash taken on sales − cash given back on refunds
 * (voided sales excluded). Closing records the counted cash and the variance (Z report).
 */
class StoreShiftService
{
    public function __construct(private readonly ActivityLoggerService $activity) {}

    public function current(Store $store, StoreStaff $staff): ?StoreShift
    {
        return StoreShift::where('store_id', $store->id)->where('store_staff_id', $staff->id)->where('status', 'open')->latest('opened_at')->first();
    }

    public function open(Store $store, StoreStaff $staff, float $openingCash, ?string $register): StoreShift
    {
        if ($this->current($store, $staff)) {
            throw ValidationException::withMessages(['opening_cash' => __('pos.errors.shift_already_open')]);
        }

        $shift = StoreShift::create([
            'store_id' => $store->id,
            'store_staff_id' => $staff->id,
            'register_label' => $register,
            'opened_at' => now(),
            'opening_cash' => round(max(0, $openingCash), 4),
            'currency' => $store->country->currency_code,
            'status' => 'open',
        ]);

        $this->activity->log('pos_shift_opened', $shift, $staff, ['store_id' => $store->id, 'opening_cash' => $shift->opening_cash, 'ip' => request()->ip()], 'pos', 'shift_opened');

        return $shift;
    }

    public function close(StoreShift $shift, StoreStaff $staff, float $countedCash, ?string $note): StoreShift
    {
        return DB::transaction(function () use ($shift, $staff, $countedCash, $note) {
            $shift = StoreShift::whereKey($shift->id)->lockForUpdate()->firstOrFail();
            if (! $shift->isOpen()) {
                throw ValidationException::withMessages(['counted_cash' => __('pos.errors.shift_closed')]);
            }

            $expected = $this->expectedCash($shift);
            $shift->update([
                'closed_at' => now(),
                'counted_cash' => round($countedCash, 4),
                'expected_cash' => $expected,
                'variance' => round($countedCash - $expected, 4),
                'status' => 'closed',
                'closed_by' => $staff->id,
                'close_note' => $note,
            ]);

            $this->activity->log('pos_shift_closed', $shift, $staff, ['expected' => $expected, 'counted' => $countedCash, 'variance' => $shift->variance, 'ip' => request()->ip()], 'pos', 'shift_closed');

            return $shift;
        });
    }

    public function expectedCash(StoreShift $shift): float
    {
        $cashIn = (float) StoreSalePayment::whereHas('sale', fn ($q) => $q->where('store_shift_id', $shift->id)->where('status', '!=', StoreSale::STATUS_VOIDED))
            ->where('method', 'cash')->sum('amount');
        $cashOut = (float) StoreRefund::where('store_shift_id', $shift->id)->where('method', 'cash')->sum('amount');

        return round((float) $shift->opening_cash + $cashIn - $cashOut, 4);
    }

    /** @return array<string, mixed> X / Z report figures of a shift. */
    public function report(StoreShift $shift): array
    {
        $sales = StoreSale::where('store_shift_id', $shift->id);
        $completed = (clone $sales)->where('status', '!=', StoreSale::STATUS_VOIDED);
        $byMethod = StoreSalePayment::whereHas('sale', fn ($q) => $q->where('store_shift_id', $shift->id)->where('status', '!=', StoreSale::STATUS_VOIDED))
            ->selectRaw('method, SUM(amount) AS total, COUNT(*) AS count')->groupBy('method')->get()->keyBy('method');
        $refunds = StoreRefund::where('store_shift_id', $shift->id);

        return [
            'sales_count' => (clone $completed)->count(),
            'sales_total' => round((float) (clone $completed)->sum('total'), 4),
            'tax_total' => round((float) (clone $completed)->sum('tax_total'), 4),
            'voids_count' => (clone $sales)->where('status', StoreSale::STATUS_VOIDED)->count(),
            'voids_total' => round((float) (clone $sales)->where('status', StoreSale::STATUS_VOIDED)->sum('total'), 4),
            'refunds_count' => (clone $refunds)->count(),
            'refunds_total' => round((float) (clone $refunds)->sum('amount'), 4),
            'cash_refunds' => round((float) (clone $refunds)->where('method', 'cash')->sum('amount'), 4),
            'by_method' => collect(['cash', 'card', 'points'])->mapWithKeys(fn ($m) => [$m => round((float) ($byMethod[$m]->total ?? 0), 4)])->all(),
            'points_earned' => round((float) (clone $completed)->sum('points_earned'), 2),
            'points_redeemed' => round((float) (clone $completed)->sum('points_redeemed'), 2),
            'opening_cash' => (float) $shift->opening_cash,
            'expected_cash' => $shift->isOpen() ? $this->expectedCash($shift) : (float) $shift->expected_cash,
            'counted_cash' => $shift->counted_cash !== null ? (float) $shift->counted_cash : null,
            'variance' => $shift->variance !== null ? (float) $shift->variance : null,
        ];
    }
}
