<?php

namespace App\Observers;

use App\Enums\AiFeature;
use App\Jobs\IndexProductEmbeddingJob;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Model;

/**
 * M1-09: queues a product re-index (search by image / assistant / category suggestions) when its names, category,
 * brand or images change. The job is unique per product, so bursts collapse into one call.
 */
class AiProductIndexObserver
{
    private const PRODUCT_FIELDS = ['name_en', 'name_ar', 'short_desc_en', 'short_desc_ar', 'category_id', 'brand_id', 'status'];

    public function saved(Model $model): void
    {
        if ($model instanceof Product && ! $model->wasRecentlyCreated && ! $model->wasChanged(self::PRODUCT_FIELDS)) {
            return;
        }

        $this->queue($model);
    }

    public function deleted(Model $model): void
    {
        if ($model instanceof ProductImage) {
            $this->queue($model);
        }
    }

    private function queue(Model $model): void
    {
        if (! AiFeature::ImageSearch->isEnabled()) {
            return;
        }

        $productId = match (true) {
            $model instanceof Product => $model->id,
            $model instanceof ProductImage => $model->product_id ?? ProductVariant::whereKey($model->product_variant_id)->value('product_id'),
            default => null,
        };

        if ($productId) {
            IndexProductEmbeddingJob::dispatch((string) $productId)->delay(now()->addMinute());
        }
    }
}
