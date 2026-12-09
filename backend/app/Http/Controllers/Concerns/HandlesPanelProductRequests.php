<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\ProductRequestStatus;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Requests\ProductRequest\StoreProductRequestSubmission;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Country;
use App\Models\MarketerAdmin;
use App\Models\ProductImage;
use App\Models\ProductRequest;
use App\Models\VendorAdmin;
use App\Services\Catalog\ProductRequestService;
use App\Services\Media\ImageOptimizer;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Shared actions for the partner and marketer "Product Requests" pages:
 * a team member requests a catalog product that is missing when adding a listing.
 *
 * Every lookup goes through teamRequests(), so a request owned by another
 * vendor/marketer is never found (404).
 */
trait HandlesPanelProductRequests
{
    /**
     * The signed-in panel user (VendorAdmin on the partner panel, MarketerAdmin on the marketer panel).
     */
    abstract protected function panelUser(): VendorAdmin|MarketerAdmin;

    /**
     * Product requests owned by the signed-in user's vendor or marketer.
     *
     * @return Builder<ProductRequest>
     */
    abstract protected function teamRequests(): Builder;

    /**
     * Panel key used for route names and view folders: "partner" or "marketer".
     */
    abstract protected function panel(): string;

    /**
     * Country pre-selected as the target market on the create form.
     */
    abstract protected function defaultCountryId(): ?string;

    public function index(Request $request): View
    {
        $statusFilter = ProductRequestStatus::tryFrom((string) $request->query('status'));

        $statusCounts = $this->teamRequests()
            ->toBase()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($count): int => (int) $count);

