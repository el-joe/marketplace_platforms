<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * BrandShippingSeeder used to write shipping rates in cents (1500 = 15.00) while the money columns are
 * DECIMAL amounts since 2026_10_13_200001, so seeded rates read 100× too high (15 AED became 1,500 AED,
 * COD fee 2 became 200). This repairs ONLY rows whose values exactly match the old seeded cents matrix
 * (rates entered by admins are left alone), dividing every money column by 100. Run --dry-run first.
 */
class FixSeededCentsShippingRates extends Command
{
    protected $signature = 'shipping:fix-seeded-cents-rates {--dry-run : List the rows that would be repaired without changing them}';

    protected $description = 'Divide by 100 the shipping rates that were seeded in cents (exact seeder values only)';

    /** Old seeded rows: [base_fee, rate_per_kg, free_shipping_threshold] in cents, cod_extra_fee 200. */
    private const SEEDED_CENTS = [
        [1500, 500, 20000],
        [2500, 1000, 50000],
        [3500, 1500, null],
        [1000, 300, 15000],
        [500, 0, null],
    ];

    private const MONEY_COLUMNS = ['base_fee', 'rate_per_kg', 'free_shipping_threshold', 'cod_extra_fee', 'carrier_rate', 'carrier_rate_per_kg'];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $candidates = DB::table('shipping_rates')
            ->where('cod_extra_fee', 200)
            ->get()
            ->filter(function ($row) {
                foreach (self::SEEDED_CENTS as [$base, $perKg, $free]) {
                    if ((float) $row->base_fee === (float) $base
                        && (float) $row->rate_per_kg === (float) $perKg
                        && ($free === null ? $row->free_shipping_threshold === null : (float) $row->free_shipping_threshold === (float) $free)) {
                        return true;
                    }
                }

                return false;
            });

        $this->info(($dryRun ? '[dry-run] ' : '')."{$candidates->count()} seeded shipping rate(s) match the old cents values.");

        if ($dryRun || $candidates->isEmpty()) {
            return self::SUCCESS;
        }

        DB::transaction(function () use ($candidates) {
            foreach ($candidates as $row) {
                $updates = ['updated_at' => now()];
                foreach (self::MONEY_COLUMNS as $column) {
                    if (property_exists($row, $column) && $row->{$column} !== null) {
                        $updates[$column] = round((float) $row->{$column} / 100, 4);
                    }
                }
                DB::table('shipping_rates')->where('id', $row->id)->where('cod_extra_fee', 200)->update($updates);
            }
        });

        $this->info("Repaired {$candidates->count()} rate(s); re-running finds nothing to change.");

        return self::SUCCESS;
    }
}
