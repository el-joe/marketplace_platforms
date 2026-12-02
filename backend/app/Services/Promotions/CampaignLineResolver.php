<?php

namespace App\Services\Promotions;

use App\Models\AdminListing;
use App\Models\FlashSale;
use App\Models\FlashSaleSubmission;
use App\Models\MarketerListing;
use App\Models\VendorListing;
use App\Services\FlashSaleService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Campaign price layer of one cart line (PROMO-ENGINE §7 steps 1–3), built on the FS-LIVE flash-price resolver:
 *
 *  1. regular listing price;
 *  2. live flash price (FlashSaleService::liveSubmissionForListing + per-customer / stock limits);
 *  3. quantity offer: on the regular price when no campaign prices the line, on the flash price only when the
 *     campaign type is `both`; `campaigns_only` tiers need a live quantity campaign that includes the listing.
 *     A price-discount campaign line gets no quantity offer (one campaign layer per line).
 *  4. an auto-enrolled (Nawy-chosen) discount never takes the line below the seller's M2-12 maximum.
 *
 * The result's unit_price is what the cart charges and what commission is taken on (P-3).
 */
class CampaignLineResolver
{
    /** @var Collection<string, FlashSaleSubmission>|null listing key => live quantity-campaign submission */
    private ?Collection $quantityCampaignSubmissions = null;

    /** @var Collection<string, FlashSaleSubmission>|null marketer listing id => live flash submission */
    private ?Collection $marketerFlashSubmissions = null;

    /** @var array<string, FlashSale|null> */
    private array $campaigns = [];

    public function __construct(
        private readonly FlashSaleService $flashSales,
        private readonly QuantityOfferService $quantityOffers,
        private readonly ListingPromoConsentService $consents,
    ) {}

    /**
     * @return array{unit_price: float, regular_price: float, pre_offer_unit_price: float, flash_sale_submission_id: ?string, campaign_flash_sale_id: ?string, quantity_offer_id: ?string, quantity_offer_discount: float, campaign_discount_per_unit: float}
     */
    public function resolve(Model $listing, int $quantity, ?string $customerId): array
    {
        $regular = round(ListingRef::regularPrice($listing), 4);
        $quantity = max(1, $quantity);

        $submission = $this->flashSubmissionFor($listing);
        if ($submission !== null && ! $this->flashSales->lineQualifies($submission, $quantity, $customerId)) {
            $submission = null;
        }

        $preOffer = $submission !== null ? (float) $submission->flash_price : $regular;
        $flashCampaign = $submission !== null ? $this->campaign($submission->flash_sale_id) : null;
        $campaignId = $flashCampaign?->id;

        $offerDiscount = 0.0;
        $offerId = null;
        $offersAllowed = $flashCampaign === null || $flashCampaign->campaign_type === FlashSale::TYPE_BOTH;

        if ($offersAllowed) {
            $quantityCampaign = $flashCampaign?->campaign_type === FlashSale::TYPE_BOTH ? $flashCampaign : $this->quantityCampaignFor($listing);
            $best = $this->quantityOffers->bestOffer($listing, $quantity, $preOffer, $quantityCampaign !== null);
            if ($best !== null) {
                $offerDiscount = $best['discount'];
                $offerId = $best['offer']->id;
                if ($quantityCampaign !== null) {
                    $campaignId = $quantityCampaign->id;
                }
            }
        }

        // M2-12: a Nawy-chosen (auto-enrolled) discount stays within the seller's maximum for the whole line.
        if ($submission !== null && $submission->source === 'auto_opt_in' && $offerDiscount > 0) {
            $consent = $this->consents->for($listing);
            if ($consent?->opted_in) {
                $cap = $consent->maxDiscountAmountFor($regular) * $quantity;
                $used = ($regular - $preOffer) * $quantity;
                $offerDiscount = round(max(0, min($offerDiscount, $cap - $used)), 2);
                if ($offerDiscount <= 0) {
                    $offerId = null;
                }
            }
        }

        $unitPrice = round(($preOffer * $quantity - $offerDiscount) / $quantity, 4);

        return [
            'unit_price' => $unitPrice,
            'regular_price' => $regular,
            'pre_offer_unit_price' => round($preOffer, 4),
            'flash_sale_submission_id' => $submission?->id,
            'campaign_flash_sale_id' => $campaignId,
            'quantity_offer_id' => $offerId,
            'quantity_offer_discount' => round($offerDiscount, 2),
            'campaign_discount_per_unit' => round(max(0, $regular - $preOffer), 4),
        ];
    }

    /** The live campaign showing on a listing (customer surfaces): flash campaign first, else a quantity campaign. */
    public function liveCampaignFor(Model $listing): ?FlashSale
    {
        $submission = $this->flashSubmissionFor($listing);

        return $submission !== null ? $this->campaign($submission->flash_sale_id) : $this->quantityCampaignFor($listing);
    }

    /** Live quantity campaign (type quantity_bundle / both) that includes the listing. */
    public function quantityCampaignFor(Model $listing): ?FlashSale
    {
        $this->quantityCampaignSubmissions ??= $this->flashSales->sellingSubmissionsQuery()
            ->whereHas('flashSale', fn ($q) => $q->whereIn('campaign_type', [FlashSale::TYPE_QUANTITY_BUNDLE, FlashSale::TYPE_BOTH]))
            ->get()
            ->keyBy(fn (FlashSaleSubmission $s) => $this->submissionKey($s));

        $submission = $this->quantityCampaignSubmissions->get(ListingRef::typeOf($listing).':'.$listing->getKey());

        return $submission !== null ? $this->campaign($submission->flash_sale_id) : null;
    }

    public function flush(): void
    {
        $this->quantityCampaignSubmissions = null;
        $this->marketerFlashSubmissions = null;
        $this->campaigns = [];
        $this->quantityOffers->flush();
        $this->flashSales->forgetLivePricing();
    }

    private function flashSubmissionFor(Model $listing): ?FlashSaleSubmission
    {
        if ($listing instanceof VendorListing || $listing instanceof AdminListing) {
            return $this->flashSales->liveSubmissionForListing($listing);
        }

        if (! $listing instanceof MarketerListing) {
            return null;
        }

        $this->marketerFlashSubmissions ??= $this->flashSales->sellingSubmissionsQuery()
            ->whereNotNull('marketer_listing_id')
            ->orderBy('flash_price')
            ->get()
            ->groupBy('marketer_listing_id')
            ->map(fn (Collection $group) => $group->first());

        $submission = $this->marketerFlashSubmissions->get($listing->id);

        return ($submission !== null && (float) $submission->flash_price < ListingRef::regularPrice($listing)) ? $submission : null;
    }

    private function campaign(string $id): ?FlashSale
    {
        return $this->campaigns[$id] ??= FlashSale::find($id);
    }

    private function submissionKey(FlashSaleSubmission $submission): string
    {
        return match (true) {
            $submission->marketer_listing_id !== null => ListingRef::MARKETER.':'.$submission->marketer_listing_id,
            $submission->admin_listing_id !== null => ListingRef::ADMIN.':'.$submission->admin_listing_id,
            default => ListingRef::VENDOR.':'.$submission->vendor_listing_id,
        };
    }
}