        $productRequests = $this->teamRequests()
            ->with('category:id,name_en,name_ar')
            ->when($statusFilter, fn (Builder $query) => $query->where('status', $statusFilter->value))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view($this->panel().'.product-requests.index', [
            'productRequests' => $productRequests,
            'statusCounts' => $statusCounts,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(Request $request): View
    {
        return view($this->panel().'.product-requests.create', [
            ...$this->formViewData(),
            'prefill' => ['name_en' => mb_substr(trim((string) $request->query('q', '')), 0, 255)],
        ]);
    }

    public function store(StoreProductRequestSubmission $request, ProductRequestService $productRequestService): RedirectResponse
    {
        $productRequest = $productRequestService->submit($this->submissionData($request), $this->panelUser(), []);

        return redirect()
            ->route($this->panel().'.product-requests.show', $productRequest->id)
            ->with('success', __('product_requests.messages.submitted', ['number' => $productRequest->request_number]));
    }

    /**
     * Client item 14: a pending or rejected request is edited with the same product form.
     */
    public function edit(string $productRequest): View|RedirectResponse
    {
        $productRequest = $this->teamRequests()->findOrFail($productRequest);

        if (! $productRequest->isEditable()) {
            return redirect()
                ->route($this->panel().'.product-requests.show', $productRequest->id)
                ->with('error', __('product_requests.messages.cannot_edit'));
        }

        return view($this->panel().'.product-requests.edit', [
            ...$this->formViewData(),
            ...$this->prefillFromRequest($productRequest),
            'productRequest' => $productRequest,
        ]);
    }

    public function update(StoreProductRequestSubmission $request, string $productRequest, ProductRequestService $productRequestService): RedirectResponse
    {
        $productRequest = $this->teamRequests()->findOrFail($productRequest);

        try {
            $productRequestService->resubmit($productRequest, $this->submissionData($request), $this->panelUser());
        } catch (ValidationException $exception) {
            return redirect()
                ->route($this->panel().'.product-requests.show', $productRequest->id)
                ->with('error', collect($exception->errors())->flatten()->first());
        }

        return redirect()
            ->route($this->panel().'.product-requests.show', $productRequest->id)
            ->with('success', __('product_requests.messages.updated', ['number' => $productRequest->request_number]));
    }

    /**
     * AJAX pre-submit validation used by the shared product form script (admin products.js).
     */
    public function validateSubmission(StoreProductRequestSubmission $request): JsonResponse
    {
        return response()->json(['valid' => true]);
    }

    /**
     * Product-form image upload (FilePond, variant images). Stores unattached ProductImage rows
     * in the team's upload folder; they are attached to the product when the request is approved.
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:'.StoreProductRequestSubmission::MAX_IMAGES],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp,avif', 'max:5120'],
        ]);

        $directory = ProductRequest::uploadDirectoryFor($this->panelUser());
        $ids = [];
        $urls = [];

        foreach ($request->file('images') as $file) {
            $stored = app(ImageOptimizer::class)->storeUpload($file, $directory, 'product');
            $image = new ProductImage;
            $image->forceFill([
                'id' => (string) Str::uuid(),
                'product_id' => null,
                'product_variant_id' => null,
                'path' => $stored->path,
                'disk' => 'public',
                'mime_type' => $stored->mimeType,
                'size_bytes' => $stored->size,
                'position' => 0,
                'is_primary' => false,
            ])->save();

            $ids[] = $image->id;
            $urls[] = Storage::url($stored->path);
        }

        return response()->json(['ids' => $ids, 'urls' => $urls]);
    }

    /**
     * Remove an image this team uploaded that is not attached to a product yet.
     */
    public function deleteImage(string $mediaId): JsonResponse
    {
        $image = ProductImage::query()
            ->whereKey($mediaId)
            ->whereNull('product_id')
            ->where('path', 'like', ProductRequest::uploadDirectoryFor($this->panelUser()).'/%')
            ->firstOrFail();

        Storage::disk($image->disk ?: 'public')->delete($image->path);
        $image->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Variant combinations for the chosen attribute values (same output as the admin form).
     */
    public function generateVariants(Request $request): JsonResponse
    {
        return app(ProductController::class)->generateVariants($request);
    }

    /**
     * Variant attributes of a category (same output as the admin form).
     */
    public function categoryAttributes(string $category): JsonResponse
    {
        return app(CategoryController::class)->variantAttributes($category);
    }

    public function show(string $productRequest): View
    {
        $productRequest = $this->teamRequests()
            ->with([
                'category:id,name_en,name_ar',
                'brand:id,name_en,name_ar',
                'country:id,name_en,name_ar',
                'product:id,name_en,name_ar,gtin',
                'requestedBy',
            ])
            ->findOrFail($productRequest);

        return view($this->panel().'.product-requests.show', ['productRequest' => $productRequest]);
    }

    public function cancel(string $productRequest, ProductRequestService $productRequestService): RedirectResponse
    {
        $productRequest = $this->teamRequests()->findOrFail($productRequest);

        try {
            $productRequestService->cancel($productRequest, $this->panelUser());
        } catch (ValidationException $exception) {
            return back()->with('error', collect($exception->errors())->flatten()->first());
        }

        return redirect()
            ->route($this->panel().'.product-requests.show', $productRequest->id)
            ->with('success', __('product_requests.messages.cancelled', ['number' => $productRequest->request_number]));
    }

    /**
     * Data shared by the create and edit pages of the product form.
     *
     * @return array<string, mixed>
     */
    private function formViewData(): array
    {
        return [
            'panel' => $this->panel(),
            'categoryTree' => $this->categoryTree(),
            'brands' => Brand::query()
                ->where('is_active', true)
                ->orderBy('name_en')
                ->get(['id', 'name_en', 'name_ar']),
            'countries' => Country::query()
                ->where('is_active', true)
                ->where('is_launched', true)
                ->orderBy('name_en')
                ->get(['id', 'name_en', 'name_ar']),
            'defaultCountryId' => $this->defaultCountryId(),
        ];
    }

    /**
     * Request columns + payload from the validated product form.
     *
     * @return array<string, mixed>
     */
    private function submissionData(StoreProductRequestSubmission $request): array
    {
        $validated = $request->validated();

        $payload = Arr::only($validated, StoreProductRequestSubmission::payloadKeys());
        $payload['description_en'] = HtmlSanitizer::clean($payload['description_en'] ?? null);
        $payload['description_ar'] = HtmlSanitizer::clean($payload['description_ar'] ?? null);
        $payload['images'] = array_values($validated['images']);

        $paths = ProductImage::query()->whereIn('id', $payload['images'])->pluck('path', 'id');

        return [
            ...Arr::only($validated, ['name_en', 'name_ar', 'category_id', 'category_scope', 'brand_id', 'brand_name', 'gtin', 'model_number', 'variants_note', 'reference_url', 'notes', 'country_id']),
            // Plain-text copy kept for the request lists, notifications and the admin review page.
            'description' => Str::limit(trim(html_entity_decode(strip_tags((string) $payload['description_en']))), 4990),
            'image_paths' => collect($payload['images'])->map(fn (string $id) => $paths->get($id))->filter()->values()->all(),
            'payload' => $payload,
        ];
    }

    /**
     * Form defaults for editing a request: the stored payload, or the legacy columns.
     *
     * @return array{prefill: array<string, mixed>, prefillImages: list<array<string, mixed>>, prefillVariants: list<array<string, mixed>>, highlights: Collection<int, object>, specifications: Collection<int, object>}
     */
    private function prefillFromRequest(ProductRequest $productRequest): array
    {
        $payload = $productRequest->payload ?? [
            'name_en' => $productRequest->name_en,
            'name_ar' => $productRequest->name_ar,
            'category_id' => $productRequest->category_id,
            'brand_id' => $productRequest->brand_id,
            'gtin' => $productRequest->gtin,
            'model_number' => $productRequest->model_number,
            'description_en' => '<p>'.nl2br(e($productRequest->description)).'</p>',
        ];

        $variants = array_values($payload['variants'] ?? []);
        $imageIds = collect($payload['images'] ?? [])->merge(collect($variants)->pluck('image_ids')->flatten())->filter()->unique();
        $images = ProductImage::query()->whereIn('id', $imageIds)->whereNull('product_id')->get(['id', 'path', 'size_bytes', 'mime_type'])->keyBy('id');

        $formImage = fn (string $id): ?array => ($image = $images->get($id)) ? [
            'id' => $image->id,
            'url' => Storage::url($image->path),
            'name' => basename($image->path),
            'size' => $image->size_bytes,
            'mime_type' => $image->mime_type,
            'is_primary' => false,
        ] : null;

        return [
            'prefill' => [
                ...Arr::except($payload, ['variants', 'highlights', 'specifications', 'images']),
                'category_scope' => $productRequest->category_scope,
                'brand_name' => $productRequest->brand_name,
                'reference_url' => $productRequest->reference_url,
                'notes' => $productRequest->notes,
                'country_id' => $productRequest->country_id,
            ],
            'prefillImages' => collect($payload['images'] ?? [])->map($formImage)->filter()->values()->all(),
            'prefillVariants' => collect($variants)->map(fn (array $variant, int $index) => [
                'name' => $variant['variant_name'] ?? '',
                'name_ar' => $variant['variant_name_ar'] ?? '',
                'sku' => $variant['sku'] ?? '',
                'barcode' => $variant['barcode'] ?? '',
                'weight_grams' => $variant['weight_grams'] ?? '',
                'is_default' => (bool) ($variant['is_default'] ?? $index === 0),
                'is_active' => (bool) ($variant['is_active'] ?? false),
                'images' => collect($variant['image_ids'] ?? [])->map($formImage)->filter()->values()->all(),
            ])->all(),
            'highlights' => collect($payload['highlights'] ?? [])->map(fn (array $row) => (object) ['id' => null, ...$row])->values(),
            'specifications' => collect($payload['specifications'] ?? [])->map(fn (array $row) => (object) ['id' => null, ...$row])->values(),
        ];
    }

    /**
     * Client item 14: active vendor-selectable categories for the cascading picker
     * (category → subcategory → …). A category whose parent is not selectable shows as a root.
     *
     * @return list<array{id: string, parent_id: ?string, name: string, scopes: list<string>}>
     */
    private function categoryTree(): array
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->vendorSelectable() // M1-11: Nawy-Options-only categories are not open to sellers
            ->orderBy('sort_order')
            ->get(['id', 'parent_id', 'name_en', 'name_ar', 'sort_order', 'in_general', 'in_global', 'in_nawy_options']);

        $ids = $categories->pluck('id')->flip();

        return $categories
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'parent_id' => $ids->has($category->parent_id) ? $category->parent_id : null,
                'name' => (string) $category->name,
                'scopes' => array_values(array_diff($category->storefrontScopes(), [Category::SCOPE_NAWY_OPTIONS])),
            ])
            ->values()
            ->all();
    }
}
