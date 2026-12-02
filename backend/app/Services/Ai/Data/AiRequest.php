<?php

namespace App\Services\Ai\Data;

/**
 * One structured-output call (text, optionally with images) to the provider.
 *
 * `task` names the job (write, translate, vision_describe, ...): the real provider ignores it, the mock provider
 * uses it with `context` to build deterministic sample output. `images` are data URLs or https URLs.
 */
final class AiRequest
{
    /**
     * @param  array<string, mixed>  $schema  JSON schema of the expected object (strict structured output)
     * @param  list<string>  $images
     * @param  array<string, mixed>  $context  task data the mock provider echoes back
     */
    public function __construct(
        public readonly string $task,
        public readonly string $model,
        public readonly string $system,
        public readonly string $user,
        public readonly array $schema,
        public readonly array $images = [],
        public readonly array $context = [],
        public readonly int $maxOutputTokens = 2000,
        public readonly ?string $safetyIdentifier = null,
    ) {}
}
