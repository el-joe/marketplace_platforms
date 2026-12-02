<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** M1-02: remember exactly which warehouse rows an in-store line took stock from, to restock them on refund/void. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('store_sale_items', 'stock_allocations')) {
            Schema::table('store_sale_items', function (Blueprint $table) {
                $table->json('stock_allocations')->nullable()->after('warehouse_inventory_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('store_sale_items', 'stock_allocations')) {
            Schema::table('store_sale_items', function (Blueprint $table) {
                $table->dropColumn('stock_allocations');
            });
        }
    }
};
