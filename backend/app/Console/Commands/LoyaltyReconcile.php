<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\LoyaltyTransaction;
use Illuminate\Console\Command;

/**
 * M1-02 acceptance check: for every customer, SUM(available ledger points) = customers.loyalty_points and the open
 * lots never exceed the balance. Read-only; prints the mismatches and exits non-zero when any exist.
 */
class LoyaltyReconcile extends Command
{
    protected $signature = 'loyalty:reconcile';

    protected $description = 'Compare the loyalty ledger with the cached customer balances (read-only)';

    public function handle(): int
    {
        $ledger = LoyaltyTransaction::query()
            ->selectRaw("customer_id, SUM(CASE WHEN status = 'available' THEN points ELSE 0 END) AS available")
            ->selectRaw("SUM(CASE WHEN status = 'available' AND remaining_points > 0 THEN remaining_points ELSE 0 END) AS lots")
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');

        $problems = [];
        Customer::where('loyalty_points', '!=', 0)->orWhereIn('id', $ledger->keys())
            ->select(['id', 'loyalty_points'])
            ->chunkById(500, function ($customers) use ($ledger, &$problems) {
                foreach ($customers as $customer) {
                    $row = $ledger->get($customer->id);
                    $available = round((float) ($row->available ?? 0), 2);
                    $lots = round((float) ($row->lots ?? 0), 2);
                    if (abs($available - (float) $customer->loyalty_points) >= 0.01 || $lots - max(0, $available) >= 0.01) {
                        $problems[] = [$customer->id, (float) $customer->loyalty_points, $available, $lots];
                    }
                }
            });

        if ($problems === []) {
            $this->info('Loyalty ledger reconciles with every customer balance.');

            return self::SUCCESS;
        }

        $this->table(['customer', 'cached balance', 'ledger available', 'open lots'], $problems);
        $this->warn(count($problems).' mismatch(es). Before go-live, run loyalty:open-balances.');

        return self::FAILURE;
    }
}
