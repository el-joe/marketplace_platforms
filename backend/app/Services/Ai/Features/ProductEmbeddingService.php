<?php

namespace App\Services\Ai\Features;

use App\Enums\AiFeature;
use App\Models\Category;
use App\Models\CategoryEmbedding;
use App\Models\Product;
use App\Models\ProductEmbedding;
use App\Models\ProductImage;
use App\Services\Ai\AiGateway;
use App\Services\Ai\Data\AiActor;
use App\Services\Ai\Data\AiRequest;
use App\Services\Ai\Vector\VectorCodec;
use Illuminate\Support\Facades\Storage;

/**
 * M1-09: product vectors for search by image, the assistant and category suggestions.
 *
 * OpenAI has no image-embedding model, so each product becomes "vision caption of its primary photo + names +
 * category path + brand" and that text is embedded (text-embedding-3-small, 512 dims). A query photo goes through
 * the same vision prompt, so both sides live in the same text space. Vectors are packed float32 in MySQL BLOBs and
 * scanned per country (VectorCodec::cosine) — fine for tens of thousands of products; swap for Meilisearch/Qdrant later.
 */
class ProductEmbeddingService
{
    public function __construct(
        private readonly AiGateway $gateway,
        private readonly AiCatalogService $catalog,
    ) {}

    /** The vision prompt + schema shared by product indexing and query photos. */
    public function describeImage(string $imageDataUrl, AiActor $actor, array $mockContext = []): array
    {
        $result = $this->gateway->json(AiFeature::ImageSearch, 'vision_describe', new AiRequest(
            task: 'vision_describe',
            model: $this->gateway->model('vision'),
            system: 'You describe the main product in a shopping photo so it can be matched with an online catalog. '
                .'Focus on the single most prominent product. Describe only the product (type, colours, material, pattern, style, visible brand text) — '
                .'if a person appears, never describe the person (no age, gender, ethnicity, body or identity). '
                .'Set is_product=false when no sellable product is visible. Give short keywords in English and Arabic.',
            user: 'Describe the main product in this photo.',
            schema: [
                'type' => 'object',
                'properties' => [
                    'is_product' => ['type' => 'boolean'],
                    'product_type' => ['type' => 'string'],
                    'category_guess' => ['type' => 'string'],
                    'colours' => ['type' => 'array', 'items' => ['type' => 'string']],
                    'material' => ['type' => 'string'],
                    'style' => ['type' => 'string'],
                    'description_en' => ['type' => 'string'],
                    'description_ar' => ['type' => 'string'],
                    'keywords_en' => ['type' => 'array', 'items' => ['type' => 'string']],
                    'keywords_ar' => ['type' => 'array', 'items' => ['type' => 'string']],
                ],
                'required' => ['is_product', 'product_type', 'category_guess', 'colours', 'material', 'style', 'description_en', 'description_ar', 'keywords_en', 'keywords_ar'],
                'additionalProperties' => false,
            ],
            images: [$imageDataUrl],
            context: $mockContext,
            maxOutputTokens: 500,
            safetyIdentifier: $actor->safetyIdentifier(),
        ), $actor);

        return (array) $result->data;
    }

    /** Text that represents a vision description in vector space. */
    public static function captionText(array $caption): string
    {
        return trim(implode(' ', array_filter([
            $caption['product_type'] ?? '',
            $caption['category_guess'] ?? '',
            implode(' ', (array) ($caption['colours'] ?? [])),
            $caption['material'] ?? '',
            $caption['style'] ?? '',
            $caption['description_en'] ?? '',
            $caption['description_ar'] ?? '',
            implode(' ', (array) ($caption['keywords_en'] ?? [])),
            implode(' ', (array) ($caption['keywords_ar'] ?? [])),
        ])));
    }

