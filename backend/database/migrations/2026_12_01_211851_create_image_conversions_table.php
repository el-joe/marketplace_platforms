<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ledger for `php artisan images:convert-avif`: one row per converted file, so the command is
 * resumable/idempotent (a path already converted is reused, never re-encoded) and
 * `--delete-originals` knows exactly which originals are safe to remove.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('image_conversions')) {
            return;
        }

        Schema::create('image_conversions', function (Blueprint $table) {
            $table->id();
            $table->string('disk', 32)->default('public');
            $table->string('original_path', 512);
            $table->string('converted_path', 512);
            $table->string('source', 64)->comment('type key, e.g. product, files, brand');
            $table->unsignedBigInteger('original_bytes')->default(0);
            $table->unsignedBigInteger('converted_bytes')->default(0);
            $table->timestamp('original_deleted_at')->nullable();
            $table->timestamps();

            $table->index(['disk', 'original_path'], 'image_conversions_original_idx');
            $table->index('original_deleted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('image_conversions');
    }
};
