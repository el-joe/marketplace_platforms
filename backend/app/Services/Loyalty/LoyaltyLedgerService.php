<?php

namespace App\Services\Loyalty;

use App\Models\Customer;
use App\Models\LoyaltyRedemptionAllocation;
use App\Models\LoyaltyTier;
use App\Models\LoyaltyTransaction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * M1-02 phase 1: the ONLY writer of loyalty points.
 *
 * - Every change is a signed row in `loyalty_transactions` (append-only; only the lot bookkeeping columns
 *   `remaining_points` / `status` / `available_at` / `expires_at` move afterwards).
 * - Balance per customer per country = SUM(points) of `available` rows. customers.loyalty_points caches the
 *   available total (all countries) and customers.loyalty_points_pending the pending total, updated in the same
 *   transaction, so every existing reader keeps working.
 * - Positive rows are "lots" with `remaining_points`; spending consumes lots FIFO by expiry, recorded in
 *   loyalty_redemption_allocations for exact reversal. Invariant kept by normalizeLots():
 *   SUM(remaining_points of available lots) = max(0, balance). A refund after the points were spent can make the
 *   balance negative; later earnings pay that back first, and redemption is blocked until it is positive.
 * - Every method runs in DB::transaction with lockForUpdate on the customer row and is idempotent through
 *   `idempotency_key` (a repeated call returns the first row and changes nothing).
 */
class LoyaltyLedgerService
{
    public function __construct(private readonly LoyaltyProgramResolver $programs) {}

    /**
     * Credit a lot of points (earn, signup/referral bonus, positive adjustment, opening balance).
     *
     * @param  array{idempotency_key: string, type?: string, pending?: bool, available_at?: ?Carbon, source_type?: ?string, source_id?: ?string, channel?: string, store_id?: ?string, base_amount?: float|int|null, currency?: ?string, note?: ?string, created_by_type?: ?string, created_by_id?: ?string, expires_at?: ?Carbon}  $context
     */
    public function credit(Customer $customer, string $countryId, float $points, array $context): ?LoyaltyTransaction
    {
        $points = round($points, 2);
        if ($points <= 0) {
            return null;
        }

        return DB::transaction(function () use ($customer, $countryId, $points, $context) {
            $locked = $this->lockCustomer($customer);
            if ($existing = $this->existing($context['idempotency_key'])) {
                return $existing;
            }

            $pending = (bool) ($context['pending'] ?? false);
            $availableAt = $context['available_at'] ?? null;
            if ($pending && $availableAt instanceof Carbon && $availableAt->isPast()) {
                $pending = false;
            }

            $type = $context['type'] ?? LoyaltyTransaction::TYPE_EARN;
            $txn = $this->write($locked, $countryId, [
                'type' => $type,
                'status' => $pending ? LoyaltyTransaction::STATUS_PENDING : LoyaltyTransaction::STATUS_AVAILABLE,
                'points' => $points,
                'remaining_points' => $points,
                'available_at' => $pending ? $availableAt : now(),
                'expires_at' => $pending ? null : ($context['expires_at'] ?? $this->expiryFrom($countryId, now())),
            ] + $this->sourceColumns($context));

            $this->normalizeLots($locked, $countryId);
            $this->refreshCustomer($locked);

            if (! $pending && $type === LoyaltyTransaction::TYPE_EARN) {
                $this->recalculateTier($locked, $countryId, allowDowngrade: false);
            }

            return $txn->fresh();
        });
    }

