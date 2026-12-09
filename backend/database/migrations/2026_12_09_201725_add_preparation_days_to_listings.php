<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-offer made-to-order lead time (e.g. tailored abayas): extra days before the item ships,
 * added on top of the shipping method's min/max delivery days.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['vendor_listings', 'admin_listings'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->unsignedSmallInteger('preparation_days')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['vendor_listings', 'admin_listings'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('preparation_days');
            });
        }
    }
};
