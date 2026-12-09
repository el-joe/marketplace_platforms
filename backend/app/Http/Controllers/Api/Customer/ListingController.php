<?php

namespace App\Http\Controllers\Api\Customer;

use App\Enums\AdminListingStatus;
use App\Enums\VendorListingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Customer\AdminListingResource;
use App\Http\Resources\Api\Customer\MarketerListingResource;
use App\Http\Resources\Api\Customer\VendorListingResource;
use App\Http\Responses\ApiResponse;
use App\Models\Address;
use App\Models\AdminListing;
use App\Models\Country;
use App\Models\Marketer;
use App\Models\MarketerListing;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Models\VendorListing;
use App\Services\AppContextService;
use App\Services\Customer\ListingIdentifierService;
use App\Services\Customer\ListingQueryService;
use App\Services\Customer\ProductDetailEnrichmentService;
use App\Services\SavingsBenefitsService;
use App\Services\ShippingCalculationService;
use App\Services\WarrantyPlanService;
use App\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ListingController extends Controller
{
    public function __construct(
        private readonly ListingIdentifierService $identifiers,
        private readonly ShippingCalculationService $shipping,
        private readonly WarrantyPlanService $warrantyPlanService,
        private readonly SavingsBenefitsService $savingsBenefitsService,
        private readonly AppContextService $appContext,
        private readonly ProductDetailEnrichmentService $enrichment,
        private readonly ListingQueryService $listings,
    ) {}

    /** Valid values for the `?type` query parameter. */
    private const VALID_LISTING_TYPES = ['admin_listing', 'vendor_listing', 'marketer_listing'];

    public function index(Request $request, $country): JsonResponse
    {
        $isNawyNow = $this->appContext->isNawyNow();
        $country = $this->resolveCountry($request);

        if (! $country) {
            return ApiResponse::error(__('customer_api.listing.country_not_found'), [], 404);
        }

        $type = $request->query('type');

        if ($type !== null && ! in_array($type, self::VALID_LISTING_TYPES, true)) {
            return ApiResponse::error(
                'Invalid type. Allowed values: '.implode(', ', self::VALID_LISTING_TYPES),
                [],
                422,
            );
        }

        $perPage = (int) $request->query('per_page', 20);

        // ── Explicit type filter overrides NawyNow mode ────────────────────────
        if ($type === 'admin_listing') {
            $paginator = $this->buildAdminQuery($request, $country)->paginate($perPage);
            $items = $paginator->getCollection()
                ->map(fn (AdminListing $listing) => $this->adminListingShape($listing, $country))
                ->values()
                ->all();

            return $this->paginatedResponse($items, $paginator);
        }

        if ($type === 'marketer_listing') {
            abort_unless(Marketer::storefrontEnabled(), 404);
            $paginator = $this->buildMarketerQuery($request, $country)->paginate($perPage);
            $items = $paginator->getCollection()
                ->map(fn (MarketerListing $listing) => $this->marketerListingShape($listing, $country))
                ->values()
                ->all();

            return $this->paginatedResponse($items, $paginator);
        }

        if ($type === 'vendor_listing') {
            $paginator = $this->buildVendorQuery($request, $country)->paginate($perPage);
            $items = $paginator->getCollection()
                ->map(fn (VendorListing $listing) => $this->vendorListingShape($listing, $country))
                ->values()
                ->all();

            return $this->paginatedResponse($items, $paginator);
        }

        // ── Legacy behavior (no explicit type) ────────────────────────────────
        $paginator = $isNawyNow
            ? $this->buildAdminQuery($request, $country)->paginate($perPage)
            : $this->buildVendorQuery($request, $country)->paginate($perPage);

        if ($isNawyNow) {
            $items = $paginator->getCollection()
                ->map(fn (AdminListing $listing) => $this->adminListingShape($listing, $country))
                ->values()
                ->all();
        } else {
            // Dedup per product_variant_id: admin > vendor > marketer so the same
            // product from multiple sellers appears only once in the grid.
            $vendorCollection = $paginator->getCollection();
            $variantIds = $vendorCollection->pluck('product_variant_id')->unique()->values()->all();

            $marketerListings = MarketerListing::query()
                ->whereIn('product_variant_id', $variantIds)
                ->where('country_id', $country->id)
                ->where('status', 'active')
                ->whereHas('productVariant.product')
                ->with([
                    'marketer:id,name',
                    'marketer.marketerJobs',
                    'productVariant.images',
                    'productVariant.product.images',
                    'productVariant.product.category',
                    'productVariant.product.brand',
                ])
                ->get();

            $deduped = $this->listings->dedupByVariant(
                $vendorCollection->concat($marketerListings)->all()
            );

            $items = collect($deduped)
                ->map(fn ($listing) => $listing instanceof MarketerListing
                    ? $this->marketerListingShape($listing, $country)
                    : $this->vendorListingShape($listing, $country))
                ->values()
                ->all();
        }

        return $this->paginatedResponse($items, $paginator);
    }

    /** Shared pagination response envelope. */
    private function paginatedResponse(array $items, LengthAwarePaginator $paginator): JsonResponse
    {
        return ApiResponse::success([
            'items' => $items,
            'meta' => [
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
            ],
        ]);
    }

    public function show(Request $request, $country, string $identifier): JsonResponse
    {
        $isNawyNow = $this->appContext->isNawyNow();
        $country = $this->resolveCountry($request);

        if (! $country) {
            return ApiResponse::error(__('customer_api.listing.country_not_found'), [], 404);
        }

        if ($isNawyNow) {
            $listing = $this->resolveAdminListing($identifier, $country);

            if (! $listing) {
                return ApiResponse::error(__('customer_api.listing.not_found'), [], 404);
            }

            return ApiResponse::success([
                'listing' => $this->adminListingShape($listing, $country),
                'delivery_info' => $this->adminDeliveryInfo($listing),
                'savings_and_benefits' => $this->savingsBenefitsService->get(
                    Money::number($listing->price),
                    $country->id,
                    $listing->currency,
                ),
            ]);
        }

        $type = $this->identifiers->detectType($identifier);
        $listing = $this->identifiers->resolve($identifier, $type, $country);

        if (! $listing) {
            return ApiResponse::error(__('customer_api.listing.not_found'), [], 404);
        }

        $address = $this->resolveCustomerDefaultAddress($request);

        return ApiResponse::success([
            'listing' => $this->vendorListingShape($listing, $country),
            'delivery_info' => $this->enrichment->getDeliveryOptions(
                $listing->productVariant->product,
                $country,
                $request->query('address_id') ?? $address?->id,
                $listing,
            ),
            'warranty_plans' => $this->warrantyPlansFor($listing, $country),
            'savings_and_benefits' => $this->savingsBenefitsService->get(
                Money::number($listing->price),
                $country->id,
                $listing->currency,
            ),
        ]);
    }

    public function shippingEstimate(Request $request, $country, string $id): JsonResponse
    {
        $request->validate([
            'address_id' => ['required', 'uuid'],
            'shipping_method_id' => ['required', 'uuid'],
        ]);

        $country = $this->resolveCountry($request);

        if (! $country) {
            return ApiResponse::error(__('customer_api.listing.country_not_found'), [], 404);
        }

        $listing = VendorListing::where('id', $id)
            ->where('country_id', $country->id)
            ->where('status', VendorListingStatus::Active->value)
            ->whereNull('deleted_at')
            ->with(['vendor', 'productVariant'])
            ->first();

        if (! $listing) {
            return ApiResponse::error(__('customer_api.listing.not_found'), [], 404);
        }

        $address = Address::with('city')->find($request->input('address_id'));
        $zone = $address?->city?->shipping_zone_id
            ? ShippingZone::find($address->city->shipping_zone_id)
            : null;

        if (! $zone) {
            return ApiResponse::error(__('customer_api.listing.shipping_zone_unresolvable'), [], 422);
        }

        $method = ShippingMethod::find($request->input('shipping_method_id'));

        if (! $method) {
            return ApiResponse::error(__('customer_api.listing.shipping_method_not_found'), [], 404);
        }

        $weightGrams = $this->effectiveWeightGrams($listing);

        $breakdown = $this->shipping->calculate(
            vendor: $listing->vendor,
            listing: $listing,
            quantity: 1,
            destinationZone: $zone,
            method: $method,
            billableWeightGrams: $weightGrams,
        );

        return ApiResponse::success([
            'fee' => $breakdown->customerPays,
            'cod_fee' => null,
            'is_exceptional' => $breakdown->isExceptional,
            'is_free_shipping' => $breakdown->customerPays === 0,
            'currency' => $country->currency_code,
            'method_details' => [
                'id' => $method->id,
                'code' => $method->code,
                'name' => $method->name,
                'delivery_days_min' => $method->min_delivery_days,
                'delivery_days_max' => $method->max_delivery_days,
            ],
        ]);
    }

    // ── Query builders ───────────────────────────────────────────────────────

    private function buildAdminQuery(Request $request, Country $country): Builder
    {
        $query = AdminListing::query()
            ->select('admin_listings.*')
            ->where('admin_listings.country_id', $country->id)
            ->where('admin_listings.status', AdminListingStatus::Active->value)
            // A listing whose variant or product was soft-deleted after the
            // listing was created must never surface (was a 500 on
            // `GET {country}/catalog-listings` — enhancement.md P-17 task 7).
            ->whereHas('productVariant.product')
            ->with([
                'productVariant.images',
                'productVariant.product.images',
                'productVariant.product.category',
                'productVariant.product.brand',
                'primaryShippingMethod:id,badge_label_en,badge_label_ar,badge_color_hex,badge_text_color_hex,badge_icon_color_hex,badge_image_path,min_delivery_days,max_delivery_days,is_express_type,badge_show_delivery_time,badge_delivery_text_en,badge_delivery_text_ar,badge_icon',
            ]);

        if ($categoryId = $request->query('category_id')) {
            $query->whereHas('productVariant.product', fn ($q) => $q->where('category_id', $categoryId));
        }

        if ($minPrice = $request->query('min_price')) {
            $query->where('admin_listings.price', '>=', (int) $minPrice);
        }

        if ($maxPrice = $request->query('max_price')) {
            $query->where('admin_listings.price', '<=', (int) $maxPrice);
        }

        $query->orderBy('admin_listings.price', 'asc');

        return $query;
    }

    private function buildVendorQuery(Request $request, Country $country): Builder
    {
        $query = VendorListing::query()
            ->where('country_id', $country->id)
            ->where('status', VendorListingStatus::Active->value)
            ->whereNull('deleted_at')
            // See buildAdminQuery() for why this guard exists (soft-deleted
            // variant/product must never surface — was a 500).
            ->whereHas('productVariant.product')
            ->with([
                'productVariant.images',
                'productVariant.product.images',
                'productVariant.product.category',
                'productVariant.product.brand',
                'primaryShippingMethod:id,badge_label_en,badge_label_ar,badge_color_hex,badge_text_color_hex,badge_icon_color_hex,badge_image_path,min_delivery_days,max_delivery_days,is_express_type,badge_show_delivery_time,badge_delivery_text_en,badge_delivery_text_ar,badge_icon',
            ]);

        if ($categoryId = $request->query('category_id')) {
            $query->whereHas('productVariant.product', fn ($q) => $q->where('category_id', $categoryId));
        }

        if ($condition = $request->query('condition')) {
            $query->where('condition', $condition);
        }

        if ($minPrice = $request->query('min_price')) {
            $query->where('price', '>=', (int) $minPrice);
        }

        if ($maxPrice = $request->query('max_price')) {
            $query->where('price', '<=', (int) $maxPrice);
        }

        $this->applyVendorSort($query, $request->query('sort'));

        return $query;
    }

    private function buildMarketerQuery(Request $request, Country $country): Builder
    {
        /** @var Builder<MarketerListing> $query */
        $query = MarketerListing::query()
            ->where('country_id', $country->id)
            ->where('status', 'active')
            ->whereHas('productVariant.product')
            ->with([
                'marketer:id,name',
                'marketer.marketerJobs',
                'marketer.marketerProfile:id,marketer_id,profile_slug',
                'productVariant.images',
                'productVariant.product.images',
                'productVariant.product.category',
                'productVariant.product.brand',
            ]);

        // Scope to a specific marketer (used by marketer profile tabs)
        if ($marketerId = $request->query('marketer_id')) {
            $query->where('marketer_id', $marketerId);
        }

        if ($categoryId = $request->query('category_id')) {
            $query->whereHas('productVariant.product', fn ($q) => $q->where('category_id', $categoryId));
        }

        if ($minPrice = $request->query('min_price')) {
            $query->where('price', '>=', (int) $minPrice);
        }

        if ($maxPrice = $request->query('max_price')) {
            $query->where('price', '<=', (int) $maxPrice);
        }

        $query->orderByDesc('score')->orderByDesc('total_sold');

        return $query;
    }

    private function applyVendorSort(Builder $query, ?string $sort): void
    {
        $query->orderByRaw('(is_ad_boosted = 1 AND (ad_boost_expires_at IS NULL OR ad_boost_expires_at > NOW())) DESC');

        match ($sort) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'newest' => $query->orderByDesc('created_at'),
            'rating' => $query->orderByDesc('rating_avg'),
            default => $query->orderByDesc('score')->orderByDesc('buy_box_won_at'),
        };
    }

    // ── Detail resolution ────────────────────────────────────────────────────

    private function resolveAdminListing(string $identifier, Country $country): ?AdminListing
    {
        $query = AdminListing::where('country_id', $country->id)
            ->where('status', AdminListingStatus::Active->value)
            ->whereHas('productVariant.product')
            ->with([
                'productVariant.images',
                'productVariant.product.images',
                'productVariant.product.category',
                'productVariant.product.brand',
                'primaryShippingMethod:id,badge_label_en,badge_label_ar,badge_color_hex,badge_text_color_hex,badge_icon_color_hex,badge_image_path,min_delivery_days,max_delivery_days,is_express_type,badge_show_delivery_time,badge_delivery_text_en,badge_delivery_text_ar,badge_icon',
            ]);

        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $identifier)) {
            return $query->where('id', $identifier)->first();
        }

        $variant = ProductVariant::where('sku', $identifier)->first();

        if ($variant) {
            return $query->where('product_variant_id', $variant->id)->first();
        }

        return $query->whereHas('productVariant.product', fn ($q) => $q->where('slug', $identifier))->first();
    }

    // ── Delivery info ────────────────────────────────────────────────────────

    private function adminDeliveryInfo(AdminListing $listing): array
    {
        return [
            'shipping_cost' => $listing->shipping_cost,
            'currency' => $listing->currency,
            'fulfillment_type' => $listing->fulfillment_type,
            'payment_options' => $listing->payment_options,
        ];
    }

    private function warrantyPlansFor(VendorListing $listing, Country $country): array
    {
        $product = $listing->productVariant->product;

        if (! $product->category_id) {
            return [];
        }

        $plans = $this->warrantyPlanService->getPlansForProduct($product, $country->id, $country->currency_code, Money::number($listing->price));

        return array_values(array_filter($plans, fn (array $plan) => $plan['currency'] === $country->currency_code));
    }

    private function effectiveWeightGrams(VendorListing $listing): int
    {
        $length = $listing->declared_length_cm ?? $listing->productVariant->length_cm ?? 0;
        $width = $listing->declared_width_cm ?? $listing->productVariant->width_cm ?? 0;
        $height = $listing->declared_height_cm ?? $listing->productVariant->height_cm ?? 0;
        $weight = $listing->declared_weight_grams ?? $listing->productVariant->weight_grams ?? 0;

        return $this->shipping->resolveEffectiveWeightGrams(
            (int) $length,
            (int) $width,
            (int) $height,
            (int) $weight,
        );
    }

    // ── Shapes ───────────────────────────────────────────────────────────────

    private function vendorListingShape(VendorListing $listing, Country $country): array
    {
        return (new VendorListingResource($listing, $country))->toArray(request());
    }

    private function adminListingShape(AdminListing $listing, Country $country): array
    {
        return (new AdminListingResource($listing, $country))->toArray(request());
    }

    private function marketerListingShape(MarketerListing $listing, Country $country): array
    {
        return (new MarketerListingResource($listing, $country))->toArray(request());
    }

    // ── Shared helpers ───────────────────────────────────────────────────────

    private function resolveCountry(Request $request): ?Country
    {
        $country = $request->attributes->get('country');

        if ($country instanceof Country) {
            return $country;
        }

        $customerId = auth('customer')->id();

        if ($customerId) {
            return auth('customer')->user()?->country;
        }

        return null;
    }

    private function resolveCustomerDefaultAddress(Request $request): ?Address
    {
        $customer = auth('customer')->user();

        if (! $customer) {
            return null;
        }

        return Address::with('city')
            ->where('addressable_type', get_class($customer))
            ->where('addressable_id', $customer->id)
            ->where('is_default', true)
            ->first();
    }
}
