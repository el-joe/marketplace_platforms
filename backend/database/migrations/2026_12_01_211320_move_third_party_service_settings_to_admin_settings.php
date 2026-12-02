<?php

use App\Models\Setting;
use App\Support\ServiceSettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Every value of config/services.php becomes an Admin → Settings → Integrations setting (see ServiceSettings).
 * Each row is seeded with the value the app uses right now (from the current config), so behaviour does not
 * change on deploy; secrets are stored encrypted. Live-data safe: existing rows are never overwritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (ServiceSettings::all() as $key => [$configPath, $encrypted, $description]) {
            if (Setting::where('key', $key)->exists()) {
                continue;
            }

            $current = config($configPath);
            $value = is_scalar($current) ? (string) $current : '';

            Setting::create([
                'key' => $key,
                'value' => ($encrypted && $value !== '') ? Crypt::encryptString($value) : $value,
                'category' => 'integrations',
                'description' => $description,
                'is_encrypted' => $encrypted,
                'is_public' => false,
            ]);

            Cache::forget('setting:'.$key);
        }

        Cache::forget('settings:integrations');
    }

    public function down(): void
    {
        Setting::whereIn('key', array_keys(ServiceSettings::all()))->delete();
        Cache::forget('settings:integrations');
    }
};
