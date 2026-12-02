<?php

namespace App\Services\Ai\Features;

use App\Enums\AdminListingStatus;
use App\Enums\AiFeature;
use App\Enums\VendorListingStatus;
use App\Models\Country;
use App\Models\Product;
use App\Models\ProductEmbedding;
use App\Services\Ai\AiGateway;
use App\Services\Ai\Vector\VectorCodec;
use Illuminate\Support\Facades\DB;

/**
 * M2-35 C smart pricing — statistics first, no LLM call (≈ zero cost):
 *   comparables = other active listings of the same product in the country, else the most similar products
 *   (by vector) in the same category; p25 / median / p75 in the country currency only (never mixed currencies);
 *   suggested band = [p25, median] for volume or [median, p75] for margin, never below the seller's cost price
 *   or the category's FBN minimum price (M2-07) for FBN listings.
 * Advisory only: prices are never changed, and other sellers' identities or costs are never shown.
 */
class PricingSuggestionService
{
    public const MIN_COMPARABLES = 3;

    public function __construct(
        private readonly AiGateway $gateway,
        private readonly AiCatalogService $catalog,
    ) {}

    /**
     * @return array{enough_data: bool, currency: string, country: string, count: int, p25?: float, median?: float, p75?: float, suggested_min?: float, suggested_max?: float, position_percent?: int|null, basis?: string}
     */
    public function suggest(Product $product, Country $country, ?float $currentPrice, ?float $costPrice, string $goal = 'volume', ?string $excludeVendorId = null, ?float $minimumPrice = null): array
    {
        $this->gateway->ensureAvailable(AiFeature::Pricing);

        $currency = (string) $country->currency_code;
        $base = ['currency' => $currency, 'country' => $country->name_en, 'count' => 0, 'enough_data' => false];

        $prices = $this->listingPrices([$product->id], $country, $currency, $excludeVendorId);
        $basis = 'same_product';

        if (count($prices) < self::MIN_COMPARABLES) {
            $basis = 'similar_products';
            $prices = array_merge($prices, $this->listingPrices($this->similarProductIds($product, $country), $country, $currency, $excludeVendorId));
        }

        if (count($prices) < self::MIN_COMPARABLES) {
            return $base + ['count' => count($prices)];
        }

        sort($prices);
        $p25 = $this->percentile($prices, 25);
        $median = $this->percentile($prices, 50);
        $p75 = $this->percentile($prices, 75);

        [$min, $max] = $goal === 'margin' ? [$median, $p75] : [$p25, $median];
        // Never suggest below the seller's cost price or the FBN minimum price of the category (M2-07).
        $floor = max((float) ($costPrice ?? 0), (float) ($minimumPrice ?? 0));
        if ($floor > 0) {
            $min = max($min, $floor);
            $max = max($max, $min);
        }

        $position = null;
        if ($currentPrice !== null && $currentPrice > 0) {
            $below = count(array_filter($prices, fn ($p) => $p < $currentPrice));
            $position = (int) round(100 * $below / count($prices));
        }

        return [
            'enough_data' => true,
            'currency' => $currency,
            'country' => $country->name_en,
            'count' => count($prices),
            'p25' => round($p25, 2),
            'median' => round($median, 2),
            'p75' => round($p75, 2),
            'suggested_min' => round($min, 2),
            'suggested_max' => round($max, 2),
            'position_percent' => $position,
            'basis' => $basis,
            'floor' => $floor > 0 ? round($floor, 2) : null,
        ];
    }

    /** @return list<float> */
    private function listingPrices(array $productIds, Country $country, string $currency, ?string $excludeVendorId): array
    {
        if ($productIds === []) {
            return [];
        }

        $vendor = DB::table('vendor_listings as l')->join('product_variants as pv', 'pv.id', '=', 'l.product_variant_id')
            ->whereIn('pv.product_id', $productIds)->where('l.country_id', $country->id)->where('l.currency', $currency)
            ->where('l.status', VendorListingStatus::Active->value)->whereNull('l.deleted_at')
            ->when($excludeVendorId, fn ($q) => $q->where('l.vendor_id', '!=', $excludeVendorId))
            ->pluck('l.price');

        $admin = DB::table('admin_listings as l')->join('product_variants as pv', 'pv.id', '=', 'l.product_variant_id')
            ->whereIn('pv.product_id', $productIds)->where('l.country_id', $country->id)->where('l.currency', $currency)
            ->where('l.status', AdminListingStatus::Active->value)->whereNull('l.deleted_at')
            ->pluck('l.price');

        return $vendor->merge($admin)->map(fn ($p) => (float) $p)->filter(fn ($p) => $p > 0)->values()->all();
    }

    /** @return list<string> up to 15 nearest products in the same category (excluding the product itself) */
    private function similarProductIds(Product $product, Country $country): array
    {
        $sameCategory = array_keys($this->catalog->availableProducts($country, null, null, [$product->category_id]));
        $sameCategory = array_values(array_diff($sameCategory, [$product->id]));
        if ($sameCategory === []) {
            return [];
        }

        $own = ProductEmbedding::where('product_id', $product->id)->where('model', $this->gateway->model('embedding'))->value('vector');
        if (! $own) {
            return array_slice($sameCategory, 0, 15);
        }

        $ownVector = VectorCodec::unpack($own);
        $scores = [];
        foreach (ProductEmbedding::whereIn('product_id', $sameCategory)->get(['product_id', 'vector']) as $row) {
            $scores[$row->product_id] = VectorCodec::cosine($ownVector, VectorCodec::unpack($row->vector));
        }
        arsort($scores);

        return array_slice(array_keys($scores) ?: $sameCategory, 0, 15);
    }

    /** @param list<float> $sorted */
    private function percentile(array $sorted, int $percent): float
    {
        $index = ($percent / 100) * (count($sorted) - 1);
        $low = (int) floor($index);
        $high = (int) ceil($index);

        return $sorted[$low] + ($sorted[$high] - $sorted[$low]) * ($index - $low);
    }
}
