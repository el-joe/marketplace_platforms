<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M1-02 phases 2–3: physical stores (Nawy branches first; vendor_id kept for vendor shops later), their staff
 * (own `store_staff` guard on the pos. subdomain), shifts, sales, payments and refunds. In-store sales never touch
 * orders/sub_orders, so vendor payouts, marketer attribution and delivery stay untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stores')) {
            Schema::create('stores', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('country_id')->constrained('countries');
                $table->string('code', 20)->unique();
                $table->string('name_en', 150);
                $table->string('name_ar', 150);
                $table->foreignUuid('city_id')->nullable();
                $table->string('address_text', 500)->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->string('phone', 30)->nullable();
                $table->foreignUuid('warehouse_id')->nullable();
                $table->foreignUuid('vendor_id')->nullable();
                $table->string('timezone', 50)->nullable();
                $table->string('receipt_header_en', 500)->nullable();
                $table->string('receipt_header_ar', 500)->nullable();
                $table->string('receipt_footer_en', 500)->nullable();
                $table->string('receipt_footer_ar', 500)->nullable();
                $table->string('tax_registration_no', 50)->nullable();
                $table->unsignedInteger('sale_sequence')->default(0);
                $table->unsignedInteger('refund_sequence')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('store_staff')) {
            Schema::create('store_staff', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('name', 150);
                $table->string('phone', 30)->unique();
                $table->string('email', 150)->nullable();
                $table->string('password');
                $table->string('pin_hash')->nullable();
                $table->string('role', 20)->default('cashier');
                $table->string('status', 20)->default('active');
                $table->string('locale', 5)->nullable();
                $table->timestamp('last_login_at')->nullable();
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('store_staff_store')) {
            Schema::create('store_staff_store', function (Blueprint $table) {
                $table->foreignUuid('store_staff_id')->constrained('store_staff')->cascadeOnDelete();
                $table->foreignUuid('store_id')->constrained('stores')->cascadeOnDelete();
                $table->primary(['store_staff_id', 'store_id']);
            });
        }

        if (! Schema::hasTable('store_shifts')) {
            Schema::create('store_shifts', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('store_id')->constrained('stores');
                $table->foreignUuid('store_staff_id')->constrained('store_staff');
                $table->string('register_label', 50)->nullable();
                $table->timestamp('opened_at');
                $table->timestamp('closed_at')->nullable();
                $table->decimal('opening_cash', 19, 4)->default(0);
                $table->decimal('counted_cash', 19, 4)->nullable();
                $table->decimal('expected_cash', 19, 4)->nullable();
                $table->decimal('variance', 19, 4)->nullable();
                $table->char('currency', 3);
                $table->string('status', 10)->default('open');
                $table->foreignUuid('closed_by')->nullable();
                $table->string('close_note', 500)->nullable();
                $table->timestamps();

                $table->index(['store_id', 'status']);
            });
        }

        if (! Schema::hasTable('store_sales')) {
            Schema::create('store_sales', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('sale_number', 40)->unique();
                $table->foreignUuid('store_id')->constrained('stores');
                $table->foreignUuid('store_shift_id')->constrained('store_shifts');
                $table->foreignUuid('store_staff_id')->constrained('store_staff');
                $table->foreignUuid('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $table->foreignUuid('country_id')->constrained('countries');
                $table->char('currency', 3);
                $table->decimal('subtotal', 19, 4)->default(0);
                $table->decimal('discount_total', 19, 4)->default(0);
                $table->decimal('tax_total', 19, 4)->default(0);
                $table->decimal('total', 19, 4)->default(0);
                $table->decimal('points_earned', 12, 2)->default(0);
                $table->decimal('points_redeemed', 12, 2)->default(0);
                $table->decimal('points_discount', 19, 4)->default(0);
                $table->string('customer_identified_via', 20)->default('none');
                $table->string('status', 20)->default('completed');
                $table->foreignUuid('voided_by')->nullable();
                $table->timestamp('voided_at')->nullable();
                $table->string('void_reason', 500)->nullable();
                $table->foreignUuid('approved_by_supervisor_id')->nullable();
                $table->string('external_receipt_no', 60)->nullable();
                $table->string('receipt_sent_to', 60)->nullable();
                $table->string('idempotency_key', 100)->nullable()->unique();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();

                $table->index(['store_id', 'created_at']);
                $table->index(['customer_id', 'created_at']);
                $table->index(['status', 'created_at']);
            });
        }

        if (! Schema::hasTable('store_sale_items')) {
            Schema::create('store_sale_items', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('store_sale_id')->constrained('store_sales')->cascadeOnDelete();
                $table->foreignUuid('product_variant_id')->nullable();
                $table->foreignUuid('admin_listing_id')->nullable();
                $table->foreignUuid('warehouse_inventory_id')->nullable();
                $table->string('sku', 100)->nullable();
                $table->string('barcode', 50)->nullable();
                $table->string('description', 255);
                $table->foreignUuid('category_id')->nullable();
                $table->unsignedInteger('qty');
                $table->decimal('unit_price', 19, 4);
                $table->decimal('line_discount', 19, 4)->default(0);
                $table->decimal('tax', 19, 4)->default(0);
                $table->decimal('line_total', 19, 4);
                $table->boolean('is_manual')->default(false);
                $table->unsignedInteger('refunded_qty')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('store_sale_payments')) {
            Schema::create('store_sale_payments', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('store_sale_id')->constrained('store_sales')->cascadeOnDelete();
                $table->string('method', 10);
                $table->decimal('amount', 19, 4);
                $table->decimal('tendered', 19, 4)->nullable();
                $table->string('reference', 100)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('store_refunds')) {
            Schema::create('store_refunds', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('store_sale_id')->constrained('store_sales');
                $table->foreignUuid('store_shift_id')->nullable();
                $table->string('refund_number', 40)->unique();
                $table->foreignUuid('store_staff_id')->constrained('store_staff');
                $table->foreignUuid('supervisor_id')->nullable();
                $table->decimal('amount', 19, 4);
                $table->decimal('points_reversed', 12, 2)->default(0);
                $table->decimal('points_returned', 12, 2)->default(0);
                $table->string('method', 10);
                $table->string('reason', 500)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('store_refund_items')) {
            Schema::create('store_refund_items', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('store_refund_id')->constrained('store_refunds')->cascadeOnDelete();
                $table->foreignUuid('store_sale_item_id')->constrained('store_sale_items');
                $table->unsignedInteger('qty');
                $table->decimal('amount', 19, 4);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['store_refund_items', 'store_refunds', 'store_sale_payments', 'store_sale_items', 'store_sales', 'store_shifts', 'store_staff_store', 'store_staff', 'stores'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
