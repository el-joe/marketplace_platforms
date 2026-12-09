<?php

namespace Tests\Feature;

use App\Enums\LiveStreamStatus;
use App\Models\LiveStream;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CredentialMailFixtures;
use Tests\TestCase;

/**
 * Item 21: streams:reschedule-interrupted moves dropped / never-started live streams to a later slot.
 * Defaults (seeded by migration): interruption 2 min, delay 15 min, max 3 reschedules.
 */
class LiveStreamAutoRescheduleTest extends TestCase
{
    use CredentialMailFixtures;
    use RefreshDatabase;

    private function stream(array $attrs): LiveStream
    {
        return LiveStream::create(['title_en' => 'Test', 'title_ar' => 'تجربة', 'source' => LiveStream::SOURCE_LIVE] + $attrs);
    }

    public function test_stale_live_stream_is_rescheduled_and_fresh_one_untouched(): void
    {
        $this->freezeSecond();
        $stale = $this->stream(['status' => LiveStreamStatus::Live, 'started_at' => now()->subMinutes(30), 'last_heartbeat_at' => now()->subMinutes(5)]);
        $fresh = $this->stream(['status' => LiveStreamStatus::Live, 'started_at' => now()->subMinutes(30), 'last_heartbeat_at' => now()->subSeconds(20)]);
        $neverStarted = $this->stream(['status' => LiveStreamStatus::Scheduled, 'scheduled_at' => now()->subMinutes(10)]);
        $upcoming = $this->stream(['status' => LiveStreamStatus::Scheduled, 'scheduled_at' => now()->addHour()]);

        $this->artisan('streams:reschedule-interrupted')->assertSuccessful();

        foreach ([$stale, $neverStarted] as $s) {
            $s->refresh();
            $this->assertSame(LiveStreamStatus::Scheduled, $s->status);
            $this->assertTrue($s->scheduled_at->equalTo(now()->addMinutes(15)));
            $this->assertNull($s->started_at);
            $this->assertSame(1, $s->reschedule_count);
            $this->assertTrue($s->last_interrupted_at->equalTo(now()));
        }

        $this->assertSame(LiveStreamStatus::Live, $fresh->refresh()->status);
        $this->assertSame(0, $fresh->reschedule_count);
        $this->assertSame(LiveStreamStatus::Scheduled, $upcoming->refresh()->status);
        $this->assertSame(0, $upcoming->reschedule_count);

        $this->getJson(route('public.streams.show', $stale))->assertOk()->assertJsonPath('data.rescheduled', true);
    }

    public function test_stream_is_ended_after_the_reschedule_cap(): void
    {
        $s = $this->stream(['status' => LiveStreamStatus::Live, 'started_at' => now()->subMinutes(10), 'reschedule_count' => 3]);

        $this->artisan('streams:reschedule-interrupted')->assertSuccessful();

        $s->refresh();
        $this->assertSame(LiveStreamStatus::Ended, $s->status);
        $this->assertNotNull($s->ended_at);
        $this->assertSame(3, $s->reschedule_count);
    }

    public function test_heartbeat_endpoint_keeps_the_stream_alive(): void
    {
        $s = $this->stream(['status' => LiveStreamStatus::Live, 'started_at' => now()->subMinutes(10)]);

        $this->actingAs($this->adminWith(['live_streams.view', 'live_streams.manage']), 'admin')
            ->postJson(route('admin.live-streams.heartbeat', $s))->assertOk()->assertJsonPath('status', 'live');

        $this->artisan('streams:reschedule-interrupted')->assertSuccessful();
        $this->assertSame(LiveStreamStatus::Live, $s->refresh()->status);
    }
}
