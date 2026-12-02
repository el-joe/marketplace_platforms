<?php

namespace App\Services\Ai\Contracts;

use App\Services\Ai\Data\AiRequest;
use App\Services\Ai\Data\AiResult;

/**
 * Text / vision / embeddings / moderation / image editing used by the Nawy AI features (AI-00).
 * Implemented by OpenAiProvider (real) and MockAiProvider (deterministic, no network, no cost).
 * Always called through App\Services\Ai\AiGateway, which enforces switches, budgets and metering.
 */
interface AiPlatformProvider
{
    /** Structured output: returns the JSON object matching $request->schema as an array in AiResult::$data. */
    public function generateJson(AiRequest $request): AiResult;

    /**
     * @param  list<string>  $texts
     * @return AiResult data = list<list<float>> (one vector per text, same order)
     */
    public function embed(array $texts, string $model, int $dimensions): AiResult;

    /** @return AiResult data = array{flagged: bool, categories: list<string>} */
    public function moderate(?string $text, ?string $imageDataUrl, string $model): AiResult;

    /**
     * Edits/combines images (virtual try-on). $images are raw image bytes.
     *
     * @param  list<string>  $images
     * @return AiResult data = raw image bytes (webp/png)
     */
    public function editImages(array $images, string $prompt, string $model, ?string $safetyIdentifier = null): AiResult;

    /**
     * Generates one new image from a prompt (category / banner art only, never product photos).
     *
     * @return AiResult data = raw image bytes
     */
    public function generateImage(string $prompt, string $model, string $size = '1024x1024', ?string $safetyIdentifier = null): AiResult;

    public function name(): string;
}