    /** Pending → available (online: the sub-order completed / the pending days passed). */
    public function release(LoyaltyTransaction $lot): void
    {
        if ($lot->status !== LoyaltyTransaction::STATUS_PENDING) {
            return;
        }

        DB::transaction(function () use ($lot) {
            $customer = $this->lockCustomer($lot->customer);
            $lot = LoyaltyTransaction::whereKey($lot->id)->lockForUpdate()->first();
            if (! $lot || $lot->status !== LoyaltyTransaction::STATUS_PENDING) {
                return;
            }

            $pendingReversals = LoyaltyTransaction::where('related_transaction_id', $lot->id)
                ->where('type', LoyaltyTransaction::TYPE_REVERSE_EARN)
                ->where('status', LoyaltyTransaction::STATUS_PENDING)
                ->get();
            $reversed = (float) $pendingReversals->sum('points');

            $lot->update([
                'status' => LoyaltyTransaction::STATUS_AVAILABLE,
                'available_at' => now(),
                'expires_at' => $this->expiryFrom($lot->country_id, now()),
                'remaining_points' => max(0, round((float) $lot->points + $reversed, 2)),
            ]);
            foreach ($pendingReversals as $reversal) {
                $reversal->update(['status' => LoyaltyTransaction::STATUS_AVAILABLE, 'available_at' => now()]);
            }

            $this->normalizeLots($customer, $lot->country_id);
            $this->refreshBalanceAfter($lot, $customer);
            $this->refreshCustomer($customer);
            $this->recalculateTier($customer, $lot->country_id, allowDowngrade: false);
        });
    }

    public function releaseBySource(string $sourceType, string $sourceId): void
    {
        LoyaltyTransaction::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('status', LoyaltyTransaction::STATUS_PENDING)
            ->where('type', '!=', LoyaltyTransaction::TYPE_REVERSE_EARN)
            ->get()
            ->each(fn (LoyaltyTransaction $lot) => $this->release($lot));
    }

    /**
     * Spend points (online checkout or in store). Consumes lots FIFO by expiry.
     *
     * @param  array{idempotency_key: string, source_type?: ?string, source_id?: ?string, channel?: string, store_id?: ?string, base_amount?: float|int|null, currency?: ?string, note?: ?string, created_by_type?: ?string, created_by_id?: ?string}  $context
     *
     * @throws \DomainException when the available balance is too low.
     */
    public function redeem(Customer $customer, string $countryId, float $points, array $context): LoyaltyTransaction
    {
        $points = round($points, 2);
        if ($points <= 0) {
            throw new \DomainException('Points to redeem must be positive.');
        }

        return DB::transaction(function () use ($customer, $countryId, $points, $context) {
            $locked = $this->lockCustomer($customer);
            if ($existing = $this->existing($context['idempotency_key'])) {
                return $existing;
            }

            if ($this->availableBalance($locked->id, $countryId) + 1e-6 < $points) {
                throw new \DomainException(__('loyalty.errors.insufficient_balance'));
            }

            $txn = $this->write($locked, $countryId, [
                'type' => LoyaltyTransaction::TYPE_REDEEM,
                'status' => LoyaltyTransaction::STATUS_AVAILABLE,
                'points' => -$points,
                'available_at' => now(),
            ] + $this->sourceColumns($context));

            $this->consumeLots($locked->id, $countryId, $points, $txn);
            $this->refreshCustomer($locked);

            return $txn->fresh();
        });
    }

