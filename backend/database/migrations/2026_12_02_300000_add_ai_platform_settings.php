<?php

use App\Models\Setting;
use App\Support\ServiceSettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * AI-00: the OpenAI key, models per feature, monthly budget, feature switches, guest access and limits become
 * Admin → Settings → Integrations → "AI (OpenAI)" rows (ServiceSettings group "ai"), seeded with the config/ai.php
 * defaults and their PHP type (booleans render as switches, numbers as number inputs). The key starts empty.
 * Live-data safe: existing rows are never overwritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (ServiceSettings::GROUPS['ai'] as $key => [$configPath, $encrypted, $description]) {
            if (Setting::where('key', $key)->exists()) {
                continue;
            }

            $default = config($configPath);
            $value = match (true) {
                $encrypted => '',
                is_bool($default), is_int($default), is_float($default) => $default,
                default => (string) ($default ?? ''),
            };

            Setting::create([
                'key' => $key,
                'value' => $value,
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
        Setting::whereIn('key', array_diff(ServiceSettings::keys('ai'), ['ai_provider']))->delete();
        Cache::forget('settings:integrations');
    }
};
