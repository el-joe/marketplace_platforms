<?php

namespace App\Services\Customer;

use App\Enums\ClassifiedListingStatus;
use App\Enums\GlobalSystemType;
use App\Enums\ProductStatus;
use App\Enums\TravelPackageStatus;
use App\Enums\VendorGlobalStatus;
use App\Enums\VendorListingStatus;
use App\Models\AdminListing;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\ClassifiedCategory;
use App\Models\ClassifiedListing;
use App\Models\Country;
use App\Models\Customer;
use App\Models\ExclusiveContract;
use App\Models\Marketer;
use App\Models\MarketerListing;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TravelPackage;
use App\Models\Vendor;
use App\Models\VendorListing;
use App\Services\FlashSaleService;
use App\Services\Media\ListingImageResolver;
use App\Support\Bilingual;
use App\Support\CategoryPlacementFilter;
use App\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ListingQueryService
{
    public function __construct(
        private readonly ListingImageResolver $imageResolver,
    ) {}

    /**
     * Base listing query for a category (+ descendants) grid: active listings,
     * active vendor, active product within the given category IDs.
     *
     * @param  list<string>  $categoryIds
     */
    public function baseCategoryQuery(Country $country, array $categoryIds)
    {
        return VendorListing::query()
            ->join('product_variants as pv', 'pv.id', '=', 'vendor_listings.product_variant_id')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->join('vendors as v', 'v.id', '=', 'vendor_listings.vendor_id')
            ->where('vendor_listings.country_id', $country->id)
            ->where('vendor_listings.status', VendorListingStatus::Active->value)
            ->whereNull('vendor_listings.deleted_at')
            ->where(fn ($query) => CategoryPlacementFilter::whereInCategories($query, $categoryIds))
            ->where('p.status', ProductStatus::Active->value)
            ->whereNull('p.deleted_at')
            ->where('p.is_hidden', false)
            ->where('pv.is_hidden', false)
            ->where('v.global_status', VendorGlobalStatus::Active->value)
            ->select('vendor_listings.*');
    }

    /**
     * Base listing query for text search: active listings whose product matches
     * the query, active vendor. Kept listing-centric so the same product sold by
     * multiple vendors appears once per vendor listing, not deduped per product.
     */
    public function baseSearchQuery(Country $country, string $query)
    {
        $builder = VendorListing::query()
            ->join('product_variants as pv', 'pv.id', '=', 'vendor_listings.product_variant_id')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->join('vendors as v', 'v.id', '=', 'vendor_listings.vendor_id')
            ->where('vendor_listings.country_id', $country->id)
            ->where('vendor_listings.status', VendorListingStatus::Active->value)
            ->whereNull('vendor_listings.deleted_at')
            ->where('p.status', ProductStatus::Active->value)
            ->whereNull('p.deleted_at')
            ->where('p.is_hidden', false)
            ->where('pv.is_hidden', false)
            ->where('v.global_status', VendorGlobalStatus::Active->value)
            ->select('vendor_listings.*');

        return $builder->where(function ($q) use ($query) {
            $this->applyTextSearch($q, $query);
        });
    }

    /**
     * Apply a multi-word text search against product name/description fields.
     * Each token must appear (AND across tokens) in at least one of the
     * searched columns (OR across columns). Avoids the FULLTEXT
     * innodb_ft_min_token_size pitfall for short tokens like "15".
     */
    private function applyTextSearch($builder, string $query): void
    {
        $tokens = preg_split('/\s+/', mb_strtolower(trim($query)), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($tokens as $token) {
            $pattern = '%'.addcslashes($token, '%_\\').'%';
            $builder->where(function ($q) use ($pattern) {
                $q->where('p.name_en', 'like', $pattern)
                    ->orWhere('p.name_ar', 'like', $pattern)
                    ->orWhere('p.short_desc_en', 'like', $pattern)
                    ->orWhere('p.model_number', 'like', $pattern)
                    ->orWhere('pv.variant_name', 'like', $pattern)
                    ->orWhere('pv.variant_name_ar', 'like', $pattern);
            });
        }
    }

    /**
     * Apply the standard grid filters (price, brand, rating, condition, fulfillment,
     * stock, attributes) to a VendorListing query built from baseCategoryQuery().
     *
     * @param  array<string,mixed>  $filters
     * @param  list<string>|null  $categoryIds  Pre-resolved category IDs (category subtree, or
     *                                          union of subtrees for a custom page). When omitted,
     *                                          resolved from $filters['category'] (id or slug).
     */
    public function applyFilters($builder, array $filters, ?array $categoryIds = null)
    {
        if (! empty($filters['category'])) {
            $categoryIds ??= app(CategoryService::class)->getCategoryScopeForFilter($filters['category']);
            if ($categoryIds !== null) { // null = all-categories custom page
                CategoryPlacementFilter::whereInCategories($builder, $categoryIds);
            }
        }
        if (! empty($filters['brand'])) {
            $builder->where('p.brand_id', $filters['brand']);
        }
        if (! empty($filters['price_min'])) {
            $builder->where('vendor_listings.price', '>=', Money::number($filters['price_min']));
        }
        if (! empty($filters['price_max'])) {
            $builder->where('vendor_listings.price', '<=', Money::number($filters['price_max']));
        }
        if (! empty($filters['rating_min'])) {
            $builder->where('vendor_listings.rating_avg', '>=', $filters['rating_min']);
        }
        if (! empty($filters['condition'])) {
            $builder->where('vendor_listings.condition', $filters['condition']);
        }
        if (! empty($filters['fulfillment_model'])) {
            $builder->where('vendor_listings.fulfillment_model', $filters['fulfillment_model']);
        }
        if (empty($filters['include_oos'])) {
            $builder->whereHas('warehouseInventories', fn ($q) => $q->where('quantity_available', '>', 0));
        }
        if (! empty($filters['attributes']) && is_array($filters['attributes'])) {
            foreach ($filters['attributes'] as $attrCode => $values) {
                $values = is_array($values) ? $values : explode(',', (string) $values);
                $values = array_values(array_filter(array_map('trim', $values), fn ($v) => $v !== ''));
                if (! $values) {
                    continue;
                }
                if (SizingFilters::handles($attrCode)) {
                    SizingFilters::apply($builder, $attrCode, $values, 'p.id', 'vendor_listings.id');

                    continue;
                }
                $builder->whereExists(function ($sub) use ($attrCode, $values) {
                    $sub->select(DB::raw(1))
                        ->from('product_variant_attributes as pva')
                        ->join('attributes as a', 'a.id', '=', 'pva.attribute_id')
                        ->join('attribute_values as av', 'av.id', '=', 'pva.attribute_value_id')
                        ->whereColumn('pva.product_variant_id', 'vendor_listings.product_variant_id')
                        ->where('a.code', $attrCode)
                        ->where(fn ($match) => $match->whereIn('av.value_en', $values)->orWhereIn('av.value_ar', $values));
                });
            }
        }

        return $builder;
    }

    /**
     * Apply sort to a VendorListing category query, falling back to the default
     * buy-box ordering (express_fbn/merchant_fbp/marketplace, then price).
     */
    public function applySort($builder, string $sort)
    {
        return match ($sort) {
            'price_asc' => $builder->orderBy('vendor_listings.price', 'asc'),
            'price_desc' => $builder->orderBy('vendor_listings.price', 'desc'),
            'rating' => $builder->orderByDesc('vendor_listings.rating_avg'),
            'newest' => $builder->orderByDesc('vendor_listings.created_at'),
            'best_selling' => $builder->orderByDesc('vendor_listings.total_sold'),
            default => $builder
                ->orderByRaw('vendor_listings.score IS NULL, vendor_listings.score DESC')
                ->orderByRaw('vendor_listings.rating_avg IS NULL, vendor_listings.rating_avg DESC')
                ->orderByDesc('vendor_listings.rating_count')
                ->orderBy('vendor_listings.price'),
        };
    }

    /**
     * Paginate category listings with filters, sort, and eager loads applied.
     *
     * @param  list<string>  $categoryIds
     * @param  array<string,mixed>  $filters
     */
    public function paginateForCategory(
        Country $country,
        array $categoryIds,
        array $filters,
        int $perPage = 20,
    ): LengthAwarePaginator {
        $builder = $this->baseCategoryQuery($country, $categoryIds)
            ->with([
                'vendor:id,store_name,store_rating_avg',
                'productVariant:id,sku,slug,variant_name,variant_name_ar,product_id',
                'productVariant.images',
                'productVariant.product.images',
                'productVariant.product.category:id,name_en,name_ar,slug',
                'primaryShippingMethod:id,badge_label_en,badge_label_ar,badge_color_hex,badge_text_color_hex,badge_icon_color_hex,badge_image_path,min_delivery_days,max_delivery_days,is_express_type,badge_show_delivery_time,badge_delivery_text_en,badge_delivery_text_ar,badge_icon',
            ]);

        $builder = $this->applyFilters($builder, $filters);
        $builder = $this->applySort($builder, $filters['sort'] ?? 'relevance');

        return $builder->paginate($perPage);
    }

    /**
     * Resolve the best buy-box listing for a product variant in a country.
     * Admin listings (Nawy Express / platform stock) always win over vendor listings.
     *
     * Returns an object with:
     *   ->id             listing UUID
     *   ->price          BIGINT base-currency
     *   ->listing_type   'admin' | 'vendor'
     *   ->vendor         Vendor|null
     *   ->primaryShippingMethod  ShippingMethod|null
     *   ->productVariant ProductVariant
     */
    public function getForVariant(
        string $productVariantId,
        Country $country,
        int $limit = 10,
    ): Collection {
        // 1. Check admin listing first (platform stock always wins)
        $admin = AdminListing::query()
            ->where('product_variant_id', $productVariantId)
            ->where('country_id', $country->id)
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->with([
                'primaryShippingMethod:id,name,badge_label_en,badge_label_ar,badge_color_hex,badge_text_color_hex,badge_icon_color_hex,badge_image_path,min_delivery_days,max_delivery_days,is_express_type,badge_show_delivery_time,badge_delivery_text_en,badge_delivery_text_ar,badge_icon',
                'productVariant:id,sku',
            ])
            ->orderBy('price')
            ->get()
            ->map(function (AdminListing $al) {
                $al->setAttribute('listing_type', 'admin');
                $al->setAttribute('vendor', null);

                return $al;
            });

        if ($admin->isNotEmpty()) {
            return $admin->take($limit);
        }

        // 2. Fall back to vendor listings
        return VendorListing::query()
            ->where('product_variant_id', $productVariantId)
            ->where('country_id', $country->id)
            ->where('status', VendorListingStatus::Active->value)
            ->whereHas('vendor', fn ($q) => $q->where('global_status', VendorGlobalStatus::Active->value))
            ->with([
                'vendor:id,store_name,store_rating_avg,store_rating_count',
                'primaryShippingMethod:id,name,badge_label_en,badge_label_ar,badge_color_hex,badge_text_color_hex,badge_icon_color_hex,badge_image_path,min_delivery_days,max_delivery_days,is_express_type,badge_show_delivery_time,badge_delivery_text_en,badge_delivery_text_ar,badge_icon',
                'productVariant:id,sku',
            ])
            ->orderByRaw('score IS NULL, score DESC')
            ->orderByRaw('rating_avg IS NULL, rating_avg DESC')
            ->orderByDesc('rating_count')
            ->orderBy('price')
            ->limit($limit)
            ->get()
            ->map(function (VendorListing $vl) {
                $vl->setAttribute('listing_type', 'vendor');

                return $vl;
            });
    }

    /**
     * Resolve the best buy-box listing for each product in a collection.
     * AdminListing (platform/Express FBN) always wins over VendorListing.
     *
     * Returns array keyed by product_id → VendorListing|AdminListing|null
     */
    public function getBuyBoxForProducts(
        Collection $products,
        Country $country,
    ): array {
        $productIds = $products->pluck('id')->all();

        // Collect all variant IDs for these products
        $variantMap = [];  // variant_id => product_id
        foreach ($products as $product) {
            foreach ($product->variants as $variant) {
                $variantMap[$variant->id] = $product->id;
            }
        }
        $variantIds = array_keys($variantMap);

        if (empty($variantIds)) {
            return array_fill_keys($productIds, null);
        }

        // ── Admin listings (platform stock — always first) ────────────────────
        $adminListings = AdminListing::query()
            ->whereIn('product_variant_id', $variantIds)
            ->where('country_id', $country->id)
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->with([
                'primaryShippingMethod:id,name,badge_label_en,badge_label_ar,badge_color_hex,badge_text_color_hex,badge_icon_color_hex,badge_image_path,min_delivery_days,max_delivery_days,is_express_type,badge_show_delivery_time,badge_delivery_text_en,badge_delivery_text_ar,badge_icon',
                'productVariant:id,sku,slug,variant_name,variant_name_ar,product_id',
                'productVariant.images',
                'productVariant.product.brand',
            ])
            ->orderBy('price')
            ->get()
            ->groupBy('product_variant_id');

        // ── Vendor listings (second priority) ──────────────────────────────────
        $vendorListings = VendorListing::query()
            ->whereIn('product_variant_id', $variantIds)
            ->where('country_id', $country->id)
            ->where('status', VendorListingStatus::Active->value)
            ->whereHas('vendor', fn ($q) => $q->where('global_status', VendorGlobalStatus::Active->value))
            ->with([
                'primaryShippingMethod:id,name,badge_label_en,badge_label_ar,badge_color_hex,badge_text_color_hex,badge_icon_color_hex,badge_image_path,min_delivery_days,max_delivery_days,is_express_type,badge_show_delivery_time,badge_delivery_text_en,badge_delivery_text_ar,badge_icon',
                'vendor:id,store_name,store_rating_avg',
                'productVariant:id,sku,slug,variant_name,variant_name_ar,product_id',
                'productVariant.images',
                'productVariant.product.brand',
            ])
            ->orderByRaw('score IS NULL, score DESC')
            ->orderByRaw('rating_avg IS NULL, rating_avg DESC')
            ->orderByDesc('rating_count')
            ->orderBy('price')
            ->get()
            ->groupBy('product_variant_id');

        // ── Marketer listings (lowest priority — only when no admin/vendor) ────
        $marketerListings = ! Marketer::storefrontEnabled() ? collect() : MarketerListing::query()
            ->whereIn('product_variant_id', $variantIds)
            ->where('country_id', $country->id)
            ->where('status', 'active')
            ->whereHas('marketer', fn ($q) => $q->where('global_status', VendorGlobalStatus::Active->value))
            ->with([
                'marketer:id,name',
                'marketer.marketerJobs',
                'marketer.marketerProfile:id,marketer_id,profile_slug,qr_code_path',
                'productVariant:id,sku,slug,variant_name,variant_name_ar,product_id',
                'productVariant.images',
                'productVariant.product.brand',
            ])
            ->orderByRaw('score IS NULL, score DESC')
            ->orderBy('price')
            ->get()
            ->groupBy('product_variant_id');

        // ── Build result: admin first → vendor → marketer ──────────────────────
        $result = [];

        foreach ($products as $product) {
            $bestListing = null;

            foreach ($product->variants as $variant) {
                if ($adminListings->has($variant->id)) {
                    $bestListing = $adminListings->get($variant->id)->first();
                    break;
                }
            }

            if ($bestListing === null) {
                foreach ($product->variants as $variant) {
                    if ($vendorListings->has($variant->id)) {
                        $bestListing = $vendorListings->get($variant->id)->first();
                        break;
                    }
                }
            }

            if ($bestListing === null) {
                foreach ($product->variants as $variant) {
                    if ($marketerListings->has($variant->id)) {
                        $bestListing = $marketerListings->get($variant->id)->first();
                        break;
                    }
                }
            }

            $result[$product->id] = $bestListing;
        }

        return $result;
    }

    /**
     * Given a mixed collection of listings, keep only the best listing per product_variant_id.
     * Priority: AdminListing (1) > VendorListing (2) > MarketerListing (3).
     * Within the same type, lower price wins.
     *
     * @param  array<VendorListing|AdminListing|MarketerListing>  $listings
     * @return array<VendorListing|AdminListing|MarketerListing>
     */
    public function dedupByVariant(array $listings): array
    {
        $priority = [AdminListing::class => 1, VendorListing::class => 2, MarketerListing::class => 3];
        $best = [];

        foreach ($listings as $listing) {
            $vid = $listing->product_variant_id;
            $p = $priority[get_class($listing)] ?? 99;

            if (! isset($best[$vid])) {
                $best[$vid] = [$p, $listing];
            } else {
                [$existingP, $existingL] = $best[$vid];
                if ($p < $existingP || ($p === $existingP && $listing->price < $existingL->price)) {
                    $best[$vid] = [$p, $listing];
                }
            }
        }

        return array_values(array_map(fn ($pair) => $pair[1], $best));
    }

    /**
     * Canonical listing card shape returned by EVERY listing grid endpoint.
     * All grid APIs must use this method — never build listing card arrays inline.
     */
    public function toCardShape(
        VendorListing $listing,
        Product $product,
        Country $country,
        bool $isWishlisted = false,
        bool $isSponsored = false,
    ): array {
        $variant = $listing->productVariant;
        // M2-16: during a live flash sale the flash price is the price and the regular price is struck through.
        $pricing = app(FlashSaleService::class)->customerPricing($listing);
        $imagesSlider = $this->buildImagesSlider($variant, $product);
        $variantImage = $imagesSlider[0]['url'] ?? null;

        $url = route('customer.listing.show', [$country->site_code, $variant->id.'--'.$listing->id]);
        $url_param = $variant->id.'--'.$listing->id;

        return [
            'listing_id' => $listing->id,
            // Always a VendorListing here — Express-FBN is a fulfilment mode, not an admin listing;
            // the cart resolves the id by this type, so it must stay 'vendor'.
            'listing_type' => 'vendor',
            'listing_ref' => app(ListingIdentifierService::class)->buildListingRef($listing),
            'sku' => $variant->sku,
            'vendor_sku' => $listing->vendor_sku,
            'product_id' => $product->id,
            'product_slug' => $product->slug,
            'slug' => $product->slug,
            'variant_id' => $variant->id,
            'variant_slug' => $variant->slug,
            'product_url' => $url,
            'url_param' => $url_param,
            'variant_name' => $this->customerVariantNamePair($variant, $product),
            'variant_image' => $variantImage,
            'primary_image' => $variantImage,
            'image' => $variantImage ? ['url' => $variantImage, 'alt' => $imagesSlider[0]['alt'] ?? ['ar' => null, 'en' => null]] : null,
            'images' => $imagesSlider,
            'name' => $this->customerVariantNamePair($variant, $product),
            'name_en' => $this->customerVariantNamePair($variant, $product)['en'],
            'name_ar' => $this->customerVariantNamePair($variant, $product)['ar'],
            'product_name' => ['ar' => $product->name_ar, 'en' => $product->name_en],
            'thumbnail' => $variantImage,
            'category_name' => [
                'en' => $product->category?->name_en,
                'ar' => $product->category?->name_ar,
            ],
            'brand' => $product->brand ? [
                'id' => $product->brand->id,
                'name' => ['ar' => $product->brand->name_ar, 'en' => $product->brand->name_en],
                'slug' => $product->brand->slug,
                'logo_url' => $product->brand->logo_url,
            ] : null,
            'price' => $pricing['price'],
            'price_formatted' => number_format($pricing['price'], Money::decimals($country->currency_code)),
            'compare_at_price' => $this->strikeThroughPrice($pricing['price'], $pricing['compare_at_price']),
            'is_flash_price' => $pricing['flash_sale_submission_id'] !== null,
            'currency' => $country->currency_code,
            'condition' => $listing->condition,
            'is_admin_listing' => $listing->global_system_type === GlobalSystemType::ExpressFbn,
            'is_express_fbn' => $listing->global_system_type === GlobalSystemType::ExpressFbn,
            'fulfillment_model' => $listing->fulfillment_model,
            'vendor' => [
                'id' => $listing->vendor->id,
                'store_name' => $listing->vendor->store_name,
                'rating' => $listing->vendor->store_rating_avg,
            ],
            'shipping_badge' => $listing->primaryShippingMethod ? [
                'label' => [
                    'ar' => $listing->primaryShippingMethod->badge_label_ar,
                    'en' => $listing->primaryShippingMethod->badge_label_en,
                ],
                'color_hex' => $listing->primaryShippingMethod->badge_color_hex,
                'text_color_hex' => $listing->primaryShippingMethod->badge_text_color_hex,
                'icon_color_hex' => $listing->primaryShippingMethod->badge_icon_color_hex,
                'show_delivery_time' => (bool) $listing->primaryShippingMethod->badge_show_delivery_time,
                'delivery_text' => ['ar' => $listing->primaryShippingMethod->badge_delivery_text_resolved_ar, 'en' => $listing->primaryShippingMethod->badge_delivery_text_resolved_en],
                'icon' => (($listing->primaryShippingMethod->badge_icon ?? 'bolt') === 'none') ? null : ($listing->primaryShippingMethod->badge_icon ?? 'bolt'),
                'badge_image_url' => $listing->primaryShippingMethod->badge_image_url,
                'delivery_days_min' => $listing->primaryShippingMethod->minDaysWith($listing->preparation_days),
                'delivery_days_max' => $listing->primaryShippingMethod->maxDaysWith($listing->preparation_days),
                'is_express' => (bool) $listing->primaryShippingMethod->is_express_type,
            ] : null,
            'rating_avg' => $listing->rating_avg,
            'rating_count' => $listing->rating_count,
            'total_sold' => $listing->total_sold,
            'promo_badges' => PromoBadgeResolver::instance()->lookup(PromoBadgeResolver::typeOf($listing), $listing->id, $product->id),
            'is_wishlisted' => $isWishlisted,
            'is_sponsored' => $isSponsored,
            'has_custom_attributes' => (bool) $product->has_custom_attributes,
            'custom_attributes' => $product->customerCustomAttributes(),
        ];
    }

    /**
     * Forces https on storage URLs when the app is behind a reverse proxy
     * that terminates TLS (standard Laravel practice).
     */
    private function ensureHttps(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        if (config('app.env') !== 'local' && str_starts_with($url, 'http://')) {
            return 'https://'.substr($url, 7);
        }

        return $url;
    }

    /**
     * Builds the ordered image array for a variant: its own images, or, only
     * when it has none, the product's variant-agnostic fallback images.
     * Never both (ListingImageResolver — enhancement.md P-17).
     */
    private function buildImagesSlider($variant, Product $product): array
    {
        return array_map(fn ($img) => $img->toArray(), $this->imageResolver->gallery($variant->id));
    }

    /**
     * Shape an AdminListing into the same card shape as toCardShape().
     * listing_type = 'admin', vendor = null (platform sells directly).
     */
    public function toAdminCardShape(
        AdminListing $listing,
        Product $product,
        Country $country,
        bool $isWishlisted = false,
    ): array {
        $variant = $listing->productVariant;
        $pricing = app(FlashSaleService::class)->customerPricing($listing);
        $imagesSlider = $this->buildImagesSlider($variant, $product);
        $variantImage = $imagesSlider[0]['url'] ?? null;

        return [
            'listing_id' => $listing->id,
            'listing_type' => 'admin',
            'listing_ref' => app(ListingIdentifierService::class)->buildListingRef($listing),
            'sku' => $variant->sku,
            'vendor_sku' => null,
            'admin_sku' => $listing->platform_sku ?? $variant->sku,
            'product_id' => $product->id,
            'product_slug' => $product->slug,
            'slug' => $product->slug,
            'variant_id' => $variant->id,
            'variant_slug' => $variant->slug,
            'variant_name' => $this->customerVariantNamePair($variant, $product),
            'variant_image' => $variantImage,
            'primary_image' => $variantImage,
            'image' => $variantImage ? ['url' => $variantImage, 'alt' => $imagesSlider[0]['alt'] ?? ['ar' => null, 'en' => null]] : null,
            'images' => $imagesSlider,
            'product_url' => "/products/p-{$listing->id}",
            'url_param' => "p-{$listing->id}",
            'name' => $this->customerVariantNamePair($variant, $product),
            'name_ar' => $this->customerVariantNamePair($variant, $product)['ar'],
            'name_en' => $this->customerVariantNamePair($variant, $product)['en'],
            'product_name' => ['ar' => $product->name_ar, 'en' => $product->name_en],
            'category_name' => [
                'en' => $product->category?->name_en,
                'ar' => $product->category?->name_ar,
            ],
            'brand' => $product->brand ? [
                'id' => $product->brand->id,
                'name' => ['ar' => $product->brand->name_ar, 'en' => $product->brand->name_en],
                'slug' => $product->brand->slug,
                'logo_url' => $product->brand->logo_url,
            ] : null,
            'price' => $pricing['price'],
            'price_formatted' => number_format($pricing['price'], Money::decimals($country->currency_code)),
            'compare_at_price' => $this->strikeThroughPrice($pricing['price'], $pricing['compare_at_price']),
            'is_flash_price' => $pricing['flash_sale_submission_id'] !== null,
            'currency' => $country->currency_code,
            'condition' => $listing->condition,
            'is_admin_listing' => true,
            'is_express_fbn' => true,
            'fulfillment_model' => $listing->fulfillment_model ?? 'fbn',
            'express_badge' => [
                'label' => ['ar' => $listing->express_badge_label_ar, 'en' => $listing->express_badge_label_en],
            ],
            'sold_by' => ['ar' => $listing->sold_by_label_ar, 'en' => $listing->sold_by_label_en],
            'vendor' => null,
            'rating_avg' => (float) $listing->rating_avg,
            'rating_count' => (int) $listing->rating_count,
            'promo_badges' => PromoBadgeResolver::instance()->lookup(PromoBadgeResolver::typeOf($listing), $listing->id, $product->id),
            'is_wishlisted' => $isWishlisted,
            'is_sponsored' => false,
            'shipping_badge' => $listing->primaryShippingMethod ? [
                'label' => [
                    'ar' => $listing->primaryShippingMethod->badge_label_ar,
                    'en' => $listing->primaryShippingMethod->badge_label_en,
                ],
                'color_hex' => $listing->primaryShippingMethod->badge_color_hex,
                'text_color_hex' => $listing->primaryShippingMethod->badge_text_color_hex,
                'icon_color_hex' => $listing->primaryShippingMethod->badge_icon_color_hex,
                'show_delivery_time' => (bool) $listing->primaryShippingMethod->badge_show_delivery_time,
                'delivery_text' => ['ar' => $listing->primaryShippingMethod->badge_delivery_text_resolved_ar, 'en' => $listing->primaryShippingMethod->badge_delivery_text_resolved_en],
                'icon' => (($listing->primaryShippingMethod->badge_icon ?? 'bolt') === 'none') ? null : ($listing->primaryShippingMethod->badge_icon ?? 'bolt'),
                'badge_image_url' => $listing->primaryShippingMethod->badge_image_url,
                'delivery_days_min' => $listing->primaryShippingMethod->minDaysWith($listing->preparation_days),
                'delivery_days_max' => $listing->primaryShippingMethod->maxDaysWith($listing->preparation_days),
                'is_express' => (bool) $listing->primaryShippingMethod->is_express_type,
            ] : null,
            'has_custom_attributes' => (bool) $product->has_custom_attributes,
            'custom_attributes' => $product->customerCustomAttributes(),
        ];
    }

    /**
     * Shape a MarketerListing into the standard card shape.
     * listing_type = 'marketer'. Marketer info replaces vendor.
     */
    public function toMarketerCardShape(
        MarketerListing $listing,
        Product $product,
        Country $country,
        bool $isWishlisted = false,
    ): array {
        $variant = $listing->productVariant;
        $imagesSlider = $this->buildImagesSlider($variant, $product);
        $variantImage = $imagesSlider[0]['url'] ?? null;
        $marketer = $listing->marketer;
        $profile = $marketer?->marketerProfile;

        // Use the source (vendor/admin) listing ID for the URL so ProductDetailController
        // can resolve the listing correctly. The marketer listing ID is kept in listing_id
        // for cart attribution and referral tracking.
        $sourceLinkId = $listing->source_listing_id ?? $listing->id;
        $url = route('customer.listing.show', [$country->site_code, $variant->id.'--'.$sourceLinkId]);
        $urlParam = $variant->id.'--'.$sourceLinkId;

        return [
            'listing_id' => $listing->id,
            'listing_type' => 'marketer',
            'listing_ref' => $listing->referral_code ?? $listing->id,
            'sku' => $variant->sku,
            'vendor_sku' => null,
            'product_id' => $product->id,
            'product_slug' => $product->slug,
            'slug' => $product->slug,
            'variant_id' => $variant->id,
            'variant_slug' => $variant->slug,
            'product_url' => $url,
            'url_param' => $urlParam,
            'variant_name' => $this->customerVariantNamePair($variant, $product),
            'variant_image' => $variantImage,
            'primary_image' => $variantImage,
            'image' => $variantImage ? ['url' => $variantImage, 'alt' => $imagesSlider[0]['alt'] ?? ['ar' => null, 'en' => null]] : null,
            'images' => $imagesSlider,
            'name' => $this->customerVariantNamePair($variant, $product),
            'name_en' => $this->customerVariantNamePair($variant, $product)['en'],
            'name_ar' => $this->customerVariantNamePair($variant, $product)['ar'],
            'product_name' => ['ar' => $product->name_ar, 'en' => $product->name_en],
            'thumbnail' => $variantImage,
            'category_name' => [
                'en' => $product->category?->name_en,
                'ar' => $product->category?->name_ar,
            ],
            'brand' => $product->brand ? [
                'id' => $product->brand->id,
                'name' => ['ar' => $product->brand->name_ar, 'en' => $product->brand->name_en],
                'slug' => $product->brand->slug,
                'logo_url' => $product->brand->logo_url,
            ] : null,
            'price' => $listing->price,
            'price_formatted' => number_format($listing->price, Money::decimals($listing->currency)),
            'compare_at_price' => $this->strikeThroughPrice($listing->price, $listing->compare_at_price),
            'currency' => $country->currency_code,
            'condition' => $listing->condition,
            'is_admin_listing' => false,
            'is_express_fbn' => false,
            // Own-FBN listings (source_listing_id IS NULL) ship from a platform
            // warehouse; promotion-proxy listings fulfil via their source listing.
            'fulfillment_model' => $listing->source_listing_id === null ? 'fbn' : 'marketer',
            'vendor' => null,
            'marketer' => $marketer ? [
                'id' => $marketer->id,
                'name' => $marketer->name,
                'marketer_type' => $marketer->marketerJobs->first()?->key,
                'profile_slug' => $profile?->profile_slug,
                'profile_url' => $profile?->profile_slug
                    ? rtrim(config('app.frontend_url', config('app.url')), '/').'/marketer/'.$profile->profile_slug
                    : null,
            ] : null,
            'referral_code' => $listing->referral_code,
            'referral_link' => $listing->referral_link,
            'shipping_badge' => null, // Marketer listings use campaign vendor shipping
            'rating_avg' => $listing->rating_avg,
            'rating_count' => $listing->rating_count,
            'total_sold' => $listing->total_sold,
            'promo_badges' => PromoBadgeResolver::instance()->lookup(PromoBadgeResolver::typeOf($listing), $listing->id, $product->id),
            'is_wishlisted' => $isWishlisted,
            'is_sponsored' => false,
            'has_custom_attributes' => (bool) $product->has_custom_attributes,
            'custom_attributes' => $product->customerCustomAttributes(),
        ];
    }

    /**
     * Dispatch to the correct card shape based on listing type.
     */
    public function toMixedCardShape(
        VendorListing|AdminListing|MarketerListing $listing,
        Product $product,
        Country $country,
        bool $isWishlisted = false,
        bool $isSponsored = false,
    ): array {
        if ($listing instanceof AdminListing) {
            return $this->toAdminCardShape($listing, $product, $country, $isWishlisted);
        }

        if ($listing instanceof MarketerListing) {
            return $this->toMarketerCardShape($listing, $product, $country, $isWishlisted);
        }

        return $this->toCardShape($listing, $product, $country, $isWishlisted, $isSponsored);
    }

    public function wishlistListingIds(?string $customerId): array
    {
        if ($customerId === null) {
            return [];
        }

        $rows = DB::table('wishlist_items')
            ->where('customer_id', $customerId)
            ->select('vendor_listing_id', 'admin_listing_id', 'marketer_listing_id')
            ->get();

        return $rows->pluck('vendor_listing_id')
            ->merge($rows->pluck('admin_listing_id'))
            ->merge($rows->pluck('marketer_listing_id'))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Paginate ClassifiedListing for a resolved category, including its direct children.
     */
    public function paginateForClassifiedCategory(
        ?string $categoryId,
        int $perPage = 20,
        array $filters = [],
        ?Country $country = null,
    ): LengthAwarePaginator {
        $sections = app(ClassifiedSectionService::class);

        // Only ads of categories that are visible (active, ancestors active, offered in the visitor's country):
        // ads of a disabled category are hidden here, never deleted.
        if ($categoryId !== null) {
            $category = ClassifiedCategory::find($categoryId);
            $visibleIds = $category ? $sections->visibleBranchIds($category, $country) : [];
        } else {
            $visibleIds = $sections->visibleIds($country);
        }

        $query = ClassifiedListing::where('status', ClassifiedListingStatus::Active->value)
            ->whereIn('classified_category_id', $visibleIds)
            ->with(['images', 'seller', 'city'])
            ->orderByDesc('created_at');

        if (! empty($filters['listing_purpose'])) {
            $query->where('listing_purpose', $filters['listing_purpose']);
        }

        if (! empty($filters['seller_type'])) {
            $query->where('seller_type', $filters['seller_type'] === 'vendor' ? Vendor::class : Customer::class);
        }

        if (! empty($filters['city_id'])) {
            $query->where('city_id', $filters['city_id']);
        }

        if (isset($filters['lat'], $filters['lng'])) {
            $query->withinRadius((float) $filters['lat'], (float) $filters['lng'], (float) ($filters['radius_km'] ?? 25));
        }

        if (! empty($filters['min_price'])) {
            $query->where('price', '>=', Money::number($filters['min_price']));
        }

        if (! empty($filters['max_price'])) {
            $query->where('price', '<=', Money::number($filters['max_price']));
        }

        return $query->paginate($perPage);
    }

    /**
     * Batch-resolve the active exclusive contract for each listing in a page of results,
     * checking listing-level contracts first and falling back to category-wide contracts.
     *
     * @param  Collection<int, ClassifiedListing>  $listings
     * @return array<string, ExclusiveContract> Keyed by listing id.
     */
    public function exclusiveContractsForListings($listings): array
    {
        $listingIds = $listings->pluck('id')->all();
        $categoryIds = $listings->pluck('classified_category_id')->unique()->values()->all();

        if (empty($listingIds)) {
            return [];
        }

        $contracts = ExclusiveContract::where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->where(function ($q) use ($listingIds, $categoryIds) {
                $q->whereIn('classified_listing_id', $listingIds)
                    ->orWhere(function ($q2) use ($categoryIds) {
                        $q2->whereNull('classified_listing_id')
                            ->whereIn('classified_category_id', $categoryIds);
                    });
            })
            ->with('marketer')
            ->get();

        $byListing = $contracts->whereNotNull('classified_listing_id')->keyBy('classified_listing_id');
        $byCategory = $contracts->whereNull('classified_listing_id')->keyBy('classified_category_id');

        $result = [];
        foreach ($listings as $listing) {
            $result[$listing->id] = $byListing->get($listing->id) ?? $byCategory->get($listing->classified_category_id);
        }

        return $result;
    }

    /**
     * Canonical card shape for classified listings on browse/search grids.
     */
    public function toClassifiedCardShape(ClassifiedListing $listing, ?ExclusiveContract $exclusiveContract = null): array
    {
        return [
            'listing_id' => $listing->id,
            'listing_number' => $listing->listing_number,
            'source_type' => 'classified',
            'title_en' => $listing->title_en,
            'title_ar' => $listing->title_ar,
            'slug' => $listing->listing_number,
            'thumbnail' => $listing->images->first()?->file_path
                ? asset('storage/'.$listing->images->first()->file_path)
                : null,
            'images' => $listing->images->map(fn ($img) => [
                'id' => $img->id,
                'url' => asset('storage/'.$img->file_path),
                'is_primary' => (bool) ($img->is_primary ?? false),
                'position' => (int) ($img->position ?? 0),
            ])->values()->all(),
            'price' => $listing->price,
            'price_formatted' => number_format($listing->price, Money::decimals($listing->currency)),
            'currency' => $listing->currency,
            'price_negotiable' => (bool) $listing->price_negotiable,
            'listing_purpose' => $listing->listing_purpose,
            'location' => $listing->city?->name_en,
            'seller_type' => $listing->seller_type === Vendor::class ? 'vendor' : 'customer',
            'images_count' => $listing->images->count(),
            'attributes' => $listing->attributes ?? [],
            'created_at' => $listing->created_at?->toIso8601String(),
            'exclusive_contract' => $exclusiveContract ? [
                'marketer' => [
                    'id' => $exclusiveContract->marketer?->id,
                    'name' => $exclusiveContract->marketer?->name,
                ],
                'expires_at' => $exclusiveContract->ends_at?->toIso8601String(),
            ] : null,
        ];
    }

    /**
     * Paginate active TravelPackage, optionally filtered by travel category,
     * destination country/city, and departure date range.
     */
    public function paginateTravelPackages(
        ?string $travelCategoryId,
        int $perPage = 20,
        ?string $travelCountryId = null,
        ?string $travelCityId = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
    ): LengthAwarePaginator {
        return TravelPackage::where('status', TravelPackageStatus::Active->value)
            ->where('departure_date', '>=', Carbon::today())
            ->when($travelCategoryId, fn ($q) => $q->whereHas(
                'categories',
                fn ($q2) => $q2->where('travel_categories.id', $travelCategoryId),
            ))
            ->when($travelCountryId, fn ($q) => $q->where('destination_travel_country_id', $travelCountryId))
            ->when($travelCityId, fn ($q) => $q->where('destination_travel_city_id', $travelCityId))
            ->when($dateFrom, fn ($q) => $q->where('departure_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->where('departure_date', '<=', $dateTo))
            ->with([
                'agency:id,name',
                'categories:id,name_en,name_ar,slug',
                'destinationCountry:id,name_en,name_ar',
                'destinationCity:id,name_en,name_ar',
                'media' => fn ($q) => $q->orderBy('position')->limit(1),
            ])
            ->orderBy('departure_date')
            ->paginate($perPage);
    }

    /**
     * Canonical card shape for travel packages on browse grids.
     */
    public function toTravelCardShape(TravelPackage $package): array
    {
        return [
            'package_id' => $package->id,
            'source_type' => 'travel',
            'title_en' => $package->title_en,
            'title_ar' => $package->title_ar,
            'slug' => $package->slug,
            'thumbnail' => $package->media->first()?->url(),
            'images' => $package->media->map(fn ($m) => [
                'id' => $m->id,
                'url' => $m->url(),
                'position' => (int) ($m->order_column ?? $m->position ?? 0),
            ])->values()->all(),
            'destination_country' => $package->destination_country,
            'destination_city' => $package->destination_city,
            'destination' => [
                'country_id' => $package->destination_travel_country_id,
                'country_en' => $package->destinationCountry?->name_en,
                'country_ar' => $package->destinationCountry?->name_ar,
                'city_id' => $package->destination_travel_city_id,
                'city_en' => $package->destinationCity?->name_en,
                'city_ar' => $package->destinationCity?->name_ar,
            ],
            'departure_date' => $package->departure_date?->toDateString(),
            'return_date' => $package->return_date?->toDateString(),
            'duration_days' => $package->duration_days,
            'duration_nights' => $package->duration_nights,
            'price' => $package->price,
            'price_formatted' => number_format($package->price, Money::decimals($package->currency)),
            'currency' => $package->currency,
            'available_seats' => $package->available_seats,
            'seats_remaining' => $package->seatsRemaining(),
            'agency_name' => $package->agency?->name,
            'categories' => $package->categories->map(fn ($c) => [
                'name_en' => $c->name_en,
                'slug' => $c->slug,
            ])->toArray(),
            'link' => '/travel',
        ];
    }

    /**
     * Customer-facing variant name: the product's name followed by the variant's
     * distinguishing detail, resolved for the current locale, e.g.
     * "Samsung Galaxy Book4 Pro 16 Moon Gray / 512GB".
     */
    private function customerVariantName(ProductVariant $variant, Product $product): string
    {
        $locale = app()->getLocale();
        $productName = $locale === 'ar' ? $product->name_ar : $product->name_en;
        $detail = $locale === 'ar'
            ? ($variant->variant_name_ar ?: $variant->variant_name)
            : $variant->variant_name;
        $detail = $detail ?: $variant->sku;

        return trim(collect([$productName, $detail])->filter()->implode(' '));
    }

    /**
     * The was-price a product card may strike through: only when it is above the
     * current price. A compare_at_price equal to (or below) the selling price is not
     * a discount, so cards must not show it (e.g. "120" next to a struck "120").
     */
    private function strikeThroughPrice(int|float|string|null $price, int|float|string|null $compareAtPrice): int|float|string|null
    {
        if ($compareAtPrice === null || $price === null) {
            return null;
        }

        return (float) $compareAtPrice > (float) $price ? $compareAtPrice : null;
    }

    /**
     * Same as customerVariantName(), but returns both locales at once as
     * {"ar": ..., "en": ...} so card shapes carry a locale-aware name that the
     * frontend can pick from directly, instead of one baked to app()->getLocale().
     */
    private function customerVariantNamePair(ProductVariant $variant, Product $product): array
    {
        $build = function (string $locale) use ($variant, $product): string {
            $productName = $locale === 'ar' ? $product->name_ar : $product->name_en;
            $detail = $locale === 'ar'
                ? ($variant->variant_name_ar ?: $variant->variant_name)
                : $variant->variant_name;
            $detail = $detail ?: $variant->sku;

            return trim(collect([$productName, $detail])->filter()->implode(' '));
        };

        return [
            'ar' => $build('ar'),
            'en' => $build('en'),
        ];
    }

    // ─── Custom-page mixed listing grid (admin + vendor + marketer) ──────────

    /**
     * Per-type "lean" id queries sharing one column set, so they can be UNIONed
     * and paginated/sorted in the database (total, last_page and items stay
     * consistent across blocks; no unbounded load of the admin catalogue).
     *
     * @param  list<string>  $types
     * @param  list<string>|null  $categoryIds  null = no category restriction
     */
    public function mixedIdQuery(Country $country, array $types, ?array $categoryIds, array $filters): ?Builder
    {
        $union = null;
        foreach (['admin', 'vendor', 'marketer'] as $type) {
            if (! in_array($type, $types, true) || ($type === 'marketer' && ! Marketer::storefrontEnabled())) {
                continue;
            }
            $q = $this->mixedTypeQuery($type, $country, $categoryIds, $filters);
            $union = $union ? $union->unionAll($q) : $q;
        }

        return $union;
    }

    private function mixedTypeQuery(string $type, Country $country, ?array $categoryIds, array $filters)
    {
        $table = $type.'_listings';
        $q = DB::table("$table as l")
            ->join('product_variants as pv', 'pv.id', '=', 'l.product_variant_id')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->where('l.country_id', $country->id)
            ->where('l.status', 'active')
            ->whereNull('l.deleted_at')
            ->where('p.status', 'active')
            ->whereNull('p.deleted_at')
            ->where('p.is_hidden', false)
            ->where('pv.is_hidden', false);

        $rank = ['admin' => 0, 'vendor' => 1, 'marketer' => 2][$type];
        $boost = $type === 'admin' ? 'l.search_boost' : '0';
        $q->selectRaw("'$type' as ltype, l.id as lid, pv.id as variant_id, p.id as product_id, l.price, l.rating_avg, l.created_at, l.total_sold, l.score, $rank as trank, $boost as boost");

        if ($type === 'vendor') {
            $q->join('vendors as v', 'v.id', '=', 'l.vendor_id')->where('v.global_status', 'active');
        } elseif ($type === 'marketer') {
            $q->join('marketers as mk', 'mk.id', '=', 'l.marketer_id')
                ->where('mk.global_status', 'active')
                ->where('l.listing_category', 'product');
        } else {
            // one card per variant (same de-dup the old admin block did)
            $q->whereNotExists(fn ($s) => $s->select(DB::raw(1))->from('admin_listings as a2')
                ->whereColumn('a2.product_variant_id', 'l.product_variant_id')
                ->whereColumn('a2.country_id', 'l.country_id')
                ->where('a2.status', 'active')->whereNull('a2.deleted_at')
                ->whereColumn('a2.id', '<', 'l.id'));
        }

        if ($categoryIds !== null) {
            CategoryPlacementFilter::whereInCategories($q, $categoryIds);
        }
        if (! empty($filters['brand'])) {
            $q->where('p.brand_id', $filters['brand']);
        }
        if (! empty($filters['price_min'])) {
            $q->where('l.price', '>=', Money::number($filters['price_min']));
        }
        if (! empty($filters['price_max'])) {
            $q->where('l.price', '<=', Money::number($filters['price_max']));
        }
        if (! empty($filters['rating_min'])) {
            $q->where('l.rating_avg', '>=', $filters['rating_min']);
        }
        if (! empty($filters['condition'])) {
            $q->where('l.condition', $filters['condition']);
        }
        if (! empty($filters['fulfillment_model'])) {
            if ($type !== 'marketer') {
                $q->where('l.fulfillment_model', $filters['fulfillment_model']);
            } elseif ($filters['fulfillment_model'] === 'fbn') {
                // Own-FBN marketer listings (source_listing_id IS NULL) are effectively
                // fbn; promotion-proxy marketer listings have no stored fulfillment_model.
                $q->whereNull('l.source_listing_id');
            } else {
                $q->whereRaw('1 = 0'); // marketer listings do not carry other fulfillment models
            }
        }
        if (empty($filters['include_oos']) && $type !== 'admin') {
            // vendor: own stock; marketer: stock of its source listing
            $q->whereExists(function ($s) use ($type) {
                $s->select(DB::raw(1))->from('warehouse_inventories as wi')->where('wi.quantity_available', '>', 0);
                if ($type === 'vendor') {
                    $s->whereColumn('wi.vendor_listing_id', 'l.id');
                } else {
                    $s->where(function ($w) {
                        // Promotion-proxy marketer listings: stock lives on the source listing.
                        $w->where(fn ($x) => $x->where('l.source_type', 'vendor_listing')->whereColumn('wi.vendor_listing_id', 'l.source_listing_id'))
                            ->orWhere(fn ($x) => $x->where('l.source_type', 'admin_listing')->whereColumn('wi.admin_listing_id', 'l.source_listing_id'))
                            // Own-FBN marketer listings: stock is keyed directly by marketer_listing_id.
                            ->orWhere(fn ($x) => $x->whereNull('l.source_listing_id')->whereColumn('wi.marketer_listing_id', 'l.id'));
                    });
                }
            });
        }
        if (! empty($filters['attributes']) && is_array($filters['attributes'])) {
            foreach ($filters['attributes'] as $attrCode => $values) {
                $values = is_array($values) ? $values : explode(',', (string) $values);
                $values = array_values(array_filter(array_map('trim', $values), fn ($v) => $v !== ''));
                if (! $values) {
                    continue;
                }
                if (SizingFilters::handles($attrCode)) {
                    if ($attrCode === SizingFilters::SIZE_CODE && $type !== 'vendor') {
                        $q->whereRaw('1 = 0'); // size guides belong to vendor listings only
                    } else {
                        SizingFilters::apply($q, $attrCode, $values, 'p.id', 'l.id');
                    }

                    continue;
                }
                $q->whereExists(function ($sub) use ($attrCode, $values) {
                    $sub->select(DB::raw(1))->from('product_variant_attributes as pva')
                        ->join('attributes as a', 'a.id', '=', 'pva.attribute_id')
                        ->join('attribute_values as av', 'av.id', '=', 'pva.attribute_value_id')
                        ->whereColumn('pva.product_variant_id', 'l.product_variant_id')
                        ->where('a.code', $attrCode)
                        ->where(fn ($match) => $match->whereIn('av.value_en', $values)->orWhereIn('av.value_ar', $values));
                });
            }
        }

        return $q;
    }

    /**
     * Paginate the merged admin+vendor+marketer set and return
     * [paginator-of-ids, cards]. Sort applies across the WHOLE merged set:
     * relevance = admin, vendor, marketer blocks in that order (admin by
     * search_boost, others by score/rating), the other sorts are global.
     */
    public function paginateMixed(Country $country, array $types, ?array $categoryIds, array $filters, int $page, int $perPage, array $wishlistIds): array
    {
        $union = $categoryIds === [] ? null : $this->mixedIdQuery($country, $types, $categoryIds, $filters);
        if (! $union) {
            return [['total' => 0, 'last_page' => 1, 'current_page' => $page, 'per_page' => $perPage], []];
        }

        $outer = DB::query()->fromSub($union, 'u');
        $total = (clone $outer)->count();
        $outer = match ($filters['sort'] ?? 'relevance') {
            'price_asc' => $outer->orderBy('price'),
            'price_desc' => $outer->orderByDesc('price'),
            'rating' => $outer->orderByRaw('rating_avg IS NULL, rating_avg DESC'),
            'newest' => $outer->orderByDesc('created_at'),
            'best_selling' => $outer->orderByDesc('total_sold'),
            default => $outer->orderBy('trank')->orderByDesc('boost')
                ->orderByRaw('score IS NULL, score DESC')->orderByRaw('rating_avg IS NULL, rating_avg DESC')->orderBy('price'),
        };
        $rows = $outer->orderBy('trank')->orderBy('lid')->forPage($page, $perPage)->get();

        $meta = ['total' => $total, 'last_page' => max(1, (int) ceil($total / $perPage)), 'current_page' => $page, 'per_page' => $perPage];
        if ($rows->isEmpty()) {
            return [$meta, []];
        }

        $img = fn ($q) => $q->select('id', 'product_variant_id', 'product_id', 'path', 'disk', 'alt_text_en', 'alt_text_ar', 'position', 'is_primary')->orderBy('position')->limit(1);
        $with = [
            'productVariant:id,sku,slug,variant_name,variant_name_ar,product_id',
            'productVariant.images' => $img,
            'productVariant.product.images' => $img,
            'productVariant.product.category:id,name_en,name_ar,slug',
            'productVariant.product.customAttributes',
        ];
        $models = [];
        foreach ([
            'admin' => [AdminListing::class, ['primaryShippingMethod:id,badge_label_en,badge_label_ar,badge_color_hex,badge_text_color_hex,badge_icon_color_hex,badge_image_path,min_delivery_days,max_delivery_days,is_express_type,badge_show_delivery_time,badge_delivery_text_en,badge_delivery_text_ar,badge_icon']],
            'vendor' => [VendorListing::class, ['vendor:id,store_name,store_rating_avg', 'primaryShippingMethod:id,badge_label_en,badge_label_ar,badge_color_hex,badge_text_color_hex,badge_icon_color_hex,badge_image_path,min_delivery_days,max_delivery_days,is_express_type,badge_show_delivery_time,badge_delivery_text_en,badge_delivery_text_ar,badge_icon']],
            'marketer' => [MarketerListing::class, ['marketer.marketerProfile', 'productVariant.product.brand']],
        ] as $type => [$class, $extra]) {
            $ids = $rows->where('ltype', $type)->pluck('lid')->all();
            if ($ids) {
                $models[$type] = $class::query()->whereIn('id', $ids)->with(array_merge($with, $extra))->get()->keyBy('id');
            }
        }
        $all = collect($models)->flatten();
        PromoBadgeResolver::instance()->prime(PromoBadgeResolver::tuplesForListings($all));

        $cards = [];
        foreach ($rows as $r) {
            $m = $models[$r->ltype][$r->lid] ?? null;
            if (! $m) {
                continue;
            }
            $cards[] = $this->toMixedCardShape($m, $m->productVariant->product, $country, in_array($m->id, $wishlistIds));
        }

        return [$meta, $cards];
    }

    /**
     * Facets for the merged set, computed from the SAME union as the grid so
     * counts always equal what the grid shows (not from the buy-box read model,
     * which only knows one winner per product and would disagree with a
     * listing-level, type-restricted grid).
     */
    public function mixedFacets(Country $country, array $types, ?array $categoryIds, array $filters): array
    {
        $empty = ['price_range' => ['min' => 0, 'max' => 0], 'attributes' => []];
        $union = $categoryIds === [] ? null : $this->mixedIdQuery($country, $types, $categoryIds, $filters);
        if (! $union) {
            return $empty;
        }
        $range = DB::query()->fromSub($union, 'u')->selectRaw('MIN(price) as low, MAX(price) as high')->first();

        // Filterable attributes that actually occur in the set (one grouped query).
        $rows = DB::table('product_variant_attributes as pva')
            ->join('attributes as a', 'a.id', '=', 'pva.attribute_id')
            ->joinSub($union, 'u', 'u.variant_id', '=', 'pva.product_variant_id')
            ->where('a.is_filterable', true)
            ->groupBy('pva.attribute_id', 'pva.attribute_value_id')
            ->selectRaw('pva.attribute_id, pva.attribute_value_id, COUNT(DISTINCT u.ltype, u.lid) as cnt')
            ->get();

        $attributes = [];
        if ($rows->isNotEmpty()) {
            $attrs = Attribute::query()->whereIn('id', $rows->pluck('attribute_id')->unique())
                ->with('values')->orderBy('sort_order')->get();
            $counts = $rows->groupBy('attribute_id');
            foreach ($attrs as $attribute) {
                $c = ($counts->get($attribute->id) ?? collect())->pluck('cnt', 'attribute_value_id');
                $values = $attribute->values->filter(fn ($v) => isset($c[$v->id]))->map(fn ($v) => [
                    'id' => $v->id, 'value' => Bilingual::pair($v, 'value'),
                    'color_hex' => $v->color_hex, 'count' => (int) $c[$v->id],
                ])->values()->all();
                $attributes[] = [
                    'id' => $attribute->id, 'code' => $attribute->code,
                    'name' => Bilingual::pair($attribute, 'name'),
                    'type' => $attribute->type->value, 'unit' => $attribute->unit, 'values' => $values,
                ];
            }
        }

        return ['price_range' => ['min' => Money::number($range->low ?? 0), 'max' => Money::number($range->high ?? 0)], 'attributes' => $attributes];
    }
}
