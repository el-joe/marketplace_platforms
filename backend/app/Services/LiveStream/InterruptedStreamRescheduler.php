<?php

namespace App\Services\LiveStream;

use App\Enums\LiveStreamStatus;
use App\Models\LiveStream;
use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * Item 21: a studio (WebRTC) stream whose broadcaster heartbeat stopped, or that never went live
 * after its scheduled start, is pushed back to "scheduled" a few minutes later — up to a cap, then ended.
 * Recorded channels are excluded (RecordedStreamScheduler owns them).
 */
class InterruptedStreamRescheduler
{
    /** @return array{rescheduled: int, ended: int} */
    public function run(?Carbon $now = null): array
    {
        $now ??= now();
        $cutoff = $now->copy()->subMinutes(max(1, (int) Setting::get('live_stream_interruption_minutes', 2)));
        $delay = max(1, (int) Setting::get('live_stream_reschedule_delay_minutes', 15));
        $max = max(0, (int) Setting::get('live_stream_max_auto_reschedules', 3));

        $streams = LiveStream::query()
            ->where(fn ($q) => $q->whereNull('source')->orWhere('source', '!=', LiveStream::SOURCE_RECORDED))
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('status', LiveStreamStatus::Live->value)
                    ->whereRaw('COALESCE(last_heartbeat_at, started_at, scheduled_at) <= ?', [$cutoff]))
                ->orWhere(fn ($q) => $q->where('status', LiveStreamStatus::Scheduled->value)
                    ->whereNotNull('scheduled_at')
                    ->where('scheduled_at', '<=', $cutoff)))
            ->get();

        $result = ['rescheduled' => 0, 'ended' => 0];

        foreach ($streams as $stream) {
            if ($stream->reschedule_count >= $max) {
                $stream->update([
                    'status' => LiveStreamStatus::Ended,
                    'ended_at' => $now,
                    'last_interrupted_at' => $now,
                    'media_mode' => null,
                ]);
                $result['ended']++;

                continue;
            }

            $stream->update([
                'status' => LiveStreamStatus::Scheduled,
                'scheduled_at' => $now->copy()->addMinutes($delay),
                'started_at' => null,
                'last_heartbeat_at' => null,
                'last_interrupted_at' => $now,
                'reschedule_count' => $stream->reschedule_count + 1,
                'media_mode' => null,
            ]);
            $result['rescheduled']++;
        }

        return $result;
    }
}
