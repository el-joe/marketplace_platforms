<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * Admin → Settings → Appearance: image pipeline for every admin/partner image upload
 * (App\Services\Media\ImageOptimizer) and the images:convert-avif command.
 * Live-data safe: only created when missing; existing values are never overwritten.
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
    }

    public function down(): void
    {
        $keys = array_column(self::SETTINGS, 0);
        Setting::whereIn('key', $keys)->delete();

        foreach ($keys as $key) {
            Cache::forget('setting:'.$key);
        }

        Cache::forget('settings:appearance');
    }
};
