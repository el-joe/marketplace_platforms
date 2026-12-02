<?php

namespace App\Services\Ai\Features;

use App\Enums\AiFeature;
use App\Models\Country;
use App\Models\ImageSearchQuery;
use App\Models\Product;
use App\Services\Ai\AiGateway;
use App\Services\Ai\Data\AiActor;
use App\Services\Ai\Exceptions\AiUnavailableException;
use Illuminate\Http\UploadedFile;

/**
 * M1-09 search by photo: photo → (moderation) → vision description → embedding → nearest products available in the
 * customer's country → re-rank (similarity + keyword overlap) → storefront cards (same shape as /search).
 * The photo is processed in memory and never stored; EXIF (GPS) is dropped by re-encoding.
 */
class ImageSearchService
{
    public function __construct(
        private readonly AiGateway $gateway,
        private readonly ProductEmbeddingService $embeddings,
        private readonly AiCatalogService $catalog,
    ) {}

    /** @return array{query_id: string, items: list<array<string, mixed>>, query_text_en: string, query_text_ar: string, detected: string} */
    public function search(UploadedFile $photo, Country $country, string $locale, AiActor $actor, ?string $customerId): array
    {
        $started = microtime(true);
        $dataUrl = AiWritingService::dataUrl($photo->getRealPath());

        $this->gateway->assertSafe(AiFeature::ImageSearch, null, $actor, $dataUrl);

        $sample = Product::query()->where('status', 'active')->orderBy('id')->limit(50)->get(['name_en', 'name_ar'])
            ->map(fn ($p) => ['en' => $p->name_en, 'ar' => $p->name_ar])->all();

        $caption = $this->embeddings->describeImage($dataUrl, $actor, [
            'filename' => $photo->getClientOriginalName(),
            'image_hash' => hash_file('sha256', $photo->getRealPath()),
            'catalog_sample' => $sample,
        ]);

        if (! ($caption['is_product'] ?? true)) {
            throw new AiUnavailableException('not_a_product', __('ai.errors.not_a_product'));
        }

        $text = ProductEmbeddingService::captionText($caption);
        [$vector] = $this->gateway->embed(AiFeature::ImageSearch, [$text], $actor, 'query_embed');

        $available = $this->catalog->availableProducts($country);
        $similar = $this->embeddings->nearestProducts($vector, array_keys($available), 60);
        $keywords = $this->catalog->keywordScores(array_keys($similar), $text);

        $ranked = [];
        foreach ($similar as $productId => $cosine) {
            $ranked[$productId] = 0.8 * $cosine + 0.2 * ($keywords[$productId] ?? 0);
        }
        arsort($ranked);

        // Drop weak matches, but keep at least a few results when anything is related.
        $best = $ranked === [] ? 0 : max($ranked);
        $ids = array_keys(array_filter($ranked, fn ($score) => $score >= max(0.15, $best * 0.5)));
        $items = $this->catalog->cards($country, array_slice($ids, 0, 24), $customerId);

        $query = ImageSearchQuery::create([
            'customer_id' => $customerId,
            'country_id' => $country->id,
            'session_hash' => $actor->isGuest() ? $actor->id : null,
            'query_text_en' => mb_substr((string) ($caption['description_en'] ?? ''), 0, 500),
            'query_text_ar' => mb_substr((string) ($caption['description_ar'] ?? ''), 0, 500),
            'result_count' => count($items),
            'latency_ms' => (int) ((microtime(true) - $started) * 1000),
        ]);

        $chip = $locale === 'ar'
            ? (trim(implode(' ', array_slice((array) ($caption['keywords_ar'] ?? []), 0, 4))) ?: (string) ($caption['description_ar'] ?? ''))
            : (trim(implode(' ', array_slice((array) ($caption['keywords_en'] ?? []), 0, 4))) ?: (string) ($caption['description_en'] ?? ''));

        return [
            'query_id' => $query->id,
            'items' => $items,
            'query_text_en' => (string) ($caption['description_en'] ?? ''),
            'query_text_ar' => (string) ($caption['description_ar'] ?? ''),
            'refine_query' => mb_substr($chip, 0, 80),
            'detected' => (string) ($caption['product_type'] ?? ''),
        ];
    }

    public function recordClick(string $queryId, string $productId): void
    {
        ImageSearchQuery::whereKey($queryId)->whereNull('clicked_product_id')->update(['clicked_product_id' => $productId]);
    }
}
