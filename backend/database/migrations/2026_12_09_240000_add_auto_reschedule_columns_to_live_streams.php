<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Item 21: broadcaster heartbeat + automatic rescheduling of dropped / missed live streams.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('live_streams', function (Blueprint $table) {
            $table->timestamp('last_heartbeat_at')->nullable()->after('ended_at');
            $table->timestamp('last_interrupted_at')->nullable()->after('last_heartbeat_at');
            $table->unsignedSmallInteger('reschedule_count')->default(0)->after('last_interrupted_at');
        });
    }

    public function down(): void
    {
        Schema::table('live_streams', function (Blueprint $table) {
            $table->dropColumn(['last_heartbeat_at', 'last_interrupted_at', 'reschedule_count']);
        });
    }
};
