<?php

namespace App\Http\Controllers\Customer;

use App\Enums\GlobalSystemType;
use App\Enums\VendorListingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Customer\ListingDetailResource;
use App\Http\Responses\ApiResponse;
use App\Models\AdminListing;
use App\Models\Country;
use App\Models\Marketer;
use App\Models\MarketerListing;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\SizeGuide;
use App\Models\Vendor;
use App\Models\VendorListing;
use App\Models\WishlistItem;
use App\Services\Ads\PlacementAdService;
use App\Services\AppContextService;
use App\Services\Customer\ListingIdentifierService;
use App\Services\Customer\ListingQueryService;
use App\Services\Customer\ProductDetailEnrichmentService;
use App\Services\Customer\ProductViewService;
use App\Services\Customer\PromoBadgeResolver;
use App\Services\Customer\ReviewService;
use App\Services\Customer\SponsoredProductService;
use App\Services\Customer\UnifiedListingQueryService;
use App\Services\FlashSaleService;
use App\Services\Promotions\CampaignLineResolver;
use App\Services\Promotions\QuantityOfferService;
use App\Services\Shared\PageBuilderService;
use App\Services\Shipping\ListingOriginShippingIndicator;
use App\Services\WarrantyPlanService;
use App\Support\Bilingual;
use App\Support\Concerns\BuildsProductAttributeSelector;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ListingDetailController extends Controller
{
    use BuildsProductAttributeSelector;

    public function __construct(
        private readonly ListingIdentifierService $identifiers,
        private readonly ProductViewService $viewService,
        private readonly ReviewService $reviewService,
        private readonly ProductDetailEnrichmentService $enrichment,
        private readonly WarrantyPlanService $warrantyPlanService,
        private readonly ListingQueryService $listings,
        private readonly AppContextService $appContext,
        private readonly UnifiedListingQueryService $unifiedQuery,
        private readonly PageBuilderService $pageBuilder,
        private readonly FlashSaleService $flashSale,
        private readonly ListingOriginShippingIndicator $originShippingIndicator,
        private readonly PlacementAdService $placementAds,
    ) {}

    public function show(Request $request, $country, string $identifier): JsonResponse
    {
        // The storefront product URL /products/{p-uuid|v-uuid} (cards of Nawy platform and
        // vendor listings) is fetched as /l/{identifier}: accept the type-prefixed shorthand here.
        if (preg_match('/^(v|p)-[0-9a-f\-]{36}$/i', $identifier)) {
            return $this->showByTypeId($request, $country, $identifier);
        }

        $country = $request->attributes->get('country');
        $listing = $this->resolveListing($identifier, $country);

        if (! $listing) {
            return ApiResponse::error(__('common.exceptions.listing_detail.not_found'), [], 404);
        }

        return $this->buildDetailResponse($request, $country, $listing);
    }

    /**
     * Build the full listing detail response from an already-resolved listing.
     * Used when another controller has already determined the listing (e.g. admin buy-box injection).
     */
    public function showFromListing(Request $request, $country, VendorListing|AdminListing|MarketerListing $listing): JsonResponse
    {
        return $this->buildDetailResponse($request, $country, $listing);
    }

    /**
     * Product detail by type-prefixed listing ID shorthand.
     *
     * GET /v1/{country}/products/v-{uuid}  → VendorListing
     * GET /v1/{country}/products/p-{uuid}  → AdminListing (platform)
     *
     * Delegates to the existing show() logic by resolving the listing directly
     * from the type prefix, then forwarding to the full detail response.
     */
    public function showByTypeId(Request $request, $country, string $typeAndId): JsonResponse
    {
        $country = $request->attributes->get('country');

        if (! preg_match('/^(v|p)-([0-9a-f\-]{36})$/i', $typeAndId, $m)) {
            return ApiResponse::error(__('common.exceptions.listing_detail.not_found'), [], 404);
        }

        [, $type, $id] = $m;

        if ($type === 'p') {
            $listing = AdminListing::where('id', $id)
                ->where('country_id', $country->id)
                ->where('status', 'active')
                ->with([
                    'productVariant.product.images',
                    'productVariant.product.category',
                    'productVariant.product.brand',
                    'productVariant.product.highlights',
                    'productVariant.product.specifications',
                    'productVariant.product.customAttributes',
                    'productVariant.variantAttributes.attribute',
                    'productVariant.variantAttributes.attributeValue',
                    'primaryShippingMethod',
                ])
                ->first();
        } else {
            $listing = VendorListing::where('id', $id)
                ->where('country_id', $country->id)
                ->where('status', 'active')
                ->with([
                    'productVariant.product.images',
                    'productVariant.product.category',
                    'productVariant.product.brand',
                    'productVariant.product.highlights',
                    'productVariant.product.specifications',
                    'productVariant.product.customAttributes',
                    'productVariant.variantAttributes.attribute',
                    'productVariant.variantAttributes.attributeValue',
                    'vendor:id,store_name,store_rating_avg,store_rating_count',
                    'primaryShippingMethod',
                ])
                ->first();
        }

        if (! $listing) {
            return ApiResponse::error(__('common.exceptions.listing_detail.not_found'), [], 404);
        }

        return $this->buildDetailResponse($request, $country, $listing);
    }

    private function buildDetailResponse(Request $request, $country, VendorListing|AdminListing|MarketerListing $listing): JsonResponse
    {
        if ($listing instanceof MarketerListing && ! Marketer::storefrontEnabled()) {
            return ApiResponse::error(__('common.exceptions.listing_detail.not_found'), [], 404);
        }

        $siblings = $listing instanceof VendorListing
            ? $this->identifiers->getSiblings($listing, $country)
            : ['same_variant' => collect(), 'other_variants' => collect()];
        $product = $listing->productVariant->product;

        $deliveryOptions = $this->enrichment->getDeliveryOptions(
            $product,
            $country,
            $request->query('address_id'),
            $listing instanceof VendorListing ? $listing : null,
        );

        $isWishlisted = false;
        if ($customerId = auth('customer')->id()) {
            $wishlistColumn = match (true) {
                $listing instanceof AdminListing => 'admin_listing_id',
                $listing instanceof MarketerListing => 'marketer_listing_id',
                default => 'vendor_listing_id',
            };
            $isWishlisted = WishlistItem::where('customer_id', $customerId)
                ->where($wishlistColumn, $listing->id)
                ->exists();
        }

        $this->viewService->logView(
            product: $product,
            country: $country,
            customerId: auth('customer')->id(),
            sessionId: $request->hasSession() ? $request->session()->getId() : '',
            source: $request->query('source', 'direct'),
            referrerUrl: $request->header('Referer'),
        );

        $customer = auth('customer')->user();

        $bestSellerBadge = $this->enrichment->getBestSellerBadge($product, $country);
        $coupons = $this->enrichment->getApplicableCoupons($product, $country, $customer, $listing instanceof VendorListing ? $listing : null);
        $paymentOptions = $this->enrichment->getPaymentOptions($country, $this->currentPrice($listing), $customer);
        $warrantyPlans = $this->warrantyPlanService->getPlansForProduct($product, $country->id, $country->currency_code, Money::number($this->currentPrice($listing)));

        $reviews = $product->reviews()
            ->where('status', 'published')
            ->with([
                'vendorReply',
                'customer:id,name',
                'files',
                // vendor listing context
                'vendorListing.vendor:id,store_name',
                'vendorListing.productVariant.variantAttributes.attribute',
                'vendorListing.productVariant.variantAttributes.attributeValue',
                // admin listing context (platform reviews)
                'adminListing',
                'adminListing.productVariant.variantAttributes.attribute',
                'adminListing.productVariant.variantAttributes.attributeValue',
            ])
            ->orderByDesc('helpful_count')
            ->limit(5)
            ->get();

        $productAttributes = $this->productAttributesForListing($product, $listing->productVariant, $country);

        $audience = $customer ? 'logged_in' : 'guest';
        $sessionId = $request->header('X-Session-Id') ?? $request->cookie('session_id') ?? ($request->hasSession() ? $request->session()->getId() : null);
        $banner = fn (string $code) => $this->placementAds->resolve($code, $country, $audience, $sessionId, $product->id, $product->category_id);
        // Sponsored product of the same category for the ad bar (same as the product-slug PDP).
        $crossSellAd = $product->category_id
            ? app(SponsoredProductService::class)->forProductPage(
                country: $country,
                categoryId: $product->category_id,
                excludeProductId: $product->id,
                customerId: auth('customer')->id(),
                sessionId: $sessionId,
            )
            : null;

        return ApiResponse::success(new ListingDetailResource([
            'banner' => $banner('product_page_bottom'),
            'top_banner' => $banner('product_page_top'),
            'inline_banner_1' => $banner('product_page_inline_1'),
            'inline_banner_2' => $banner('product_page_inline_2'),
            'cross_sell_ad' => $crossSellAd,
            'listing' => $this->listingShape($listing, $country, $isWishlisted) + $this->listingPricingAndStockShape($listing),
            'seller' => $this->sellerShape($listing),
            'delivery_options' => $deliveryOptions,
            'best_seller_badge' => $bestSellerBadge,
            'coupons' => $coupons,
            'payment_options' => $paymentOptions,
            'product' => $this->productShape($product, $listing, $country),
            'product_attributes' => $productAttributes,
            'variant' => $this->variantShape($listing->productVariant),
            'other_sellers' => ($listing instanceof VendorListing ? $siblings['same_variant']->push($listing) : $siblings['same_variant'])
                ->sortBy('price')
                ->map(fn (VendorListing $l) => $this->otherSellerShape($l, $country, $l->id === $listing->id))
                ->values()
                ->all(),
            'other_variants' => $siblings['other_variants']->map(fn (VendorListing $l) => $this->otherVariantShape($l))->values()->all(),
            'reviews' => [
                'rating_avg' => (float) $listing->rating_avg,
                'rating_count' => (int) $listing->rating_count,
                'rating_percentage' => ($listing->rating_avg / 5) * 100,
                'rating_breakdown' => $this->reviewService->ratingBreakdown($product),
                'items' => $reviews->map(fn ($review) => $this->reviewShape($review))->values()->all(),
            ],
            'frequently_bought_together' => $this->frequentlyBoughtTogetherShape($product, $listing, $country),
            'related_products' => $this->relatedProductsShape($product, $country),
            'more_from_brand' => $this->moreFromBrandShape($product, $country),
            'previously_browsed' => $this->previouslyBrowsedShape($request, $product, $country),
            'top_picks' => $this->topPicksShape($request, $product, $country),
            'warranty_plans' => $warrantyPlans,
        ]));
    }

    private function resolveListing(string $identifier, $country): VendorListing|AdminListing|MarketerListing|null
    {
        if ($this->appContext->isNawyNow()) {
            return $this->identifiers->resolveAdminListing($identifier, $country->id);
        }

        if (str_contains($identifier, '--')) {
            $parsed = $this->identifiers->parseListingRef($identifier);

            if (! $parsed) {
                return null;
            }

            $result = VendorListing::whereHas('productVariant', fn ($q) => $q->where('id', $parsed['product_variant_id']))
                ->where('id', 'like', $parsed['listing_id_prefix'].'%')
                ->where('country_id', $country->id)
                ->where('status', 'active')
                ->with([
                    'productVariant.product.images',
                    'productVariant.product.category',
                    'productVariant.product.brand',
                    'productVariant.product.highlights',
                    'productVariant.product.specifications',
                    'productVariant.product.customAttributes',
                    'productVariant.variantAttributes.attribute',
                    'productVariant.variantAttributes.attributeValue',
                    'vendor:id,store_name,store_rating_avg,store_rating_count',
                    'primaryShippingMethod',
                ])
                ->first();

            if (! $result) {
                $result = MarketerListing::whereHas('productVariant', fn ($q) => $q->where('id', $parsed['product_variant_id']))
                    ->where('id', 'like', $parsed['listing_id_prefix'].'%')
                    ->where('country_id', $country->id)
                    ->where('status', 'active')
                    ->with([
                        'productVariant.product.images',
                        'productVariant.product.category',
                        'productVariant.product.brand',
                        'productVariant.product.highlights',
                        'productVariant.product.specifications',
                        'productVariant.product.customAttributes',
                        'productVariant.variantAttributes.attribute',
                        'productVariant.variantAttributes.attributeValue',
                        'marketer.marketerProfile',
                    ])
                    ->first();
            }

            return $result;
        }

        $type = $this->identifiers->detectType($identifier);

        $listing = $this->identifiers->resolve($identifier, $type, $country);

        if ($listing) {
            return $listing;
        }

        return $this->identifiers->resolveAdminListing($identifier, $country->id);
    }

    private function listingShape(VendorListing|AdminListing|MarketerListing $listing, $country, bool $isWishlisted): array
    {
        if ($listing instanceof AdminListing) {
            return [
                'listing_id' => $listing->id,
                'listing_type' => 'admin',
                'listing_ref' => $this->identifiers->buildListingRef($listing),
                'vendor_sku' => $listing->platform_sku,
                'sku' => $listing->productVariant->sku,
                'price' => $this->currentPrice($listing),
                'price_formatted' => number_format($this->currentPrice($listing), 2),
                'currency' => $country->currency_code,
                'condition' => $listing->condition,
                'condition_notes' => $listing->condition_notes,
                'is_admin_listing' => true,
                'is_express_fbn' => true,
                'fulfillment_model' => $listing->fulfillment_type,
                'global_system_type' => GlobalSystemType::ExpressFbn->value,
                'status' => $listing->status?->value,
                'max_order_quantity' => $listing->max_order_quantity,
                'total_sold' => $listing->total_sold,
                'rating_avg' => $listing->rating_avg,
                'rating_count' => $listing->rating_count,
                'is_global_shipping' => (bool) $listing->is_global_shipping,
                'is_wishlisted' => $isWishlisted,
                'international_shipping' => $this->originShippingIndicator->resolve($listing, $country),
            ];
        }

        if ($listing instanceof MarketerListing) {
            $marketer = $listing->marketer;
            $profile = $marketer?->marketerProfile;

            return [
                'listing_id' => $listing->id,
                'listing_ref' => $listing->referral_code ?? $listing->id,
                'vendor_sku' => null,
                'sku' => $listing->productVariant->sku,
                'price' => $this->currentPrice($listing),
                'price_formatted' => number_format($this->currentPrice($listing), 2),
                'currency' => $country->currency_code,
                'condition' => $listing->condition,
                'condition_notes' => null,
                'is_admin_listing' => false,
                'is_express_fbn' => false,
                'fulfillment_model' => 'marketer',
                'global_system_type' => null,
                'status' => $listing->status,
                'max_order_quantity' => null,
                'total_sold' => $listing->total_sold,
                'rating_avg' => $listing->rating_avg,
                'rating_count' => $listing->rating_count,
                'is_global_shipping' => false,
                'is_wishlisted' => $isWishlisted,
                // Marketer listings sell through a source vendor/admin listing
                // (see CartLineSource) rather than owning a country_id of
                // their own; resolving the true fulfilment-listing origin for
                // this indicator is out of scope here, so it degrades to null
                // (no "ships from" shown) rather than guessing.
                'international_shipping' => null,
                'listing_type' => 'marketer',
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
            ];
        }

        return [
            'listing_id' => $listing->id,
            'listing_type' => 'vendor',
            'listing_ref' => $this->identifiers->buildListingRef($listing),
            'vendor_sku' => $listing->vendor_sku,
            'sku' => $listing->productVariant->sku,
            'price' => $this->currentPrice($listing),
            'price_formatted' => number_format($this->currentPrice($listing), 2),
            'currency' => $country->currency_code,
            'condition' => $listing->condition,
            'condition_notes' => $listing->condition_notes,
            'is_admin_listing' => $listing->global_system_type === GlobalSystemType::ExpressFbn,
            'is_express_fbn' => $listing->global_system_type === GlobalSystemType::ExpressFbn,
            'fulfillment_model' => $listing->fulfillment_model,
            'global_system_type' => $listing->global_system_type?->value,
            'status' => $listing->status?->value,
            'max_order_quantity' => $listing->max_order_quantity,
            'total_sold' => $listing->total_sold,
            'rating_avg' => $listing->rating_avg,
            'rating_count' => $listing->rating_count,
            'is_global_shipping' => $listing->fulfillment_model === 'marketplace',
            'is_wishlisted' => $isWishlisted,
            'international_shipping' => $this->originShippingIndicator->resolve($listing, $country),
        ];
    }

    /**
     * Was-price, discount and stock state of the selected listing, so a PDP can show the
     * strike-through price and the out-of-stock / "only N left" state (product cards already
     * carry compare_at_price). Stock is read from the listing's warehouse inventory, the same
     * source the cart uses; a marketer listing sells from a source listing, so its stock is
     * reported as unknown (null).
     *
     * @return array{compare_at_price: float|int|null, discount_pct: int|null, in_stock: bool|null, available_quantity: int|null}
     */
    private function listingPricingAndStockShape(VendorListing|AdminListing|MarketerListing $listing): array
    {
        // M2-16: during a live flash sale the regular price is the struck-through was-price.
        $pricing = $listing instanceof MarketerListing ? null : $this->flashSale->customerPricing($listing);
        $price = (float) ($pricing['price'] ?? $listing->price);
        $compareAtPriceRaw = $pricing !== null ? $pricing['compare_at_price'] : $listing->compare_at_price;
        $compareAtPrice = $compareAtPriceRaw !== null ? (float) $compareAtPriceRaw : null;
        $hasDiscount = $compareAtPrice !== null && $compareAtPrice > $price && $compareAtPrice > 0;

        $availableQuantity = null;
        if (! $listing instanceof MarketerListing) {
            $availableQuantity = max(0, (int) $listing->warehouseInventories()->sum('quantity_available'));
        }

        return [
            'compare_at_price' => $hasDiscount ? $compareAtPriceRaw : null,
            'is_flash_price' => ($pricing['flash_sale_submission_id'] ?? null) !== null,
            'discount_pct' => $hasDiscount ? (int) round((1 - $price / $compareAtPrice) * 100) : null,
            'in_stock' => $availableQuantity === null ? null : $availableQuantity > 0,
            'available_quantity' => $availableQuantity,
            ...$this->campaignShape($listing),
        ];
    }

    /**
     * PROMO-ENGINE §9 (client notes M2-16, M2-03): the live campaign on the listing and its quantity-offer
     * chips ("Buy 2, save 15%"); campaigns-only tiers are listed only while a quantity campaign includes it.
     *
     * @return array{campaign: array<string, mixed>|null, quantity_offers: list<array<string, mixed>>}
     */
    private function campaignShape(VendorListing|AdminListing|MarketerListing $listing): array
    {
        $campaign = app(CampaignLineResolver::class)->liveCampaignFor($listing);

        return [
            'campaign' => $campaign ? [
                'id' => $campaign->id,
                'name_en' => $campaign->name_en,
                'name_ar' => $campaign->name_ar,
                'type' => $campaign->campaign_type,
                'ends_at' => $campaign->sale_ends_at?->toIso8601String(),
            ] : null,
            'quantity_offers' => app(QuantityOfferService::class)->present($listing, $campaign !== null && $campaign->offersQuantityOffers()),
        ];
    }

    /**
     * The price a customer pays for the listing right now: the live flash-sale price when
     * one applies (M2-16), otherwise the listing price.
     */
    private function currentPrice(VendorListing|AdminListing|MarketerListing $listing): int|float
    {
        if ($listing instanceof MarketerListing) {
            return $listing->price;
        }

        return $this->flashSale->customerPricing($listing)['price'];
    }

    private function sellerShape(VendorListing|AdminListing|MarketerListing $listing): array
    {
        if ($listing instanceof AdminListing) {
            return [
                'id' => null,
                'store_name' => 'Nawy',
                'rating_avg' => $listing->rating_avg,
                'rating_count' => $listing->rating_count,
                'is_admin_listing' => true,
                'vendor_details' => null,
            ];
        }

        if ($listing instanceof MarketerListing) {
            $marketer = $listing->marketer;

            return [
                'id' => $marketer?->id,
                'store_name' => $marketer?->name,
                'rating_avg' => $listing->rating_avg,
                'rating_count' => $listing->rating_count,
                'is_admin_listing' => false,
                'vendor_details' => null,
            ];
        }

        return [
            'id' => $listing->vendor->id,
            'store_name' => $listing->vendor->store_name,
            'rating_avg' => $listing->vendor->store_rating_avg,
            'rating_count' => $listing->vendor->store_rating_count,
            'is_admin_listing' => $listing->global_system_type === GlobalSystemType::ExpressFbn,
            'vendor_details' => $this->vendorDetailsShape($listing->vendor),
        ];
    }

    private function vendorDetailsShape(?Vendor $vendor): ?array
    {
        if (! $vendor) {
            return null;
        }

        return [
            'rating_avg' => (float) $vendor->store_rating_avg,
            'rating_count' => (int) $vendor->store_rating_count,
            'positive_rating_pct' => $vendor->positive_rating_pct,
            'item_as_shown_pct' => $vendor->positive_rating_pct,
            'partner_since_years' => $vendor->partner_years,
            'warranty_months' => $vendor->warranty_months,
            'easy_returns_enabled' => (bool) $vendor->easy_returns_enabled,
            'secure_payments_enabled' => (bool) $vendor->secure_payments_enabled,
        ];
    }

    private function productShape($product, VendorListing|AdminListing|MarketerListing $listing, Country $country): array
    {
        $flashSaleEndsAt = $this->flashSale->activeFlashSaleEndsAtForProduct($product->id, $country);

        return [
            'id' => $product->id,
            'slug' => $product->slug,
            'name' => Bilingual::pair($product, 'name'),
            'description' => Bilingual::pair($product, 'description'),
            'brand' => $product->brand ? [
                'id' => $product->brand->id,
                'name' => Bilingual::pair($product->brand, 'name'),
                'slug' => $product->brand->slug,
                'is_verified' => $product->brand->is_verified,
                'authenticity' => $product->brand->has_authenticity_guarantee ? [
                    'manufacturer_warranty_months' => $product->brand->manufacturer_warranty_months,
                    'notes' => Bilingual::pairFromKeys($product->brand, 'authenticity_notes_ar', 'authenticity_notes_en'),
                    'covered_country' => Bilingual::pair($country, 'name'),
                ] : null,
            ] : null,
            'category' => $product->category ? [
                'id' => $product->category->id,
                'name' => Bilingual::pair($product->category, 'name'),
                'slug' => $product->category->slug,
            ] : null,
            'breadcrumbs' => $product->category ? $this->breadcrumbs($product->category) : [],
            'images' => $product->images->map(fn ($img) => [
                'url' => $img->url,
                'is_primary' => $img->is_primary,
            ])->values()->all(),
            'rating_avg' => (float) $listing->rating_avg,
            'rating_count' => (int) $listing->rating_count,
            'attributes_summary' => $this->attributesSummary($product),
            'highlights' => $product->highlights->map(fn ($h) => [
                'id' => $h->id,
                'text' => Bilingual::pair($h, 'text'),
                'position' => $h->position,
            ])->values()->all(),
            'specifications' => $product->specifications->map(fn ($s) => [
                'id' => $s->id,
                'key' => Bilingual::pair($s, 'key'),
                'value' => Bilingual::pair($s, 'value'),
                'position' => $s->position,
            ])->values()->all(),
            'seo' => [
                'title' => Bilingual::pairFromKeys($product, 'seo_title_ar', 'seo_title_en'),
                'description' => Bilingual::pairFromKeys($product, 'seo_description_ar', 'seo_description_en'),
            ],
            'is_mega_deal' => $flashSaleEndsAt === null && $this->pageBuilder->isProductInActiveMegaDeal($product->id, $country),
            'is_flash_sale' => $flashSaleEndsAt !== null,
            'flash_sale_ends_at' => $flashSaleEndsAt?->toISOString(),
            'promo_badges' => PromoBadgeResolver::instance()->forOne(
                $listing instanceof VendorListing ? 'vendor' : ($listing instanceof AdminListing ? 'admin' : 'marketer'),
                $listing->id,
                $product->id,
            ),
            'has_custom_attributes' => (bool) $product->has_custom_attributes,
            'custom_attributes' => $product->customerCustomAttributes(),
            'size_guide_image' => $product->has_custom_attributes && $product->size_guide_image
                ? Storage::disk('public')->url($product->size_guide_image)
                : null,
            'size_guide' => $this->sizeGuideFor($product, $listing),
        ];
    }

    /**
     * The selling vendor's size guide for this listing. Only surfaced for
     * products with custom attributes switched on (made-to-measure items).
     *
     * @return array<string, mixed>|null
     */
    private function sizeGuideFor($product, VendorListing|AdminListing|MarketerListing $listing): ?array
    {
        if (! $product->has_custom_attributes || ! $listing instanceof VendorListing || ! $listing->size_guide_id) {
            return null;
        }

        $guide = SizeGuide::with('rows')->find($listing->size_guide_id);

        return $guide?->toCustomerArray();
    }

    private function breadcrumbs($category): array
    {
        $crumbs = [];

        // Root first: ancestors() has no order of its own, so sort by the nested-set lft.
        foreach ($category->ancestors()->defaultOrder()->get() as $ancestor) {
            $crumbs[] = [
                'id' => $ancestor->id,
                'name' => Bilingual::pair($ancestor, 'name'),
                'slug' => $ancestor->slug,
            ];
        }

        $crumbs[] = [
            'id' => $category->id,
            'name' => Bilingual::pair($category, 'name'),
            'slug' => $category->slug,
        ];

        return $crumbs;
    }

    private function attributesSummary($product): ?array
    {
        $variant = $product->variants->first();

        if (! $variant || $variant->variantAttributes->isEmpty()) {
            return null;
        }

        return [
            'ar' => $variant->variantAttributes
                ->map(fn ($va) => ($va->attribute?->name_ar).': '.($va->attributeValue?->value_ar ?? $va->value_text_ar))
                ->implode(', '),
            'en' => $variant->variantAttributes
                ->map(fn ($va) => ($va->attribute?->name_en).': '.($va->attributeValue?->value_en ?? $va->value_text_en))
                ->implode(', '),
        ];
    }

    private function productAttributesForListing($product, $productVariant, $country): array
    {
        $variants = $product->variants->loadMissing('variantAttributes.attribute', 'variantAttributes.attributeValue', 'images');
        $listingsByVariant = $this->variantListingsMap($product, $country);

        return $this->productAttributesShape($variants, $productVariant, $listingsByVariant);
    }

    private function variantListingsMap($product, $country): array
    {
        $variantIds = $product->variants->pluck('id')->all();

        if ($this->appContext->isNawyNow()) {
            $listings = AdminListing::whereIn('product_variant_id', $variantIds)
                ->where('country_id', $country->id)
                ->where('status', 'active')
                ->orderBy('price')
                ->get()
                ->groupBy('product_variant_id');
        } else {
            $listings = VendorListing::whereIn('product_variant_id', $variantIds)
                ->where('country_id', $country->id)
                ->where('status', VendorListingStatus::Active)
                ->orderBy('price')
                ->get()
                ->groupBy('product_variant_id');
        }

        return $listings
            ->map(fn ($group) => [
                'listing_id' => $group->first()->id,
                'listing_ref' => $this->identifiers->buildListingRef($group->first()),
            ])
            ->all();
    }

    private function variantShape($variant): array
    {
        return [
            'id' => $variant->id,
            'sku' => $variant->sku,
            'barcode' => $variant->barcode,
            'variant_name' => $variant->displayNamePair(),
            'is_default' => $variant->is_default,
            'attributes' => $variant->variantAttributes->map(fn ($va) => [
                'attribute_name' => [
                    'ar' => $va->attribute?->name_ar,
                    'en' => $va->attribute?->name_en,
                ],
                'value' => [
                    'ar' => $va->attributeValue?->value_ar ?? $va->value_text_ar,
                    'en' => $va->attributeValue?->value_en ?? $va->value_text_en,
                ],
            ])->values()->all(),
        ];
    }

    private function otherSellerShape(VendorListing $listing, $country, bool $isSelected = false): array
    {
        return [
            'listing_id' => $listing->id,
            'is_selected' => $isSelected,
            'listing_type' => 'vendor',
            'listing_ref' => $this->identifiers->buildListingRef($listing),
            'url' => route('customer.listing.show', [$country->site_code, $listing->product_variant_id.'--'.$listing->id]),
            'seller_name' => $listing->vendor->store_name,
            'seller_rating' => $listing->vendor->store_rating_avg,
            'price' => $this->currentPrice($listing),
            'price_formatted' => number_format($this->currentPrice($listing), 2),
            'currency' => $country->currency_code,
            'condition' => $listing->condition,
            'is_admin_listing' => $listing->global_system_type === GlobalSystemType::ExpressFbn,
            'is_express_fbn' => $listing->global_system_type === GlobalSystemType::ExpressFbn,
            'shipping_badge' => $listing->primaryShippingMethod ? [
                'label' => Bilingual::pair($listing->primaryShippingMethod, 'badge_label'),
                'color_hex' => $listing->primaryShippingMethod->badge_color_hex,
                'text_color_hex' => $listing->primaryShippingMethod->badge_text_color_hex,
                'icon_color_hex' => $listing->primaryShippingMethod->badge_icon_color_hex,
                'show_delivery_time' => (bool) $listing->primaryShippingMethod->badge_show_delivery_time,
                'delivery_text' => ['ar' => $listing->primaryShippingMethod->badge_delivery_text_resolved_ar, 'en' => $listing->primaryShippingMethod->badge_delivery_text_resolved_en],
                'icon' => (($listing->primaryShippingMethod->badge_icon ?? 'bolt') === 'none') ? null : ($listing->primaryShippingMethod->badge_icon ?? 'bolt'),
                'badge_image_url' => $listing->primaryShippingMethod->badge_image_url,
                'delivery_days_min' => $listing->primaryShippingMethod->min_delivery_days,
                'delivery_days_max' => $listing->primaryShippingMethod->max_delivery_days,
            ] : null,
            'vendor_details' => $this->vendorDetailsShape($listing->vendor),
        ];
    }

    private function otherVariantShape(VendorListing $listing): array
    {
        return [
            'listing_id' => $listing->id,
            'listing_ref' => $this->identifiers->buildListingRef($listing),
            'sku' => $listing->productVariant->sku,
            'variant_name' => $listing->productVariant->displayNamePair(),
            'price' => $this->currentPrice($listing),
            'price_formatted' => number_format($this->currentPrice($listing), 2),
            'currency' => $listing->currency,
            'is_admin_listing' => $listing->global_system_type === GlobalSystemType::ExpressFbn,
            'attributes' => $listing->productVariant->variantAttributes->map(fn ($va) => [
                'attribute_name' => [
                    'ar' => $va->attribute?->name_ar,
                    'en' => $va->attribute?->name_en,
                ],
                'value' => [
                    'ar' => $va->attributeValue?->value_ar ?? $va->value_text_ar,
                    'en' => $va->attributeValue?->value_en ?? $va->value_text_en,
                ],
            ])->values()->all(),
            'shipping_badge' => $listing->primaryShippingMethod ? [
                'label' => Bilingual::pair($listing->primaryShippingMethod, 'badge_label'),
                'color_hex' => $listing->primaryShippingMethod->badge_color_hex,
                'text_color_hex' => $listing->primaryShippingMethod->badge_text_color_hex,
                'icon_color_hex' => $listing->primaryShippingMethod->badge_icon_color_hex,
                'show_delivery_time' => (bool) $listing->primaryShippingMethod->badge_show_delivery_time,
                'delivery_text' => ['ar' => $listing->primaryShippingMethod->badge_delivery_text_resolved_ar, 'en' => $listing->primaryShippingMethod->badge_delivery_text_resolved_en],
                'icon' => (($listing->primaryShippingMethod->badge_icon ?? 'bolt') === 'none') ? null : ($listing->primaryShippingMethod->badge_icon ?? 'bolt'),
                'badge_image_url' => $listing->primaryShippingMethod->badge_image_url,
                'delivery_days_min' => $listing->primaryShippingMethod->min_delivery_days,
                'delivery_days_max' => $listing->primaryShippingMethod->max_delivery_days,
            ] : null,
        ];
    }

    private function frequentlyBoughtTogetherShape($product, VendorListing|AdminListing|MarketerListing $listing, $country): array
    {
        $relatedProducts = $product->frequentlyBoughtTogether()
            ->with(['images', 'variants'])
            ->limit(4)
            ->get();

        $items = collect([$this->fbtItemShape($listing, $product, $country)]);

        if ($relatedProducts->isNotEmpty()) {
            // Bulk-resolved buy box instead of one VendorListing query per
            // related product (P-19 read model via UnifiedListingQueryService).
            $buyBox = $this->unifiedQuery->getBuyBoxForProducts($relatedProducts, $country);

            foreach ($relatedProducts as $relatedProduct) {
                $relatedListing = $buyBox[$relatedProduct->id] ?? null;

                if (! $relatedListing) {
                    continue;
                }

                $items->push($this->fbtItemShape($relatedListing, $relatedProduct, $country));
            }
        }

        return [
            'items' => $items->values()->all(),
            'total_price' => $items->sum('price'),
            'total_price_formatted' => number_format($items->sum('price'), 2),
            'currency' => $country->currency_code,
        ];
    }

    private function relatedProductsShape($product, $country): array
    {
        $candidates = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('status', 'active')
            ->with(['variants', 'images', 'customAttributes'])
            ->orderByRating()
            ->limit(8)
            ->get();

        // Bulk-resolved via the same P-19 read model + ListingImageResolver
        // pipeline as moreFromBrand/previouslyBrowsed/topPicks, instead of one
        // VendorListing query per candidate product.
        return $this->productsToBuyBoxCards($candidates, $country);
    }

    /**
     * "More from [Brand]" — other active products from the same brand, excluding the
     * current product. Hidden entirely when the product has no brand.
     */
    private function moreFromBrandShape($product, $country): array
    {
        if (! $product->brand_id) {
            return [];
        }

        $candidates = Product::where('brand_id', $product->brand_id)
            ->where('id', '!=', $product->id)
            ->where('status', 'active')
            ->with(['variants', 'images', 'customAttributes'])
            ->orderByRating()
            ->limit(8)
            ->get();

        return $this->productsToBuyBoxCards($candidates, $country);
    }

    /**
     * "Previously Browsed" — distinct products from this session's/customer's
     * product_views, most-recent-first, excluding the product currently being viewed.
     */
    private function previouslyBrowsedShape(Request $request, $product, $country): array
    {
        $customerId = auth('customer')->id();
        $sessionId = $request->header('X-Session-Id')
            ?? $request->cookie('session_id')
            ?? ($request->hasSession() ? $request->session()->getId() : null);

        $productIds = ProductView::query()
            ->when(
                $customerId,
                fn ($q) => $q->where('customer_id', $customerId),
                fn ($q) => $q->where('session_id', $sessionId)
            )
            ->where('product_id', '!=', $product->id)
            ->orderByDesc('created_at')
            ->limit(60)
            ->pluck('product_id')
            ->unique()
            ->take(12)
            ->values();

        if ($productIds->isEmpty()) {
            return [];
        }

        $candidates = Product::whereIn('id', $productIds)
            ->where('status', 'active')
            ->with(['variants', 'images', 'customAttributes'])
            ->get()
            ->sortBy(fn ($p) => $productIds->search($p->id))
            ->values();

        return $this->productsToBuyBoxCards($candidates, $country);
    }

    /**
     * "Top Picks For You" — v1 heuristic (no personalization engine yet): best-rated,
     * best-selling products from categories this session/customer has actually viewed.
     * Falls back to a global rating/sales blend when there's no view history yet.
     */
    private function topPicksShape(Request $request, $product, $country): array
    {
        $customerId = auth('customer')->id();
        $sessionId = $request->header('X-Session-Id')
            ?? $request->cookie('session_id')
            ?? ($request->hasSession() ? $request->session()->getId() : null);

        $viewedCategoryIds = ProductView::query()
            ->when(
                $customerId,
                fn ($q) => $q->where('customer_id', $customerId),
                fn ($q) => $q->where('session_id', $sessionId)
            )
            ->join('products', 'products.id', '=', 'product_views.product_id')
            ->distinct()
            ->limit(10)
            ->pluck('products.category_id');

        $query = Product::where('status', 'active')
            ->where('id', '!=', $product->id)
            ->with(['variants', 'images', 'customAttributes']);

        if ($viewedCategoryIds->isNotEmpty()) {
            $query->whereIn('category_id', $viewedCategoryIds);
        }

        $candidates = $query->orderByRating()->orderByDesc('total_sold')->limit(8)->get();

        return $this->productsToBuyBoxCards($candidates, $country);
    }

    /**
     * Shared buy-box card builder for the section carousels above — resolves the
     * correct listing (admin > vendor > marketer) per product via UnifiedListingQueryService,
     * same pipeline PageBuilderService uses, so every card here has a real price/image.
     */
    private function productsToBuyBoxCards($candidates, $country): array
    {
        if ($candidates->isEmpty()) {
            return [];
        }

        $buyBox = $this->unifiedQuery->getBuyBoxForProducts($candidates, $country);
        $wishlistIds = $this->listings->wishlistListingIds(auth('customer')->id());
        PromoBadgeResolver::instance()->prime(
            collect($candidates)->map(fn ($p) => ($buyBox[$p->id] ?? null)
                ? [PromoBadgeResolver::typeOf($buyBox[$p->id]), $buyBox[$p->id]->id, $p->id]
                : null)->filter()->values()
        );

        return $candidates
            ->map(fn ($p) => [$p, $buyBox[$p->id] ?? null])
            ->filter(fn (array $pair) => $pair[1] !== null)
            ->map(fn (array $pair) => $this->listings->toMixedCardShape(
                $pair[1],
                $pair[0],
                $country,
                in_array($pair[1]->id, $wishlistIds, true),
            ))
            ->values()
            ->all();
    }

    private function fbtItemShape(VendorListing|AdminListing|MarketerListing $listing, $product, $country): array
    {
        $primaryImage = $product->images->firstWhere('is_primary', true) ?? $product->images->first();

        return [
            'product_id' => $product->id,
            'listing_id' => $listing->id,
            'listing_type' => match (true) {
                $listing instanceof AdminListing => 'admin',
                $listing instanceof MarketerListing => 'marketer',
                default => 'vendor',
            },
            'listing_ref' => $this->identifiers->buildListingRef($listing),
            'name' => Bilingual::pair($product, 'name'),
            'image_url' => $primaryImage?->url,
            'price' => $this->currentPrice($listing),
            'price_formatted' => number_format($this->currentPrice($listing), 2),
            'currency' => $country->currency_code,
        ];
    }

    private function reviewShape($review): array
    {
        // Resolve whichever listing type this review belongs to
        $resolvedListing = $review->admin_listing_id
            ? $review->adminListing
            : $review->vendorListing;

        $isAdminListing = (bool) $review->admin_listing_id;

        return [
            'id' => $review->id,
            'rating' => $review->rating,
            'title' => $review->title,
            'body' => $review->body,
            'reviewer_name' => $review->customer?->name,
            'helpful_count' => $review->helpful_count,
            'created_at' => $review->created_at?->toIso8601String(),
            'images' => $review->files->map(fn ($f) => $f->full_path)->values()->all(),
            'listing_id' => $review->vendor_listing_id ?? $review->admin_listing_id,
            'listing_type' => $isAdminListing ? 'admin' : 'vendor',
            'seller' => $isAdminListing
                ? [
                    'id' => null,
                    'store_name' => $resolvedListing?->sold_by_label_en ?? 'Platform',
                    'store_name_ar' => $resolvedListing?->sold_by_label_ar ?? 'المنصة',
                ]
                : ($resolvedListing?->vendor ? [
                    'id' => $resolvedListing->vendor->id,
                    'store_name' => $resolvedListing->vendor->store_name,
                ] : null),
            'variant' => $resolvedListing?->productVariant ? [
                'id' => $resolvedListing->productVariant->id,
                'variant_name' => $resolvedListing->productVariant->displayNamePair(),
                'attributes' => $resolvedListing->productVariant->variantAttributes->map(fn ($va) => [
                    'name' => ['ar' => $va->attribute?->name_ar, 'en' => $va->attribute?->name_en],
                    'value' => [
                        'ar' => $va->attributeValue?->value_ar ?? $va->value_text_ar,
                        'en' => $va->attributeValue?->value_en ?? $va->value_text_en,
                    ],
                ])->values()->all(),
            ] : null,
            'vendor_reply' => $review->vendorReply ? [
                'body' => $review->vendorReply->body,
                'created_at' => $review->vendorReply->created_at?->toIso8601String(),
            ] : null,
        ];
    }
}
