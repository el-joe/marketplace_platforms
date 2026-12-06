<?php

namespace App\Http\Controllers\Marketer;

use App\Http\Controllers\Controller;
use App\Models\AffiliatePromoCode;
use App\Models\Category;
use App\Models\ClassifiedCategory;
use App\Models\Marketer;
use App\Models\MarketerCampaign;
use App\Models\MarketerCampaignInvitation;
use App\Models\MarketerCampaignMaterial;
use App\Models\MarketerCampaignSample;
use App\Services\Marketer\AffiliatePoolService;
use App\Services\Marketer\MarketerCommissionCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * M2-01 offers market (open affiliate pool) and M2-05 classified opportunities for marketers: browse what they may
 * promote, sorted by the commission they would earn, best-selling / demand or section, and claim it in one step
 * (referral link + QR code + discount code).
 */
class OffersMarketController extends Controller
{
    public function __construct(private readonly AffiliatePoolService $pool) {}

    private function marketer(): Marketer
    {
        return Auth::guard('marketer')->user()->marketer;
    }

    public function index(Request $request): View
    {
        $marketer = $this->marketer();
        $filters = [
            'q' => $request->query('q'),
            'category_id' => $request->query('category_id') ?: null,
            'sort' => in_array($request->query('sort'), AffiliatePoolService::SORTS, true) ? $request->query('sort') : 'commission',
            'has_samples' => $request->boolean('has_samples'),
            'pool_only' => $request->boolean('pool_only'),
        ];

        $offers = $this->pool->browse($marketer, $filters, 24, max(1, (int) $request->query('page', 1)));
        $categories = Category::query()->whereNull('parent_id')->orderBy('name_en')->get(['id', 'name_en', 'name_ar']);

        return view('marketer.offers.index', compact('offers', 'filters', 'categories'));
    }

    public function classifieds(Request $request): View
    {
        $marketer = $this->marketer();
        $filters = [
            'q' => $request->query('q'),
            'category_id' => $request->query('category_id') ?: null,
            'sort' => in_array($request->query('sort'), ['commission', 'best_selling', 'demand', 'newest', 'category'], true) ? $request->query('sort') : 'commission',
        ];

        $items = $this->pool->classifiedOpportunities($marketer, $filters, 24, max(1, (int) $request->query('page', 1)));
        $categories = ClassifiedCategory::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'parent_id']);

        return view('marketer.offers.classifieds', compact('items', 'filters', 'categories'));
    }

    public function show(MarketerCampaign $campaign): View
    {
        $marketer = $this->marketer();
        abort_unless($campaign->open_to_affiliates && $campaign->country_id === $marketer->country_id, 404);

        $campaign->load(['vendorListing.productVariant.product', 'vendorListing.vendor', 'materials', 'classifiedListing']);
        $invitation = MarketerCampaignInvitation::where('campaign_id', $campaign->id)->where('marketer_id', $marketer->id)->whereIn('status', ['pending', 'accepted'])->first();
        $price = (float) ($campaign->vendorListing?->price ?? $campaign->classifiedListing?->price ?? 0);
        $commission = app(MarketerCommissionCalculator::class)->compute($marketer, $campaign, $price, 1, $invitation);

        return view('marketer.offers.show', [
            'campaign' => $campaign,
            'invitation' => $invitation,
            'commission' => $commission,
            'samplesLeft' => $this->pool->samplesLeft($campaign, $marketer),
            'stockOk' => ! $campaign->vendorListing || ! $campaign->listed_in_pool || $this->pool->stockOk($campaign->vendorListing),
        ]);
    }

    public function claim(Request $request, MarketerCampaign $campaign): RedirectResponse
    {
        $marketer = $this->marketer();

        try {
            $result = $this->pool->claim($campaign, $marketer, $request->boolean('request_sample'));
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('marketer.offers.claimed', $result['invitation'])->with('success', __('affiliate_pool.marketer.claimed'));
    }

    public function claimed(MarketerCampaignInvitation $invitation): View
    {
        abort_unless($invitation->marketer_id === $this->marketer()->id, 403);
        $invitation->load(['campaign.vendorListing.productVariant.product', 'campaign.classifiedListing', 'campaign.materials']);

        return view('marketer.offers.claimed', [
            'invitation' => $invitation,
            'code' => AffiliatePromoCode::where('marketer_campaign_invitation_id', $invitation->id)->first(),
            'sample' => MarketerCampaignSample::where('invitation_id', $invitation->id)->whereNotNull('request_status')->first(),
            'qrUrl' => $invitation->qr_code_path ? Storage::disk('public')->url($invitation->qr_code_path) : null,
        ]);
    }

    public function downloadMaterial(MarketerCampaign $campaign, MarketerCampaignMaterial $material): StreamedResponse
    {
        abort_unless($material->marketer_campaign_id === $campaign->id && $campaign->open_to_affiliates && $campaign->country_id === $this->marketer()->country_id, 404);
        abort_unless($material->path && Storage::disk('public')->exists($material->path), 404);

        return Storage::disk('public')->download($material->path);
    }
}
