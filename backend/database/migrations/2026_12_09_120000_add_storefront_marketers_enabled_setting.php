<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * Client request 9 Dec 2026: temporarily hide celebrity (marketer) products and pages from the customer storefront.
 * Admin toggle (Settings → General), off by default. Public so the Next.js storefront reads it from GET /api/public/settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Setting::where('key', 'storefront_marketers_enabled')->exists()) {
            Setting::create([
                'key' => 'storefront_marketers_enabled',
                'value' => false,
                'category' => 'general',
                'description' => 'Show celebrity (marketer) stores, pages and products on the customer storefront',
                'is_public' => true,
            ]);
        }

        Cache::forget('setting:storefront_marketers_enabled');
        Cache::forget('settings:general');
        Cache::forget('settings:public');
        Cache::forget('settings:public:v2');
    }

    public function down(): void
    {
        Setting::where('key', 'storefront_marketers_enabled')->delete();
        Cache::forget('setting:storefront_marketers_enabled');
        Cache::forget('settings:general');
        Cache::forget('settings:public:v2');
    }
};
