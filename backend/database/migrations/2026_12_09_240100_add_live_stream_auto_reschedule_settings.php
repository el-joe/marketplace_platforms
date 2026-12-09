<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * Item 21: Admin → Settings → General knobs for auto-rescheduling dropped / missed live streams
 * (streams:reschedule-interrupted). Live-data safe: existing rows are never overwritten.
 */
return new class extends Migration
{
    private const ROWS = [
        'live_stream_interruption_minutes' => [2, 'Live streams: minutes without a broadcaster heartbeat (or past the scheduled start without going live) before the stream counts as interrupted'],
        'live_stream_reschedule_delay_minutes' => [15, 'Live streams: an interrupted stream is automatically rescheduled this many minutes later'],
        'live_stream_max_auto_reschedules' => [3, 'Live streams: maximum automatic reschedules per stream; after that it is marked ended'],
    ];

    public function up(): void
    {
        foreach (self::ROWS as $key => [$value, $description]) {
            if (Setting::where('key', $key)->exists()) {
                continue;
            }

            Setting::create([
                'key' => $key,
                'value' => $value,
                'category' => 'general',
                'description' => $description,
                'is_public' => false,
            ]);

            Cache::forget('setting:'.$key);
        }

        Cache::forget('settings:general');
    }

    public function down(): void
    {
        Setting::whereIn('key', array_keys(self::ROWS))->delete();
        Cache::forget('settings:general');
    }
};
