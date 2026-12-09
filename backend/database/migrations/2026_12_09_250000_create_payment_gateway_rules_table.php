<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Client item 7 (9 Dec 2026): payment gateways allowed / blocked per sub-type (Nawy Options, Global, vendor,
 * marketer) and optional category / country. See PaymentGatewayRuleService for the semantics.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_gateway_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('payment_gateway_id')->constrained('payment_gateways')->cascadeOnDelete();
            $table->enum('scope', ['nawy_options', 'global', 'vendor', 'marketer']);
            $table->foreignUuid('category_id')->nullable()->constrained('categories')->cascadeOnDelete();
            $table->foreignUuid('country_id')->nullable()->constrained('countries')->cascadeOnDelete();
            $table->boolean('is_allowed')->default(false);
            $table->timestamps();
            $table->index(['payment_gateway_id', 'scope']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateway_rules');
    }
};
