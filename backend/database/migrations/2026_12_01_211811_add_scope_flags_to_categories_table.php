<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M1-11: where a category appears. Three independent flags (not an enum) so a category can be
 * General, Global (عالمي), Nawy Options, or any combination. Every existing row stays General
 * only, so the storefront is unchanged after the migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('categories', 'in_general')) {
            return;
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('in_general')->default(true)->after('is_visible');
            $table->boolean('in_global')->default(false)->after('in_general');
            $table->boolean('in_nawy_options')->default(false)->after('in_global');
            $table->index(['in_global', 'in_nawy_options'], 'categories_scope_flags_index');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('categories_scope_flags_index');
            $table->dropColumn(['in_general', 'in_global', 'in_nawy_options']);
        });
    }
};