    /**
     * Give back (part of) a redemption — cancelled order, failed payment, in-store refund of the points-paid share.
     * The consumed lots are restored with their ORIGINAL expiry (an already expired lot is expired by the next run
     * of loyalty:expire). Never restores more than was redeemed.
     *
     * @param  array{idempotency_key: string, source_type?: ?string, source_id?: ?string, channel?: string, store_id?: ?string, note?: ?string, created_by_type?: ?string, created_by_id?: ?string}  $context
     */
    public function reverseRedeem(LoyaltyTransaction $redeem, ?float $points, array $context): ?LoyaltyTransaction
    {
        return DB::transaction(function () use ($redeem, $points, $context) {
            $customer = $this->lockCustomer($redeem->customer);
            if ($existing = $this->existing($context['idempotency_key'])) {
                return $existing;
            }

            $allocations = LoyaltyRedemptionAllocation::where('redeem_transaction_id', $redeem->id)->lockForUpdate()->get();
            $restorable = round((float) $allocations->sum(fn ($a) => (float) $a->points - (float) $a->restored_points), 2);
            $toRestore = round(min($points ?? $restorable, $restorable), 2);
            if ($toRestore <= 0) {
                return null;
            }

            $left = $toRestore;
            foreach ($allocations->sortByDesc('created_at') as $allocation) {
                $take = round(min($left, (float) $allocation->points - (float) $allocation->restored_points), 2);
                if ($take <= 0) {
                    continue;
                }
                $allocation->increment('restored_points', $take);
                LoyaltyTransaction::whereKey($allocation->earn_transaction_id)->increment('remaining_points', $take);
                $left = round($left - $take, 2);
                if ($left <= 0) {
                    break;
                }
            }

            $txn = $this->write($customer, $redeem->country_id, [
                'type' => LoyaltyTransaction::TYPE_REVERSE_REDEEM,
                'status' => LoyaltyTransaction::STATUS_AVAILABLE,
                'points' => $toRestore,
                'related_transaction_id' => $redeem->id,
                'available_at' => now(),
            ] + $this->sourceColumns($context + ['source_type' => $redeem->source_type, 'source_id' => $redeem->source_id, 'channel' => $redeem->channel, 'store_id' => $redeem->store_id]));

            $this->normalizeLots($customer, $redeem->country_id);
            $this->refreshCustomer($customer);

            return $txn->fresh();
        });
    }

    /**
     * Take back (part of) an earn lot — online refund/return, in-store refund or void. Proportional amounts are
     * computed by the caller. A pending lot is reduced before it is released; an available lot gives back its
     * remaining points first, then other lots (or the balance goes negative when the points were already spent).
     *
     * @param  array{idempotency_key: string, source_type?: ?string, source_id?: ?string, note?: ?string, created_by_type?: ?string, created_by_id?: ?string}  $context
     */
    public function reverseEarn(LoyaltyTransaction $lot, float $points, array $context): ?LoyaltyTransaction
    {
        return DB::transaction(function () use ($lot, $points, $context) {
            $customer = $this->lockCustomer($lot->customer);
            if ($existing = $this->existing($context['idempotency_key'])) {
                return $existing;
            }

            $lot = LoyaltyTransaction::whereKey($lot->id)->lockForUpdate()->first();
            $alreadyReversed = -1 * (float) LoyaltyTransaction::where('related_transaction_id', $lot->id)
                ->where('type', LoyaltyTransaction::TYPE_REVERSE_EARN)->sum('points');
            $points = round(min($points, (float) $lot->points - $alreadyReversed), 2);
            if ($points <= 0) {
                return null;
            }

            $isPending = $lot->status === LoyaltyTransaction::STATUS_PENDING;
            if (! $isPending) {
                $fromLot = round(min($points, (float) $lot->remaining_points), 2);
                if ($fromLot > 0) {
                    $lot->decrement('remaining_points', $fromLot);
                }
                $rest = round($points - $fromLot, 2);
                if ($rest > 0) {
                    $this->consumeLots($customer->id, $lot->country_id, min($rest, max(0, $this->remainingSum($customer->id, $lot->country_id))), null);
                }
            }

            $txn = $this->write($customer, $lot->country_id, [
                'type' => LoyaltyTransaction::TYPE_REVERSE_EARN,
                'status' => $isPending ? LoyaltyTransaction::STATUS_PENDING : LoyaltyTransaction::STATUS_AVAILABLE,
                'points' => -$points,
                'related_transaction_id' => $lot->id,
                'available_at' => $isPending ? null : now(),
            ] + $this->sourceColumns($context + ['channel' => $lot->channel, 'store_id' => $lot->store_id]));

            $this->normalizeLots($customer, $lot->country_id);
            $this->refreshCustomer($customer);

            return $txn->fresh();
        });
    }

