<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M2-25 phase 2: banners and cart card offers were hard-deleted; they become soft-deletable so they go to the trash
 * bin and can be restored (banners restore as they were, card offers restore inactive). Additive only.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['banners', 'cart_card_offers'] as $table) {
            if (! Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, fn (Blueprint $t) => $t->softDeletes()->index());
            }
        }
    }

    public function down(): void
    {
        foreach (['banners', 'cart_card_offers'] as $table) {
            if (Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropSoftDeletes());
            }
        }
    }
};
