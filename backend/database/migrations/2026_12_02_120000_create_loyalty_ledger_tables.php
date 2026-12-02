<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M1-02 phase 1: the loyalty engine. One program per country (earn rate, point value, redemption limits, expiry),
 * tiers and bonus rules per country, and an append-only points ledger with earn "lots" (FIFO consumption, exact
 * expiry, exact reversal). customers.loyalty_points stays as the cached available balance so every existing reader
 * keeps working; App\Services\Loyalty\LoyaltyLedgerService is the only writer.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('loyalty_programs')) {
            Schema::create('loyalty_programs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('country_id')->unique()->constrained('countries')->cascadeOnDelete();
                $table->boolean('is_enabled')->default(true);
                $table->decimal('earn_points_per_unit', 10, 4)->default(0.1);
                $table->decimal('instore_earn_points_per_unit', 10, 4)->default(0.1);
                $table->decimal('point_value', 19, 4)->default(0.05);
                $table->unsignedInteger('min_redeem_points')->default(500);
                $table->unsignedTinyInteger('max_redeem_pct')->default(30);
                $table->unsignedSmallInteger('pending_days_online')->default(0);
                $table->unsignedSmallInteger('pending_days_instore')->default(0);
                $table->unsignedSmallInteger('expiry_months')->nullable()->default(12);
                $table->string('rounding', 10)->default('floor');
                $table->decimal('signup_bonus', 12, 2)->default(0);
                $table->decimal('referral_bonus', 12, 2)->default(0);
                $table->decimal('referee_bonus', 12, 2)->default(0);
                $table->decimal('daily_earn_cap_points', 12, 2)->nullable();
                $table->decimal('instore_otp_above_amount', 19, 4)->nullable();
                $table->boolean('allow_vendor_stores')->default(false);
                $table->boolean('charge_commission_instore')->default(false);
                $table->foreignUuid('updated_by_admin_id')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('loyalty_tiers')) {
            Schema::create('loyalty_tiers', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('country_id')->constrained('countries')->cascadeOnDelete();
                $table->string('code', 30);
                $table->string('name_en', 60);
                $table->string('name_ar', 60);
                $table->decimal('min_qualifying_points', 12, 2)->default(0);
                $table->decimal('earn_multiplier', 4, 2)->default(1);
                $table->text('benefits_en')->nullable();
                $table->text('benefits_ar')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->string('badge_color', 9)->default('#F8B200');
                $table->timestamps();

                $table->unique(['country_id', 'code']);
            });
        }

        if (! Schema::hasTable('loyalty_earn_rules')) {
            Schema::create('loyalty_earn_rules', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('country_id')->constrained('countries')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('channel', 10)->default('both');
                $table->string('target_type', 10)->default('all');
                $table->uuid('target_id')->nullable();
                $table->decimal('multiplier', 4, 2)->nullable();
                $table->decimal('bonus_points', 12, 2)->nullable();
                $table->decimal('min_spend', 19, 4)->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('priority')->default(0);
                $table->timestamps();

                $table->index(['country_id', 'is_active']);
            });
        }

        if (! Schema::hasTable('loyalty_transactions')) {
            Schema::create('loyalty_transactions', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignUuid('country_id')->constrained('countries');
                $table->string('type', 20);
                $table->string('status', 10)->default('available');
                $table->decimal('points', 12, 2);
                $table->decimal('remaining_points', 12, 2)->default(0);
                $table->decimal('balance_after', 12, 2)->default(0);
                $table->decimal('base_amount', 19, 4)->nullable();
                $table->char('currency', 3)->nullable();
                $table->string('source_type', 30)->nullable();
                $table->uuid('source_id')->nullable();
                $table->uuid('related_transaction_id')->nullable();
                $table->timestamp('available_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->string('channel', 10)->default('system');
                $table->uuid('store_id')->nullable();
                $table->string('created_by_type', 20)->nullable();
                $table->uuid('created_by_id')->nullable();
                $table->string('note', 500)->nullable();
                $table->string('idempotency_key', 191)->unique();
                $table->timestamps();

                $table->index(['customer_id', 'created_at']);
                $table->index(['customer_id', 'country_id', 'status']);
                $table->index(['status', 'available_at']);
                $table->index(['expires_at', 'remaining_points']);
                $table->index(['source_type', 'source_id']);
            });
        }

        if (! Schema::hasTable('loyalty_redemption_allocations')) {
            Schema::create('loyalty_redemption_allocations', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('redeem_transaction_id')->constrained('loyalty_transactions')->cascadeOnDelete();
                $table->foreignUuid('earn_transaction_id')->constrained('loyalty_transactions')->cascadeOnDelete();
                $table->decimal('points', 12, 2);
                $table->decimal('restored_points', 12, 2)->default(0);
                $table->timestamps();
            });
        }

        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'loyalty_points_pending')) {
                $table->decimal('loyalty_points_pending', 12, 2)->default(0)->after('loyalty_points');
            }
            if (! Schema::hasColumn('customers', 'loyalty_qualifying_points')) {
                $table->decimal('loyalty_qualifying_points', 12, 2)->default(0)->after('loyalty_points_pending');
            }
            if (! Schema::hasColumn('customers', 'loyalty_tier_id')) {
                $table->uuid('loyalty_tier_id')->nullable()->after('loyalty_qualifying_points');
            }
            if (! Schema::hasColumn('customers', 'loyalty_member_since')) {
                $table->timestamp('loyalty_member_since')->nullable()->after('loyalty_tier_id');
            }
            if (! Schema::hasColumn('customers', 'loyalty_member_number')) {
                $table->string('loyalty_member_number', 20)->nullable()->unique()->after('loyalty_member_since');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            foreach (['loyalty_member_number', 'loyalty_member_since', 'loyalty_tier_id', 'loyalty_qualifying_points', 'loyalty_points_pending'] as $column) {
                if (Schema::hasColumn('customers', $column)) {
                    if ($column === 'loyalty_member_number') {
                        $table->dropUnique(['loyalty_member_number']);
                    }
                    $table->dropColumn($column);
                }
            }
        });
        Schema::dropIfExists('loyalty_redemption_allocations');
        Schema::dropIfExists('loyalty_transactions');
        Schema::dropIfExists('loyalty_earn_rules');
        Schema::dropIfExists('loyalty_tiers');
        Schema::dropIfExists('loyalty_programs');
    }
};
