<?php

namespace App\Services\Ai\Features;

use App\Enums\AdminListingStatus;
use App\Enums\ProductStatus;
use App\Enums\VendorGlobalStatus;
use App\Enums\VendorListingStatus;
use App\Models\AdminListing;
use App\Models\Category;
use App\Models\Country;
use App\Models\Product;
use App\Models\VendorListing;
use App\Services\Customer\ListingQueryService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Read-only catalog access for the AI features (image search, assistant, categorisation, pricing). Everything is
 * scoped to one country: only active, visible products with an active listing there. Prices always come from the DB
 * in the listing currency; AI output is never trusted for prices, stock or IDs.
 */
class AiCatalogService
{
    public function __construct(private readonly ListingQueryService $listings) {}

    /**
     * Lowest active price per product in the country (admin + vendor listings), optionally capped.
     *
     * @param  list<string>|null  $productIds
     * @return array<string, float> product_id => lowest price (listing currency = country currency)
     */
    public function availableProducts(Country $country, ?float $maxPrice = null, ?array $productIds = null, ?array $categoryIds = null): array
    {
        $vendor = DB::table('vendor_listings as l')
            ->join('product_variants as pv', 'pv.id', '=', 'l.product_variant_id')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->join('vendors as v', 'v.id', '=', 'l.vendor_id')
            ->where('l.country_id', $country->id)
            ->where('l.status', VendorListingStatus::Active->value)
            ->whereNull('l.deleted_at')
            ->where('v.global_status', VendorGlobalStatus::Active->value)
            ->selectRaw('p.id as product_id, MIN(l.price) as price');

        $admin = DB::table('admin_listings as l')
            ->join('product_variants as pv', 'pv.id', '=', 'l.product_variant_id')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->where('l.country_id', $country->id)
            ->where('l.status', AdminListingStatus::Active->value)
            ->whereNull('l.deleted_at')
            ->selectRaw('p.id as product_id, MIN(l.price) as price');

        $out = [];
        foreach ([$vendor, $admin] as $query) {
            $query->where('p.status', ProductStatus::Active->value)
                ->whereNull('p.deleted_at')
                ->where('p.is_hidden', false)
                ->where('pv.is_hidden', false)
                ->where('p.is_age_restricted', false)
                ->when($productIds !== null, fn ($q) => $q->whereIn('p.id', $productIds))
                ->when($categoryIds, fn ($q) => $q->whereIn('p.category_id', $categoryIds))
                ->when($maxPrice !== null && $maxPrice > 0, fn ($q) => $q->where('l.price', '<=', $maxPrice))
                ->groupBy('p.id');

            foreach ($query->get() as $row) {
                $price = (float) $row->price;
                $out[$row->product_id] = isset($out[$row->product_id]) ? min($out[$row->product_id], $price) : $price;
            }
        }

        return $out;
    }

    /**
     * Keyword relevance among the given products (any word matches; more matched words rank higher).
     *
     * @param  list<string>  $productIds
     * @return array<string, float> product_id => score 0..1
     */
    public function keywordScores(array $productIds, string $query): array
    {
        preg_match_all('/[\p{L}\p{N}]{2,}/u', mb_strtolower($query), $m);
        $tokens = array_values(array_unique($m[0]));
        if ($tokens === [] || $productIds === []) {
            return [];
        }

        $rows = Product::query()->whereIn('products.id', $productIds)
            ->leftJoin('categories as c', 'c.id', '=', 'products.category_id')
            ->get(['products.id', 'products.name_en', 'products.name_ar', 'products.short_desc_en', 'products.short_desc_ar', 'c.name_en as cat_en', 'c.name_ar as cat_ar']);

        $scores = [];
        foreach ($rows as $row) {
            $haystack = mb_strtolower(implode(' ', [$row->name_en, $row->name_ar, $row->short_desc_en, $row->short_desc_ar, $row->cat_en, $row->cat_ar]));
            $hits = 0;
            foreach ($tokens as $token) {
                if (mb_strlen($token) >= 2 && str_contains($haystack, $token)) {
                    $hits++;
                }
            }
            if ($hits > 0) {
                $scores[$row->id] = $hits / count($tokens);
            }
        }

        return $scores;
    }

