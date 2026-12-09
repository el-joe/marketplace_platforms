<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;
use App\Models\AiUsageEvent;
use App\Services\Ai\Contracts\AiPlatformProvider;
use App\Services\Ai\Data\AiActor;
use App\Services\Ai\Data\AiRequest;
use App\Services\Ai\Data\AiResult;
use App\Services\Ai\Exceptions\AiUnavailableException;
use App\Services\AiProviderFactory;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Single entry point for every Nawy AI call (AI-00):
 *   1. global kill switch + per-feature switch (Admin → Settings → Integrations → AI)
 *   2. monthly budget cap
 *   3. provider call (OpenAI or the deterministic mock)
 *   4. one ai_usage_events row per call (tokens, USD cost, latency, status)
 * Feature services build prompts; this class never sees or logs prompt bodies.
 */
class AiGateway
{
    private ?AiUsageEvent $lastEvent = null;

    /** USD micros metered by every gateway instance in this process; callers read the delta around a use (item 20). */
    private static int $meteredMicros = 0;

    public function __construct(
        private readonly AiBudgetService $budget,
        private readonly AiCostCalculator $costs,
    ) {}

    public static function meteredMicros(): int
    {
        return self::$meteredMicros;
    }

    public function provider(): AiPlatformProvider
    {
        return AiProviderFactory::make();
    }

    public function model(string $purpose): string
    {
        return (string) config('ai.models.'.$purpose, '');
    }

    /** Throws a friendly AiUnavailableException when the feature is off or the monthly budget is spent. */
    public function ensureAvailable(AiFeature $feature): void
    {
        if (! $feature->isEnabled()) {
            throw new AiUnavailableException(AiUnavailableException::DISABLED);
        }

        if ($this->budget->isExhausted()) {
            throw new AiUnavailableException(AiUnavailableException::BUDGET);
        }
    }

    public function json(AiFeature $feature, string $operation, AiRequest $request, AiActor $actor): AiResult
    {
        return $this->call($feature, $operation, $actor, fn (AiPlatformProvider $p) => $p->generateJson($request));
    }

    /**
     * @param  list<string>  $texts
     * @return list<list<float>>
     */
    public function embed(AiFeature $feature, array $texts, AiActor $actor, string $operation = 'embed'): array
    {
        if ($texts === []) {
            return [];
        }

        return $this->call($feature, $operation, $actor, fn (AiPlatformProvider $p) => $p->embed(
            $texts,
            $this->model('embedding'),
            (int) config('ai.embedding_dimensions', 512),
        ))->data;
    }

    /** Rejects unsafe user-supplied text/images (moderation is free on OpenAI). */
    public function assertSafe(AiFeature $feature, ?string $text, AiActor $actor, ?string $imageDataUrl = null): void
    {
        $result = $this->call($feature, 'moderation', $actor, fn (AiPlatformProvider $p) => $p->moderate($text, $imageDataUrl, $this->model('moderation')));

        if ($result->data['flagged'] ?? false) {
            // The moderation call itself was metered by call(); mark that same row as blocked.
            $this->lastEvent?->update(['status' => 'blocked', 'error_code' => 'flagged']);

            throw new AiUnavailableException(AiUnavailableException::UNSAFE);
        }
    }

    /** @param list<string> $images raw bytes */
    public function editImages(AiFeature $feature, array $images, string $prompt, AiActor $actor): AiResult
    {
        return $this->call($feature, 'image_edit', $actor, fn (AiPlatformProvider $p) => $p->editImages(
            $images,
            $prompt,
            $this->model('image_edit'),
            $actor->safetyIdentifier(),
        ));
    }

    /** New image from a prompt (M2-09 category art suggestions). */
    public function generateImage(AiFeature $feature, string $prompt, AiActor $actor, string $size = '1024x1024'): AiResult
    {
        return $this->call($feature, 'image_generate', $actor, fn (AiPlatformProvider $p) => $p->generateImage(
            $prompt,
            $this->model('image_edit'),
            $size,
            $actor->safetyIdentifier(),
        ));
    }

    /**
     * @param  callable(AiPlatformProvider): AiResult  $call
     */
    private function call(AiFeature $feature, string $operation, AiActor $actor, callable $call): AiResult
    {
        $this->ensureAvailable($feature);

        $started = hrtime(true);
        try {
            $result = $call($this->provider());
        } catch (AiUnavailableException $e) {
            $this->record($feature, $operation, $actor, null, $this->elapsedMs($started), $e->reason === AiUnavailableException::UNSAFE ? 'blocked' : 'error', $e->reason);

            throw $e;
        } catch (Throwable $e) {
            $this->record($feature, $operation, $actor, null, $this->elapsedMs($started), 'error', class_basename($e));
            Log::warning('AI call failed', ['feature' => $feature->value, 'operation' => $operation, 'error' => $e->getMessage()]);

            throw new AiUnavailableException(AiUnavailableException::PROVIDER, previous: $e);
        }

        $this->record($feature, $operation, $actor, $result, $this->elapsedMs($started), 'ok');
        $this->budget->alertIfNeeded();

        return $result;
    }

    private function record(AiFeature $feature, string $operation, AiActor $actor, ?AiResult $result, int $latencyMs, string $status, ?string $errorCode = null): void
    {
        $micros = ($result && $this->provider()->name() !== 'mock') ? $this->costs->microsFor($result) : 0;
        self::$meteredMicros += $micros;

        try {
            $this->lastEvent = AiUsageEvent::create([
                'feature' => $feature->value,
                'operation' => $operation,
                'provider' => $this->provider()->name(),
                'model' => $result?->model,
                'panel' => $actor->panel,
                'actor_type' => $actor->type,
                'actor_id' => $actor->id ? substr($actor->id, 0, 36) : null,
                'country_id' => $actor->countryId,
                'input_tokens' => $result?->inputTokens ?? 0,
                'cached_tokens' => $result?->cachedTokens ?? 0,
                'output_tokens' => $result?->outputTokens ?? 0,
                'image_input_tokens' => $result?->imageInputTokens ?? 0,
                'image_output_tokens' => $result?->imageOutputTokens ?? 0,
                'cost_usd_micros' => $micros,
                'latency_ms' => $latencyMs,
                'status' => $status,
                'error_code' => $errorCode ? substr($errorCode, 0, 60) : null,
            ]);
        } catch (Throwable $e) {
            Log::error('AI usage metering failed', ['error' => $e->getMessage()]);
        }
    }

    private function elapsedMs(int $started): int
    {
        return (int) ((hrtime(true) - $started) / 1_000_000);
    }
}
