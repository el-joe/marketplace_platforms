<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M1-01: cart upsell of Nawy Options (the platform's own admin listings).
 *  - cart_upsell_settings: one row per country (on/off, title AR/EN, max items).
 *  - cart_upsell_items: the admin-picked admin listings per country, ordered and scheduled.
 *  - cart_upsell_events: "added to cart from the strip" events, for the admin report.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cart_upsell_settings')) {
            Schema::create('cart_upsell_settings', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('country_id')->unique()->constrained('countries')->cascadeOnDelete();
                $table->boolean('is_enabled')->default(true);
                $table->string('title_en', 120)->nullable();
                $table->string('title_ar', 120)->nullable();
                $table->string('subtitle_en', 200)->nullable();
                $table->string('subtitle_ar', 200)->nullable();
                $table->unsignedTinyInteger('max_items')->default(12);
                $table->foreignUuid('updated_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('cart_upsell_items')) {
            Schema::create('cart_upsell_items', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('country_id')->constrained('countries')->cascadeOnDelete();
                $table->foreignUuid('admin_listing_id')->constrained('admin_listings')->cascadeOnDelete();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->string('badge_en', 40)->nullable();
                $table->string('badge_ar', 40)->nullable();
                $table->foreignUuid('created_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
                $table->timestamps();

                $table->unique(['country_id', 'admin_listing_id']);
                $table->index(['country_id', 'is_active', 'sort_order']);
            });
        }

        if (! Schema::hasTable('cart_upsell_events')) {
            Schema::create('cart_upsell_events', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('country_id')->constrained('countries')->cascadeOnDelete();
                $table->foreignUuid('admin_listing_id')->constrained('admin_listings')->cascadeOnDelete();
                $table->foreignUuid('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $table->string('session_id', 100)->nullable();
                $table->string('event', 20)->default('add')->comment('add');
                $table->timestamp('created_at')->nullable();

                $table->index(['admin_listing_id', 'event']);
                $table->index(['customer_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_upsell_events');
        Schema::dropIfExists('cart_upsell_items');
        Schema::dropIfExists('cart_upsell_settings');
    }
};
