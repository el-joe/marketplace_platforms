<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * Admin → Settings values (instead of .env):
 * - integrations / storefront_server_ips: the storefront server IPs that are not rate limited on cached public
 *   content (footer, ad popup) — see AppServiceProvider::configurePublicContentRateLimiter.
 * - customers / tryon_retention_hours: virtual try-on customer photos and results are deleted after this many
 *   hours (tryon:purge).
 * Live-data safe: only created when missing; existing values are never overwritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        $settings = [
            ['storefront_server_ips', '127.0.0.1,::1', 'integrations', 'IP addresses of the storefront (Next.js) server(s), comma separated. Their requests to cached public content (footer, ad popup) are not rate limited.'],
            ['tryon_retention_hours', 24, 'customers', 'Virtual try-on: customer photos and result images are deleted after this many hours (minimum 1).'],
        ];

        foreach ($settings as [$key, $value, $category, $description]) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'category' => $category, 'description' => $description, 'is_encrypted' => 0, 'is_public' => 0]
            );

            Cache::forget('setting:'.$key);
            Cache::forget('settings:'.$category);
        }
    }

    public function down(): void
    {
        Setting::whereIn('key', ['storefront_server_ips', 'tryon_retention_hours'])->delete();
        Cache::forget('setting:storefront_server_ips');
        Cache::forget('setting:tryon_retention_hours');
    }
};
