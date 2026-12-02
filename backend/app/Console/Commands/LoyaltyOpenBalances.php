<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\LoyaltyTransaction;
use App\Services\Loyalty\LoyaltyLedgerService;
use App\Services\Loyalty\LoyaltyProgramResolver;
use Illuminate\Console\Command;

/**
 * M1-02 go-live: write one `migration_opening` lot per customer whose cached balance (customers.loyalty_points)
 * is not yet on the ledger, so history, FIFO expiry and reconcile start from today's balances. Expiry runs from
 * the go-live date. Idempotent (one opening per customer); the owner runs it once — no hand edits of DB data.
 */
class LoyaltyOpenBalances extends Command
{
    protected $signature = 'loyalty:open-balances {--dry-run : Only list what would be written}';

    protected $description = 'Open the loyalty ledger with each customer\'s current points balance (idempotent)';

    public function handle(LoyaltyLedgerService $ledger, LoyaltyProgramResolver $programs): int
    {
        $written = 0;
        $skipped = 0;

        Customer::where('loyalty_points', '>', 0)->chunkById(200, function ($customers) use ($ledger, $programs, &$written, &$skipped) {
            foreach ($customers as $customer) {
                $onLedger = (float) LoyaltyTransaction::where('customer_id', $customer->id)->where('status', LoyaltyTransaction::STATUS_AVAILABLE)->sum('points');
                $missing = round((float) $customer->loyalty_points - $onLedger, 2);
                $countryId = $programs->countryIdForCustomer($customer);
                if ($missing <= 0 || ! $countryId || LoyaltyTransaction::where('idempotency_key', 'opening:'.$customer->id)->exists()) {
                    $skipped++;

                    continue;
                }

                $this->line("{$customer->id}: +{$missing}");
                if (! $this->option('dry-run')) {
                    $ledger->credit($customer, $countryId, $missing, [
                        'idempotency_key' => 'opening:'.$customer->id,
                        'type' => LoyaltyTransaction::TYPE_OPENING,
                        'source_type' => 'migration',
                        'channel' => LoyaltyTransaction::CHANNEL_SYSTEM,
                        'note' => 'Opening balance',
                    ]);
                }
                $written++;
            }
        });

        $this->info(($this->option('dry-run') ? '[dry run] ' : '')."Opening lots: {$written}, skipped: {$skipped}.");

        return self::SUCCESS;
    }
}
