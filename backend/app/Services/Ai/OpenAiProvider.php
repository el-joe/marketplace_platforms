<?php

namespace App\Services\Ai;

use App\Services\Ai\Contracts\AiPlatformProvider;
use App\Services\Ai\Data\AiRequest;
use App\Services\Ai\Data\AiResult;
use App\Services\Ai\Exceptions\AiUnavailableException;
use App\Services\AiProviderInterface;
use App\Services\Media\ImageOptimizer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * OpenAI over Laravel's HTTP client (no SDK dependency). Endpoints, checked against developers.openai.com on 2026-12-01:
 * - POST /responses      structured output via text.format {type: json_schema, strict: true}; images as input_image
 * - POST /embeddings     text-embedding-3-* with `dimensions`
 * - POST /moderations    omni-moderation-latest, text + image input (free)
 * - POST /images/edits   multipart, several `image[]` parts (virtual try-on), b64_json response
 *
 * Credentials come from Admin → Settings → Integrations → AI (config ai.openai.*). Requests send `store: false` and a
 * hashed `safety_identifier`, never customer PII. Retries only on 429 / 5xx / connection errors, honouring retry-after.
 */
class OpenAiProvider implements AiPlatformProvider, AiProviderInterface
{
    public function name(): string
    {
        return 'openai';
    }

    public function generateJson(AiRequest $request): AiResult
    {
        $userContent = [['type' => 'input_text', 'text' => $request->user]];
        foreach ($request->images as $image) {
            $userContent[] = ['type' => 'input_image', 'image_url' => $image];
        }

        $payload = array_filter([
            'model' => $request->model,
            'input' => [
                ['role' => 'system', 'content' => [['type' => 'input_text', 'text' => $request->system]]],
                ['role' => 'user', 'content' => $userContent],
            ],
            'text' => [
                'format' => [
                    'type' => 'json_schema',
                    'name' => Str::slug($request->task, '_') ?: 'result',
                    'schema' => $request->schema,
                    'strict' => true,
                ],
            ],
            'max_output_tokens' => $request->maxOutputTokens,
            'store' => false,
            'safety_identifier' => $request->safetyIdentifier,
        ], fn ($value) => $value !== null);

        $json = $this->send(fn (PendingRequest $http) => $http->post('/responses', $payload))->json();

        $text = null;
        foreach ($json['output'] ?? [] as $item) {
            if (($item['type'] ?? null) !== 'message') {
                continue;
            }
            foreach ($item['content'] ?? [] as $content) {
                if (($content['type'] ?? null) === 'refusal') {
                    throw new AiUnavailableException(AiUnavailableException::UNSAFE);
                }
                if (($content['type'] ?? null) === 'output_text') {
                    $text = ($text ?? '').$content['text'];
                }
            }
        }

        $data = is_string($text) ? json_decode($text, true) : null;
        if (! is_array($data)) {
            throw new RuntimeException('OpenAI returned no structured output (status '.($json['status'] ?? 'unknown').').');
        }

        $usage = $json['usage'] ?? [];

        return new AiResult(
            data: $data,
            model: (string) ($json['model'] ?? $request->model),
            inputTokens: (int) ($usage['input_tokens'] ?? 0),
            cachedTokens: (int) ($usage['input_tokens_details']['cached_tokens'] ?? 0),
            outputTokens: (int) ($usage['output_tokens'] ?? 0),
        );
    }

    public function embed(array $texts, string $model, int $dimensions): AiResult
    {
        $json = $this->send(fn (PendingRequest $http) => $http->post('/embeddings', [
            'model' => $model,
            'input' => array_values($texts),
            'dimensions' => $dimensions,
            'encoding_format' => 'float',
        ]))->json();

        $rows = collect($json['data'] ?? [])->sortBy('index')->pluck('embedding')->values()->all();

        if (count($rows) !== count($texts)) {
            throw new RuntimeException('OpenAI returned '.count($rows).' embeddings for '.count($texts).' inputs.');
        }

        return new AiResult(
            data: $rows,
            model: (string) ($json['model'] ?? $model),
            inputTokens: (int) ($json['usage']['prompt_tokens'] ?? 0),
        );
    }

