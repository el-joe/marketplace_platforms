<?php

namespace App\Http\Controllers\Partner\Api;

use App\Enums\VendorType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\CampaignProposalRequest;
use App\Http\Resources\Vendor\CampaignProposalResource;
use App\Http\Responses\ApiResponse;
use App\Models\CampaignProposal;
use App\Models\FlashSale;
use App\Models\PaidAdSlot;
use App\Models\VendorAdmin;
use App\Models\VendorListing;
use App\Services\Promotions\CampaignProposalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Partner app API — vendor campaign proposals (M2-18): /api/partner/v1/campaign-proposals/*.
 * Thin wrapper over CampaignProposalService, mirroring the partner web flow
 * (Partner\CampaignProposalController): product vendors with `campaigns.manage` only.
 */
class CampaignProposalController extends Controller
{
    public function __construct(private readonly CampaignProposalService $proposals) {}

    /** GET /api/partner/v1/campaign-proposals?status= */
    public function index(Request $request): JsonResponse
    {
        $actor = $this->authorizedActor();

        $query = CampaignProposal::where('vendor_id', $actor->vendor_id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->withCount('items')
            ->latest();

        return ApiResponse::paginated($query->paginate(min(50, max(5, (int) ($request->per_page ?? 20)))), CampaignProposalResource::class);
    }

    /** GET /api/partner/v1/campaign-proposals/form-data — listings, banner slots and option lists for the wizard. */
    public function formData(): JsonResponse
    {
        $vendor = $this->authorizedActor()->vendor;

        return ApiResponse::success([
            'currency' => $vendor->country?->currency_code,
            'campaign_types' => FlashSale::CAMPAIGN_TYPES,
            'fee_models' => ['fixed', 'percent_of_sales', 'both'],
            'banner_pricing_models' => ['fixed_daily', 'fixed_weekly', 'fixed_monthly', 'cpm', 'cpc'],
            'banner_periods' => ['campaign', 'weekly', 'monthly'],
            'listings' => VendorListing::where('vendor_id', $vendor->id)
                ->where('status', 'active')
                ->when($vendor->country_id, fn ($q) => $q->where('country_id', $vendor->country_id))
                ->with('productVariant.product')
                ->limit(500)
                ->get()
                ->map(fn (VendorListing $listing) => [
                    'id' => $listing->id,
                    'name_en' => $listing->productVariant?->product?->name_en,
                    'name_ar' => $listing->productVariant?->product?->name_ar,
                    'sku' => $listing->vendor_sku,
                    'price' => (float) $listing->price,
                    'currency' => $listing->currency,
                ])
                ->values(),
            'slots' => PaidAdSlot::where('country_id', $vendor->country_id)
                ->where('is_available', true)
                ->whereIn('allowed_advertisers', ['vendor', 'both'])
                ->orderBy('name')
                ->get(['id', 'name', 'name_ar', 'pricing_model'])
                ->map(fn (PaidAdSlot $slot) => [
                    'id' => $slot->id,
                    'name' => $slot->name,
                    'name_ar' => $slot->name_ar,
                    'pricing_model' => is_object($slot->pricing_model) ? $slot->pricing_model->value : $slot->pricing_model,
                ])
                ->values(),
        ]);
    }

    /** POST /api/partner/v1/campaign-proposals — action=draft|submit */
    public function store(CampaignProposalRequest $request): JsonResponse
    {
        $actor = $this->authorizedActor();
        $proposal = $this->proposals->save($actor->vendor, $request->safe()->except('action'));

        return $this->afterSave($request, $proposal, $actor, 201);
    }

    /** GET /api/partner/v1/campaign-proposals/{proposal} */
    public function show(string $proposal): JsonResponse
    {
        $model = $this->ownedProposal($proposal);
        $model->load(['items.vendorListing.productVariant.product', 'messages', 'fees', 'flashSale', 'adSlot']);

        return ApiResponse::success(CampaignProposalResource::make($model));
    }

    /** PUT /api/partner/v1/campaign-proposals/{proposal} — edit a draft / resubmit after "changes requested". */
    public function update(CampaignProposalRequest $request, string $proposal): JsonResponse
    {
        $actor = $this->authorizedActor();
        $model = $this->proposals->save($actor->vendor, $request->safe()->except('action'), $this->ownedProposal($proposal));

        return $this->afterSave($request, $model, $actor);
    }

    /** POST /api/partner/v1/campaign-proposals/{proposal}/withdraw */
    public function withdraw(string $proposal): JsonResponse
    {
        $model = $this->ownedProposal($proposal);
        $this->proposals->withdraw($model);

        return ApiResponse::success(CampaignProposalResource::make($model->fresh()), __('promotions.proposals.withdrawn'));
    }

    /** POST /api/partner/v1/campaign-proposals/{proposal}/messages */
    public function message(Request $request, string $proposal): JsonResponse
    {
        $model = $this->ownedProposal($proposal);
        $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $message = $this->proposals->addMessage($model, 'vendor', $this->actor(), $request->input('body'));

        return ApiResponse::success([
            'id' => $message->id,
            'author_type' => $message->author_type,
            'body' => $message->body,
            'created_at' => $message->created_at?->toIso8601String(),
        ], __('promotions.proposals.message_sent'), 201);
    }

    private function afterSave(CampaignProposalRequest $request, CampaignProposal $proposal, VendorAdmin $actor, int $code = 200): JsonResponse
    {
        $message = __('promotions.proposals.saved');
        if ($request->input('action') === 'submit') {
            $this->proposals->submit($proposal, $actor);
            $message = __('promotions.proposals.submitted');
        }

        return ApiResponse::success(CampaignProposalResource::make($proposal->fresh()->loadCount('items')), $message, $code);
    }

    private function ownedProposal(string $id): CampaignProposal
    {
        $actor = $this->authorizedActor();
        $proposal = CampaignProposal::whereKey($id)->firstOrFail();
        abort_unless($proposal->vendor_id === $actor->vendor_id, 403);

        return $proposal;
    }

    /** Same gate as the web routes: vendor.type:product_vendor + vendor.can:campaigns.manage. */
    private function authorizedActor(): VendorAdmin
    {
        $actor = $this->actor();
        abort_unless($actor->vendor?->vendor_type === VendorType::ProductVendor, 403, __('partner.section_unavailable.heading'));
        abort_unless($actor->can('campaigns.manage'), 403, "You don't have permission to perform this action.");

        return $actor;
    }

    private function actor(): VendorAdmin
    {
        /** @var VendorAdmin */
        return Auth::guard('vendor_api')->user();
    }
}
