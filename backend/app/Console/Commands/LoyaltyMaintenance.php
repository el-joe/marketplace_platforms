<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\LoyaltyTransaction;
use App\Notifications\Customer\LoyaltyPointsExpiring;
use App\Services\Loyalty\LoyaltyLedgerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * M1-02: scheduled loyalty upkeep (routes/console.php). Every task is idempotent and safe to re-run.
 *  - release: pending lots whose available_at has passed become spendable (hourly);
 *  - expire: lots past expires_at lose their remaining points, FIFO (daily 01:30);
 *  - tiers: tier from the last 12 months' qualifying points, may go down (daily 03:15);
 *  - notify: remind customers N days (setting loyalty_expiry_reminder_days) before points expire (weekly).
 */
class LoyaltyMaintenance extends Command
{
    protected $signature = 'loyalty:maintain {task : release|expire|tiers|notify}';

    protected $description = 'Loyalty points upkeep: release pending points, expire lots, recalculate tiers, send expiry reminders';

    public function handle(LoyaltyLedgerService $ledger): int
    {
        $count = match ($this->argument('task')) {
            'release' => $this->release($ledger),
            'expire' => $this->expire($ledger),
            'tiers' => $this->tiers($ledger),
            'notify' => $this->notify($ledger),
            default => -1,
        };

        if ($count < 0) {
            $this->error('Unknown task. Use release, expire, tiers or notify.');

            return self::INVALID;
        }

        $this->info("loyalty:maintain {$this->argument('task')}: {$count} processed.");

        return self::SUCCESS;
    }

    private function release(LoyaltyLedgerService $ledger): int
    {
        $count = 0;
        LoyaltyTransaction::where('status', LoyaltyTransaction::STATUS_PENDING)
            ->where('type', '!=', LoyaltyTransaction::TYPE_REVERSE_EARN)
            ->whereNotNull('available_at')
            ->where('available_at', '<=', now())
            ->chunkById(200, function ($lots) use ($ledger, &$count) {
                foreach ($lots as $lot) {
                    $ledger->release($lot);
                    $count++;
                }
            });

        return $count;
    }

    private function expire(LoyaltyLedgerService $ledger): int
    {
        $count = 0;
        LoyaltyTransaction::where('status', LoyaltyTransaction::STATUS_AVAILABLE)
            ->where('remaining_points', '>', 0)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->chunkById(200, function ($lots) use ($ledger, &$count) {
                foreach ($lots as $lot) {
                    if ($ledger->expire($lot)) {
                        $count++;
                    }
                }
            });

        return $count;
    }

    private function tiers(LoyaltyLedgerService $ledger): int
    {
        $count = 0;
        Customer::query()
            ->whereIn('id', LoyaltyTransaction::select('customer_id')->distinct())
            ->orWhereNotNull('loyalty_tier_id')
            ->chunkById(200, function ($customers) use ($ledger, &$count) {
                foreach ($customers as $customer) {
                    $ledger->recalculateTier($customer, null, allowDowngrade: true);
                    $count++;
                }
            });

        return $count;
    }

    private function notify(LoyaltyLedgerService $ledger): int
    {
        $days = max(1, (int) setting('loyalty_expiry_reminder_days', 30));
        $count = 0;

        LoyaltyTransaction::query()
            ->selectRaw('customer_id, country_id, DATE(expires_at) AS expires_on, SUM(remaining_points) AS points')
            ->where('status', LoyaltyTransaction::STATUS_AVAILABLE)
            ->where('remaining_points', '>', 0)
            ->whereBetween('expires_at', [now(), now()->addDays($days)->endOfDay()])
            ->groupBy('customer_id', 'country_id', 'expires_on')
            ->get()
            ->each(function ($row) use (&$count) {
                $onceKey = "loyalty:expiry-reminder:{$row->customer_id}:{$row->country_id}:{$row->expires_on}";
                if (! Cache::add($onceKey, true, now()->addDays(40))) {
                    return;
                }
                $customer = Customer::find($row->customer_id);
                $customer?->notify(new LoyaltyPointsExpiring((float) $row->points, (string) $row->expires_on, $customer->id));
                $count++;
            });

        return $count;
    }
}
