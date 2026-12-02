<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Safety net for the two 2026_12_01_211851 image-pipeline migrations: on an install where they were
 * recorded before their contents were final, this creates the missing Admin → Settings → Appearance
 * rows and the missing image_conversions ledger columns. On any other install it is a no-op
 * (firstOrCreate + hasColumn guards). Live-data safe: nothing is overwritten or dropped.
 */
return new class extends Migration
{
    private const SETTINGS = [
        ['image_optimization_enabled', true, 'Convert every admin/partner image upload to AVIF (resized, metadata stripped). Off = files are stored exactly as uploaded.'],
        ['image_avif_quality', 60, 'AVIF quality for uploaded/converted images (30-95). 55-65 is visually lossless for product photos at a fraction of the size.'],
        ['image_keep_originals', false, 'Also keep the untouched original file next to the AVIF on upload (uses more disk; lets you re-encode later).'],
        ['image_max_px_product', 2000, 'Max width/height in pixels for product and variant images (aspect ratio kept, never upscaled).'],
        ['image_max_px_category', 1000, 'Max width/height in pixels for category images (tiles are 1000x1000).'],
        ['image_max_px_brand', 800, 'Max width/height in pixels for brand logos.'],
        ['image_max_px_banner', 2400, 'Max width/height in pixels for banners, placement banners and page-builder slides.'],
        ['image_max_px_content', 2000, 'Max width/height in pixels for page-builder blocks, blog/help/static page images, vouchers, gift cards and promo images.'],
        ['image_max_px_icon', 600, 'Max width/height in pixels for logos, icons, badges, swatches and size guides.'],
    ];

    public function up(): void
    {
        foreach (self::SETTINGS as [$key, $value, $description]) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'category' => 'appearance', 'description' => $description, 'is_encrypted' => 0, 'is_public' => 0]
            );

            Cache::forget('setting:'.$key);
        }

        Cache::forget('settings:appearance');

        if (! Schema::hasTable('image_conversions') || Schema::hasColumn('image_conversions', 'original_path')) {
            return;
        }

        Schema::table('image_conversions', function (Blueprint $table) {
            $table->string('disk', 32)->default('public')->after('id');
            $table->string('original_path', 512)->after('disk');
            $table->string('converted_path', 512)->after('original_path');
            $table->string('source', 64)->comment('type key, e.g. product, files, brand')->after('converted_path');
            $table->unsignedBigInteger('original_bytes')->default(0)->after('source');
            $table->unsignedBigInteger('converted_bytes')->default(0)->after('original_bytes');
            $table->timestamp('original_deleted_at')->nullable()->after('converted_bytes');

            $table->index(['disk', 'original_path'], 'image_conversions_original_idx');
            $table->index('original_deleted_at');
        });
    }

    public function down(): void
    {
        // Intentionally empty: the settings and columns belong to the 2026_12_01_211851 migrations.
    }
};
