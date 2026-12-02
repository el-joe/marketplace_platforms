<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M2-22: product-link / barcode commission rules per section.
 * - product_link_commission_rules: category_type (product | classified) + category_id (NULL = the country default,
 *   today's row). The one-rule-per-country unique index is replaced by a plain composite index (uniqueness of
 *   country + type + section is enforced by the admin controller).
 * - share_link_clicks: persistent click / scan log of share links and barcodes (stats; attribution still uses cache).
 * - classified_listings.barcode_version: 2 = the barcode opens the tracked storefront link.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('product_link_commission_rules', 'category_id')) {
            Schema::table('product_link_commission_rules', function (Blueprint $table) {
                $table->string('category_type', 20)->default('product')->after('country_id');
                $table->uuid('category_id')->nullable()->after('category_type');
                $table->index(['country_id', 'category_type', 'category_id', 'is_active'], 'plcr_country_section_index');
            });
        }

        $hasUnique = collect(DB::select('SHOW INDEX FROM product_link_commission_rules'))
            ->contains(fn ($i) => $i->Key_name === 'product_link_commission_rules_country_id_unique');
        if ($hasUnique) {
            Schema::table('product_link_commission_rules', function (Blueprint $table) {
                $table->dropUnique('product_link_commission_rules_country_id_unique');
            });
        }

        if (! Schema::hasTable('share_link_clicks')) {
            Schema::create('share_link_clicks', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('subject_type', 30); // vendor_listing | classified_listing | vendor | product
                $table->uuid('subject_id');
                $table->string('owner_type', 30)->nullable(); // vendor | marketer | platform
                $table->uuid('owner_id')->nullable();
                $table->uuid('country_id')->nullable();
                $table->string('category_type', 20)->nullable();
                $table->uuid('category_id')->nullable();
                $table->string('channel', 10)->default('link'); // link | qr
                $table->uuid('platform_promo_link_id')->nullable();
                $table->string('session_id_hash', 64)->nullable();
                $table->timestamp('created_at')->nullable();

                $table->index(['subject_type', 'subject_id']);
                $table->index('platform_promo_link_id');
                $table->index(['country_id', 'category_type', 'created_at']);
            });
        }

        if (! Schema::hasColumn('classified_listings', 'barcode_version')) {
            Schema::table('classified_listings', function (Blueprint $table) {
                $table->unsignedSmallInteger('barcode_version')->default(1)->after('barcode_path');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('share_link_clicks');
        Schema::table('classified_listings', fn (Blueprint $table) => $table->dropColumn('barcode_version'));
        Schema::table('product_link_commission_rules', function (Blueprint $table) {
            $table->dropIndex('plcr_country_section_index');
            $table->dropColumn(['category_type', 'category_id']);
        });
    }
};