    /** Expire what is left of a lot whose expiry date has passed. */
    public function expire(LoyaltyTransaction $lot): ?LoyaltyTransaction
    {
        return DB::transaction(function () use ($lot) {
            $customer = $this->lockCustomer($lot->customer);
            $lot = LoyaltyTransaction::whereKey($lot->id)->lockForUpdate()->first();
            $remaining = round((float) $lot->remaining_points, 2);
            if ($lot->status !== LoyaltyTransaction::STATUS_AVAILABLE || $remaining <= 0 || ! $lot->expires_at || $lot->expires_at->isFuture()) {
                return null;
            }

            $key = 'expire:'.$lot->id.':'.$lot->expires_at->timestamp.':'.$remaining;
            if ($existing = $this->existing($key)) {
                return $existing;
            }

            $lot->update(['remaining_points' => 0]);
            $txn = $this->write($customer, $lot->country_id, [
                'type' => LoyaltyTransaction::TYPE_EXPIRE,
                'status' => LoyaltyTransaction::STATUS_AVAILABLE,
                'points' => -$remaining,
                'related_transaction_id' => $lot->id,
                'available_at' => now(),
                'channel' => LoyaltyTransaction::CHANNEL_SYSTEM,
                'idempotency_key' => $key,
            ]);

            $this->refreshCustomer($customer);

            return $txn;
        });
    }

    /**
     * Admin correction. Positive = a new lot; negative = taken FIFO from the lots (may go below zero).
     *
     * @param  array{idempotency_key?: string, note?: ?string, created_by_type?: ?string, created_by_id?: ?string, source_type?: ?string}  $context
     */
    public function adjust(Customer $customer, string $countryId, float $delta, array $context): ?LoyaltyTransaction
    {
        $delta = round($delta, 2);
        $context['idempotency_key'] ??= 'adjust:'.Str::uuid();
        $context['channel'] = LoyaltyTransaction::CHANNEL_ADMIN;
        $context['source_type'] ??= 'admin';

        if ($delta > 0) {
            return $this->credit($customer, $countryId, $delta, $context + ['type' => LoyaltyTransaction::TYPE_ADJUST]);
        }

        if ($delta === 0.0) {
            return null;
        }

        return DB::transaction(function () use ($customer, $countryId, $delta, $context) {
            $locked = $this->lockCustomer($customer);
            if ($existing = $this->existing($context['idempotency_key'])) {
                return $existing;
            }

            $this->consumeLots($locked->id, $countryId, min(abs($delta), max(0, $this->remainingSum($locked->id, $countryId))), null);
            $txn = $this->write($locked, $countryId, [
                'type' => LoyaltyTransaction::TYPE_ADJUST,
                'status' => LoyaltyTransaction::STATUS_AVAILABLE,
                'points' => $delta,
                'available_at' => now(),
            ] + $this->sourceColumns($context));

            $this->normalizeLots($locked, $countryId);
            $this->refreshCustomer($locked);

            return $txn->fresh();
        });
    }

    /**
     * Tier from the points earned in the last 12 months (qualifying points). Spending never lowers the tier; the
     * nightly job passes allowDowngrade=true so a tier drops only when old earnings leave the 12-month window.
     */
    public function recalculateTier(Customer $customer, ?string $countryId = null, bool $allowDowngrade = true): void
    {
        $countryId ??= $this->programs->countryIdForCustomer($customer);
        if (! $countryId) {
            return;
        }

        $qualifying = max(0, round((float) LoyaltyTransaction::where('customer_id', $customer->id)
            ->where('country_id', $countryId)
            ->whereIn('type', [LoyaltyTransaction::TYPE_EARN, LoyaltyTransaction::TYPE_REVERSE_EARN])
            ->where('status', LoyaltyTransaction::STATUS_AVAILABLE)
            ->where('created_at', '>=', now()->subMonths(12))
            ->sum('points'), 2));

        $tier = LoyaltyTier::where('country_id', $countryId)
            ->where('min_qualifying_points', '<=', $qualifying)
            ->orderByDesc('min_qualifying_points')
            ->first();

        $current = $customer->loyalty_tier_id ? LoyaltyTier::find($customer->loyalty_tier_id) : null;
        $keepCurrent = ! $allowDowngrade && $current && $current->country_id === $countryId && $tier
            && (float) $current->min_qualifying_points > (float) $tier->min_qualifying_points;

        Customer::whereKey($customer->id)->update([
            'loyalty_qualifying_points' => $qualifying,
            'loyalty_tier_id' => $keepCurrent ? $current->id : $tier?->id,
        ]);
        $customer->loyalty_qualifying_points = $qualifying;
        $customer->loyalty_tier_id = $keepCurrent ? $current->id : $tier?->id;
    }

