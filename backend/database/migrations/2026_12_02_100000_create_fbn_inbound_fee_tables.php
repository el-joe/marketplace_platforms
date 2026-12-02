<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M1-04: FBN inbound shipment processing fee with a monthly free window.
 *
 *  - fbn_inbound_fee_settings: one row per country (Admin → FBN → Inbound processing fee). The fee is off by default.
 *    fee_basis: per_shipment (fixed per inbound request) | per_unit (× quantity received) | per_kg (× chargeable kg).
 *    free_day_from / free_day_to (1–31) is the free window of every month; from > to wraps the month end (25 → 5).
 *    free_window_date: which date decides the window, received_at (default, the client's suggested answer) or submitted_at.
 *  - fbn_inbound_fees: one charge per received inbound request (unique charge_key = idempotent). A receipt in
 *    the free window is stored too, with amount 0 and waive_reason = free_window, for transparency. A reversal of a fee
 *    already deducted on a payout creates a negative "credit" row (credit_for_fee_id) the next payout gives back.
 *  - payouts.inbound_fees: the statement line "FBN inbound processing fees".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fbn_inbound_fee_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('country_id')->unique()->constrained('countries')->cascadeOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->string('fee_basis', 20)->default('per_shipment')->comment('per_shipment | per_unit | per_kg');
            $table->decimal('fee_amount', 19, 4)->default(0);
            $table->decimal('min_fee', 19, 4)->nullable()->comment('Per shipment, optional');
            $table->decimal('max_fee', 19, 4)->nullable()->comment('Per shipment, optional');
            $table->char('currency', 3);
            $table->unsignedTinyInteger('free_day_from')->nullable();
            $table->unsignedTinyInteger('free_day_to')->nullable();
            $table->string('free_window_date', 20)->default('received_at')->comment('received_at | submitted_at');
            $table->foreignUuid('updated_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('fbn_inbound_fees', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('fbn_inbound_request_id')->constrained('fbn_inbound_requests')->cascadeOnDelete();
            $table->string('charge_key', 80)->unique()->comment('Idempotency: the request id for a charge, credit:{fee id} for a credit');
            $table->uuid('credit_for_fee_id')->nullable()->comment('Set on a negative credit row that gives back an already deducted fee');
            $table->foreignUuid('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->uuid('warehouse_id')->nullable()->index();
            $table->uuid('country_id')->nullable()->index();
            $table->string('fee_basis', 20);
            $table->decimal('quantity_basis', 12, 3)->default(1)->comment('1 per shipment, units, or chargeable kg');
            $table->decimal('rate', 19, 4)->default(0);
            $table->decimal('amount', 19, 4)->default(0);
            $table->char('currency', 3);
            $table->boolean('waived')->default(false);
            $table->string('waive_reason', 30)->nullable()->comment('free_window | zero_rate');
            $table->string('status', 20)->default('pending')->index()->comment('pending | invoiced | paid | reversed');
            $table->unsignedBigInteger('payout_id')->nullable()->index();
            $table->timestamp('invoiced_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->uuid('reversed_by_admin_id')->nullable();
            $table->text('reversal_reason')->nullable();
            $table->json('settings_snapshot')->nullable();
            $table->timestamp('charged_at')->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'status', 'currency']);
        });

        if (! Schema::hasColumn('payouts', 'inbound_fees')) {
            Schema::table('payouts', function (Blueprint $table) {
                $table->decimal('inbound_fees', 19, 4)->default(0)->after('storage_fees')
                    ->comment('M1-04: FBN inbound processing fees deducted on this statement (net of credits)');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('payouts', 'inbound_fees')) {
            Schema::table('payouts', fn (Blueprint $table) => $table->dropColumn('inbound_fees'));
        }
        Schema::dropIfExists('fbn_inbound_fees');
        Schema::dropIfExists('fbn_inbound_fee_settings');
    }
};
