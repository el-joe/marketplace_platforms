<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M2-20: Nawy (admin) promotes a vendor's store or product with a tracked link / QR code and earns a platform
 * promotion fee (per country x section rule) on the sales it brings. M2-02 shares the ledger enum extension.
 *
 * - platform_promo_links, platform_promotion_fee_rules (new)
 * - order_items: platform_promo_link_id, platform_promotion_fee, platform_promotion_fee_snapshot
 * - sub_orders: platform_promotion_fee (already deducted from vendor_payout)
 * - ledger_entries.account_type += platform_promotion_fee, marketer_incentive_expense (appended to the live list)
 * - setting marketers / platform_promo_attribution_days (default 7)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_promo_links')) {
            Schema::create('platform_promo_links', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('country_id')->constrained('countries');
                $table->string('subject_type', 30); // vendor | vendor_listing
                $table->uuid('subject_id');
                $table->uuid('vendor_id')->nullable()->index();
                $table->string('label', 150);
                $table->string('channel', 20)->default('social'); // social | print | ads | other
                $table->string('token', 40)->unique();
                $table->string('qr_code_path')->nullable();
                $table->uuid('created_by_admin_id')->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['subject_type', 'subject_id']);
            });
        }

        if (! Schema::hasTable('platform_promotion_fee_rules')) {
            Schema::create('platform_promotion_fee_rules', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('country_id')->constrained('countries');
                $table->string('category_type', 20)->default('product');
                $table->uuid('category_id')->nullable();
                $table->string('fee_type', 10)->default('percent'); // percent | fixed | both
                $table->decimal('fee_percent', 8, 4)->default(0);
                $table->decimal('fee_fixed', 12, 4)->default(0);
                $table->boolean('is_active')->default(true);
                $table->uuid('updated_by_admin_id')->nullable();
                $table->timestamps();

                $table->index(['country_id', 'category_type', 'category_id', 'is_active'], 'ppfr_country_section_index');
            });
        }

        if (! Schema::hasColumn('order_items', 'platform_promotion_fee')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->uuid('platform_promo_link_id')->nullable()->index();
                $table->decimal('platform_promotion_fee', 12, 2)->default(0);
                $table->json('platform_promotion_fee_snapshot')->nullable();
            });
        }

        if (! Schema::hasColumn('sub_orders', 'platform_promotion_fee')) {
            Schema::table('sub_orders', function (Blueprint $table) {
                $table->decimal('platform_promotion_fee', 12, 2)->default(0);
            });
        }

        $this->extendLedgerAccountTypes(['platform_promotion_fee', 'marketer_incentive_expense']);

        Setting::firstOrCreate(
            ['key' => 'platform_promo_attribution_days'],
            ['value' => 7, 'category' => 'marketer', 'description' => 'Nawy promotion links: days a click stays attributed (the newest of marketer link, vendor link and Nawy link wins).', 'is_encrypted' => 0, 'is_public' => 0]
        );
        Cache::forget('setting:platform_promo_attribution_days');
        Cache::forget('settings:marketer');
    }

    /** Append values to the live enum (other streams may have added their own: never rewrite the list from memory). */
    private function extendLedgerAccountTypes(array $values): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $column = DB::selectOne("SHOW COLUMNS FROM ledger_entries WHERE Field = 'account_type'");
        if (! $column || ! preg_match('/^enum\((.*)\)$/i', $column->Type, $m)) {
            return;
        }

        $current = str_getcsv($m[1], ',', "'");
        $missing = array_values(array_diff($values, $current));
        if ($missing === []) {
            return;
        }

        $list = implode(',', array_map(fn ($v) => "'".str_replace("'", "''", $v)."'", array_merge($current, $missing)));
        DB::statement("ALTER TABLE ledger_entries MODIFY account_type ENUM({$list}) NOT NULL");
    }

    public function down(): void
    {
        Setting::where('key', 'platform_promo_attribution_days')->delete();
        Schema::table('sub_orders', fn (Blueprint $table) => $table->dropColumn('platform_promotion_fee'));
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn(['platform_promo_link_id', 'platform_promotion_fee', 'platform_promotion_fee_snapshot']));
        Schema::dropIfExists('platform_promotion_fee_rules');
        Schema::dropIfExists('platform_promo_links');
    }
};
