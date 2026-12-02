<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * M2-34 (Admin → Settings → Vendors): the standard abaya sizes offered as the "Abaya size"
 * variant (default 50–62, the GCC length sizes suggested in CLIENT-QUESTIONS-ar.md #26) and the
 * category slugs that require it. `php artisan catalog:ensure-abaya-size-attribute` applies them.
 * Live-data safe: only created when missing.
 */
return new class extends Migration
{
    private const SETTINGS = [
        ['abaya_sizes', '50,52,54,56,58,60,62', 'Abaya sizes (comma separated) offered as the "Abaya size" variant on the product page. Apply with: php artisan catalog:ensure-abaya-size-attribute'],
        ['abaya_category_slugs', '', 'Category slugs (comma separated) whose products must choose an abaya size. Empty = every category named abaya / عباية.'],
    ];

    public function up(): void
    {
        foreach (self::SETTINGS as [$key, $value, $description]) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'category' => 'vendors', 'description' => $description, 'is_encrypted' => 0, 'is_public' => 0]
            );
            Cache::forget('setting:'.$key);
        }
        Cache::forget('settings:vendors');
    }

    public function down(): void
    {
        Setting::whereIn('key', array_column(self::SETTINGS, 0))->delete();
        foreach (self::SETTINGS as [$key]) {
            Cache::forget('setting:'.$key);
        }
    }
};
