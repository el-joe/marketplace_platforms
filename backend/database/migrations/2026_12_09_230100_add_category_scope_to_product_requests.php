<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Client item 13 (2026-12-09): product section the requester chose (general | global),
     * turned into a ProductCategoryPlacement on approval when the primary category lacks it.
     */
    public function up(): void
    {
        Schema::table('product_requests', function (Blueprint $table) {
            $table->string('category_scope', 20)->nullable()->after('category_id');
        });
    }

    public function down(): void
    {
        Schema::table('product_requests', function (Blueprint $table) {
            $table->dropColumn('category_scope');
        });
    }
};
