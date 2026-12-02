<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M2-06: marketing fees "all except".
 * - marketing_fee_country_settings (fixed part): which fulfillment types (FBM / FBN / FBP) and which verticals
 *   (classified / travel) it applies to. Default "all" = today's behaviour.
 * - marketing_fee_category_settings (variable part): an excluded row returns 0 and stops the ancestor fallback.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketing_fee_country_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('marketing_fee_country_settings', 'applies_to_mode')) {
                $table->string('applies_to_mode', 20)->default('all')->after('fixed_percentage');
                $table->json('applies_to_types')->nullable()->after('applies_to_mode');
                $table->json('applies_to_verticals')->nullable()->after('applies_to_types');
            }
        });

        Schema::table('marketing_fee_category_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('marketing_fee_category_settings', 'is_excluded')) {
                $table->boolean('is_excluded')->default(false)->after('percentage');
            }
        });
    }

    public function down(): void
    {
        Schema::table('marketing_fee_country_settings', function (Blueprint $table) {
            $table->dropColumn(['applies_to_mode', 'applies_to_types', 'applies_to_verticals']);
        });
        Schema::table('marketing_fee_category_settings', function (Blueprint $table) {
            $table->dropColumn('is_excluded');
        });
    }
};
