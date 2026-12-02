<?php

namespace App\Services;

use App\Services\Ai\Contracts\AiPlatformProvider;
use App\Services\Ai\MockAiProvider;
use App\Services\Ai\OpenAiProvider;

class AiProviderFactory
{
    /**
     * The provider chosen in Admin → Settings → Integrations → AI (`ai_provider`: mock | openai).
     * Both implement the legacy image/video interface and the AI-00 platform contract; feature code should go
     * through App\Services\Ai\AiGateway (switches, budgets, metering) instead of calling a provider directly.
     */
    public static function make(): AiProviderInterface&AiPlatformProvider
    {
        return match (config('services.ai_provider', 'mock')) {
            'openai' => new OpenAiProvider,
            default => new MockAiProvider,
        };
    }
}
