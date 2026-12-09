<?php

namespace App\Services\Ai;

use App\Models\AiFeatureCredit;
use App\Services\Ai\Exceptions\AiUnavailableException;
use Illuminate\Support\Facades\DB;

/**
 * AI writing/translation credits for sellers and marketers (feature `ai_writing`). Each month the balance is topped
 * up to the `ai_free_monthly_writing_credits` admin setting (admin top-ups above it are kept). Debited only after a
 * successful call. Admins are never charged credits.
 */
class AiCreditService
{
    public const FEATURE_WRITING = 'ai_writing';

    public function __construct(private readonly AiVendorCostShareService $costShare) {}

    public function remaining(string $ownerType, string $ownerId, string $feature = self::FEATURE_WRITING): int
    {
        return $this->refreshed($ownerType, $ownerId, $feature)->credits_remaining;
    }

    public function ensureAvailable(string $ownerType, string $ownerId, int $amount = 1, string $feature = self::FEATURE_WRITING): void
    {
        if ($this->refreshed($ownerType, $ownerId, $feature)->credits_remaining < $amount) {
            // Item 20: a seller out of free credits may keep going as a paid use (cost share), within the monthly caps.
            if (! $this->isPaidUse($ownerType)) {
                throw new AiUnavailableException(AiUnavailableException::NO_CREDITS);
            }
            $this->costShare->ensureWithinCaps($ownerId);
        }
    }

    /** Debits free credits; once they are used up a vendor use is charged ($costUsdMicros = real AI cost of the use). */
    public function debit(string $ownerType, string $ownerId, int $amount = 1, string $feature = self::FEATURE_WRITING, int $costUsdMicros = 0): int
    {
        return DB::transaction(function () use ($ownerType, $ownerId, $amount, $feature, $costUsdMicros) {
            $credit = $this->refreshed($ownerType, $ownerId, $feature);
            $credit = AiFeatureCredit::whereKey($credit->getKey())->lockForUpdate()->first();
            $take = min($amount, max(0, $credit->credits_remaining));
            if ($take > 0) {
                $credit->consume($take);
            } elseif ($this->isPaidUse($ownerType)) {
                $this->costShare->charge($ownerId, $costUsdMicros, $feature);
            }

            return $credit->fresh()->credits_remaining;
        });
    }

    private function isPaidUse(string $ownerType): bool
    {
        return $ownerType === 'vendor' && $this->costShare->isEnabled();
    }

    private function refreshed(string $ownerType, string $ownerId, string $feature): AiFeatureCredit
    {
        $credit = AiFeatureCredit::balanceFor($ownerType, $ownerId, $feature);
        $monthStart = now()->startOfMonth();

        if ($credit->reset_at === null || $credit->reset_at->lt($monthStart)) {
            $free = max(0, (int) config('ai.limits.free_monthly_writing_credits', 0));
            $credit->update([
                'credits_remaining' => max($credit->credits_remaining, $free),
                'reset_at' => $monthStart->toDateString(),
            ]);
        }

        return $credit;
    }
}
