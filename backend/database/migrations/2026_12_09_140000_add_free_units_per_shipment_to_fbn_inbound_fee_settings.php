<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Client note 2 (2026-12-09): inbound shipments are free up to an admin-set unit count per shipment. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fbn_inbound_fee_settings', function (Blueprint $table) {
            $table->unsignedInteger('free_units_per_shipment')->nullable()->after('max_fee');
        });
    }

    public function down(): void
    {
        Schema::table('fbn_inbound_fee_settings', function (Blueprint $table) {
            $table->dropColumn('free_units_per_shipment');
        });
    }
};
