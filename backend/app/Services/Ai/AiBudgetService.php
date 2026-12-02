<?php

namespace App\Services\Ai;

use App\Models\AiUsageEvent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Monthly AI spend vs the `ai_monthly_budget_usd` admin setting (0 = no cap). Spend is summed live from
 * ai_usage_events, so a burst near the cap overshoots by at most the calls already in flight.
 */
class AiBudgetService
{
    public function monthSpendMicros(): int
    {
        return (int) AiUsageEvent::query()->where('created_at', '>=', now()->startOfMonth())->sum('cost_usd_micros');
    }

    public function monthlyCapMicros(): int
    {
        return (int) round(max(0, (float) config('ai.monthly_budget_usd', 0)) * 1_000_000);
    }

    public function isExhausted(): bool
    {
        $cap = $this->monthlyCapMicros();

        return $cap > 0 && $this->monthSpendMicros() >= $cap;
    }

    /** @return array{spent_usd: float, cap_usd: float, percent: float|null} */
    public function summary(): array
    {
        $spent = $this->monthSpendMicros();
        $cap = $this->monthlyCapMicros();

        return [
            'spent_usd' => round($spent / 1_000_000, 4),
            'cap_usd' => round($cap / 1_000_000, 2),
            'percent' => $cap > 0 ? round($spent * 100 / $cap, 1) : null,
        ];
    }

    /** Logs one warning per month when spend crosses the alert % and again at 100 %. */
    public function alertIfNeeded(): void
    {
        $summary = $this->summary();
        if ($summary['percent'] === null) {
            return;
        }

        $alertAt = (float) config('ai.budget_alert_percent', 80);
        foreach ([100.0, $alertAt] as $threshold) {
            if ($summary['percent'] >= $threshold && Cache::add('ai:budget_alert:'.now()->format('Y-m').':'.$threshold, true, now()->endOfMonth())) {
                Log::warning('AI monthly budget threshold reached', $summary + ['threshold' => $threshold]);

                return;
            }
        }
    }
}
