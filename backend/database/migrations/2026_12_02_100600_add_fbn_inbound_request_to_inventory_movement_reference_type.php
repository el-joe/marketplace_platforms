<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * M1-04 (found while verifying): InventoryMovementReferenceType::FbnInboundRequest ('fbn_inbound_request') was missing
 * from the inventory_movements.reference_type ENUM, so receiving an FBN inbound request always failed ("Data truncated").
 * Appends the value to whatever the ENUM currently holds (other values added by other features are kept).
 */
return new class extends Migration
{
    private const VALUE = 'fbn_inbound_request';

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $values = $this->currentValues();
        if ($values === [] || in_array(self::VALUE, $values, true)) {
            return;
        }

        $values[] = self::VALUE;
        $this->setValues($values);
    }

    public function down(): void
    {
        // Additive only: the value is left in place (rows may already use it).
    }

    /** @return array<int, string> */
    private function currentValues(): array
    {
        $type = DB::selectOne("SHOW COLUMNS FROM inventory_movements WHERE Field = 'reference_type'")?->Type ?? '';
        preg_match_all("/'([^']*)'/", $type, $matches);

        return $matches[1] ?? [];
    }

    /** @param  array<int, string>  $values */
    private function setValues(array $values): void
    {
        $column = DB::selectOne("SHOW COLUMNS FROM inventory_movements WHERE Field = 'reference_type'");
        $list = implode(',', array_map(fn ($v) => DB::getPdo()->quote($v), $values));
        $null = $column->Null === 'YES' ? 'NULL' : 'NOT NULL';
        $default = $column->Default !== null ? ' DEFAULT '.DB::getPdo()->quote($column->Default) : '';

        DB::statement("ALTER TABLE inventory_movements MODIFY reference_type ENUM({$list}) {$null}{$default}");
    }
};
