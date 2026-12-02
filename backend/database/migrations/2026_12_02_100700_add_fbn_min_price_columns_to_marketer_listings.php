<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M2-07 follow-up: marketer FBN listings respect the FBN minimum price too («من البائع او المسوق»). Same flags as
 * vendor_listings; vendor_covers_delivery here means "the listing owner (marketer) covers delivery", the column name
 * ShippingFeeCalculator already reads.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('marketer_listings', 'fbn_below_min')) {
            return;
        }

        Schema::table('marketer_listings', function (Blueprint $table) {
            $table->boolean('vendor_covers_delivery')->default(false)->comment('Listing owner covers delivery (M2-07)');
            $table->boolean('fbn_below_min')->default(false);
            $table->decimal('fbn_min_price_snapshot', 19, 4)->nullable();
            $table->uuid('fbn_min_rule_id')->nullable();
            $table->timestamp('fbn_below_min_accepted_at')->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('marketer_listings', 'fbn_below_min')) {
            Schema::table('marketer_listings', fn (Blueprint $table) => $table->dropColumn(['vendor_covers_delivery', 'fbn_below_min', 'fbn_min_price_snapshot', 'fbn_min_rule_id', 'fbn_below_min_accepted_at']));
        }
    }
};
