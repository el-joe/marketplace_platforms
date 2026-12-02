<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\FlashSale;
use App\Models\FlashSaleSubmission;
use App\Services\Customer\ListingQueryService;
use App\Services\FlashSaleService;
use App\Services\Promotions\QuantityOfferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Storefront campaign landing page (PROMO-ENGINE §9, client notes M2-16 / M2-03): GET /{country}/campaigns/{id}
 * returns the campaign (name, type, countdown, banner) and its products — the listings with an approved or live
 * submission — as product cards with their quantity-offer chips.
 */
class CampaignController extends Controller
{
    public const VISIBLE_STATUSES = ['approved', 'live'];

    public function show(Request $request, $country, string $campaign): JsonResponse
    {
        $country = $request->attributes->get('country');

        $sale = FlashSale::query()
            ->whereKey($campaign)
            ->whereIn('status', self::VISIBLE_STATUSES)
            ->where(fn ($q) => $q->whereNull('country_id')->orWhere('country_id', $country->id))
            ->first();

        if ($sale === null) {
            return ApiResponse::error(__('promotions.campaign_not_found'), [], 404);
        }

        $listingQuery = app(ListingQueryService::class);
        $offers = app(QuantityOfferService::class);
        $wishlistIds = $listingQuery->wishlistListingIds(auth('customer')->id());

        $products = FlashSaleSubmission::query()
            ->where('flash_sale_id', $sale->id)
            ->whereIn('status', FlashSaleService::SELLING_SUBMISSION_STATUSES)
            ->with(['vendorListing.productVariant.product', 'adminListing.productVariant.product', 'marketerListing.productVariant.product'])
            ->limit(200)
            ->get()
            ->map(fn (FlashSaleSubmission $submission) => $submission->listing())
            ->filter(fn ($listing) => $listing !== null && ($listing->status?->value ?? $listing->status) === 'active' && $listing->productVariant?->product !== null)
            ->unique(fn ($listing) => $listing::class.$listing->getKey())
            ->map(fn ($listing) => $listingQuery->toMixedCardShape($listing, $listing->productVariant->product, $country, in_array($listing->id, $wishlistIds, true))
                + ['quantity_offers' => $offers->present($listing, $sale->offersQuantityOffers())])
            ->values()
            ->all();

        $image = app()->getLocale() === 'ar' ? ($sale->popup_image_ar_path ?: $sale->popup_image_en_path) : ($sale->popup_image_en_path ?: $sale->popup_image_ar_path);

        return ApiResponse::success([
            'campaign' => [
                'id' => $sale->id,
                'name_en' => $sale->name_en,
                'name_ar' => $sale->name_ar,
                'description_en' => $sale->description_en,
                'description_ar' => $sale->description_ar,
                'type' => $sale->campaign_type,
                'status' => $sale->status?->value,
                'starts_at' => $sale->sale_starts_at?->toIso8601String(),
                'ends_at' => $sale->sale_ends_at?->toIso8601String(),
                'is_upcoming' => (bool) $sale->sale_starts_at?->isFuture(),
                'banner_url' => $image ? Storage::disk('public')->url($image) : null,
            ],
            'products' => $products,
        ]);
    }
}
