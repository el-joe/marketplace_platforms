<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Client item 14 (2026-12-09): vendors and marketers fill the admin product form; the full
     * structured submission (variants, specifications, highlights, image ids…) is kept here and
     * turned into the catalog product on approval.
     */
    public function up(): void
    {
        Schema::table('product_requests', function (Blueprint $table) {
            $table->json('payload')->nullable()->after('images');
        });
    }

    public function down(): void
    {
        Schema::table('product_requests', function (Blueprint $table) {
            $table->dropColumn('payload');
        });
    }
};
