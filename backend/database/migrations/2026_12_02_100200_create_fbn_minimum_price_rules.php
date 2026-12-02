<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M2-07: FBN minimum mandatory price.
 *
 *  - fbn_minimum_price_rules: per country, optionally per category (inherited by sub-categories; a null category is the
 *    country default). policy: reject (default — the client's suggested answer) or vendor_pays_delivery (the listing is
 *    accepted and the vendor bears the delivery fee of each order, computed for the customer's zone by the existing
 *    vendor_covers_delivery → ShippingFeeCalculator flow).
 *  - vendor_listings: the system flag set when the vendor accepted to pay delivery (fbn_below_min), the minimum and rule
 *    at that time, and the acknowledgement timestamp. vendor_covers_delivery is switched on together with the flag.
 *  - sub_orders.vendor_delivery_charge_reason: labels the statement line (fbn_below_min); the amount stays in
 *    vendor_contribution_amount.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fbn_minimum_price_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('country_id')->constrained('countries')->cascadeOnDelete();
            $table->foreignUuid('category_id')->nullable()->constrained('categories')->cascadeOnDelete();
            $table->decimal('min_price', 19, 4);
            $table->char('currency', 3);
            $table->string('policy', 30)->default('reject')->comment('reject | vendor_pays_delivery');
            $table->boolean('is_active')->default(true);
            $table->foreignUuid('updated_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();

            $table->index(['country_id', 'category_id', 'is_active']);
        });

        Schema::table('vendor_listings', function (Blueprint $table) {
            if (! Schema::hasColumn('vendor_listings', 'fbn_below_min')) {
                $table->boolean('fbn_below_min')->default(false)->after('vendor_covers_delivery');
                $table->decimal('fbn_min_price_snapshot', 19, 4)->nullable()->after('fbn_below_min');
                $table->uuid('fbn_min_rule_id')->nullable()->after('fbn_min_price_snapshot');
                $table->timestamp('fbn_below_min_accepted_at')->nullable()->after('fbn_min_rule_id');
            }
        });

        if (! Schema::hasColumn('sub_orders', 'vendor_delivery_charge_reason')) {
            Schema::table('sub_orders', function (Blueprint $table) {
                $table->string('vendor_delivery_charge_reason', 30)->nullable()
                    ->comment('M2-07: why the vendor bore the delivery fee (fbn_below_min); amount in vendor_contribution_amount');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sub_orders', 'vendor_delivery_charge_reason')) {
            Schema::table('sub_orders', fn (Blueprint $table) => $table->dropColumn('vendor_delivery_charge_reason'));
        }
        if (Schema::hasColumn('vendor_listings', 'fbn_below_min')) {
            Schema::table('vendor_listings', fn (Blueprint $table) => $table->dropColumn(['fbn_below_min', 'fbn_min_price_snapshot', 'fbn_min_rule_id', 'fbn_below_min_accepted_at']));
        }
        Schema::dropIfExists('fbn_minimum_price_rules');
    }
};
