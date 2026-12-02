<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * X-04: a category merged into another (admin merge tool) is soft-deleted and remembers its
 * target, so its old storefront slug keeps resolving and redirects to the canonical category.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('categories', 'merged_into_id')) {
            return;
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->char('merged_into_id', 36)->nullable()->after('parent_id')->index();
            $table->timestamp('merged_at')->nullable()->after('merged_into_id');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['merged_into_id']);
            $table->dropColumn(['merged_into_id', 'merged_at']);
        });
    }
};
