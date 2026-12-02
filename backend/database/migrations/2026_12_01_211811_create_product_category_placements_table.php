<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M1-11: extra storefront placements of a product, on top of its primary products.category_id.
 * Navigation only: commission, attributes, return window and contracts keep using the primary
 * category. `scope` records which category scope the admin placed it under.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_category_placements')) {
            return;
        }

        Schema::create('product_category_placements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignUuid('category_id')->constrained('categories')->cascadeOnDelete();
            $table->string('scope', 20)->comment('general | global | nawy_options');
            $table->integer('sort_order')->default(0);
            $table->foreignUuid('created_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();

            $table->unique(['product_id', 'category_id']);
            $table->index('category_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_category_placements');
    }
};