    public function moderate(?string $text, ?string $imageDataUrl, string $model): AiResult
    {
        $input = [];
        if ($text !== null && trim($text) !== '') {
            $input[] = ['type' => 'text', 'text' => $text];
        }
        if ($imageDataUrl !== null) {
            $input[] = ['type' => 'image_url', 'image_url' => ['url' => $imageDataUrl]];
        }

        if ($input === []) {
            return new AiResult(['flagged' => false, 'categories' => []], $model);
        }

        $json = $this->send(fn (PendingRequest $http) => $http->post('/moderations', ['model' => $model, 'input' => $input]))->json();
        $result = $json['results'][0] ?? [];

        return new AiResult(
            data: [
                'flagged' => (bool) ($result['flagged'] ?? false),
                'categories' => array_keys(array_filter((array) ($result['categories'] ?? []))),
            ],
            model: (string) ($json['model'] ?? $model),
        );
    }

    public function editImages(array $images, string $prompt, string $model, ?string $safetyIdentifier = null): AiResult
    {
        $timeout = (int) config('ai.openai.image_timeout', 170);

        $json = $this->send(function (PendingRequest $http) use ($images, $prompt, $model, $safetyIdentifier) {
            foreach (array_values($images) as $index => $bytes) {
                // Stored product images are AVIF (ImageOptimizer); /images/edits only accepts PNG/JPEG/WebP.
                $http = $http->attach('image[]', app(ImageOptimizer::class)->toPortable($bytes), 'input-'.$index.'.png');
            }

            return $http->post('/images/edits', array_filter([
                'model' => $model,
                'prompt' => $prompt,
                'size' => '1024x1536',
                'quality' => 'medium',
                'output_format' => 'webp',
                'input_fidelity' => 'high',
                'moderation' => 'auto',
                'safety_identifier' => $safetyIdentifier,
            ], fn ($value) => $value !== null));
        }, $timeout, retries: 1)->json();

        $b64 = $json['data'][0]['b64_json'] ?? null;
        if (! is_string($b64) || $b64 === '') {
            throw new RuntimeException('OpenAI image edit returned no image.');
        }

        $usage = $json['usage'] ?? [];
        $details = $usage['input_tokens_details'] ?? [];

        return new AiResult(
            data: base64_decode($b64),
            model: $model,
            inputTokens: (int) ($details['text_tokens'] ?? 0),
            outputTokens: 0,
            imageInputTokens: (int) ($details['image_tokens'] ?? ($usage['input_tokens'] ?? 0)),
            imageOutputTokens: (int) ($usage['output_tokens'] ?? 0),
        );
    }

    public function generateImage(string $prompt, string $model, string $size = '1024x1024', ?string $safetyIdentifier = null): AiResult
    {
        $json = $this->send(fn (PendingRequest $http) => $http->post('/images/generations', array_filter([
            'model' => $model,
            'prompt' => $prompt,
            'n' => 1,
            'size' => $size,
            'quality' => 'medium',
            'output_format' => 'webp',
            'moderation' => 'auto',
            'safety_identifier' => $safetyIdentifier,
        ], fn ($value) => $value !== null)), (int) config('ai.openai.image_timeout', 170), retries: 1)->json();

        $b64 = $json['data'][0]['b64_json'] ?? null;
        if (! is_string($b64) || $b64 === '') {
            throw new RuntimeException('OpenAI image generation returned no image.');
        }

        $usage = $json['usage'] ?? [];

        return new AiResult(
            data: base64_decode($b64),
            model: $model,
            inputTokens: (int) ($usage['input_tokens_details']['text_tokens'] ?? ($usage['input_tokens'] ?? 0)),
            imageOutputTokens: (int) ($usage['output_tokens'] ?? 0),
        );
    }

