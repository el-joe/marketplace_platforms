<?php

namespace Tests\Feature\Ai;

use App\Enums\AiFeature;
use App\Models\AiFeatureCredit;
use App\Models\AiUsageEvent;
use App\Services\Ai\AiGateway;
use App\Services\Ai\Data\AiActor;
use App\Services\Ai\Exceptions\AiUnavailableException;
use App\Services\Ai\Features\AiWritingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

/** AI-00 regression: mock provider metering, kill switch, budget cap, marketer credits owner type. */
class AiPlatformTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.ai_provider' => 'mock', 'ai.enabled' => true, 'ai.monthly_budget_usd' => 0]);
    }

    public function test_mock_translation_is_metered_and_cached(): void
    {
        $writing = app(AiWritingService::class);
        $first = $writing->translate(['name' => 'ساعة QA'], 'ar', 'en', AiActor::system());
        $second = $writing->translate(['name' => 'ساعة QA'], 'ar', 'en', AiActor::system());

        $this->assertSame($first['translations'], $second['translations']);
        $this->assertTrue($second['cached']);
        $this->assertSame(1, AiUsageEvent::where('operation', 'translate')->where('created_at', '>=', now()->subMinute())->count());
    }

    public function test_kill_switch_blocks_calls(): void
    {
        config(['ai.enabled' => false]);

        $this->expectException(AiUnavailableException::class);
        app(AiGateway::class)->ensureAvailable(AiFeature::Writing);
    }

    public function test_budget_cap_blocks_calls(): void
    {
        config(['ai.monthly_budget_usd' => 0.000001]);
        AiUsageEvent::create(['feature' => 'writing', 'operation' => 'test', 'provider' => 'openai', 'panel' => 'admin', 'cost_usd_micros' => 5]);

        $this->expectException(AiUnavailableException::class);
        app(AiGateway::class)->ensureAvailable(AiFeature::Writing);
    }

    public function test_marketer_credits_can_be_stored(): void
    {
        $credit = AiFeatureCredit::balanceFor('marketer', (string) Str::uuid(), 'ai_writing');

        $this->assertSame('marketer', $credit->owner_type->value);
    }
}
