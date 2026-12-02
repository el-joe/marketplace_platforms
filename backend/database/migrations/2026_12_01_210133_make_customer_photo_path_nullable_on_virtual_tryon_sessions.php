<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer try-on photos are deleted after processing and by the retention purge, so the stored path
 * must be able to become NULL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('virtual_tryon_sessions', function (Blueprint $table) {
            $table->string('customer_photo_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('virtual_tryon_sessions', function (Blueprint $table) {
            $table->string('customer_photo_path')->nullable(false)->change();
        });
    }
};
