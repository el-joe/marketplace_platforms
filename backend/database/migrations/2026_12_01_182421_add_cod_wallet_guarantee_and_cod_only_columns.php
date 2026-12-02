<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Client notes M1-3 and M1-12 (cash on delivery).
 *
 * - country_payment_gateways: two COD-only settings per country, in the country's currency.
 *   cod_min_wallet_balance — COD is offered only when the customer's wallet holds at least this much
 *   (NULL / 0 = no requirement). cod_non_receipt_fee — what an admin deducts from the customer's
 *   wallet when a COD order is refused / not received (NULL / 0 = nothing to deduct).
 * - products.is_cod_only: a cart holding such a product can only be paid cash on delivery.
 * - orders: the one-time non-receipt deduction actually taken (amount + when), so it is idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('country_payment_gateways', function (Blueprint $table) {
            $table->decimal('cod_min_wallet_balance', 19, 4)->nullable()->after('max_order');
            $table->decimal('cod_non_receipt_fee', 19, 4)->nullable()->after('cod_min_wallet_balance');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_cod_only')->default(false)->after('is_hazardous');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('cod_non_receipt_fee_amount', 19, 4)->nullable()->after('cod_fee');
            $table->timestamp('cod_non_receipt_fee_charged_at')->nullable()->after('cod_non_receipt_fee_amount');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['cod_non_receipt_fee_amount', 'cod_non_receipt_fee_charged_at']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('is_cod_only');
        });

        Schema::table('country_payment_gateways', function (Blueprint $table) {
            $table->dropColumn(['cod_min_wallet_balance', 'cod_non_receipt_fee']);
        });
    }
};
