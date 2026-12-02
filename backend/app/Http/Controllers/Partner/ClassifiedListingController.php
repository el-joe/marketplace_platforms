<?php

namespace App\Http\Controllers\Partner;

use App\Enums\ClassifiedListingStatus;
use App\Exceptions\ContractNotConfiguredException;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ClassifiedCategory;
use App\Models\ClassifiedListing;
use App\Models\Country;
use App\Models\MarketerCampaign;
use App\Models\Vendor;
use App\Notifications\Admin\NewClassifiedListingPendingReview;
use App\Services\Marketer\ClassifiedSaleService;
use App\Services\Shared\ClassifiedListingService;
use App\Services\Vendor\CategoryContractService;
use App\Support\Money;
use App\Traits\HasDataTable;
use App\Traits\HasExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClassifiedListingController extends Controller
{
    use HasDataTable;
    use HasExport;

    private function vendor(): Vendor
    {
        $vendorAdmin = Auth::guard('vendor')->user();
        abort_unless($vendorAdmin, 403);

        return $vendorAdmin->vendor;
    }

    private function ownedListing(string $id): ClassifiedListing
    {
        return ClassifiedListing::forVendors()
            ->where('seller_id', $this->vendor()->id)
            ->findOrFail($id);
    }

    // ── Pages ─────────────────────────────────────────────────────────────────

    public function index(Request $request): View|StreamedResponse
    {
        if ($request->filled('export')) {
            return $this->exportClassifieds($request);
        }

        $countries = Country::availableForVendors()
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_ar', 'currency_code']);

        return view('partner.classifieds.index', compact('countries'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Shared query builder
    // ─────────────────────────────────────────────────────────────────────────

    private function buildClassifiedsQuery(Request $request): Builder
    {
        $query = ClassifiedListing::forVendors()
            ->where('seller_id', $this->vendor()->id)
            ->with(['images', 'classifiedCategory']);

        if ($request->filled('search_term') || $request->filled('search')) {
            $term = $request->input('search_term', $request->input('search'));
            $query->where(fn ($q) => $q->where('title_ar', 'like', "%{$term}%")
                ->orWhere('title_en', 'like', "%{$term}%"));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('classified_listings.created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('classified_listings.created_at', '<=', $request->input('date_to'));
        }

        return $query;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Export
    // ─────────────────────────────────────────────────────────────────────────

    private function exportClassifieds(Request $request): StreamedResponse
    {
        $items = $this->buildClassifiedsQuery($request)->orderByDesc('created_at')->get();

        $headers = ['Listing #', 'Title', 'Status', 'Date'];

        $rows = $items->map(fn ($row) => [
            $row->listing_number,
            $row->title_ar ?: $row->title_en,
            $row->status->value,
            vendor_tz($row->created_at)?->format('Y-m-d H:i'),
        ]);

        return match ($request->input('export')) {
            'excel' => $this->exportExcel('classifieds', $headers, $rows),
            'csv' => $this->exportCsv('classifieds', $headers, $rows),
            'word' => $this->exportWord('classifieds', 'Classified Listings', $rows),
            'pdf' => $this->exportPdf('classifieds', 'Classified Listings', $rows, $headers ?? []),
            default => abort(400, __('common.invalid_export_format')),
        };
    }

    public function show(string $id): View
    {
        // 404 on mismatch to avoid existence leak
        ClassifiedListing::forVendors()
            ->where('seller_id', $this->vendor()->id)
            ->findOrFail($id);

        return view('partner.classifieds.show', ['listingId' => $id]);
    }

    // ── DataTable ─────────────────────────────────────────────────────────────

    public function datatable(Request $request): JsonResponse
    {
        $columns = [
            ['searchable_columns' => ['classified_listings.title_ar', 'classified_listings.title_en']],
            ['orderable_column' => 'classified_listings.status'],
            ['orderable_column' => 'classified_listings.price'],
            ['orderable_column' => 'classified_listings.views_count'],
            ['orderable_column' => 'classified_listings.created_at'],
            [],
            [],
        ];

        $query = $this->buildClassifiedsQuery($request);

        return $this->dataTableResponse($request, $query, $columns, fn (ClassifiedListing $l) => [
            'id' => $l->id,
            'listing_number' => $l->listing_number,
            'title_ar' => $l->title_ar,
            'title_en' => $l->title_en,
            'status' => $l->status->value,
            'price' => $l->price,
            'currency' => $l->currency,
            'price_negotiable' => $l->price_negotiable,
            'listing_purpose' => $l->listing_purpose,
            'views_count' => $l->views_count,
            'created_at' => $l->created_at?->toISOString(),
            'expires_at' => $l->expires_at?->toISOString(),
            'primary_image' => $l->primary_image_url,
            'category_name' => localized($l->classifiedCategory),
        ]);
    }

    // ── Categories ────────────────────────────────────────────────────────────

    public function categories(): JsonResponse
    {
        $vendor = $this->vendor();
        $contracts = app(CategoryContractService::class);

        $categories = ClassifiedCategory::where('is_active', true)
            ->whereNull('parent_id')
            ->with([
                'contractTemplate',
                'children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->with('contractTemplate'),
            ])
            ->orderBy('sort_order')
            ->get();

        $categories->each(function (ClassifiedCategory $category) use ($vendor, $contracts) {
            $this->appendContractState($category, $vendor, $contracts);
            $category->children->each(fn (ClassifiedCategory $child) => $this->appendContractState($child, $vendor, $contracts));
        });

        return response()->json(['data' => $categories]);
    }

    /**
     * Tells the wizard whether this vendor must sign the category contract. A contract the vendor
     * already accepted for the current version is not shown again.
     */
    private function appendContractState(ClassifiedCategory $category, Vendor $vendor, CategoryContractService $contracts): void
    {
        try {
            $template = $contracts->unsignedTemplateFor($vendor, CategoryContractService::SCOPE_CLASSIFIED, $category->id);
        } catch (ContractNotConfiguredException $e) {
            $category->setAttribute('contract_pending', false);
            $category->setAttribute('contract_not_configured', $e->getMessage());
            $category->setAttribute('contract_template_content', null);
            $category->unsetRelation('contractTemplate');

            return;
        }

        $category->setAttribute('contract_pending', $template !== null);
        $category->setAttribute(
            'contract_template_content',
            $template ? $contracts->present($template, $vendor, $category)['content_ar'] : null,
        );
        $category->unsetRelation('contractTemplate');
    }

    // ── Store ─────────────────────────────────────────────────────────────────

    public function store(Request $request): JsonResponse
    {
        $vendor = $this->vendor();

        $data = $request->validate([
            'classified_category_id' => 'required|uuid|exists:classified_categories,id',
            'country_id' => ['required', Country::availableForVendorsRule()],
            'city_id' => 'nullable|exists:cities,id',
            'listing_purpose' => 'required|in:sale,rent',
            'title_ar' => 'required|string|max:255',
            'title_en' => 'required|string|max:255',
            'description_ar' => 'nullable|string|max:5000',
            'description_en' => 'nullable|string|max:5000',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'price_negotiable' => 'boolean',
            'attributes' => 'nullable|array',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'images' => 'required|array|min:1|max:10',
            'images.*' => 'image|max:10240',
            'sketch_file' => 'nullable|file|max:10240',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:10240',
            'vendor_listing_reference' => 'nullable|uuid|exists:vendor_listings,id',
        ]);

        // Derive currency from the selected country server-side, regardless of what was submitted
        $country = Country::find($data['country_id']);
        $data['currency'] = $country?->currency_code ?? $data['currency'];

        // Convert price → price for the service
        $data['price'] = Money::number($data['price']);
        // Include uploaded files in the data array for the shared service
        $data['images'] = $request->file('images', []);
        $data['sketch_file'] = $request->file('sketch_file');
        $data['attachments'] = $request->file('attachments', []);

        $category = ClassifiedCategory::findOrFail($data['classified_category_id']);
        $contracts = app(CategoryContractService::class);
        $unsignedTemplate = $contracts->unsignedTemplateFor($vendor, CategoryContractService::SCOPE_CLASSIFIED, $category->id);

        if ($unsignedTemplate) {
            $request->validate([
                'signature_name' => 'required|string|max:150',
                'language' => 'nullable|in:en,ar',
                'agreed' => 'accepted',
            ]);
        }

        $data['contract_accepted'] = true;
        $data['contract_signature_data'] = $unsignedTemplate ? json_encode([
            'name' => $request->signature_name,
            'ip' => $request->ip(),
            'at' => now()->toISOString(),
        ]) : null;

        $listing = DB::transaction(function () use ($vendor, $data, $request, $category, $contracts, $unsignedTemplate) {
            $listing = app(ClassifiedListingService::class)->create($vendor, $data);

            if ($unsignedTemplate) {
                $contracts->sign(
                    vendor: $vendor,
                    signer: Auth::guard('vendor')->user(),
                    scope: CategoryContractService::SCOPE_CLASSIFIED,
                    categoryId: $category->id,
                    language: $request->input('language', 'en'),
                    signerName: $request->signature_name,
                    ipAddress: $request->ip(),
                    userAgent: $request->userAgent() ?? '',
                );
            }

            return $listing;
        });

        if ($listing->status === ClassifiedListingStatus::PendingReview) {
            Notification::send(
                Admin::where('status', 'active')->get(),
                new NewClassifiedListingPendingReview($listing),
            );
        }

        return response()->json([
            'success' => true,
            'message' => $listing->status === ClassifiedListingStatus::PendingContract
                ? 'يرجى قبول العقد لإكمال نشر الإعلان.'
                : 'تم إرسال إعلانك للمراجعة بنجاح.',
            'redirect' => route('partner.classifieds.show', $listing->id),
        ], 201);
    }

    // ── Show Data ─────────────────────────────────────────────────────────────

    public function showData(string $id): JsonResponse
    {
        $listing = ClassifiedListing::forVendors()
            ->where('seller_id', $this->vendor()->id)
            ->with(['classifiedCategory', 'images', 'attachments', 'inquiries.customer'])
            ->findOrFail($id);

        return response()->json(['data' => $listing]);
    }

    // ── Status Transitions ────────────────────────────────────────────────────

    public function pause(string $id): JsonResponse
    {
        $listing = $this->ownedListing($id);

        if ($listing->status !== ClassifiedListingStatus::Active) {
            return response()->json(['success' => false, 'message' => 'الإعلان غير نشط حالياً.'], 422);
        }

        app(ClassifiedListingService::class)->pause($listing);

        return response()->json(['success' => true, 'message' => 'تم إيقاف الإعلان مؤقتاً.']);
    }

    public function resume(string $id): JsonResponse
    {
        $listing = $this->ownedListing($id);

        if ($listing->status !== ClassifiedListingStatus::Paused) {
            return response()->json(['success' => false, 'message' => 'الإعلان ليس متوقفاً.'], 422);
        }

        if ($listing->expires_at && $listing->expires_at->isPast()) {
            return response()->json(['success' => false, 'message' => 'انتهت صلاحية هذا الإعلان.'], 422);
        }

        app(ClassifiedListingService::class)->resume($listing);

        return response()->json(['success' => true, 'message' => 'تم استئناف الإعلان.']);
    }

    /**
     * Mark the listing sold. When a marketer campaign is live on it the final sold price is required (it is the
     * commission basis); the seller may also say which marketer's buyer it was.
     */
    public function markSold(Request $request, string $id): JsonResponse
    {
        $listing = $this->ownedListing($id);

        $data = $request->validate([
            'sold_price' => ['nullable', 'numeric', 'min:0.01', 'max:999999999'],
            'marketer_id' => ['nullable', 'uuid'],
            'buyer_note' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            app(ClassifiedListingService::class)->markSold(
                $listing,
                isset($data['sold_price']) ? (float) $data['sold_price'] : null,
                $data['buyer_note'] ?? null,
                $data['marketer_id'] ?? null,
            );
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => collect($e->errors())->flatten()->first(), 'errors' => $e->errors()], 422);
        }

        return response()->json(['success' => true, 'message' => __('marketer_campaigns.classified.marked_sold')]);
    }

    /** Take a sale back (reverses a commission that was earned on it). */
    public function unmarkSold(string $id): JsonResponse
    {
        $listing = $this->ownedListing($id);

        try {
            app(ClassifiedListingService::class)->unmarkSold($listing);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => collect($e->errors())->flatten()->first(), 'errors' => $e->errors()], 422);
        }

        return response()->json(['success' => true, 'message' => __('marketer_campaigns.classified.unmarked_sold')]);
    }

    /**
     * What the "Mark sold" dialog and the campaign card need: the live campaign (if any), which marketers can be
     * credited with the sale and how the commission is calculated.
     */
    public function saleContext(string $id): JsonResponse
    {
        $listing = $this->ownedListing($id);
        $sales = app(ClassifiedSaleService::class);
        $live = $sales->liveCampaign($listing);
        $latest = $live ?? MarketerCampaign::where('classified_listing_id', $listing->id)->latest()->first();
        $canCreate = auth('vendor')->user()?->hasPermissionTo('marketer_campaigns.create');

        return response()->json(['data' => [
            'status' => $listing->status?->value,
            'currency' => $listing->currency,
            'price' => (float) $listing->price,
            'sold_price' => $listing->sold_price !== null ? (float) $listing->sold_price : null,
            'sold_at' => $listing->sold_at?->toIso8601String(),
            'has_live_campaign' => (bool) $live,
            'campaign' => $latest ? [
                'id' => $latest->id,
                'status' => $latest->status,
                'status_label' => __('partner.marketer_campaigns_my.status.'.$latest->status),
                'url' => route('partner.marketer-campaigns.show', $latest->id),
                'budget' => (float) $latest->max_commission_budget,
                'budget_label' => $latest->budgetLabel(false),
                'used' => $latest->budgetUsed(),
            ] : null,
            'marketers' => $live ? $sales->creditableMarketers($live)->all() : [],
            'can_create_campaign' => (bool) $canCreate
                && $listing->status === ClassifiedListingStatus::Active
                && ! $listing->isExpired()
                && ! $live,
            'create_url' => route('partner.marketer-campaigns.create-classified', $listing->id),
        ]]);
    }

    // ── Inquiries ─────────────────────────────────────────────────────────────

    public function inquiriesIndex(string $id): JsonResponse
    {
        $listing = $this->ownedListing($id);
        $inquiries = $listing->inquiries()->with('customer')->latest()->get();

        return response()->json(['data' => $inquiries]);
    }

    public function updateInquiryStatus(Request $request, string $id, string $inquiryId): JsonResponse
    {
        $listing = $this->ownedListing($id);
        $request->validate(['status' => 'required|in:new,contacted,closed']);

        $inquiry = $listing->inquiries()->findOrFail($inquiryId);
        $inquiry->update(['status' => $request->status]);

        return response()->json(['success' => true, 'message' => 'تم تحديث حالة الاستفسار.']);
    }

    // ── Contract ──────────────────────────────────────────────────────────────

    public function contractShow(string $id): JsonResponse
    {
        $listing = $this->ownedListing($id);

        if ($listing->status !== ClassifiedListingStatus::PendingContract) {
            return response()->json(['success' => false, 'message' => 'لا يوجد عقد بانتظار الموافقة.'], 422);
        }

        $contracts = app(CategoryContractService::class);
        $template = $contracts->classifiedTemplateForListing($listing);
        $text = $template?->content ?? '';
        $files = [];

        if ($template?->isFileMode()) {
            $files = $contracts->fileLinks($template);
            $text = $contracts->fileHtml($files, app()->getLocale());
        }

        return response()->json([
            'data' => [
                'text' => $text,
                'version' => $template?->version ?? null,
                'content_mode' => $template?->content_mode,
                'files' => $files,
            ],
        ]);
    }

    public function contractAccept(Request $request, string $id): JsonResponse
    {
        $listing = $this->ownedListing($id);
        $request->validate([
            'signature_name' => 'required|string|max:150',
            'language' => 'nullable|in:en,ar',
            'agreed' => 'accepted',
        ]);

        if ($listing->status !== ClassifiedListingStatus::PendingContract) {
            return response()->json(['success' => false, 'message' => 'لا يوجد عقد بانتظار الموافقة.'], 422);
        }

        $signatureData = json_encode([
            'name' => $request->signature_name,
            'ip' => $request->ip(),
            'at' => now()->toISOString(),
        ]);

        $contracts = app(CategoryContractService::class);
        $unsignedTemplate = $contracts->unsignedTemplateFor($this->vendor(), CategoryContractService::SCOPE_CLASSIFIED, $listing->classified_category_id);

        DB::transaction(function () use ($listing, $signatureData, $request, $contracts, $unsignedTemplate) {
            if ($unsignedTemplate) {
                $contracts->sign(
                    vendor: $this->vendor(),
                    signer: Auth::guard('vendor')->user(),
                    scope: CategoryContractService::SCOPE_CLASSIFIED,
                    categoryId: $listing->classified_category_id,
                    language: $request->input('language', 'en'),
                    signerName: $request->signature_name,
                    ipAddress: $request->ip(),
                    userAgent: $request->userAgent() ?? '',
                );
            }

            app(ClassifiedListingService::class)->acceptContract($listing, $signatureData);
        });

        $listing->refresh();
        if ($listing->status === ClassifiedListingStatus::PendingReview) {
            Notification::send(
                Admin::where('status', 'active')->get(),
                new NewClassifiedListingPendingReview($listing),
            );
        }

        return response()->json(['success' => true, 'message' => 'تم قبول العقد، إعلانك الآن قيد المراجعة.']);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function listingCell(ClassifiedListing $listing): string
    {
        $primaryImage = $listing->images->where('is_primary', true)->first()
            ?? $listing->images->first();

        $thumb = $primaryImage
            ? '<img src="'.asset('storage/'.$primaryImage->file_path).'" class="w-10 h-10 rounded object-cover mr-2" alt="">'
            : '<div class="w-10 h-10 rounded bg-gray-200 mr-2 shrink-0"></div>';

        $title = e($listing->title_ar ?: $listing->title_en);
        $number = e($listing->listing_number);

        return '<div class="flex items-center">'
            .$thumb
            .'<div><div class="font-medium text-sm">'.$title.'</div>'
            .'<div class="text-xs text-gray-400">'.$number.'</div></div></div>';
    }

    private function statusBadge(string $status): string
    {
        $classes = match ($status) {
            'active' => 'bg-green-100 text-green-700',
            'paused' => 'bg-yellow-100 text-yellow-700',
            'pending_review' => 'bg-blue-100 text-blue-700',
            'pending_contract' => 'bg-indigo-100 text-indigo-700',
            'draft' => 'bg-gray-100 text-gray-500',
            'sold' => 'bg-purple-100 text-purple-700',
            'expired' => 'bg-orange-100 text-orange-600',
            'rejected' => 'bg-red-100 text-red-600',
            default => 'bg-gray-100 text-gray-600',
        };

        $label = match ($status) {
            'active' => 'نشط',
            'paused' => 'موقوف',
            'pending_review' => 'قيد المراجعة',
            'pending_contract' => 'بانتظار العقد',
            'draft' => 'مسودة',
            'sold' => 'تم البيع/التأجير',
            'expired' => 'منتهي الصلاحية',
            'rejected' => 'مرفوض',
            default => $status,
        };

        return '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium '.$classes.'">'
            .$label.'</span>';
    }
}