    public function availableBalance(string $customerId, string $countryId): float
    {
        return round((float) LoyaltyTransaction::where('customer_id', $customerId)
            ->where('country_id', $countryId)
            ->where('status', LoyaltyTransaction::STATUS_AVAILABLE)
            ->sum('points'), 2);
    }

    public function pendingBalance(string $customerId, string $countryId): float
    {
        return round((float) LoyaltyTransaction::where('customer_id', $customerId)
            ->where('country_id', $countryId)
            ->where('status', LoyaltyTransaction::STATUS_PENDING)
            ->sum('points'), 2);
    }

    /** @return array{date: ?string, points: float} the next date points expire and how many. */
    public function nextExpiry(string $customerId, string $countryId): array
    {
        $first = LoyaltyTransaction::where('customer_id', $customerId)
            ->where('country_id', $countryId)
            ->where('status', LoyaltyTransaction::STATUS_AVAILABLE)
            ->where('remaining_points', '>', 0)
            ->whereNotNull('expires_at')
            ->orderBy('expires_at')
            ->first();

        if (! $first) {
            return ['date' => null, 'points' => 0.0];
        }

        $points = (float) LoyaltyTransaction::where('customer_id', $customerId)
            ->where('country_id', $countryId)
            ->where('status', LoyaltyTransaction::STATUS_AVAILABLE)
            ->where('remaining_points', '>', 0)
            ->whereDate('expires_at', $first->expires_at->toDateString())
            ->sum('remaining_points');

        return ['date' => $first->expires_at->toDateString(), 'points' => round($points, 2)];
    }

    /** Stable member number shown on the Nawy card (never the customer UUID or the referral code). */
    public function ensureMemberNumber(Customer $customer): string
    {
        if ($customer->loyalty_member_number) {
            return $customer->loyalty_member_number;
        }

        do {
            $number = 'NW'.random_int(1000, 9999).random_int(1000, 9999);
        } while (Customer::where('loyalty_member_number', $number)->exists());

        Customer::whereKey($customer->id)->whereNull('loyalty_member_number')->update([
            'loyalty_member_number' => $number,
            'loyalty_member_since' => $customer->loyalty_member_since ?? now(),
        ]);

        return $customer->loyalty_member_number = (string) Customer::whereKey($customer->id)->value('loyalty_member_number');
    }

