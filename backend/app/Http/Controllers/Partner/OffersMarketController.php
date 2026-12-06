<?php

namespace App\Http\Controllers\Partner;

use App\Enums\VendorListingStatus;
use App\Http\Controllers\Controller;
use App\Models\MarketerCampaign;
use App\Models\MarketerCampaignMaterial;
use App\Models\MarketerCampaignSample;
use App\Models\Vendor;
use App\Models\VendorListing;
use App\Services\Inventory\InventoryService;
use App\Services\Marketer\AffiliatePoolService;
use App\Services\MarketerCampaignService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * M2-01: the vendor publishes listings to the offers market (open affiliate pool) with a commission %, an optional
 * vendor-funded buyer discount, sample quota (from the listing) and ad materials; sees claims and answers sample
 * requests. The offer goes through the usual admin approval (pending_admin / auto-approve) before it is live.
 */
class OffersMarketController extends Controller
{
    public function __construct(private readonly AffiliatePoolService $pool) {}

    private function vendor(): Vendor
    {
        return Auth::guard('vendor')->user()->vendor;
    }

    public function index(Request $request): View
    {
        $vendor = $this->vendor();
        $allowedModels = (array) setting('marketer_campaign_allowed_fulfilment_models', MarketerCampaignService::DEFAULT_ALLOWED_FULFILMENT_MODELS);

        $listings = VendorListing::query()
            ->where('vendor_id', $vendor->id)
            ->where('status', VendorListingStatus::Active->value)
            ->whereIn('fulfillment_model', $allowedModels)
            ->with('productVariant.product.category')
            ->limit(300)
            ->get();

        $offers = MarketerCampaign::query()
            ->where('vendor_id', $vendor->id)
            ->where('listed_in_pool', true)
            ->with(['vendorListing.productVariant.product', 'materials', 'invitations' => fn ($q) => $q->where('status', 'accepted')->with('marketer:id,name'), 'samples' => fn ($q) => $q->whereNotNull('request_status')->with('invitation.marketer')])
            ->withCount(['invitations as claims_count' => fn ($q) => $q->where('status', 'accepted')])
            ->latest()
            ->get();

        $selected = $listings->firstWhere('id', $request->query('listing')) ?? $listings->first();
        $stock = $selected ? app(InventoryService::class)->availableStock($selected) : 0;
        $minStock = $selected ? $this->pool->minStockFor($selected) : 0;
        $minRate = (float) setting('min_affiliate_commission_percentage', 0);

        return view('partner.offers-market.index', compact('listings', 'offers', 'selected', 'stock', 'minStock', 'minRate'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vendor_listing_id' => ['required', 'uuid'],
            'commission_rate' => ['required', 'numeric', 'min:0.01', 'max:90', 'decimal:0,2'],
            'buyer_discount_type' => ['nullable', Rule::in(['percent', 'amount'])],
            'buyer_discount_value' => ['nullable', 'required_with:buyer_discount_type', 'numeric', 'min:0', 'max:999999', 'decimal:0,2'],
            'influencers_allowed' => ['nullable', 'boolean'],
            'max_commission_budget' => ['nullable', 'numeric', 'min:0', 'max:999999999', 'decimal:0,2'],
            'ends_at' => ['nullable', 'date', 'after:today', Rule::requiredIf(fn () => (float) $request->input('max_commission_budget', 0) <= 0)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $listing = VendorListing::where('id', $validated['vendor_listing_id'])->where('vendor_id', $this->vendor()->id)->firstOrFail();

        try {
            $this->pool->publish($this->vendor(), $listing, $validated + ['influencers_allowed' => $request->boolean('influencers_allowed')]);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('partner.offers-market.index')->with('success', __('affiliate_pool.partner.published'));
    }

    public function storeMaterial(Request $request, MarketerCampaign $campaign): RedirectResponse
    {
        abort_unless($campaign->vendor_id === $this->vendor()->id && $campaign->listed_in_pool, 403);

        $validated = $request->validate([
            'type' => ['required', Rule::in(MarketerCampaignMaterial::TYPES)],
            'file' => ['nullable', 'required_unless:type,text', 'file', 'max:51200', 'mimes:jpg,jpeg,png,webp,gif,mp4,mov,webm,pdf,zip'],
            'caption_ar' => ['nullable', 'string', 'max:2000'],
            'caption_en' => ['nullable', 'string', 'max:2000'],
        ]);

        $path = $request->file('file')?->store('campaign-materials/'.$campaign->id, 'public');

        $campaign->materials()->create([
            'type' => $validated['type'],
            'path' => $path,
            'caption_ar' => $validated['caption_ar'] ?? null,
            'caption_en' => $validated['caption_en'] ?? null,
            'sort_order' => (int) $campaign->materials()->max('sort_order') + 1,
        ]);

        return back()->with('success', __('affiliate_pool.partner.material_added'));
    }

    public function decideSample(Request $request, MarketerCampaignSample $sample): RedirectResponse
    {
        abort_unless($sample->campaign?->vendor_id === $this->vendor()->id, 403);

        $this->pool->decideSample($sample, $request->input('decision') === 'approve');

        return back()->with('success', __('affiliate_pool.partner.sample_decided'));
    }
}
