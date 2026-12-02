<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\FlashSale;
use App\Models\MarketerListing;
use App\Models\VendorListing;
use App\Services\Promotions\CampaignDiscountFloor;
use App\Services\Promotions\CampaignScopeService;
use App\Services\Promotions\ListingPromoConsentService;
use App\Services\Promotions\ListingRef;
use App\Services\Promotions\QuantityOfferService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Seller-side "Nawy promotions" + "Quantity offers" cards on a listing (client notes M2-12, M2-03), shared by the
 * partner panel (vendor listings) and the marketer panel (routes/marketer.php points here too) (marketer listings). Saving is refused while the listing
 * is locked by a live campaign (M2-15).
 */
class ListingPromotionController extends Controller
{
    public function __construct(
        private readonly ListingPromoConsentService $consents,
        private readonly QuantityOfferService $offers,
    ) {}

    public function updateVendorConsent(Request $request, VendorListing $listing): JsonResponse
    {
        $this->ownVendorListing($listing);

        return $this->saveConsent($request, $listing, Auth::guard('vendor')->user());
    }

    public function updateVendorOffers(Request $request, VendorListing $listing): JsonResponse
    {
        $this->ownVendorListing($listing);

        return $this->saveOffers($request, $listing);
    }

    public function updateMarketerConsent(Request $request, MarketerListing $listing): JsonResponse
    {
        $this->ownMarketerListing($listing);

        return $this->saveConsent($request, $listing, Auth::guard('marketer')->user());
    }

    public function updateMarketerOffers(Request $request, MarketerListing $listing): JsonResponse
    {
        $this->ownMarketerListing($listing);

        return $this->saveOffers($request, $listing);
    }

    /**
     * Data for the seller card partial.
     *
     * @return array{consent: array, offers: array, strictest_minimum: ?string, currency: ?string}
     */
    public static function cardData(Model $listing): array
    {
        $offers = app(QuantityOfferService::class)->offersForListing($listing, false)
            ->map(fn ($o) => [
                'min_qty' => $o->min_qty,
                'offer_type' => $o->offer_type,
                'value' => $o->value !== null ? (float) $o->value : '',
                'free_units' => $o->free_units ?? '',
                'availability' => $o->availability,
                'is_active' => (bool) $o->is_active,
            ])->values()->all();

        // Strictest category minimum among campaigns open for submissions that include the listing.
        $strictest = null;
        $regular = ListingRef::regularPrice($listing);
        $scope = app(CampaignScopeService::class);
        $floor = app(CampaignDiscountFloor::class);
        FlashSale::with('country')->where('status', 'submission_open')
            ->where(fn ($q) => $q->whereNull('country_id')->orWhere('country_id', $listing->country_id))
            ->get()
            ->filter(fn (FlashSale $sale) => $scope->listingInScope($sale, $listing))
            ->each(function (FlashSale $sale) use (&$strictest, $floor, $listing, $regular) {
                $min = $floor->minimumFor($sale, ListingRef::categoryId($listing), $regular);
                if ($strictest === null || $min['amount'] > $strictest['amount']) {
                    $strictest = $min;
                }
            });

        return [
            'consent' => app(ListingPromoConsentService::class)->present($listing),
            'offers' => $offers,
            'strictest_minimum' => $strictest['label'] ?? null,
            'currency' => $listing->currency,
        ];
    }

    private function saveConsent(Request $request, Model $listing, ?Model $actor): JsonResponse
    {
        $request->validate([
            'opted_in' => ['required', 'boolean'],
            'max_discount_type' => ['required', 'in:percent,amount'],
            'max_discount_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->consents->save($listing, $request->only(['opted_in', 'max_discount_type', 'max_discount_value']), $actor);

        return response()->json(['success' => true, 'message' => __('promotions.consent.saved')]);
    }

    private function saveOffers(Request $request, Model $listing): JsonResponse
    {
        $request->validate([
            'tiers' => ['nullable', 'array'],
            'tiers.*.min_qty' => ['required', 'integer', 'min:1', 'max:1000'],
            'tiers.*.offer_type' => ['required', 'string'],
            'tiers.*.value' => ['nullable', 'numeric', 'min:0'],
            'tiers.*.free_units' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'tiers.*.availability' => ['nullable', 'in:always,campaigns_only'],
        ]);

        $this->offers->sync($listing, $request->input('tiers', []));

        return response()->json(['success' => true, 'message' => __('promotions.quantity_offer.saved')]);
    }

    private function ownVendorListing(VendorListing $listing): void
    {
        abort_unless($listing->vendor_id === Auth::guard('vendor')->user()?->vendor_id, 403);
    }

    private function ownMarketerListing(MarketerListing $listing): void
    {
        abort_unless($listing->marketer_id === Auth::guard('marketer')->user()?->marketer?->id, 403);
    }
}