    /**
     * Storefront card shapes (same as /search) for products, in the given order: the platform (admin) listing
     * first when active, else the cheapest active vendor listing.
     *
     * @param  list<string>  $productIds
     * @return list<array<string, mixed>>
     */
    public function cards(Country $country, array $productIds, ?string $customerId = null, ?float $maxPrice = null): array
    {
        if ($productIds === []) {
            return [];
        }

        $wishlist = $this->listings->wishlistListingIds($customerId);

        $admin = AdminListing::query()
            ->whereHas('productVariant', fn ($q) => $q->whereIn('product_id', $productIds))
            ->where('country_id', $country->id)->where('status', AdminListingStatus::Active->value)
            ->when($maxPrice, fn ($q) => $q->where('price', '<=', $maxPrice))
            ->with(['productVariant.product.images', 'productVariant.images', 'productVariant.product.category:id,name_en,name_ar,slug', 'primaryShippingMethod'])
            ->orderBy('price')->get()
            ->groupBy(fn (AdminListing $l) => $l->productVariant->product_id)->map->first();

        $vendor = VendorListing::query()
            ->whereHas('productVariant', fn ($q) => $q->whereIn('product_id', $productIds))
            ->whereHas('vendor', fn ($q) => $q->where('global_status', VendorGlobalStatus::Active->value))
            ->where('country_id', $country->id)->where('status', VendorListingStatus::Active->value)
            ->when($maxPrice, fn ($q) => $q->where('price', '<=', $maxPrice))
            ->with([
                'vendor:id,store_name,store_rating_avg',
                'productVariant:id,sku,slug,variant_name,variant_name_ar,product_id',
                'productVariant.product.category:id,name_en,name_ar,slug',
                'productVariant.product.customAttributes',
                'primaryShippingMethod',
            ])
            ->orderBy('price')->get()
            ->groupBy(fn (VendorListing $l) => $l->productVariant->product_id)->map->first();

        $cards = [];
        foreach ($productIds as $productId) {
            if ($listing = $admin->get($productId)) {
                $cards[] = $this->listings->toAdminCardShape($listing, $listing->productVariant->product, $country, in_array($listing->id, $wishlist, true));
            } elseif ($listing = $vendor->get($productId)) {
                $cards[] = $this->listings->toCardShape($listing, $listing->productVariant->product, $country, in_array($listing->id, $wishlist, true));
            }
        }

        return $cards;
    }

    /** "Parent › Child › Leaf" path in a locale, cached. */
    public function categoryPath(?string $categoryId, string $locale = 'en'): string
    {
        if (! $categoryId) {
            return '';
        }

        return $this->categoryPaths($locale)[$categoryId] ?? '';
    }

    /** @return array<string, string> category id => full path */
    public function categoryPaths(string $locale = 'en'): array
    {
        return Cache::remember('ai:category_paths:'.$locale, 600, function () use ($locale) {
            $rows = Category::query()->whereNull('merged_into_id')->get(['id', 'parent_id', 'name_en', 'name_ar'])->keyBy('id');
            $paths = [];
            foreach ($rows as $id => $row) {
                $parts = [];
                $cursor = $row;
                $guard = 0;
                while ($cursor && $guard++ < 10) {
                    array_unshift($parts, $locale === 'ar' ? ($cursor->name_ar ?: $cursor->name_en) : $cursor->name_en);
                    $cursor = $cursor->parent_id ? $rows->get($cursor->parent_id) : null;
                }
                $paths[$id] = implode(' › ', $parts);
            }

            return $paths;
        });
    }

    /** @return Collection<int, Category> active, non-merged categories */
    public function activeCategories(): Collection
    {
        return Category::query()->where('is_active', true)->whereNull('merged_into_id')->get(['id', 'parent_id', 'name_en', 'name_ar', 'depth']);
    }
}