    // ─── Legacy AiProviderInterface (partner image enhancement / try-on Blade flow / video) ──────────────

    public function enhanceImage(string $imagePath): string
    {
        $disk = Storage::disk('public');
        if (! $disk->exists($imagePath)) {
            return $imagePath;
        }

        $result = $this->editImages(
            [$disk->get($imagePath)],
            'Improve this product photo for an online store: correct exposure and white balance, sharpen slightly, keep the product exactly as it is (shape, colours, logos, text). Do not add or remove objects.',
            (string) config('ai.models.image_edit'),
        );

        $target = 'ai/enhanced/'.Str::uuid().'.webp';
        $disk->put($target, $result->data);

        return $target;
    }

    public function generateTryOn(string $personPhoto, string $productImage): string
    {
        $person = Storage::disk('private')->get($personPhoto);
        $product = Storage::disk('public')->exists($productImage) ? Storage::disk('public')->get($productImage) : null;

        if (! $person || ! $product) {
            throw new RuntimeException('Try-on input image missing.');
        }

        $result = $this->editImages([$person, $product], TryOnPrompt::for(null), (string) config('ai.models.image_edit'));

        $target = 'tryon/results/'.Str::uuid().'.webp';
        Storage::disk('private')->put($target, $result->data);

        return $target;
    }

    public function generateVideo(string $prompt, array $sourceImages): string
    {
        throw new RuntimeException('Video generation is not available with the OpenAI provider.');
    }

    // ─── HTTP ───────────────────────────────────────────────────────────────

    /**
     * @param  callable(PendingRequest): Response  $call
     */
    private function send(callable $call, ?int $timeout = null, int $retries = 3): Response
    {
        $key = (string) config('ai.openai.api_key', '');
        if (trim($key) === '') {
            throw new AiUnavailableException(AiUnavailableException::NOT_CONFIGURED);
        }

        $headers = array_filter([
            'OpenAI-Organization' => (string) config('ai.openai.organization') ?: null,
            'OpenAI-Project' => (string) config('ai.openai.project') ?: null,
        ]);

        $http = Http::baseUrl(rtrim((string) config('ai.openai.base_url', 'https://api.openai.com/v1'), '/'))
            ->withToken(trim($key))
            ->withHeaders($headers)
            ->acceptJson()
            ->timeout($timeout ?? (int) config('ai.openai.timeout', 60))
            ->connectTimeout(10)
            ->retry($retries, function (int $attempt, Throwable $exception): int {
                $retryAfter = $exception instanceof RequestException ? (int) $exception->response->header('retry-after') : 0;

                return $retryAfter > 0 ? min($retryAfter, 30) * 1000 : (int) (500 * (2 ** ($attempt - 1)) + random_int(0, 250));
            }, function (Throwable $exception): bool {
                return $exception instanceof ConnectionException
                    || ($exception instanceof RequestException && ($exception->response->status() === 429 || $exception->response->serverError()));
            });

        try {
            return $call($http)->throw();
        } catch (RequestException $e) {
            $error = $e->response->json('error') ?? [];
            Log::warning('OpenAI request failed', [
                'status' => $e->response->status(),
                'type' => $error['type'] ?? null,
                'code' => $error['code'] ?? null,
                'message' => Str::limit((string) ($error['message'] ?? ''), 300),
            ]);

            if (($error['code'] ?? null) === 'moderation_blocked' || ($error['type'] ?? null) === 'image_generation_user_error') {
                throw new AiUnavailableException(AiUnavailableException::UNSAFE, previous: $e);
            }

            throw new AiUnavailableException(AiUnavailableException::PROVIDER, previous: $e);
        } catch (ConnectionException $e) {
            Log::warning('OpenAI connection failed', ['message' => $e->getMessage()]);

            throw new AiUnavailableException(AiUnavailableException::PROVIDER, previous: $e);
        }
    }
}
