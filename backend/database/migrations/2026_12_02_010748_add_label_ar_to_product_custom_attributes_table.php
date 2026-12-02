<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M2-34 QA: measurement fields had one label, so the Arabic product page showed English labels.
 * `label` stays the main (English) label; `label_ar` is the Arabic one (nullable: the storefront
 * falls back to a built-in translation of common measurement names, then to `label`).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('product_custom_attributes', 'label_ar')) {
            return;
        }

        Schema::table('product_custom_attributes', function (Blueprint $table) {
            $table->string('label_ar', 255)->nullable()->after('label');
        });
    }

    public function down(): void
    {
        Schema::table('product_custom_attributes', function (Blueprint $table) {
            $table->dropColumn('label_ar');
        });
    }
};
