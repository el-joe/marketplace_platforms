<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * M1-02: in-store sales post to the money ledger (instore_cash / instore_card, the points-paid share to
 * loyalty_redemption_expense) and move stock (inventory_movements.reference_type store_sale / store_refund).
 * The current enum values are read from the database and only the missing ones are appended, so values added by
 * other migrations are never dropped. MySQL only (enum columns); other drivers store these as strings already.
 */
return new class extends Migration
{
    /** @var array<string, array<int, string>> "table.column" => values to add */
    private const ADDITIONS = [
        'ledger_entries.account_type' => ['instore_cash', 'instore_card', 'loyalty_redemption_expense'],
        'inventory_movements.reference_type' => ['store_sale', 'store_refund'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (self::ADDITIONS as $target => $additions) {
            [$table, $column] = explode('.', $target);
            $definition = DB::selectOne("SHOW COLUMNS FROM `{$table}` WHERE Field = ?", [$column]);
            if (! $definition || ! str_starts_with((string) $definition->Type, 'enum(')) {
                continue;
            }

            preg_match_all("/'((?:[^'\\\\]|\\\\.)*)'/", (string) $definition->Type, $matches);
            $values = $matches[1];
            $missing = array_values(array_diff($additions, $values));
            if ($missing === []) {
                continue;
            }

            $all = array_merge($values, $missing);
            $enum = "enum('".implode("','", $all)."')";
            $nullable = $definition->Null === 'YES' ? 'NULL' : 'NOT NULL';
            $default = $definition->Default !== null ? " DEFAULT '".$definition->Default."'" : '';

            DB::statement("ALTER TABLE `{$table}` MODIFY `{$column}` {$enum} {$nullable}{$default}");
        }
    }

    public function down(): void
    {
        // Additive only: values may already be referenced by ledger/stock rows.
    }
};