    /** Recompute the cached balance columns on customers from the ledger. */
    public function refreshCustomer(Customer $customer): void
    {
        $totals = LoyaltyTransaction::where('customer_id', $customer->id)
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'available' THEN points ELSE 0 END), 0) AS available")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'pending' THEN points ELSE 0 END), 0) AS pending")
            ->first();

        $updates = [
            'loyalty_points' => round((float) $totals->available, 2),
            'loyalty_points_pending' => round((float) $totals->pending, 2),
        ];
        if (! $customer->loyalty_member_since) {
            $updates['loyalty_member_since'] = now();
        }

        Customer::whereKey($customer->id)->update($updates);
        $customer->forceFill($updates);
    }

    // ── internals ─────────────────────────────────────────────────────────────

    private function lockCustomer(Customer $customer): Customer
    {
        return Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
    }

    private function existing(string $key): ?LoyaltyTransaction
    {
        return LoyaltyTransaction::where('idempotency_key', $key)->first();
    }

    private function expiryFrom(string $countryId, Carbon $from): ?Carbon
    {
        $months = $this->programs->forCountryId($countryId)?->expiry_months;

        return $months ? $from->copy()->addMonths($months)->endOfDay() : null;
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function sourceColumns(array $context): array
    {
        return array_filter([
            'source_type' => $context['source_type'] ?? null,
            'source_id' => $context['source_id'] ?? null,
            'channel' => $context['channel'] ?? LoyaltyTransaction::CHANNEL_SYSTEM,
            'store_id' => $context['store_id'] ?? null,
            'base_amount' => $context['base_amount'] ?? null,
            'currency' => $context['currency'] ?? null,
            'note' => isset($context['note']) ? Str::limit((string) $context['note'], 490) : null,
            'created_by_type' => $context['created_by_type'] ?? null,
            'created_by_id' => $context['created_by_id'] ?? null,
            'idempotency_key' => $context['idempotency_key'],
        ], fn ($value) => $value !== null);
    }

    /** @param  array<string, mixed>  $attributes */
    private function write(Customer $customer, string $countryId, array $attributes): LoyaltyTransaction
    {
        $attributes += ['remaining_points' => 0, 'channel' => LoyaltyTransaction::CHANNEL_SYSTEM];
        $txn = LoyaltyTransaction::create($attributes + [
            'customer_id' => $customer->id,
            'country_id' => $countryId,
            'balance_after' => 0,
        ]);
        $this->refreshBalanceAfter($txn, $customer);

        return $txn;
    }

    private function refreshBalanceAfter(LoyaltyTransaction $txn, Customer $customer): void
    {
        $txn->update(['balance_after' => $this->availableBalance($customer->id, $txn->country_id)]);
    }

    /** @return Collection<int, LoyaltyTransaction> */
    private function openLots(string $customerId, string $countryId): Collection
    {
        return LoyaltyTransaction::where('customer_id', $customerId)
            ->where('country_id', $countryId)
            ->where('status', LoyaltyTransaction::STATUS_AVAILABLE)
            ->where('remaining_points', '>', 0)
            ->orderByRaw('expires_at IS NULL')
            ->orderBy('expires_at')
            ->orderBy('created_at')
            ->lockForUpdate()
            ->get();
    }

    private function remainingSum(string $customerId, string $countryId): float
    {
        return round((float) LoyaltyTransaction::where('customer_id', $customerId)
            ->where('country_id', $countryId)
            ->where('status', LoyaltyTransaction::STATUS_AVAILABLE)
            ->where('remaining_points', '>', 0)
            ->sum('remaining_points'), 2);
    }

    /** Take points from the open lots FIFO; records allocations when consuming for a redemption. */
    private function consumeLots(string $customerId, string $countryId, float $points, ?LoyaltyTransaction $redeem): void
    {
        $left = round($points, 2);
        foreach ($this->openLots($customerId, $countryId) as $lot) {
            if ($left <= 0) {
                break;
            }
            $take = round(min($left, (float) $lot->remaining_points), 2);
            $lot->decrement('remaining_points', $take);
            if ($redeem) {
                LoyaltyRedemptionAllocation::create([
                    'redeem_transaction_id' => $redeem->id,
                    'earn_transaction_id' => $lot->id,
                    'points' => $take,
                ]);
            }
            $left = round($left - $take, 2);
        }
    }

    /** Keep SUM(remaining lots) = max(0, balance): a negative balance (debt) is paid back from new lots first. */
    private function normalizeLots(Customer $customer, string $countryId): void
    {
        $excess = round($this->remainingSum($customer->id, $countryId) - max(0, $this->availableBalance($customer->id, $countryId)), 2);
        if ($excess > 0) {
            $this->consumeLots($customer->id, $countryId, $excess, null);
        }
    }
}
