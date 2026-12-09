<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nawy loyalty at vendor shops (in person): the admin switches it on per vendor; the vendor's shop is a `stores`
 * row with vendor_id, and its sales are `store_sales` rung up by a vendor team member (no POS shift / cashier),
 * so those two columns become nullable. vendor_loyalty_credit is what the platform owes the vendor for the points
 * the customer spent; vendor_payout_id marks the payout that settled it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('vendors', 'loyalty_instore_enabled')) {
            Schema::table('vendors', function (Blueprint $table) {
                $table->boolean('loyalty_instore_enabled')->default(false);
            });
        }

        Schema::table('store_sales', function (Blueprint $table) {
            $table->uuid('store_shift_id')->nullable()->change();
            $table->uuid('store_staff_id')->nullable()->change();
        });

        if (! Schema::hasColumn('store_sales', 'vendor_admin_id')) {
            Schema::table('store_sales', function (Blueprint $table) {
                $table->uuid('vendor_admin_id')->nullable()->after('store_staff_id');
                $table->decimal('vendor_loyalty_credit', 19, 4)->default(0)->after('points_discount');
                $table->uuid('vendor_payout_id')->nullable()->after('vendor_loyalty_credit')->index();
            });
        }
    }

    public function down(): void
    {
        // store_shift_id / store_staff_id stay nullable: vendor sales may already hold nulls.
        Schema::table('store_sales', function (Blueprint $table) {
            $table->dropIndex(['vendor_payout_id']);
            $table->dropColumn(['vendor_admin_id', 'vendor_loyalty_credit', 'vendor_payout_id']);
        });
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn('loyalty_instore_enabled');
        });
    }
};
