<?php

namespace App\Console\Commands;

use App\Jobs\IndexProductEmbeddingJob;
use App\Models\Product;
use App\Models\ProductEmbedding;
use App\Services\Ai\Features\ProductEmbeddingService;
use Illuminate\Console\Command;

/**
 * M1-09 / M2-35: builds missing product vectors (search by image, assistant) and category vectors (category
 * suggestions). Resumable: already indexed, unchanged products are skipped.
 */
class AiEmbeddingsBackfill extends Command
{
    protected $signature = 'ai:embeddings:backfill
        {--sync : Index in this process instead of queueing jobs on the ai queue}
        {--force : Re-index products even when nothing changed}
        {--limit=0 : Stop after this many products (0 = all)}';

    protected $description = 'Index product and category vectors for AI search, assistant and category suggestions';

    public function handle(ProductEmbeddingService $embeddings): int
    {
        $this->info('Categories indexed: '.$embeddings->indexCategories());

        $indexed = ProductEmbedding::pluck('product_id')->flip();
        $limit = (int) $this->option('limit');
        $count = 0;

        Product::query()->where('status', 'active')->select('id')->orderBy('id')->chunk(200, function ($products) use ($embeddings, $indexed, $limit, &$count) {
            foreach ($products as $product) {
                if ($limit > 0 && $count >= $limit) {
                    return false;
                }
                if (! $this->option('force') && $indexed->has($product->id)) {
                    continue;
                }

                if ($this->option('sync')) {
                    $embeddings->index(Product::find($product->id), (bool) $this->option('force'));
                } else {
                    IndexProductEmbeddingJob::dispatch($product->id, (bool) $this->option('force'));
                }
                $count++;
            }
        });

        $this->info(($this->option('sync') ? 'Products indexed: ' : 'Products queued on the ai queue: ').$count);

        return self::SUCCESS;
    }
}
