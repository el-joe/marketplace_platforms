<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('fbn_inbound_fee_settings', function (Blueprint $table) {
            // NW-16: optional one-off free period (from → to, inclusive) on top of the monthly free window.
            $table->boolean('free_period_enabled')->default(false)->after('free_window_date');
            $table->date('free_period_from')->nullable()->after('free_period_enabled');
            $table->date('free_period_to')->nullable()->after('free_period_from');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fbn_inbound_fee_settings', function (Blueprint $table) {
            $table->dropColumn(['free_period_enabled', 'free_period_from', 'free_period_to']);
        });
    }
};
