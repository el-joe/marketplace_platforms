<?php

namespace App\Http\Controllers\Partner;

use App\Enums\FulfillmentModel;
use App\Enums\GlobalSystemType;
use App\Enums\InventoryMovementReferenceType;
use App\Enums\InventoryMovementType;
use App\Enums\MarketingFeeType;
use App\Enums\ProductStatus;
use App\Enums\VendorListingStatus;
use App\Enums\WarehouseType;
use App\Events\ListingStockChanged;
use App\Exceptions\ContractNotConfiguredException;
use App\Exceptions\ContractRequiredException;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Country;
use App\Models\FbnMinimumPriceRule;
use App\Models\InventoryMovement;
use App\Models\Marketer;
use App\Models\MarketerCampaign;
use App\Models\MarketerCampaignConversion;
use App\Models\PlatformShippingSubsidy;
use App\Models\Product;
use App\Models\ProductCountry;
use App\Models\ProductCustomAttribute;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\SizeGuide;
use App\Models\Vendor;
use App\Models\VendorListing;
use App\Models\VendorProductCertification;
use App\Models\Warehouse;
use App\Models\WarehouseInventory;
use App\Notifications\Admin\ListingResubmittedNotification;
use App\Services\Campaign\CampaignSampleService;
use App\Services\Fbn\FbnMinimumPriceService;
use App\Services\Inventory\InventoryService;
use App\Services\ListingCertificationGate;
use App\Services\ListingContractGate;
use App\Services\ListingShippingResolver;
use App\Services\MarketerCampaignService;
use App\Services\ProductLink\ProductLinkAttributionService;
use App\Services\ProductLink\ProductShareLinkService;
use App\Services\ProductLink\PromoMediaService;
use App\Services\Promotions\CampaignLockService;
use App\Services\Shared\PageCacheService;
use App\Services\Shared\PromoBadgeSyncService;
use App\Services\ShippingWeightService;
use App\Services\Vendor\CategoryContractService;
use App\Support\Money;
use App\Traits\HasDataTable;
use App\Traits\HasExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListingController extends Controller
{
    use HasDataTable;
    use HasExport;

    public function __construct(
        private readonly ListingShippingResolver $shippingResolver,
        private readonly ShippingWeightService $weightService,
    ) {}

    private const HANDLING_CLASSES = ['standard', 'refrigerated', 'fragile', 'special_tech'];

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function vendorId(): string
    {
        return Auth::guard('vendor')->user()->vendor_id;
    }

    private function vendor(): Vendor
    {
        return Auth::guard('vendor')->user()->vendor;
    }

    private function authoriseListing(VendorListing $listing): void
    {
        if ($listing->vendor_id !== $this->vendorId()) {
            abort(403);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Index
    // ─────────────────────────────────────────────────────────────────────────

    public function index(Request $request): View|StreamedResponse
    {
        if ($request->filled('export')) {
            return $this->exportListings($request);
        }

        $vendorId = $this->vendorId();

        $counts = VendorListing::where('vendor_id', $vendorId)
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $lowStockCount = VendorListing::where('vendor_id', $vendorId)
            ->whereExists(function ($q) {
                $q->from('warehouse_inventories')
                    ->whereColumn('vendor_listing_id', 'vendor_listings.id')
                    ->whereRaw('quantity_on_hand - quantity_reserved <= low_stock_threshold')
                    ->whereRaw('quantity_on_hand > 0');
            })
            ->count();

        return view('partner.listings.index', compact('counts', 'lowStockCount'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Shared query builder
    // ─────────────────────────────────────────────────────────────────────────

    private function buildListingsQuery(Request $request): Builder
    {
        $vendorId = $this->vendorId();

        $query = VendorListing::where('vendor_listings.vendor_id', $vendorId)
            ->leftJoin('product_variants as pv', 'pv.id', '=', 'vendor_listings.product_variant_id')
            ->leftJoin('products as p', 'p.id', '=', 'pv.product_id')
            ->select([
                'vendor_listings.id',
                'vendor_listings.status',
                'vendor_listings.price',
                'vendor_listings.currency',
                'vendor_listings.fulfillment_model',
                'vendor_listings.total_sold',
                'vendor_listings.rating_avg',
                'vendor_listings.low_stock_threshold',
                'vendor_listings.created_at',
                'pv.id as variant_id',
                'pv.variant_name',
                'pv.sku',
                'p.id as product_id',
                'p.name_en',
                'p.name_ar',
            ])
            ->addSelect([
                'primary_image' => ProductImage::select('path')
                    ->whereColumn('product_id', 'p.id')
                    ->where('is_primary', true)
                    ->orderBy('position')
                    ->limit(1),
                'primary_image_disk' => ProductImage::select('disk')
                    ->whereColumn('product_id', 'p.id')
                    ->where('is_primary', true)
                    ->orderBy('position')
                    ->limit(1),
                'available_stock' => WarehouseInventory::selectRaw('COALESCE(SUM(quantity_on_hand - quantity_reserved), 0)')
                    ->whereColumn('vendor_listing_id', 'vendor_listings.id'),
            ]);

        $query = $this->applyFilters($query, $request, [
            'status' => fn ($q, $v) => $v === 'low_stock'
                ? $q->whereRaw('vendor_listings.id IN (SELECT vendor_listing_id FROM warehouse_inventories WHERE quantity_on_hand - quantity_reserved <= vendor_listings.low_stock_threshold AND quantity_on_hand > 0)')
                : $q->where('vendor_listings.status', $v),
            'date_from' => fn ($q, $v) => $q->whereDate('vendor_listings.created_at', '>=', $v),
            'date_to' => fn ($q, $v) => $q->whereDate('vendor_listings.created_at', '<=', $v),
        ]);

        if ($request->filled('search_term')) {
            $search = $request->input('search_term');
            $query->where(function ($sq) use ($search) {
                $sq->where('p.name_en', 'like', "%{$search}%")
                    ->orWhere('p.name_ar', 'like', "%{$search}%")
                    ->orWhere('pv.sku', 'like', "%{$search}%")
                    ->orWhere('vendor_listings.vendor_sku', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Export
    // ─────────────────────────────────────────────────────────────────────────

    private function exportListings(Request $request): StreamedResponse
    {
        $items = $this->buildListingsQuery($request)->orderByDesc('vendor_listings.created_at')->get();

        $headers = ['SKU', 'Name', 'Price', 'Currency', 'Fulfillment', 'Status', 'Stock'];

        $rows = $items->map(fn ($row) => [
            $row->sku,
            $row->name_en,
            Money::formatIn($row->price, $row->currency),
            $row->currency,
            $row->fulfillment_model instanceof \BackedEnum ? $row->fulfillment_model->value : $row->fulfillment_model,
            $row->status instanceof VendorListingStatus ? $row->status->value : $row->status,
            (int) $row->available_stock,
        ]);

        return match ($request->input('export')) {
            'excel' => $this->exportExcel('listings', $headers, $rows),
            'csv' => $this->exportCsv('listings', $headers, $rows),
            'word' => $this->exportWord('listings', 'Listings', $rows),
            'pdf' => $this->exportPdf('listings', 'Listings', $rows, $headers ?? []),
            default => abort(400, __('common.invalid_export_format')),
        };
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DataTable
    // ─────────────────────────────────────────────────────────────────────────

    public function datatable(Request $request): JsonResponse
    {
        $query = $this->buildListingsQuery($request);

        $columns = [
            ['searchable_columns' => ['p.name_en', 'p.name_ar', 'pv.sku']],
            ['orderable_column' => 'pv.variant_name'],
            ['orderable_column' => 'vendor_listings.status'],
            ['orderable_column' => 'vendor_listings.price'],
            [],
            ['orderable_column' => 'vendor_listings.total_sold'],
            ['orderable_column' => 'vendor_listings.rating_avg'],
            [],
        ];

        return $this->dataTableResponse($request, $query, $columns, function ($row) {
            $imageUrl = null;
            if ($row->primary_image) {
                $imageUrl = Storage::disk($row->primary_image_disk ?? 'public')->url($row->primary_image);
            }

            $available = (int) $row->available_stock;
            $threshold = (int) ($row->low_stock_threshold ?? 5);
            $stockClass = $available === 0
                ? 'text-red-600 font-bold'
                : ($available <= $threshold ? 'text-orange-500 font-semibold' : 'text-gray-800');
            $stockHtml = "<span class=\"{$stockClass} text-xs\">{$available}</span>";

            return [
                'id' => $row->id,
                'name_en' => $row->name_en,
                'name_ar' => $row->name_ar,
                'image_url' => $imageUrl,
                'variant_name' => $row->variant_name ?: '—',
                'sku' => $row->sku,
                'status' => $row->status instanceof VendorListingStatus ? $row->status->value : $row->status,
                'price' => Money::formatIn($row->price, $row->currency),
                'price_raw' => $row->price,
                'available_stock' => $stockHtml,
                'available_raw' => $available,
                'total_sold' => $row->total_sold ?? 0,
                'rating_avg' => $row->rating_avg ? number_format($row->rating_avg, 1) : '—',
                'show_url' => Route::has('partner.listings.show')
                    ? route('partner.listings.show', $row->id) : '#',
            ];
        });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Product Search (AJAX — for create form)
    // ─────────────────────────────────────────────────────────────────────────

    public function productSearch(Request $request): JsonResponse
    {
        $q = trim($request->input('q', ''));
        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $products = Product::query()
            ->where('status', ProductStatus::Active->value)
            ->where(function ($query) use ($q) {
                $query->where('name_en', 'like', '%'.$q.'%')
                    ->orWhere('name_ar', 'like', '%'.$q.'%')
                    ->orWhere('model_number', 'like', '%'.$q.'%')
                    ->orWhere('gtin', 'like', $q.'%');
            })
            ->with([
                'variants' => function ($vq) {
                    $vq->where('is_active', true)->orderBy('position');
                },
            ])
            ->addSelect([
                'primary_image' => ProductImage::select('path')
                    ->whereColumn('product_id', 'products.id')
                    ->where('is_primary', true)
                    ->orderBy('position')
                    ->limit(1),
                'primary_image_disk' => ProductImage::select('disk')
                    ->whereColumn('product_id', 'products.id')
                    ->where('is_primary', true)
                    ->orderBy('position')
                    ->limit(1),
            ])
            ->limit(10)
            ->get(['id', 'name_en', 'name_ar', 'model_number', 'has_variants']);

        $vendorId = $this->vendorId();

        return response()->json($products->map(function ($product) use ($vendorId) {
            $imageUrl = null;
            if ($product->primary_image) {
                $imageUrl = Storage::disk($product->primary_image_disk ?? 'public')->url($product->primary_image);
            }

            // Get which variant IDs the vendor already has listed for this product
            $existingVariantIds = VendorListing::where('vendor_id', $vendorId)
                ->whereIn('product_variant_id', $product->variants->pluck('id'))
                ->whereNotIn('status', [VendorListingStatus::Archived->value])
                ->pluck('product_variant_id')
                ->all();

            return [
                'id' => $product->id,
                'name' => $product->name_ar ?: $product->name_en,
                'name_en' => $product->name_en,
                'name_ar' => $product->name_ar,
                'model' => $product->model_number,
                'image_url' => $imageUrl,
                'has_variants' => (bool) $product->has_variants,
                'variants' => $product->variants->map(fn ($v) => [
                    'id' => $v->id,
                    'variant_name' => $v->variant_name ?: 'النسخة الافتراضية',
                    'sku' => $v->sku,
                    'already_listed' => in_array($v->id, $existingVariantIds),
                ]),
            ];
        }));
    }

    /**
     * Read-only slug/URL preview for a product variant. Vendors cannot edit
     * slugs — they are product-level and managed by admins only.
     */
    public function categorySamples(Request $request): JsonResponse
    {
        $productId = $request->input('product_id');
        if (! $productId) {
            return response()->json(['influencer' => 0, 'affiliate' => 0, 'platform' => 0]);
        }

        $category = Product::find($productId)?->category;

        return response()->json([
            'influencer' => $category?->influencer_sample_qty ?? 0,
            'affiliate' => $category?->affiliate_sample_qty ?? 0,
            'platform' => $category?->platform_sample_qty ?? 0,
        ]);
    }

    /**
     * M2-07: live hint under the price field — the FBN minimum for the chosen product's category and country, the
     * policy, and whether the typed price is below it.
     */
    public function fbnMinPrice(Request $request, FbnMinimumPriceService $minimumPrices): JsonResponse
    {
        $request->validate([
            'country_id' => ['nullable', 'uuid'],
            'product_id' => ['nullable', 'uuid'],
            'product_variant_id' => ['nullable', 'uuid'],
            'fulfillment_model' => ['nullable', 'in:fbm,fbn,cross_dock'],
            'price' => ['nullable', 'numeric'],
        ]);

        $categoryId = $request->filled('product_variant_id')
            ? $minimumPrices->categoryIdForVariant($request->product_variant_id)
            : ($request->filled('product_id') ? Product::whereKey($request->product_id)->value('category_id') : null);

        $result = $minimumPrices->evaluate(
            (string) ($request->country_id ?: $this->vendor()->country_id),
            $categoryId,
            $request->fulfillment_model ?: FulfillmentModel::Fbn->value,
            (float) $request->input('price', 0),
        );

        if (! $result['applies']) {
            return response()->json(['applies' => false]);
        }

        $params = ['min' => Money::format($result['min_price']), 'currency' => $result['currency']];
        $message = match (true) {
            ! $result['below'] => __('partner.fbn_min_price.hint_ok', $params),
            $result['policy'] === FbnMinimumPriceRule::POLICY_REJECT => __('partner.fbn_min_price.rejected', $params),
            default => __('partner.fbn_min_price.hint_vendor_pays', $params),
        };

        return response()->json([
            'applies' => true,
            'below' => $result['below'],
            'policy' => $result['policy'],
            'min_price' => $result['min_price'],
            'currency' => $result['currency'],
            'message' => $message,
            'accept_label' => __('partner.fbn_min_price.accept_label'),
        ]);
    }

    public function slugPreview(string $product, string $variant): JsonResponse
    {
        $productModel = Product::query()->whereNull('deleted_at')->findOrFail($product);

        $variantModel = ProductVariant::query()
            ->where('id', $variant)
            ->where('product_id', $product)
            ->whereNull('deleted_at')
            ->firstOrFail();

        return response()->json([
            'variant_slug' => $variantModel->slug,
            'product_slug' => $productModel->slug,
            'preview_url' => "/products/{$productModel->slug}/{$variantModel->slug}?listing=preview",
            'attribute_summary' => $variantModel->attributeSummary(),
        ]);
    }

    /**
     * Read-only "customer URL" info for a product variant, shown live in the
     * create/edit form so vendors can confirm which variant they picked
     * before the listing (and its final URL) is saved.
     */
    public function variantUrlInfo(string $variant): JsonResponse
    {
        $variantModel = ProductVariant::query()
            ->where('id', $variant)
            ->whereNull('deleted_at')
            ->with('product')
            ->firstOrFail();

        $attributes = $variantModel->variantAttributeValues()
            ->with('attribute')
            ->get()
            ->map(fn ($value) => [
                'name' => $value->attribute?->name_en,
                'value' => $value->value_en,
            ]);

        return response()->json([
            'variant_id' => $variantModel->id,
            'variant_name' => $variantModel->variant_name,
            'product_slug' => $variantModel->product?->slug,
            'product_name_en' => $variantModel->product?->name_en,
            'attribute_summary' => $attributes
                ->map(fn ($attr) => "{$attr['name']}: {$attr['value']}")
                ->implode(' | '),
            'preview_url' => "/products/{$variantModel->id}/(new listing — ID assigned after save)",
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Warehouses by Country (AJAX — for create form)
    // ─────────────────────────────────────────────────────────────────────────

    private function warehouseMatchesFulfillmentModel(Warehouse $warehouse, string $fulfillmentModel, $vendor): bool
    {
        return match ($fulfillmentModel) {
            'fbm' => $warehouse->type === WarehouseType::SellerOwned && $warehouse->owner_vendor_id === $vendor->id,
            'fbn' => $warehouse->type === WarehouseType::PlatformFbn,
            'cross_dock' => $warehouse->type === WarehouseType::ThirdParty,
            default => false,
        };
    }

    /**
     * Fulfillment models a vendor may choose when creating a listing (client note M2-28), labelled with
     * the platform's billing names (FBN / FBP = fbm / FBM = cross_dock — see MarketingFeeType). FBN is
     * always offered (the previous fixed default); FBP and FBM only when the vendor has an active
     * warehouse of the matching type in that country, the same pairing store() enforces.
     *
     * @return array<string, string> fulfillment_model value => label, FBN first
     */
    private function creatableFulfillmentModels(Vendor $vendor, string $countryId): array
    {
        $warehouseTypes = Warehouse::where('is_active', true)
            ->where('country_id', $countryId)
            ->where(function ($q) use ($vendor) {
                $q->whereNull('owner_vendor_id')->orWhere('owner_vendor_id', $vendor->id);
            })
            ->get(['type', 'owner_vendor_id']);

        $hasWarehouse = fn (WarehouseType $type, bool $ownedByVendor = false) => $warehouseTypes->contains(
            fn ($w) => $w->type === $type && (! $ownedByVendor || $w->owner_vendor_id === $vendor->id)
        );

        $models = [FulfillmentModel::Fbn->value];
        if ($hasWarehouse(WarehouseType::SellerOwned, true)) {
            $models[] = FulfillmentModel::Fbm->value;
        }
        if ($hasWarehouse(WarehouseType::ThirdParty)) {
            $models[] = FulfillmentModel::CrossDock->value;
        }

        return collect($models)
            ->mapWithKeys(fn (string $model) => [
                $model => __('enums/marketing_fee_type.'.MarketingFeeType::fromListingModel($model)->value),
            ])
            ->all();
    }

    public function warehousesByCountry(Request $request): JsonResponse
    {
        $request->validate([
            'country_id' => ['required', 'exists:countries,id'],
            'fulfillment_model' => ['nullable', 'in:fbm,fbn,cross_dock'],
        ]);

        $vendor = $this->vendor();

        $warehouses = Warehouse::where('is_active', true)
            ->where('country_id', $request->country_id)
            ->where(function ($q) use ($vendor) {
                $q->whereNull('owner_vendor_id')
                    ->orWhere('owner_vendor_id', $vendor->id);
            })
            ->when($request->fulfillment_model, function ($q) use ($request, $vendor) {
                match ($request->fulfillment_model) {
                    'fbm' => $q->where('type', WarehouseType::SellerOwned)
                        ->where('owner_vendor_id', $vendor->id),
                    'fbn' => $q->where('type', WarehouseType::PlatformFbn),
                    'cross_dock' => $q->where('type', WarehouseType::ThirdParty),
                };
            })
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'type']);

        return response()->json($warehouses->map(fn ($w) => [
            'id' => $w->id,
            'name' => $w->name,
            'code' => $w->code,
            'type' => $w->type->value,
        ]));
    }

    public function availableShippingMethods(Request $request): JsonResponse
    {
        $request->validate([
            'variant_id' => ['required', 'uuid', 'exists:product_variants,id'],
            'fulfillment_model' => ['nullable', 'in:fbm,fbn,cross_dock'],
        ]);

        $methods = $this->shippingResolver->resolveForVariant(
            $request->variant_id,
            $request->fulfillment_model ?? 'fbm',
        );

        return response()->json($methods->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->name,
            'code' => $m->code,
            'badge_label_en' => $m->badge_label_en,
            'badge_color_hex' => $m->badge_color_hex,
            'is_default' => (bool) $m->pivot->is_default,
        ])->values());
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Show
    // ─────────────────────────────────────────────────────────────────────────

    public function show(VendorListing $listing): View
    {
        $this->authoriseListing($listing);

        $listing->load([
            'promoBadges',
            'productVariant.product.category',
            'productVariant.product.images',
            'warehouseInventories.warehouse',
            'country',
            'primaryShippingMethod',
        ]);

        // Last 20 inventory movements for all warehouse inventories of this listing
        $inventoryIds = $listing->warehouseInventories->pluck('id');
        $movements = InventoryMovement::whereIn('warehouse_inventory_id', $inventoryIds)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        $availableShippingMethods = $this->shippingResolver->resolveForListing($listing);
        $defaultShippingMethod = $listing->primary_shipping_method_id
            ? null
            : $this->shippingResolver->resolvePrimary($listing);

        $marketerCampaignsBase = MarketerCampaign::where('vendor_listing_id', $listing->id);

        $marketerCampaigns = (clone $marketerCampaignsBase)
            ->withCount([
                'invitations',
                'invitations as accepted_invitations_count' => fn ($q) => $q->where('status', 'accepted'),
                'invitations as pending_invitations_count' => fn ($q) => $q->where('status', 'pending'),
                'conversions',
            ])
            ->latest()
            ->paginate(10, ['*'], 'campaigns_page')
            ->fragment('marketer_campaign');

        $marketerCampaignStats = [
            'total' => (clone $marketerCampaignsBase)->count(),
            'by_status' => (clone $marketerCampaignsBase)->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status')->all(),
            'conversions' => MarketerCampaignConversion::whereIn(
                'campaign_id',
                (clone $marketerCampaignsBase)->select('id')
            )->count(),
            'commission_budget_spent' => Money::number((clone $marketerCampaignsBase)->sum('commission_budget_spent')),
        ];

        // Why (if at all) the "New campaign" button must be disabled.
        $marketerCampaignBlock = null;
        $allowedModels = (array) setting('marketer_campaign_allowed_fulfilment_models', MarketerCampaignService::DEFAULT_ALLOWED_FULFILMENT_MODELS);
        if ($listing->status !== VendorListingStatus::Active) {
            $marketerCampaignBlock = __('partner.listings.show.marketer_campaign.blocked_not_active');
        } elseif (! in_array($listing->fulfillment_model?->value, $allowedModels, true)) {
            $marketerCampaignBlock = __('partner.listings.show.marketer_campaign.blocked_fulfilment');
        } else {
            $minStock = (int) ($listing->productVariant?->product?->category?->min_stock_for_campaign ?? 10);
            $sampleService = app(CampaignSampleService::class);
            $availableStock = app(InventoryService::class)->availableStock($listing)
                - $sampleService->pendingReservedQty($listing)
                - $sampleService->adminQty($listing->productVariant?->product?->category);
            if ($availableStock < $minStock) {
                $marketerCampaignBlock = __('partner.listings.show.marketer_campaign.blocked_stock', ['stock' => $availableStock, 'min' => $minStock]);
            }
        }

        $sizeGuides = SizeGuide::where('vendor_id', $this->vendorId())->orderBy('name')->get(['id', 'name']);

        // WS12 #24: the vendor's own signed share link / QR code for this listing, and the country's commission rule.
        $shareLinks = app(ProductShareLinkService::class);
        $productLink = [
            'url' => $shareLinks->urlFor($listing),
            'qr' => $shareLinks->qrDataUri($listing),
            // M2-22: the rule of this listing's section (nearest ancestor), else the country default.
            'rule' => app(ProductLinkAttributionService::class)->ruleForListing($listing),
            // Client item 7: product videos stamped with this QR (ffmpeg, queued).
            'videos' => app(PromoMediaService::class)->videoStatuses($listing),
            'ffmpeg' => PromoMediaService::ffmpegAvailable(),
        ];

        return view('partner.listings.show', compact('listing', 'movements', 'availableShippingMethods', 'defaultShippingMethod', 'marketerCampaigns', 'marketerCampaignStats', 'marketerCampaignBlock', 'sizeGuides', 'productLink'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Clear Cache
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * POST /partner/listings/{listing}/clear-cache
     * Vendors can clear their own listing's customer-facing cache.
     */
    public function clearCache(VendorListing $listing, PageCacheService $pageCache): JsonResponse
    {
        // Scope to this vendor only
        abort_unless($listing->vendor_id === $this->vendor()->id, 403);

        $pageCache->bustVendorListing($listing);

        return response()->json([
            'success' => true,
            'message' => 'Listing cache cleared. Changes are now live in the customer app.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Custom attributes (product_custom_attributes) — shared per-product,
    // order-scoped fields. Ownership: vendor must have >=1 active listing on
    // the product (not exclusive), mirroring ProductCustomAttributeController.
    // ─────────────────────────────────────────────────────────────────────────

    private function assertVendorSellsProduct(Product $product): void
    {
        $sells = VendorListing::where('vendor_id', $this->vendor()->id)
            ->where('status', VendorListingStatus::Active)
            ->whereHas('productVariant', fn ($q) => $q->where('product_id', $product->id))
            ->exists();

        abort_unless($sells, 403, __('common.exceptions.unauthorized'));
    }

    private function presentCustomAttribute(ProductCustomAttribute $attribute): array
    {
        return [
            'id' => $attribute->id,
            'product_id' => $attribute->product_id,
            'label' => $attribute->label,
            'label_ar' => $attribute->label_ar,
            'unit' => $attribute->unit,
            'type' => $attribute->type ?: 'text',
            'options' => array_values($attribute->options ?? []),
            'is_required' => (bool) $attribute->is_required,
            'sort_order' => $attribute->sort_order,
        ];
    }

    /**
     * Shared rules for creating/updating a custom attribute (mirrors the
     * partner mobile API in Partner\Api\ProductCustomAttributeController).
     *
     * @return array<string, mixed>
     */
    private function customAttributeRules(bool $creating): array
    {
        return [
            'label' => $creating ? ['required_without:preset', 'nullable', 'string', 'max:255'] : ['sometimes', 'required', 'string', 'max:255'],
            'label_ar' => ['nullable', 'string', 'max:255'],
            'preset' => ['nullable', 'string', 'in:'.implode(',', array_keys(ProductCustomAttribute::PRESETS))],
            'type' => ['nullable', 'in:'.implode(',', ProductCustomAttribute::TYPES)],
            'options' => ['required_if:type,select', 'nullable', 'array', 'min:1', 'max:50'],
            'options.*' => ['string', 'max:100', 'distinct'],
            'unit' => ['nullable', 'string', 'max:50'],
            'is_required' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function customAttributeAttributes(array $validated): array
    {
        $preset = isset($validated['preset']) ? ProductCustomAttribute::PRESETS[$validated['preset']] : null;
        $type = $preset ? 'number' : ($validated['type'] ?? 'text');

        return [
            // Presets carry both languages; a custom field keeps its label plus optional Arabic.
            'label' => $preset[0] ?? $validated['label'],
            'label_ar' => $preset[1] ?? ($validated['label_ar'] ?? null),
            'type' => $type,
            'options' => $type === 'select' ? array_values(array_filter(array_map('trim', $validated['options'] ?? []), fn ($o) => $o !== '')) : null,
            'unit' => $validated['unit'] ?? ($preset ? 'cm' : null),
            'is_required' => (bool) ($validated['is_required'] ?? false),
            'sort_order' => $validated['sort_order'] ?? 0,
        ];
    }

    public function customAttributesIndex(Product $product): JsonResponse
    {
        $this->assertVendorSellsProduct($product);

        $attributes = $product->customAttributes()->get();

        return response()->json(['success' => true, 'data' => $attributes->map(fn (ProductCustomAttribute $a) => $this->presentCustomAttribute($a))]);
    }

    public function customAttributesStore(Request $request, Product $product): JsonResponse
    {
        $this->assertVendorSellsProduct($product);

        $validated = $request->validate($this->customAttributeRules(creating: true));
        $attributes = $this->customAttributeAttributes($validated);
        $attributes['sort_order'] = $validated['sort_order'] ?? ((int) $product->customAttributes()->max('sort_order') + 1);

        $attribute = $product->customAttributes()->create($attributes);

        return response()->json(['success' => true, 'data' => $this->presentCustomAttribute($attribute)], 201);
    }

    public function customAttributesUpdate(Request $request, Product $product, ProductCustomAttribute $customAttribute): JsonResponse
    {
        $this->assertVendorSellsProduct($product);
        abort_unless($customAttribute->product_id === $product->id, 404);

        $validated = $request->validate($this->customAttributeRules(creating: false));
        $customAttribute->update($this->customAttributeAttributes([
            'label' => $customAttribute->label,
            'label_ar' => $customAttribute->label_ar,
            'type' => $customAttribute->type,
            'options' => $customAttribute->options,
            'unit' => $customAttribute->unit,
            'is_required' => $customAttribute->is_required,
            'sort_order' => $customAttribute->sort_order,
            ...$validated,
        ]));

        return response()->json(['success' => true, 'data' => $this->presentCustomAttribute($customAttribute)]);
    }

    public function customAttributesDestroy(Product $product, ProductCustomAttribute $customAttribute): JsonResponse
    {
        $this->assertVendorSellsProduct($product);
        abort_unless($customAttribute->product_id === $product->id, 404);

        $customAttribute->delete();

        return response()->json(['success' => true, 'data' => null]);
    }

    public function toggleCustomAttributes(Product $product): JsonResponse
    {
        $this->assertVendorSellsProduct($product);

        $product->update(['has_custom_attributes' => ! $product->has_custom_attributes]);

        return response()->json([
            'success' => true,
            'data' => [
                'product_id' => $product->id,
                'has_custom_attributes' => (bool) $product->has_custom_attributes,
            ],
        ]);
    }

    /**
     * Attaches one of the vendor's own size guides to this listing (or
     * detaches it with a null id).
     */
    public function updateSizeGuide(Request $request, VendorListing $listing): JsonResponse
    {
        abort_unless($listing->vendor_id === $this->vendorId(), 404);

        $validated = $request->validate([
            'size_guide_id' => ['nullable', 'uuid', Rule::exists('size_guides', 'id')->where('vendor_id', $this->vendorId())],
        ]);

        $listing->update(['size_guide_id' => $validated['size_guide_id'] ?? null]);

        return response()->json(['success' => true, 'data' => ['size_guide_id' => $listing->size_guide_id]]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Create
    // ─────────────────────────────────────────────────────────────────────────

    public function create(): View
    {
        $vendor = $this->vendor();
        $countryId = $vendor->country_id;

        // Warehouses in vendor's country (active). FBN is the pre-selected model, so the first render lists
        // platform FBN warehouses; the page reloads them when the vendor picks another model.
        $warehouses = Warehouse::where('is_active', true)
            ->where('type', WarehouseType::PlatformFbn)
            ->where(function ($q) use ($vendor, $countryId) {
                $q->where('country_id', $countryId)
                    ->where(function ($sq) use ($vendor) {
                        $sq->whereNull('owner_vendor_id')
                            ->orWhere('owner_vendor_id', $vendor->id);
                    });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'type']);

        $countries = Country::availableForVendors()->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'currency_code']);

        $fulfillmentModels = $this->creatableFulfillmentModels($vendor, (string) $countryId);

        $conditions = [
            'new' => 'جديد',
            'like_new' => 'كالجديد',
            'good' => 'جيد',
            'acceptable' => 'مقبول',
            'refurbished' => 'مُجدَّد',
        ];

        return view('partner.listings.create', compact(
            'warehouses',
            'countries',
            'fulfillmentModels',
            'conditions',
            'countryId'
        ));
    }

    /**
     * GET partner/listings/contract-check?product_id=… : tells the listing wizard, before the vendor submits,
     * whether this product needs an individual contract (and whether it is already signed). Display only; the
     * rule is enforced again in store().
     */
    public function contractCheck(Request $request): JsonResponse
    {
        $validated = $request->validate(['product_id' => ['required', 'uuid', 'exists:products,id']]);

        $vendor = $this->vendor();
        $product = Product::findOrFail($validated['product_id']);
        $contracts = app(CategoryContractService::class);

        try {
            $resolved = $contracts->resolver()->resolveForVendorProduct($vendor, $product);
        } catch (ContractNotConfiguredException $e) {
            return response()->json(['success' => true, 'requires_contract' => true, 'signed' => false, 'not_configured' => true, 'message' => $e->getMessage()]);
        }

        if (! $resolved->isIndividual()) {
            return response()->json(['success' => true, 'requires_contract' => false, 'signed' => false, 'not_configured' => false, 'message' => null]);
        }

        $signed = $contracts->unsignedFor($vendor, $resolved) === null;

        return response()->json([
            'success' => true,
            'requires_contract' => true,
            'signed' => $signed,
            'not_configured' => false,
            'name' => $resolved->template->name,
            'category_name' => localized($resolved->subject),
            'message' => $signed
                ? __('contracts.partner.hint_signed', ['name' => $resolved->template->name])
                : __('contracts.partner.hint_required', ['name' => $resolved->template->name]),
            // Shown as soon as the product is chosen, so the vendor reads and signs before filling the form.
            'contract' => $signed ? null : $contracts->payloadFor($vendor, $resolved->template, $resolved->scope, $resolved->subject, 'partner.legal.template-file', 'partner.contracts.accept'),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Store
    // ─────────────────────────────────────────────────────────────────────────

    public function store(Request $request): JsonResponse
    {
        $vendor = $this->vendor();

        $productId = $request->input('product_id') ?: ProductVariant::whereKey($request->input('product_variant_id'))->value('product_id');
        $product = $productId ? Product::find($productId) : null;

        // M1-11: a product whose main category is Nawy-Options-only is not open to sellers.
        if ($product?->category?->isNawyOptionsOnly()) {
            return response()->json(['success' => false, 'message' => __('admin.categories.scopes.vendor_blocked')], 422);
        }

        // Individual contract required by the product (product override, category switch with parent
        // inheritance, the vendor's country). The global Seller Agreement never counts as this contract.
        $contracts = app(CategoryContractService::class);

        try {
            $pending = $product ? $contracts->unsignedForProduct($vendor, $product) : null;
        } catch (ContractNotConfiguredException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'code' => ContractNotConfiguredException::CODE,
            ], 422);
        }

        if ($pending) {
            return response()->json([
                'success' => false,
                'code' => ContractRequiredException::CODE,
                'message' => __('partner.contracts.product_signature_required'),
                'redirect' => route('partner.contracts.pending'),
                'contract' => $contracts->payloadFor($vendor, $pending['template'], $pending['scope'], $pending['subject'], 'partner.legal.template-file', 'partner.contracts.accept'),
            ], 422);
        }

        // Client note M2-28: the vendor picks the fulfillment model (FBN / FBP = fbm / FBM = cross_dock),
        // limited to the models it has a matching active warehouse for (FBN when nothing is sent). The FBM
        // payment gateway stays platform-managed (null = platform default) and vendor-covered delivery
        // stays off. Never trust the submitted values for these.
        $allowedFulfillmentModels = array_keys($this->creatableFulfillmentModels($vendor, (string) ($request->input('country_id') ?: $vendor->country_id)));
        if (! $request->filled('fulfillment_model')) {
            $request->merge(['fulfillment_model' => FulfillmentModel::Fbn->value]);
        }
        $request->request->remove('fbm_payment_gateway_id');
        $request->request->remove('vendor_covers_delivery');

        $request->validate([
            'product_variant_id' => ['nullable', 'required_without:product_id', 'uuid', 'exists:product_variants,id'],
            'product_id' => ['nullable', 'required_without:product_variant_id', 'uuid', 'exists:products,id'],
            'country_id' => ['required', Country::availableForVendorsRule()],
            'fulfillment_model' => ['required', Rule::in($allowedFulfillmentModels)],
            'price' => ['required', 'numeric', 'decimal:0,3', 'min:1', 'max:999999999'],
            'condition' => ['required', 'in:new,like_new,good,acceptable,refurbished'],
            'vendor_sku' => ['nullable', 'string', 'max:100'],
            'vendor_notes' => ['nullable', 'string', 'max:1000'],
            'max_order_quantity' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'preparation_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'initial_quantity' => ['required', 'integer', 'min:0', 'max:99999'],
            'influencer_commission_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'affiliate_commission_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'influencer_sample_quota' => ['nullable', 'integer', 'min:0', 'max:9999', 'required_with:influencer_commission_percentage'],
            'affiliate_sample_quota' => ['nullable', 'integer', 'min:0', 'max:9999', 'required_with:affiliate_commission_percentage'],
            'declared_weight_grams' => ['required', 'integer', 'min:1'],
            'declared_length_cm' => ['nullable', 'numeric', 'min:0.1'],
            'declared_width_cm' => ['nullable', 'numeric', 'min:0.1'],
            'declared_height_cm' => ['nullable', 'numeric', 'min:0.1'],
            'handling_class' => ['required', 'in:'.implode(',', self::HANDLING_CLASSES)],
            'primary_shipping_method_id' => ['nullable', 'uuid', 'exists:shipping_methods,id'],
        ]);

        $warehouse = Warehouse::findOrFail($request->warehouse_id);
        if (! $this->warehouseMatchesFulfillmentModel($warehouse, $request->fulfillment_model, $vendor)) {
            return response()->json([
                'success' => false,
                'message' => 'المستودع المختار غير متوافق مع نموذج التنفيذ المحدد.',
            ], 422);
        }

        // Resolve product_variant_id — either sent directly (has_variants=1) or resolved
        // from the product's sole default variant (has_variants=0).
        if ($request->filled('product_variant_id')) {
            $resolvedVariantId = $request->product_variant_id;
        } else {
            $product = Product::findOrFail($request->product_id);
            if ($product->has_variants) {
                return response()->json([
                    'success' => false,
                    'message' => 'يرجى اختيار نسخة محددة من هذا المنتج.',
                ], 422);
            }
            $defaultVariant = $product->variants()
                ->where('is_default', true)
                ->where('is_active', true)
                ->first();
            if (! $defaultVariant) {
                return response()->json([
                    'success' => false,
                    'message' => 'هذا المنتج غير متاح للبيع حالياً — يرجى التواصل مع الإدارة.',
                ], 422);
            }
            $resolvedVariantId = $defaultVariant->id;
        }

        if ($request->filled('primary_shipping_method_id')) {
            $availableMethods = $this->shippingResolver->resolveForVariant($resolvedVariantId, $request->fulfillment_model);
            if (! $availableMethods->contains('id', $request->primary_shipping_method_id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'طريقة الشحن المختارة غير متاحة لهذه الفئة.',
                ], 422);
            }
        }

        $vendorId = $this->vendorId();

        // Prevent duplicate active listing for same vendor + variant + country
        $existing = VendorListing::where('vendor_id', $vendorId)
            ->where('product_variant_id', $resolvedVariantId)
            ->where('country_id', $request->country_id)
            ->whereNotIn('status', ['archived'])
            ->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'لديك بالفعل قائمة نشطة لهذا المنتج في هذا البلد.',
            ], 422);
        }

        // M2-07: FBN minimum price — rejected below the minimum, or accepted once the vendor agrees to pay delivery.
        $fbnMinAttributes = app(FbnMinimumPriceService::class)->enforce(
            (string) $request->country_id,
            app(FbnMinimumPriceService::class)->categoryIdForVariant($resolvedVariantId),
            $request->fulfillment_model,
            (float) $request->price,
            $request->boolean(FbnMinimumPriceService::ACCEPT_FIELD),
        );

        // Established vendor (> 10 orders) gets active status directly
        $status = ($vendor->total_orders >= 10) ? VendorListingStatus::Active->value : VendorListingStatus::PendingReview->value;

        if ($status === VendorListingStatus::Active->value) {
            $productIdForCertCheck = ProductVariant::find($resolvedVariantId)?->product_id;

            try {
                ListingCertificationGate::assertCanGoLiveFor($vendorId, $productIdForCertCheck, $request->country_id);
            } catch (ValidationException $e) {
                $status = VendorListingStatus::PendingReview->value;
            }
        }

        $currency = Country::find($request->country_id)?->currency_code ?? '';

        // Pre-fill dimensions from the product variant when the vendor left them blank
        // (but never overwrite what the vendor explicitly entered).
        $variantForDefaults = ProductVariant::find($resolvedVariantId);
        $length = $request->filled('declared_length_cm') ? (float) $request->declared_length_cm : $variantForDefaults?->length_cm;
        $width = $request->filled('declared_width_cm') ? (float) $request->declared_width_cm : $variantForDefaults?->width_cm;
        $height = $request->filled('declared_height_cm') ? (float) $request->declared_height_cm : $variantForDefaults?->height_cm;

        $billable = $this->weightService->billableWeightGrams(
            (int) $request->declared_weight_grams,
            $length !== null ? (float) $length : null,
            $width !== null ? (float) $width : null,
            $height !== null ? (float) $height : null,
        );
        $weightClass = $this->weightService->classifyWeight($billable);

        // try {
        $listing = null;
        DB::transaction(function () use ($request, $vendorId, $status, $currency, &$listing, $resolvedVariantId, $length, $width, $height, $weightClass, $fbnMinAttributes, $warehouse) {
            $listing = VendorListing::create($fbnMinAttributes + [
                'id' => (string) Str::uuid(),
                'vendor_id' => $vendorId,
                'product_variant_id' => $resolvedVariantId,
                'country_id' => $request->country_id,
                'price' => round((float) $request->price, 3),
                'currency' => $currency,
                'condition' => $request->condition,
                'fulfillment_model' => $request->fulfillment_model,
                'fbm_payment_gateway_id' => null,
                'vendor_sku' => $request->vendor_sku,
                'vendor_notes' => $request->vendor_notes,
                'status' => $status,
                'max_order_quantity' => $request->max_order_quantity,
                'preparation_days' => $request->preparation_days,
                'low_stock_threshold' => $request->low_stock_threshold ?? 5,
                'vendor_covers_delivery' => false,
                'influencer_commission_percentage' => $request->influencer_commission_percentage,
                'affiliate_commission_percentage' => $request->affiliate_commission_percentage,
                'influencer_sample_quota' => $request->influencer_sample_quota,
                'affiliate_sample_quota' => $request->affiliate_sample_quota,
                'declared_weight_grams' => (int) $request->declared_weight_grams,
                'declared_length_cm' => $length,
                'declared_width_cm' => $width,
                'declared_height_cm' => $height,
                'handling_class' => $request->handling_class,
                'weight_class' => $weightClass,
                'primary_shipping_method_id' => $request->primary_shipping_method_id ?: null,
            ]);

            // Create warehouse inventory record
            $inventory = WarehouseInventory::create([
                'id' => (string) Str::uuid(),
                'vendor_listing_id' => $listing->id,
                'warehouse_id' => $request->warehouse_id,
                // FBN stock only enters through an FBN inbound shipment received by Nawy.
                'quantity_on_hand' => $listing->vendorControlsStock($warehouse) ? (int) $request->initial_quantity : 0,
                'quantity_reserved' => 0,
                'quantity_inbound' => 0,
                'quantity_damaged' => 0,
            ]);

            // Initial stock movement
            if ($inventory->quantity_on_hand > 0) {
                InventoryMovement::create([
                    'warehouse_inventory_id' => $inventory->id,
                    'movement_type' => InventoryMovementType::Inbound->value,
                    'quantity_delta' => $inventory->quantity_on_hand,
                    'quantity_after' => $inventory->quantity_on_hand,
                    'reference_type' => InventoryMovementReferenceType::InboundShipment->value,
                    'reference_id' => $listing->id,
                    'reason' => 'initial_stock',
                    'created_by_user_id' => Auth::guard('vendor')->user()->id,
                ]);
            }
        });
        // Inventory is created after the listing row (so the observer's buy-box
        // rebuild saw stock 0); re-sync buy-box total_stock, status and caches now.
        event(new ListingStockChanged($listing->id, null));

        // } catch (\Throwable $e) {
        //     Log::error('ListingController::store failed', ['error' => $e->getMessage()]);
        //     return response()->json(['success' => false, 'message' => 'حدث خطأ أثناء إنشاء القائمة. يرجى المحاولة مرة أخرى.'], 500);
        // }

        $message = $status === VendorListingStatus::Active->value ? 'تم إنشاء القائمة بنجاح وهي نشطة الآن.' : 'تم إنشاء القائمة وهي قيد المراجعة.';

        return response()->json([
            'success' => true,
            'message' => $message,
            'redirect' => Route::has('partner.listings.show') ? route('partner.listings.show', $listing->id) : route('partner.listings.index'),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Edit
    // ─────────────────────────────────────────────────────────────────────────

    public function edit(VendorListing $listing): View
    {
        $this->authoriseListing($listing);

        $listing->load([
            'productVariant.product.category',
            'productVariant.product.images',
            'warehouseInventories.warehouse',
            'country',
        ]);

        $fulfillmentModels = [
            'fbm' => 'FBM — الشحن الذاتي',
            'fbn' => 'FBN — التخزين في مستودعاتنا',
            'cross_dock' => 'Cross Dock — شحن جزئي',
        ];

        $conditions = [
            'new' => 'جديد',
            'like_new' => 'كالجديد',
            'good' => 'جيد',
            'acceptable' => 'مقبول',
            'refurbished' => 'مُجدَّد',
        ];

        $availableShippingMethods = $this->shippingResolver->resolveForListing($listing);

        $vendor = $this->vendor();
        $productId = $listing->productVariant->product_id;
        $requiresLocalCert = ProductCountry::where('product_id', $productId)
            ->where('country_id', $listing->country_id)
            ->where('requires_local_cert', 1)
            ->exists();

        $hasApprovedCert = $requiresLocalCert && VendorProductCertification::where('vendor_id', $vendor->id)
            ->where('product_id', $productId)
            ->where('country_id', $listing->country_id)
            ->where('status', 'approved')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();

        $missingCertification = $requiresLocalCert && ! $hasApprovedCert;

        return view('partner.listings.edit', compact('listing', 'fulfillmentModels', 'conditions', 'availableShippingMethods', 'missingCertification'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Update
    // ─────────────────────────────────────────────────────────────────────────

    public function update(Request $request, VendorListing $listing): RedirectResponse
    {
        $this->authoriseListing($listing);

        if ($listing->status === VendorListingStatus::Active) {
            return back()->withErrors(['status' => 'يرجى إيقاف القائمة مؤقتاً قبل تعديلها.'])->withInput();
        }

        $validated = $request->validate([
            'price' => ['required', 'numeric', 'decimal:0,3', 'min:1', 'max:999999999'],
            'condition' => ['required', 'in:new,like_new,good,acceptable,refurbished'],
            'fulfillment_model' => ['required', 'in:fbm,fbn,cross_dock'],
            'vendor_sku' => ['nullable', 'string', 'max:100'],
            'vendor_notes' => ['nullable', 'string', 'max:1000'],
            'max_order_quantity' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'preparation_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'influencer_commission_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'affiliate_commission_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'influencer_sample_quota' => ['nullable', 'integer', 'min:0', 'max:9999', 'required_with:influencer_commission_percentage'],
            'affiliate_sample_quota' => ['nullable', 'integer', 'min:0', 'max:9999', 'required_with:affiliate_commission_percentage'],
            'declared_weight_grams' => ['required', 'integer', 'min:1'],
            'declared_length_cm' => ['nullable', 'numeric', 'min:0.1'],
            'declared_width_cm' => ['nullable', 'numeric', 'min:0.1'],
            'declared_height_cm' => ['nullable', 'numeric', 'min:0.1'],
            'handling_class' => ['required', 'in:'.implode(',', self::HANDLING_CLASSES)],
            'primary_shipping_method_id' => ['nullable', 'uuid', 'exists:shipping_methods,id'],
        ]);

        if (! empty($validated['primary_shipping_method_id'])) {
            $availableMethods = $this->shippingResolver->resolveForListing($listing);
            if (! $availableMethods->contains('id', $validated['primary_shipping_method_id'])) {
                return back()->withErrors(['primary_shipping_method_id' => 'طريقة الشحن المختارة غير متاحة لهذه الفئة.'])->withInput();
            }
        }

        $billable = $this->weightService->billableWeightGrams(
            (int) $validated['declared_weight_grams'],
            isset($validated['declared_length_cm']) ? (float) $validated['declared_length_cm'] : null,
            isset($validated['declared_width_cm']) ? (float) $validated['declared_width_cm'] : null,
            isset($validated['declared_height_cm']) ? (float) $validated['declared_height_cm'] : null,
        );
        $weightClass = $this->weightService->classifyWeight($billable);

        // fbm_payment_gateway_id (platform-managed) and vendor_covers_delivery are no longer editable
        // here, so they are deliberately left out of this update to keep the stored values untouched.
        // M2-07: FBN minimum price (clears the flag when the price is back above the minimum or the model is not FBN).
        $fbnMinAttributes = app(FbnMinimumPriceService::class)->enforceForListing(
            $listing,
            (float) $validated['price'],
            $request->boolean(FbnMinimumPriceService::ACCEPT_FIELD),
            $validated['fulfillment_model'],
        );

        DB::transaction(function () use ($listing, $validated, $weightClass, $fbnMinAttributes) {
            $listing->update($fbnMinAttributes + [
                'price' => round((float) $validated['price'], 3),
                'condition' => $validated['condition'],
                'fulfillment_model' => $validated['fulfillment_model'],
                'vendor_sku' => $validated['vendor_sku'] ?? null,
                'vendor_notes' => $validated['vendor_notes'] ?? null,
                'max_order_quantity' => $validated['max_order_quantity'] ?? null,
                'preparation_days' => $validated['preparation_days'] ?? null,
                'low_stock_threshold' => $validated['low_stock_threshold'] ?? 5,
                'influencer_commission_percentage' => $validated['influencer_commission_percentage'] ?? null,
                'affiliate_commission_percentage' => $validated['affiliate_commission_percentage'] ?? null,
                'influencer_sample_quota' => $validated['influencer_sample_quota'] ?? null,
                'affiliate_sample_quota' => $validated['affiliate_sample_quota'] ?? null,
                'declared_weight_grams' => (int) $validated['declared_weight_grams'],
                'declared_length_cm' => $validated['declared_length_cm'] ?? null,
                'declared_width_cm' => $validated['declared_width_cm'] ?? null,
                'primary_shipping_method_id' => $validated['primary_shipping_method_id'] ?? null,
                'declared_height_cm' => $validated['declared_height_cm'] ?? null,
                'handling_class' => $validated['handling_class'],
                'weight_class' => $weightClass,
            ]);
        });

        $successMessage = 'تم تحديث القائمة بنجاح.';

        return redirect()->route('partner.listings.show', $listing)->with('success', $successMessage);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Resubmit (after rejection)
    // ─────────────────────────────────────────────────────────────────────────

    public function resubmit(VendorListing $listing): RedirectResponse
    {
        $this->authoriseListing($listing);

        if ($listing->status !== VendorListingStatus::Rejected) {
            return back()->withErrors(['status' => 'لا يمكن إعادة تقديم هذه القائمة.']);
        }

        // M2-07: the FBN minimum may have been added or raised since the listing was rejected.
        $fbnMinAttributes = app(FbnMinimumPriceService::class)->enforceForListing($listing, (float) $listing->price, false);
        if ($fbnMinAttributes !== []) {
            $listing->update($fbnMinAttributes);
        }

        $listing->update([
            'status' => VendorListingStatus::PendingReview,
            'rejection_reason' => null,
        ]);

        Notification::send(
            Admin::where('status', 'active')->get(),
            new ListingResubmittedNotification($listing),
        );

        return redirect()->route('partner.listings.show', $listing)->with('success', 'تم إعادة تقديم القائمة للمراجعة.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Update Price
    // ─────────────────────────────────────────────────────────────────────────

    public function updatePrice(Request $request, VendorListing $listing): JsonResponse
    {
        $this->authoriseListing($listing);

        $request->validate([
            'price' => ['required', 'numeric', 'decimal:0,3', 'min:1', 'max:999999999'],
        ]);

        // M2-07: FBN minimum price check on a direct price change.
        $fbnMinAttributes = app(FbnMinimumPriceService::class)->enforceForListing(
            $listing,
            (float) $request->price,
            $request->boolean(FbnMinimumPriceService::ACCEPT_FIELD),
        );

        $listing->update($fbnMinAttributes + [
            'price' => round((float) $request->price, 3),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث السعر بنجاح.',
            'price_formatted' => Money::formatIn($listing->price, $listing->currency),
            'fbn_below_min' => (bool) $listing->fbn_below_min,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Update Shipping Method
    // ─────────────────────────────────────────────────────────────────────────

    public function updatePromoBadges(Request $request, VendorListing $listing): RedirectResponse
    {
        $this->authoriseListing($listing);

        // Archived listings are retired and read-only; rejected ones stay editable so the
        // vendor can fix them before resubmitting (badges are never public until approval).
        abort_if($listing->status === VendorListingStatus::Archived, 403);

        $data = $request->validate(PromoBadgeSyncService::rules());

        app(PromoBadgeSyncService::class)->sync(
            $listing->productVariant->product_id, 'vendor_listing_id', $listing->id, $data['promo_badges'] ?? [],
        );

        return back()->with('success', __('partner.promo_badges_saved'));
    }

    public function updateShipping(Request $request, VendorListing $listing): JsonResponse
    {
        $this->authoriseListing($listing);

        $request->validate([
            'primary_shipping_method_id' => ['required', 'uuid', 'exists:shipping_methods,id'],
        ]);

        $availableMethods = $this->shippingResolver->resolveForListing($listing);

        if (! $availableMethods->contains('id', $request->primary_shipping_method_id)) {
            return response()->json([
                'success' => false,
                'message' => 'طريقة الشحن هذه غير متاحة لهذه القائمة.',
            ], 422);
        }

        $listing->update(['primary_shipping_method_id' => $request->primary_shipping_method_id]);

        $method = $availableMethods->firstWhere('id', $request->primary_shipping_method_id);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث طريقة الشحن بنجاح.',
            'shipping_method_name' => $method->name,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Toggle Status (active ↔ paused)
    // ─────────────────────────────────────────────────────────────────────────

    public function toggleStatus(VendorListing $listing): JsonResponse
    {
        $this->authoriseListing($listing);

        if (! in_array($listing->status, [VendorListingStatus::Active, VendorListingStatus::Paused], true)) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن تغيير حالة هذه القائمة.',
            ], 422);
        }

        if ($listing->status === VendorListingStatus::Paused) {
            // Check if any stock available before activating
            $available = WarehouseInventory::where('vendor_listing_id', $listing->id)
                ->selectRaw('COALESCE(SUM(quantity_on_hand - quantity_reserved), 0) as total')
                ->value('total');

            if ((int) $available <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن تفعيل القائمة لأن المخزون المتاح صفر.',
                ], 422);
            }

            try {
                ListingCertificationGate::assertCanGoLive($listing);
            } catch (ValidationException $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'هذا المنتج يتطلب شهادة اعتماد محلية معتمدة في هذا البلد قبل تفعيل القائمة. يرجى رفع الشهادة من قسم شهادات المنتجات.',
                ], 422);
            }

            try {
                ListingContractGate::assertCanGoLive($listing);
            } catch (ContractRequiredException|ContractNotConfiguredException $e) {
                return response()->json([
                    'success' => false,
                    'code' => $e->errorCode(),
                    'message' => $e->getMessage(),
                    'redirect' => route('partner.contracts.pending'),
                ], 422);
            }
        }

        $newStatus = $listing->status === VendorListingStatus::Active ? VendorListingStatus::Paused : VendorListingStatus::Active;
        $listing->update(['status' => $newStatus]);

        $statusLabels = [VendorListingStatus::Active->value => 'نشط', VendorListingStatus::Paused->value => 'موقوف مؤقتاً'];

        return response()->json([
            'success' => true,
            'new_status' => $newStatus->value,
            'label' => $statusLabels[$newStatus->value] ?? $newStatus->value,
            'message' => $newStatus === VendorListingStatus::Active ? 'تم تفعيل القائمة.' : 'تم إيقاف القائمة مؤقتاً.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Toggle Vendor Covers Delivery (FBP only)
    // ─────────────────────────────────────────────────────────────────────────

    public function toggleCoversDelivery(Request $request, VendorListing $listing): JsonResponse
    {
        $this->authoriseListing($listing);

        if ($listing->global_system_type !== GlobalSystemType::MerchantFbp) {
            return response()->json([
                'success' => false,
                'message' => 'هذا الخيار متاح فقط لقوائم FBP.',
            ], 422);
        }

        $request->validate([
            'vendor_covers_delivery' => ['required', 'boolean'],
        ]);

        $listing->update(['vendor_covers_delivery' => $request->boolean('vendor_covers_delivery')]);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث إعداد تغطية الشحن.',
            'vendor_covers_delivery' => $listing->vendor_covers_delivery,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Adjust Stock
    // ─────────────────────────────────────────────────────────────────────────

    public function adjustStock(Request $request, VendorListing $listing): JsonResponse
    {
        $this->authoriseListing($listing);

        $request->validate([
            'warehouse_inventory_id' => ['required', 'exists:warehouse_inventories,id'],
            'adjustment' => ['required', 'integer', 'between:-99999,99999', 'not_in:0'],
            'reason' => ['required', 'string', 'max:200'],
        ]);

        // M2-15: a listing locked by a live campaign accepts stock increases only.
        app(CampaignLockService::class)->assertStockChange($listing, (int) $request->adjustment);

        try {
            $result = DB::transaction(function () use ($request, $listing) {
                $inventory = WarehouseInventory::lockForUpdate()
                    ->where('id', $request->warehouse_inventory_id)
                    ->where('vendor_listing_id', $listing->id)
                    ->firstOrFail();

                if (! $listing->vendorControlsStock($inventory->warehouse)) {
                    throw new \InvalidArgumentException(__('partner.listings.fbn_stock_locked'));
                }

                $newOnHand = $inventory->quantity_on_hand + (int) $request->adjustment;

                if ($newOnHand < 0) {
                    throw new \InvalidArgumentException('لا يمكن أن يكون المخزون بالسالب.');
                }

                $inventory->update(['quantity_on_hand' => $newOnHand]);

                InventoryMovement::create([
                    'warehouse_inventory_id' => $inventory->id,
                    'movement_type' => 'adjustment',
                    'quantity_delta' => (int) $request->adjustment,
                    'quantity_after' => $newOnHand,
                    'reference_type' => 'adjustment',
                    'reference_id' => $listing->id,
                    'reason' => $request->reason,
                    'created_by_user_id' => Auth::guard('vendor')->user()->id,
                ]);

                return $newOnHand;
            });
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('adjustStock failed', ['error' => $e->getMessage()]);

            return response()->json(['success' => false, 'message' => 'حدث خطأ أثناء التعديل.'], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'تم تعديل المخزون بنجاح.',
            'new_quantity' => $result,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Update Shipping Dimensions / Weight / Handling Class
    // ─────────────────────────────────────────────────────────────────────────

    public function updateDimensions(Request $request, VendorListing $listing): JsonResponse
    {
        $this->authoriseListing($listing);

        $request->validate([
            'declared_weight_grams' => ['required', 'integer', 'min:1'],
            'declared_length_cm' => ['nullable', 'numeric', 'min:0.1'],
            'declared_width_cm' => ['nullable', 'numeric', 'min:0.1'],
            'declared_height_cm' => ['nullable', 'numeric', 'min:0.1'],
            'handling_class' => ['required', 'in:'.implode(',', self::HANDLING_CLASSES)],
            'vendor_covers_delivery' => ['nullable', 'boolean'],
        ]);

        $billable = $this->weightService->billableWeightGrams(
            (int) $request->declared_weight_grams,
            $request->declared_length_cm !== null ? (float) $request->declared_length_cm : null,
            $request->declared_width_cm !== null ? (float) $request->declared_width_cm : null,
            $request->declared_height_cm !== null ? (float) $request->declared_height_cm : null,
        );

        $listing->update([
            'declared_weight_grams' => (int) $request->declared_weight_grams,
            'declared_length_cm' => $request->declared_length_cm,
            'declared_width_cm' => $request->declared_width_cm,
            'declared_height_cm' => $request->declared_height_cm,
            'handling_class' => $request->handling_class,
            'weight_class' => $this->weightService->classifyWeight($billable),
            'vendor_covers_delivery' => $request->has('vendor_covers_delivery')
                ? $request->boolean('vendor_covers_delivery')
                : $listing->vendor_covers_delivery,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث بيانات الشحن.',
            'weight_class' => $listing->weight_class,
            'billable_weight_grams' => $billable,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Shipping / Subsidy Preview (per zone)
    // ─────────────────────────────────────────────────────────────────────────

    public function shippingPreview(VendorListing $listing): JsonResponse
    {
        $this->authoriseListing($listing);

        $listing->load('productVariant.product.category');

        $billable = $this->weightService->billableWeightGrams(
            (int) ($listing->declared_weight_grams ?? $listing->productVariant?->weight_grams ?? 0),
            $listing->declared_length_cm !== null ? (float) $listing->declared_length_cm : null,
            $listing->declared_width_cm !== null ? (float) $listing->declared_width_cm : null,
            $listing->declared_height_cm !== null ? (float) $listing->declared_height_cm : null,
        );

        $methods = $this->shippingResolver->resolveForListing($listing);
        $currency = $listing->currency;

        $zones = ShippingZone::where('country_id', $listing->country_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $result = [];

        foreach ($zones as $zone) {
            foreach ($methods as $method) {
                $rate = ShippingRate::where('destination_zone_id', $zone->id)
                    ->where('shipping_method_id', $method->id)
                    ->whereNull('origin_zone_id')
                    ->where('is_active', true)
                    ->orderBy('base_fee')
                    ->first();

                if (! $rate) {
                    continue;
                }

                $rawFee = $this->weightService->computeRawShippingFee($rate, $billable);

                $subsidy = PlatformShippingSubsidy::where('shipping_zone_id', $zone->id)
                    ->where('shipping_method_id', $method->id)
                    ->where('is_active', true)
                    ->first();

                $subsidyCap = 0;
                if ($subsidy) {
                    if ($subsidy->max_subsidy_weight_grams !== null && $billable > $subsidy->max_subsidy_weight_grams) {
                        $subsidizableFee = $this->weightService->computeRawShippingFee($rate, $subsidy->max_subsidy_weight_grams);
                        $subsidyCap = min($subsidy->subsidy_cap, $subsidizableFee);
                    } else {
                        $subsidyCap = min($subsidy->subsidy_cap, $rawFee);
                    }
                }

                $customerPays = max(0, $rawFee - $subsidyCap);
                $vendorContribution = 0;

                if ($listing->vendor_covers_delivery && $customerPays > 0) {
                    $vendorContribution = $customerPays;
                    $customerPays = 0;
                }

                $result[] = [
                    'zone_name' => $zone->name,
                    'method_name' => $method->name,
                    'raw_fee' => $rawFee,
                    'platform_subsidy' => $subsidyCap,
                    'vendor_contribution' => $vendorContribution,
                    'customer_pays' => $customerPays,
                    'is_free_for_customer' => $customerPays === 0,
                    'currency' => $currency,
                    'billable_weight_grams' => $billable,
                ];
            }
        }

        return response()->json($result);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Marketer Campaign
    // ─────────────────────────────────────────────────────────────────────────

    public function searchMarketers(Request $request): JsonResponse
    {
        $vendor = $this->vendor();
        $q = $request->input('q', '');

        $marketers = Marketer::where('global_status', 'active')
            ->where('country_id', $vendor->country_id)
            ->when($q, fn ($query, $q) => $query->where('name', 'like', "%{$q}%"))
            ->with('marketerJobs')
            ->limit(20)
            ->get(['id', 'name']);

        return response()->json(
            $marketers->map(fn ($m) => [
                'id' => $m->id,
                'text' => $m->name.' — '.$m->typeLabel(),
            ])
        );
    }
}
