<?php

namespace App\Services\Ai\Data;

/** A provider answer plus the token usage that is metered into ai_usage_events. */
final class AiResult
{
    /**
     * @param  mixed  $data  decoded JSON object, list of vectors, moderation verdict or raw image bytes
     */
    public function __construct(
        public readonly mixed $data,
        public readonly string $model,
        public readonly int $inputTokens = 0,
        public readonly int $cachedTokens = 0,
        public readonly int $outputTokens = 0,
        public readonly int $imageInputTokens = 0,
        public readonly int $imageOutputTokens = 0,
    ) {}
}
