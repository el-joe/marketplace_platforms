<?php

namespace App\Services\Loyalty;

use App\Models\Customer;
use App\Models\LoyaltyEarnRule;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTier;
use App\Models\LoyaltyTransaction;

/**
 * M1-02: how many points a purchase earns.
 * points = Σ line amount × country rate (online or in-store) × tier multiplier × best rule multiplier (for the
 * lines the rule targets) + rule bonus points, rounded per the program, then capped by the daily earn cap.
 * Amounts exclude tax and delivery. Worked example (design board 05): 360 AED × 0.1 × 1.25 (Gold) = 45 points.
 */
class LoyaltyEarnCalculator
{
    /**
     * @param  array<int, array{amount: float, category_id?: ?string, product_id?: ?string, brand_id?: ?string}>  $lines
     * @return array{points: float, base_points: float, tier_multiplier: float, rule_id: ?string}
     */
    public function calculate(LoyaltyProgram $program, ?Customer $customer, string $channel, array $lines, ?string $storeId = null): array
    {
        $amount = array_sum(array_map(fn (array $line) => max(0, (float) $line['amount']), $lines));
        $rate = $program->earnRatePerUnit($channel);
        $tierMultiplier = $this->tierMultiplier($program, $customer);
        $rule = $this->bestRule($program, $channel, $lines, $amount, $storeId);

        $basePoints = $amount * $rate;
        $points = 0.0;
        foreach ($lines as $line) {
            $lineMultiplier = $rule && $rule->multiplier !== null && $this->ruleMatchesLine($rule, $line, $storeId) ? (float) $rule->multiplier : 1.0;
            $points += max(0, (float) $line['amount']) * $rate * $tierMultiplier * $lineMultiplier;
        }
        $points += $rule ? (float) ($rule->bonus_points ?? 0) : 0;
        $points = $program->roundPoints($points);

        if ($customer && $program->daily_earn_cap_points !== null) {
            $earnedToday = (float) LoyaltyTransaction::where('customer_id', $customer->id)
                ->where('country_id', $program->country_id)
                ->where('type', LoyaltyTransaction::TYPE_EARN)
                ->where('created_at', '>=', now()->startOfDay())
                ->sum('points');
            $points = max(0, min($points, (float) $program->daily_earn_cap_points - $earnedToday));
        }

        return [
            'points' => max(0, $points),
            'base_points' => $basePoints,
            'tier_multiplier' => $tierMultiplier,
            'rule_id' => $rule?->id,
        ];
    }

    public function tierMultiplier(LoyaltyProgram $program, ?Customer $customer): float
    {
        if (! $customer?->loyalty_tier_id) {
            return 1.0;
        }

        $tier = LoyaltyTier::find($customer->loyalty_tier_id);

        return $tier && $tier->country_id === $program->country_id ? max(1.0, (float) $tier->earn_multiplier) : 1.0;
    }

    /** @param  array<int, array<string, mixed>>  $lines */
    private function bestRule(LoyaltyProgram $program, string $channel, array $lines, float $amount, ?string $storeId): ?LoyaltyEarnRule
    {
        return LoyaltyEarnRule::query()
            ->live()
            ->where('country_id', $program->country_id)
            ->whereIn('channel', ['both', $channel])
            ->orderByDesc('priority')
            ->orderByDesc('multiplier')
            ->get()
            ->first(function (LoyaltyEarnRule $rule) use ($lines, $amount, $storeId) {
                if ($rule->min_spend !== null && $amount < (float) $rule->min_spend) {
                    return false;
                }

                foreach ($lines as $line) {
                    if ($this->ruleMatchesLine($rule, $line, $storeId)) {
                        return true;
                    }
                }

                return false;
            });
    }

    /** @param  array<string, mixed>  $line */
    private function ruleMatchesLine(LoyaltyEarnRule $rule, array $line, ?string $storeId): bool
    {
        return match ($rule->target_type) {
            'all' => true,
            'store' => $storeId !== null && $rule->target_id === $storeId,
            'category' => ($line['category_id'] ?? null) !== null && $rule->target_id === $line['category_id'],
            'product' => ($line['product_id'] ?? null) !== null && $rule->target_id === $line['product_id'],
            'brand' => ($line['brand_id'] ?? null) !== null && $rule->target_id === $line['brand_id'],
            default => false,
        };
    }
}
