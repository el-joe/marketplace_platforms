<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M2-25 phase 2 (follow-up): coupons, flash sales (draft / ended only), gift-card batches (no issued cards), shipping
 * methods, warehouses (no stock / active links) and admin staff accounts become soft-deletable, so deleting them sends
 * them to the admin trash bin (all as "caution": restored inactive, never auto-purged). Additive only.
 */
return new class extends Migration
{
    private const TABLES = ['coupons', 'flash_sales', 'gift_card_batches', 'shipping_methods', 'warehouses', 'admins'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, fn (Blueprint $t) => $t->softDeletes()->index());
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropSoftDeletes());
            }
        }
    }
};
