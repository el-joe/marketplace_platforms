<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * M2-02: tiered gamification for marketers (challenges).
 * - marketer_challenges: per country (one currency) and period, eligible marketer types, category scope.
 * - marketer_challenge_tiers: per category (NULL = default), from/to units, % rate, per-unit amount, fixed bonus,
 *   homepage feature days.
 * - marketer_challenge_awards: settlement result per marketer x category bucket, with a unit-level breakdown.
 * - homepage_featured_marketers: storefront "featured marketers" (challenge reward or manual).
 * - setting marketer / marketer_challenge_settle_after_days (default 30): days after the end before settlement.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('marketer_challenges')) {
            Schema::create('marketer_challenges', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('country_id')->constrained('countries');
                $table->string('currency', 3);
                $table->string('name_ar');
                $table->string('name_en');
                $table->text('description_ar')->nullable();
                $table->text('description_en')->nullable();
                $table->timestamp('starts_at');
                $table->timestamp('ends_at');
                $table->json('marketer_types')->nullable();
                $table->string('category_scope_mode', 20)->default('all');
                $table->json('category_ids')->nullable();
                $table->string('status', 20)->default('draft'); // draft | active | settled | cancelled
                $table->timestamp('settle_after_at')->nullable();
                $table->timestamp('settled_at')->nullable();
                $table->decimal('max_award_per_marketer', 12, 2)->nullable();
                $table->uuid('created_by_admin_id')->nullable();
                $table->timestamps();

                $table->index(['country_id', 'status', 'starts_at', 'ends_at']);
            });
        }

        if (! Schema::hasTable('marketer_challenge_tiers')) {
            Schema::create('marketer_challenge_tiers', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('marketer_challenge_id')->constrained('marketer_challenges')->cascadeOnDelete();
                $table->uuid('category_id')->nullable();
                $table->unsignedInteger('from_units');
                $table->unsignedInteger('to_units')->nullable();
                $table->decimal('commission_rate_pct', 5, 2)->nullable();
                $table->decimal('per_unit_bonus_amount', 12, 2)->nullable();
                $table->decimal('fixed_bonus_amount', 12, 2)->nullable();
                $table->unsignedSmallInteger('homepage_feature_days')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['marketer_challenge_id', 'category_id']);
            });
        }

        if (! Schema::hasTable('marketer_challenge_awards')) {
            Schema::create('marketer_challenge_awards', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('marketer_challenge_id')->constrained('marketer_challenges')->cascadeOnDelete();
                $table->uuid('marketer_id')->index();
                $table->uuid('category_id')->nullable();
                $table->unsignedInteger('units_counted')->default(0);
                $table->uuid('tier_id')->nullable();
                $table->decimal('rate_uplift_amount', 12, 2)->default(0);
                $table->decimal('per_unit_bonus_amount', 12, 2)->default(0);
                $table->decimal('fixed_bonus_amount', 12, 2)->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->decimal('clawed_back_amount', 12, 2)->default(0);
                $table->string('currency', 3);
                $table->string('status', 20)->default('credited'); // credited | reversed
                $table->uuid('wallet_tx_id')->nullable();
                $table->json('calculation')->nullable();
                $table->timestamps();

                $table->unique(['marketer_challenge_id', 'marketer_id', 'category_id'], 'mca_unique_bucket');
            });
        }

        if (! Schema::hasTable('homepage_featured_marketers')) {
            Schema::create('homepage_featured_marketers', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('country_id')->constrained('countries');
                $table->uuid('marketer_id')->index();
                $table->timestamp('starts_at');
                $table->timestamp('ends_at');
                $table->string('source_type', 20)->default('manual'); // challenge | manual
                $table->uuid('source_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['country_id', 'is_active', 'starts_at', 'ends_at'], 'hfm_live_index');
            });
        }

        Setting::firstOrCreate(
            ['key' => 'marketer_challenge_settle_after_days'],
            ['value' => 30, 'category' => 'marketer', 'description' => 'Marketer challenges: days after a challenge ends before it is settled (covers the return window). Only delivered sales past their return window count.', 'is_encrypted' => 0, 'is_public' => 0]
        );
        Cache::forget('setting:marketer_challenge_settle_after_days');
        Cache::forget('settings:marketer');
    }

    public function down(): void
    {
        Setting::where('key', 'marketer_challenge_settle_after_days')->delete();
        Schema::dropIfExists('homepage_featured_marketers');
        Schema::dropIfExists('marketer_challenge_awards');
        Schema::dropIfExists('marketer_challenge_tiers');
        Schema::dropIfExists('marketer_challenges');
    }
};
