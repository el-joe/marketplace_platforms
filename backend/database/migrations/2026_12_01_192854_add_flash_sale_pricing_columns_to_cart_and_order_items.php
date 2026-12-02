<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Client note M2-16 / D-05: live flash sales charge their flash price.
 *
 * - cart_items / order_items remember which flash-sale submission priced the line
 *   (null = regular price), so checkout, commission and vendor statements can tell
 *   campaign lines apart.
 * - flash_sale_orders records how much of each sale was given back by a cancellation,
 *   refund or return (released_quantity / released_at), so quantity_sold is released
 *   exactly once, and discount_amount becomes a decimal per-unit money column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->char('flash_sale_submission_id', 36)->nullable()->after('marketer_listing_id')->index();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->char('flash_sale_id', 36)->nullable()->after('marketer_campaign_invitation_id')->index();
            $table->char('flash_sale_submission_id', 36)->nullable()->after('flash_sale_id')->index();
        });

        Schema::table('flash_sale_orders', function (Blueprint $table) {
            $table->decimal('discount_amount', 19, 4)->default(0)->change();
            $table->unsignedInteger('released_quantity')->default(0)->after('discount_amount');
            $table->timestamp('released_at')->nullable()->after('released_quantity');
            $table->index('flash_sale_submission_id');
            $table->unique('order_item_id');
        });
    }

    public function down(): void
    {
        Schema::table('flash_sale_orders', function (Blueprint $table) {
            $table->dropUnique(['order_item_id']);
            $table->dropIndex(['flash_sale_submission_id']);
            $table->dropColumn(['released_quantity', 'released_at']);
            $table->bigInteger('discount_amount')->change();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex(['flash_sale_submission_id']);
            $table->dropIndex(['flash_sale_id']);
            $table->dropColumn(['flash_sale_id', 'flash_sale_submission_id']);
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropIndex(['flash_sale_submission_id']);
            $table->dropColumn('flash_sale_submission_id');
        });
    }
};
