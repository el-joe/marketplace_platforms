<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M2-19: admin-uploaded promotional image for vouchers and gift cards.
 * Gift card images live on the batch (every card in a batch shares the
 * design); the existing gift_card_batches.image_url (external URL) is kept
 * as a fallback when no image was uploaded.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('title_en');
        });

        Schema::table('gift_card_batches', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('image_url');
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });

        Schema::table('gift_card_batches', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }
};
