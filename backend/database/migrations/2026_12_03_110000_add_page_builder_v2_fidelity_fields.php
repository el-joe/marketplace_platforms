<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Page Builder v2 design fidelity: an eyebrow chip on hero slides and the two app-store links
 * (Admin → Settings → Business) the app-download section falls back to.
 */
return new class extends Migration
{
    private const SETTINGS = [
        'app_store_url' => 'Link of the iOS app on the App Store. The storefront shows the App Store badge only when this (or the block\'s own link) is set.',
        'play_store_url' => 'Link of the Android app on Google Play. The storefront shows the Google Play badge only when this (or the block\'s own link) is set.',
    ];

    public function up(): void
    {
        Schema::table('slider_slides', function (Blueprint $table) {
            if (! Schema::hasColumn('slider_slides', 'badge_label_en')) {
                $table->string('badge_label_en', 100)->nullable()->after('subtitle_ar');
            }
            if (! Schema::hasColumn('slider_slides', 'badge_label_ar')) {
                $table->string('badge_label_ar', 100)->nullable()->after('badge_label_en');
            }
        });

        foreach (self::SETTINGS as $key => $description) {
            Setting::firstOrCreate(['key' => $key], [
                'value' => '',
                'category' => 'business',
                'description' => $description,
                'is_encrypted' => false,
                'is_public' => true,
            ]);
            Cache::forget('setting:'.$key);
        }
        Cache::forget('settings:business');
    }

    public function down(): void
    {
        Schema::table('slider_slides', function (Blueprint $table) {
            foreach (['badge_label_en', 'badge_label_ar'] as $column) {
                if (Schema::hasColumn('slider_slides', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Setting::whereIn('key', array_keys(self::SETTINGS))->delete();
    }
};
