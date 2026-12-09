<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Client item 8 (2026-12-09): countries the vendor ships to besides its own
     * country (own country is always implied). Null = domestic only.
     */
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->json('ship_to_country_ids')->nullable()->after('country_id');
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn('ship_to_country_ids');
        });
    }
};
