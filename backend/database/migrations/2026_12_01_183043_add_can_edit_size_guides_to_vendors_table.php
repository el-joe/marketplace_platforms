<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin-controlled permission for a vendor to change the values of the standard
 * (abaya) size chart. Defaults to true so existing vendors keep their current
 * ability to edit their size guides until an admin withdraws it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->boolean('can_edit_size_guides')->default(true)->after('external_api_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn('can_edit_size_guides');
        });
    }
};
