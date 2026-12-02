<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\CampaignProposal;
use App\Models\FlashSale;
use App\Models\PaidAdSlot;
use App\Models\Vendor;
use App\Models\VendorListing;
use App\Services\Promotions\CampaignProposalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Vendor campaign proposals (client note M2-18): propose a campaign (type, start, duration, products and prices,
 * fee offer, banner need), follow its status and reply to Nawy.
 */
class CampaignProposalController extends Controller
{
    public function __construct(private readonly CampaignProposalService $proposals) {}

    public function index(): View
    {
        $proposals = CampaignProposal::where('vendor_id', $this->vendor()->id)->withCount('items')->latest()->paginate(20);

        return view('partner.campaign-proposals.index', compact('proposals'));
    }

    public function create(): View
    {
        return view('partner.campaign-proposals.form', $this->formData(new CampaignProposal([
            'campaign_type' => 'price_discount',
            'fee_model' => 'fixed',
            'proposed_days' => 7,
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $proposal = $this->proposals->save($this->vendor(), $this->validated($request));

        return $this->afterSave($request, $proposal);
    }

    public function show(CampaignProposal $proposal): View
    {
        $this->own($proposal);
        $proposal->load(['items.vendorListing.productVariant.product', 'messages', 'fees', 'flashSale', 'adSlot']);

        return view('partner.campaign-proposals.show', compact('proposal'));
    }

    public function edit(CampaignProposal $proposal): View|RedirectResponse
    {
        $this->own($proposal);
        if (! in_array($proposal->status, CampaignProposal::VENDOR_EDITABLE, true)) {
            return redirect()->route('partner.campaign-proposals.show', $proposal)->with('error', __('promotions.proposals.not_editable'));
        }

        return view('partner.campaign-proposals.form', $this->formData($proposal->load('items')));
    }

    public function update(Request $request, CampaignProposal $proposal): RedirectResponse
    {
        $this->own($proposal);
        $proposal = $this->proposals->save($this->vendor(), $this->validated($request), $proposal);

        return $this->afterSave($request, $proposal);
    }

    public function withdraw(CampaignProposal $proposal): RedirectResponse
    {
        $this->own($proposal);
        $this->proposals->withdraw($proposal);

        return redirect()->route('partner.campaign-proposals.show', $proposal)->with('success', __('promotions.proposals.withdrawn'));
    }

    public function message(Request $request, CampaignProposal $proposal): RedirectResponse
    {
        $this->own($proposal);
        $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $this->proposals->addMessage($proposal, 'vendor', Auth::guard('vendor')->user(), $request->input('body'));

        return redirect()->route('partner.campaign-proposals.show', $proposal)->with('success', __('promotions.proposals.message_sent'));
    }

    private function afterSave(Request $request, CampaignProposal $proposal): RedirectResponse
    {
        if ($request->input('action') === 'submit') {
            $this->proposals->submit($proposal, Auth::guard('vendor')->user());

            return redirect()->route('partner.campaign-proposals.show', $proposal)->with('success', __('promotions.proposals.submitted'));
        }

        return redirect()->route('partner.campaign-proposals.edit', $proposal)->with('success', __('promotions.proposals.saved'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'campaign_type' => ['required', Rule::in(FlashSale::CAMPAIGN_TYPES)],
            'proposed_start_at' => ['required', 'date', 'after:now'],
            'proposed_days' => ['required', 'integer', 'min:1', 'max:90'],
            'items' => ['nullable', 'array', 'max:100'],
            'items.*.vendor_listing_id' => ['required', 'uuid'],
            'items.*.proposed_discount_type' => ['nullable', 'in:percent,amount'],
            'items.*.proposed_discount_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.max_quantity' => ['nullable', 'integer', 'min:1'],
            'fee_model' => ['required', 'in:fixed,percent_of_sales,both'],
            'fee_fixed_amount' => ['nullable', 'numeric', 'min:0'],
            'fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'needs_banner' => ['nullable', 'boolean'],
            'banner_pricing_model' => ['nullable', 'in:fixed_daily,fixed_weekly,fixed_monthly,cpm,cpc'],
            'banner_period' => ['nullable', 'in:weekly,monthly,campaign'],
            'paid_ad_slot_id' => ['nullable', 'exists:paid_ad_slots,id'],
            'banner_placement' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);
    }

    /** @return array<string, mixed> */
    private function formData(CampaignProposal $proposal): array
    {
        $vendor = $this->vendor();

        return [
            'proposal' => $proposal,
            'listings' => VendorListing::where('vendor_id', $vendor->id)
                ->where('status', 'active')
                ->when($vendor->country_id, fn ($q) => $q->where('country_id', $vendor->country_id))
                ->with('productVariant.product')
                ->limit(500)
                ->get()
                ->map(fn (VendorListing $l) => ['id' => $l->id, 'name' => trim(($l->productVariant?->product ? localized($l->productVariant->product) : '—').' '.($l->vendor_sku ? '('.$l->vendor_sku.')' : '')), 'price' => (float) $l->price, 'currency' => $l->currency])
                ->values(),
            'slots' => PaidAdSlot::where('country_id', $vendor->country_id)->where('is_available', true)->whereIn('allowed_advertisers', ['vendor', 'both'])->orderBy('name')->get(['id', 'name', 'name_ar', 'pricing_model']),
            'currency' => $vendor->country?->currency_code,
        ];
    }

    private function own(CampaignProposal $proposal): void
    {
        abort_unless($proposal->vendor_id === $this->vendor()->id, 403);
    }

    private function vendor(): Vendor
    {
        return Auth::guard('vendor')->user()->vendor;
    }
}
