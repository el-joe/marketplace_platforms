<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * Client item 7 (9 Dec 2026): a sale the vendor brought through its own product link / QR code carries no platform
 * commission. When turned off, the per-section product-link commission rules apply again. Existing rows are kept.
 */
return new class extends Migration
{
    private const KEY = 'vendor_own_link_commission_free';

    public function up(): void
    {
        if (! Setting::where('key', self::KEY)->exists()) {
            Setting::create([
                'key' => self::KEY,
                'value' => true,
                'category' => 'vendors',
                'description' => 'When true, sales attributed to a vendor\'s own product link / QR code carry zero platform commission (otherwise the product-link commission rules apply)',
                'is_public' => false,
            ]);
        }

        Cache::forget('setting:'.self::KEY);
        Cache::forget('settings:vendors');
    }

    public function down(): void
    {
        Setting::where('key', self::KEY)->delete();
        Cache::forget('settings:vendors');
    }
};
