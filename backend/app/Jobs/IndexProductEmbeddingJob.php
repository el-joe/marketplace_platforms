<?php

namespace App\Jobs;

use App\Enums\AiFeature;
use App\Models\Product;
use App\Services\Ai\Exceptions\AiUnavailableException;
use App\Services\Ai\Features\ProductEmbeddingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * M1-09: (re)builds one product's search vector on the `ai` queue. Unique per product for 10 minutes so a burst of
 * edits/image uploads produces one call. Idempotent: unchanged products are skipped by source hash.
 */
class IndexProductEmbeddingJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public array $backoff = [30, 120, 300];

    public int $uniqueFor = 600;

    public function __construct(public readonly string $productId, public readonly bool $force = false)
    {
        $this->onQueue('ai');
    }

    public function uniqueId(): string
    {
        return $this->productId;
    }

    public function handle(ProductEmbeddingService $embeddings): void
    {
        if (! AiFeature::ImageSearch->isEnabled()) {
            return;
        }

        $product = Product::find($this->productId);
        if (! $product) {
            return;
        }

        try {
            $embeddings->index($product, $this->force);
        } catch (AiUnavailableException $e) {
            // Budget reached / key missing / switched off: not retried; the admin backfill picks it up later.
            Log::info('Product embedding skipped', ['product_id' => $this->productId, 'reason' => $e->reason]);
            if ($e->reason === AiUnavailableException::PROVIDER) {
                throw $e;
            }
        }
    }
}
