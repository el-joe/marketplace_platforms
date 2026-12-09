<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Client request 2026-12-09: a vendor can withdraw (remove) stock from Nawy's FBN warehouses for a removal fee,
 * paid now (vendor wallet) or deducted from the vendor's next statement.
 *
 *  - fbn_removal_fee_settings: one row per country (Admin → FBN → Withdrawals → Fee settings). Off by default.
 *    fee_basis: per_unit (× quantity) | per_request (fixed); min_fee optional per request.
 *  - fbn_removal_requests: vendor request → admin approve / reject → complete (stock leaves, fee charged).
 *    The quantity is reserved on the warehouse row while the request is open (pending / approved).
 *    fee_status: none (free / not charged yet) | pending (to deduct on the next payout) | deducted | paid (wallet).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fbn_removal_fee_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('country_id')->unique()->constrained('countries')->cascadeOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->string('fee_basis', 20)->default('per_unit')->comment('per_unit | per_request');
            $table->decimal('fee_amount', 19, 4)->default(0);
            $table->decimal('min_fee', 19, 4)->nullable()->comment('Per request, optional');
            $table->char('currency', 3);
            $table->foreignUuid('updated_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('fbn_removal_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('request_number', 30)->unique();
            $table->foreignUuid('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->foreignUuid('vendor_listing_id')->constrained('vendor_listings')->cascadeOnDelete();
            $table->foreignUuid('warehouse_id')->constrained('warehouses');
            $table->foreignUuid('warehouse_inventory_id')->constrained('warehouse_inventories');
            $table->unsignedInteger('quantity');
            $table->string('status', 20)->default('pending')->index()->comment('pending | approved | rejected | completed | cancelled');
            $table->string('payment_method', 30)->comment('deduct_from_payout | pay_now');
            $table->string('fee_basis', 20)->nullable();
            $table->decimal('fee_rate', 19, 4)->default(0);
            $table->decimal('fee_amount', 19, 4)->default(0)->comment('Quoted at submit, charged at completion');
            $table->char('currency', 3);
            $table->string('fee_status', 20)->default('none')->index()->comment('none | pending | deducted | paid');
            $table->string('fee_settlement', 20)->nullable()->comment('payout | wallet');
            $table->uuid('wallet_transaction_id')->nullable();
            $table->unsignedBigInteger('payout_id')->nullable()->index();
            $table->timestamp('fee_charged_at')->nullable();
            $table->timestamp('fee_deducted_at')->nullable();
            $table->text('delivery_address');
            $table->string('contact_phone', 30)->nullable();
            $table->text('vendor_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignUuid('approved_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignUuid('rejected_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->foreignUuid('completed_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'fee_status', 'currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fbn_removal_requests');
        Schema::dropIfExists('fbn_removal_fee_settings');
    }
};