    /** (Re)indexes one product; skipped when name/category/image did not change. Returns true when written. */
    public function index(Product $product, bool $force = false): bool
    {
        $product->loadMissing(['brand:id,name_en,name_ar', 'images' => fn ($q) => $q->orderByDesc('is_primary')->orderBy('position')]);
        $image = $product->images->first()
            ?? ProductImage::whereIn('product_variant_id', $product->variants()->pluck('id'))->orderByDesc('is_primary')->orderBy('position')->first();
        $imagePath = $image && $image->path ? Storage::disk($image->disk ?: 'public')->path($image->path) : null;
        $imageHash = $imagePath && is_file($imagePath) ? hash_file('sha256', $imagePath) : null;

        $model = $this->gateway->model('embedding');
        $sourceHash = hash('sha256', implode('|', [$product->name_en, $product->name_ar, $product->short_desc_en, $product->category_id, $product->brand_id, $imageHash, $model]));
        $existing = ProductEmbedding::where('product_id', $product->id)->where('model', $model)->first();

        if (! $force && $existing && $existing->source_hash === $sourceHash) {
            return false;
        }

        $actor = AiActor::system();
        $caption = $existing?->caption_json ?? [];
        if ($imageHash && (($caption['image_hash'] ?? null) !== $imageHash)) {
            $caption = $this->describeImage(AiWritingService::dataUrl($imagePath), $actor, [
                'filename' => $product->name_en,
                'image_hash' => $imageHash,
            ]) + ['image_hash' => $imageHash];
        }

        $text = implode("\n", array_filter([
            $product->name_en,
            $product->name_ar,
            $product->short_desc_en,
            $product->short_desc_ar,
            $this->catalog->categoryPath($product->category_id, 'en'),
            $this->catalog->categoryPath($product->category_id, 'ar'),
            $product->brand?->name_en,
            self::captionText($caption),
        ]));

        [$vector] = $this->gateway->embed(AiFeature::ImageSearch, [$text], $actor, 'index_product');

        ProductEmbedding::updateOrCreate(
            ['product_id' => $product->id, 'model' => $model],
            [
                'dimensions' => count($vector),
                'vector' => VectorCodec::pack($vector),
                'caption_json' => $caption ?: null,
                'source_hash' => $sourceHash,
                'indexed_at' => now(),
            ],
        );

        return true;
    }

    /**
     * Nearest products among the given ids.
     *
     * @param  list<float>  $vector
     * @param  list<string>  $productIds
     * @return array<string, float> product_id => cosine, best first
     */
    public function nearestProducts(array $vector, array $productIds, int $limit = 60): array
    {
        $scores = [];
        ProductEmbedding::query()
            ->where('model', $this->gateway->model('embedding'))
            ->whereIn('product_id', $productIds)
            ->select(['id', 'product_id', 'vector'])
            ->chunkById(500, function ($rows) use ($vector, &$scores) {
                foreach ($rows as $row) {
                    $scores[$row->product_id] = VectorCodec::cosine($vector, VectorCodec::unpack($row->vector));
                }
            });

        arsort($scores);

        return array_slice($scores, 0, $limit, true);
    }

    /** Embeds every active category path (AR + EN) that changed. Returns how many were written. */
    public function indexCategories(): int
    {
        $model = $this->gateway->model('embedding');
        $pathsEn = $this->catalog->categoryPaths('en');
        $pathsAr = $this->catalog->categoryPaths('ar');
        $existing = CategoryEmbedding::where('model', $model)->pluck('source_hash', 'category_id');

        $pending = [];
        foreach ($this->catalog->activeCategories() as $category) {
            $text = ($pathsEn[$category->id] ?? $category->name_en).' | '.($pathsAr[$category->id] ?? $category->name_ar);
            $hash = hash('sha256', $text.'|'.$model);
            if (($existing[$category->id] ?? null) !== $hash) {
                $pending[$category->id] = ['text' => $text, 'hash' => $hash];
            }
        }

        foreach (array_chunk($pending, 100, true) as $chunk) {
            $vectors = $this->gateway->embed(AiFeature::Categorise, array_column($chunk, 'text'), AiActor::system(), 'index_categories');
            foreach (array_keys($chunk) as $i => $categoryId) {
                CategoryEmbedding::updateOrCreate(
                    ['category_id' => $categoryId, 'model' => $model],
                    ['dimensions' => count($vectors[$i]), 'vector' => VectorCodec::pack($vectors[$i]), 'source_hash' => $chunk[$categoryId]['hash']],
                );
            }
        }

        return count($pending);
    }

    /**
     * @param  list<float>  $vector
     * @return array<string, float> category_id => cosine, best first
     */
    public function nearestCategories(array $vector, int $limit = 10): array
    {
        $active = Category::where('is_active', true)->whereNull('merged_into_id')->pluck('id')->flip();
        $scores = [];
        foreach (CategoryEmbedding::where('model', $this->gateway->model('embedding'))->get(['category_id', 'vector']) as $row) {
            if ($active->has($row->category_id)) {
                $scores[$row->category_id] = VectorCodec::cosine($vector, VectorCodec::unpack($row->vector));
            }
        }
        arsort($scores);

        return array_slice($scores, 0, $limit, true);
    }
}
