<?php

namespace App\Services\Promotions;

use App\Models\FlashSale;
use App\Models\FlashSaleSubmission;
use App\Models\FlashSaleVendorInvitition;
use App\Models\ListingPromoConsent;
use App\Models\ListingQuantityOffer;
use App\Models\MarketerListing;
use App\Models\VendorListing;
use App\Services\Inventory\InventoryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Auto-enrolment of opted-in listings (client note M2-12, P-5) and the "Buy more save more" pull of listings with
 * quantity offers (client note M2-03, P-6). Both create ordinary submissions (source auto_opt_in / quantity_offer)
 * that still go through admin review. Idempotent: a listing already in the campaign is skipped.
 */
class CampaignEnrolmentService
{
    /** Submission statuses that count as "already taking part". */
    public const ACTIVE_SUBMISSION_STATUSES = ['draft', 'submitted', 'under_review', 'approved', 'live', 'active', 'sold_out'];

    public function __construct(
        private readonly CampaignScopeService $scope,
        private readonly CampaignDiscountFloor $floor,
        private readonly PromotionNotifier $notifier,
    ) {}

    /**
     * Counts shown before opening the campaign (A3).
     *
     * @return array{vendors: int, listings: int, opted_in: int, with_quantity_offers: int, marketer_opted_in: int}
     */
    public function preview(FlashSale $sale): array
    {
        $vendorListings = fn () => $this->scope->constrainListingQuery(VendorListing::query()->where('vendor_listings.status', 'active'), $sale);
        $marketerListings = fn () => $this->scope->constrainListingQuery(MarketerListing::query()->where('marketer_listings.status', 'active'), $sale);

        return [
            'vendors' => (clone $vendorListings())->distinct()->count('vendor_listings.vendor_id'),
            'listings' => $vendorListings()->count(),
            'opted_in' => $this->optedIn($vendorListings(), ListingRef::VENDOR)->count(),
            'marketer_opted_in' => $this->optedIn($marketerListings(), ListingRef::MARKETER)->count(),
            'with_quantity_offers' => $this->withOffers($vendorListings(), ListingRef::VENDOR)->count()
                + $this->withOffers($marketerListings(), ListingRef::MARKETER)->count(),
        ];
    }

    /**
     * Enrol every opted-in listing in scope at the campaign's target discount (raised to the category minimum,
     * never above the seller's maximum). Listings whose maximum is below the minimum are skipped and the seller
     * is told why.
     *
     * @return array{enrolled: int, skipped: int}
     */
    public function autoEnrol(FlashSale $sale): array
    {
        $result = ['enrolled' => 0, 'skipped' => 0];
        if (! $sale->offersPriceDiscount()) {
            return $result;
        }

        $vendorQuery = $this->optedIn($this->scope->constrainListingQuery(VendorListing::query()->where('vendor_listings.status', 'active'), $sale), ListingRef::VENDOR);
        $vendorQuery->with('productVariant.product')->chunkById(200, function ($listings) use ($sale, &$result) {
            foreach ($listings as $listing) {
                $this->enrolOne($sale, $listing, $result);
            }
        }, 'vendor_listings.id', 'id');

        $marketerQuery = $this->optedIn($this->scope->constrainListingQuery(MarketerListing::query()->where('marketer_listings.status', 'active'), $sale), ListingRef::MARKETER);
        $marketerQuery->with('productVariant.product')->chunkById(200, function ($listings) use ($sale, &$result) {
            foreach ($listings as $listing) {
                $this->enrolOne($sale, $listing, $result);
            }
        }, 'marketer_listings.id', 'id');

        return $result;
    }

    /**
     * "Buy more save more": add every in-scope listing that has an active quantity offer, with a frozen snapshot
     * of its tiers. The line keeps its regular price; the offer is applied in the cart (CampaignLineResolver).
     *
     * @return array{enrolled: int, skipped: int}
     */
    public function pullQuantityOffers(FlashSale $sale): array
    {
        $result = ['enrolled' => 0, 'skipped' => 0];
        if (! $sale->offersQuantityOffers()) {
            return $result;
        }

        foreach ([[VendorListing::class, ListingRef::VENDOR], [MarketerListing::class, ListingRef::MARKETER]] as [$class, $type]) {
            $table = (new $class)->getTable();
            $query = $this->withOffers($this->scope->constrainListingQuery($class::query()->where($table.'.status', 'active'), $sale), $type);
            $query->with('productVariant.product')->chunkById(200, function ($listings) use ($sale, &$result) {
                foreach ($listings as $listing) {
                    if ($this->alreadyIn($sale, $listing) || $this->busyElsewhere($sale, $listing)) {
                        $result['skipped']++;

                        continue;
                    }

                    // A `both` campaign: an auto-enrolled flash price already carries the offer; nothing to add.
                    $regular = ListingRef::regularPrice($listing);
                    $offers = app(QuantityOfferService::class)->offersForListing($listing)
                        ->map(fn (ListingQuantityOffer $o) => $o->only(['id', 'min_qty', 'offer_type', 'value', 'free_units', 'availability']))
                        ->values()->all();

                    $this->createSubmission($sale, $listing, [
                        'source' => 'quantity_offer',
                        'flash_price' => $regular,
                        'original_price' => $regular,
                        'calculated_discount_pct' => 0,
                        'quantity_offer_snapshot' => $offers,
                        'max_quantity_total' => 1000000,
                    ]);
                    $result['enrolled']++;
                }
            }, $table.'.id', 'id');
        }

        return $result;
    }

    /** A listing may be in one live/upcoming campaign at a time (PROMO-ENGINE §7). */
    public function busyElsewhere(FlashSale $sale, Model $listing): bool
    {
        return FlashSaleSubmission::query()
            ->where($this->listingColumn($listing), $listing->getKey())
            ->where('flash_sale_id', '!=', $sale->id)
            ->whereIn('status', self::ACTIVE_SUBMISSION_STATUSES)
            ->whereHas('flashSale', fn ($q) => $q->whereNotIn('status', ['ended', 'cancelled'])
                ->where(fn ($w) => $w->whereNull('sale_starts_at')->orWhere('sale_starts_at', '<', $sale->sale_ends_at ?? now()->addYears(10)))
                ->where(fn ($w) => $w->whereNull('sale_ends_at')->orWhere('sale_ends_at', '>', $sale->sale_starts_at ?? now())))
            ->exists();
    }

    public function alreadyIn(FlashSale $sale, Model $listing): bool
    {
        return FlashSaleSubmission::where('flash_sale_id', $sale->id)
            ->where($this->listingColumn($listing), $listing->getKey())
            ->whereIn('status', self::ACTIVE_SUBMISSION_STATUSES)
            ->exists();
    }

    public function listingColumn(Model $listing): string
    {
        return match (ListingRef::typeOf($listing)) {
            ListingRef::ADMIN => 'admin_listing_id',
            ListingRef::MARKETER => 'marketer_listing_id',
            default => 'vendor_listing_id',
        };
    }

    /** @param array{enrolled: int, skipped: int} $result */
    private function enrolOne(FlashSale $sale, Model $listing, array &$result): void
    {
        if ($this->alreadyIn($sale, $listing) || $this->busyElsewhere($sale, $listing)) {
            $result['skipped']++;

            return;
        }

        $consent = ListingPromoConsent::where('listing_type', ListingRef::typeOf($listing))->where('listing_id', $listing->getKey())->first();
        $regular = ListingRef::regularPrice($listing);
        if ($consent === null || ! $consent->opted_in || $regular <= 0) {
            $result['skipped']++;

            return;
        }

        $minimum = $this->floor->minimumFor($sale, ListingRef::categoryId($listing), $regular);
        $maximum = $consent->maxDiscountAmountFor($regular);
        $target = match ($sale->target_discount_type) {
            'amount' => (float) $sale->target_discount_value,
            'percent' => round($regular * (float) $sale->target_discount_value / 100, 2),
            default => $minimum['amount'],
        };
        $discount = round(min(max($target, $minimum['amount']), $maximum), 2);

        if ($maximum + 0.00001 < $minimum['amount'] || $discount <= 0 || $discount >= $regular) {
            $result['skipped']++;
            $this->notifySkipped($sale, $listing, $minimum['label']);

            return;
        }

        $stock = app(InventoryService::class)->availableStock($listing);
        if ($stock < 1) {
            $result['skipped']++;

            return;
        }

        $flashPrice = round($regular - $discount, 2);
        $this->createSubmission($sale, $listing, [
            'source' => 'auto_opt_in',
            'flash_price' => $flashPrice,
            'original_price' => $regular,
            'calculated_discount_pct' => round($discount / $regular * 100, 2),
            'applied_discount_type' => 'amount',
            'applied_discount_value' => $discount,
            'max_quantity_total' => $stock,
        ]);
        $result['enrolled']++;
    }

    private function createSubmission(FlashSale $sale, Model $listing, array $attributes): FlashSaleSubmission
    {
        return DB::transaction(function () use ($sale, $listing, $attributes) {
            $type = ListingRef::typeOf($listing);
            $vendorId = $listing instanceof VendorListing ? $listing->vendor_id : null;

            if ($vendorId) {
                FlashSaleVendorInvitition::firstOrCreate(
                    ['flash_sale_id' => $sale->id, 'vendor_id' => $vendorId],
                    ['invitation_type' => 'auto', 'status' => 'submitted', 'invited_at' => now(), 'responded_at' => now(), 'slots_allocated' => $sale->max_products_per_seller]
                );
            }

            return FlashSaleSubmission::create([
                'flash_sale_id' => $sale->id,
                'vendor_id' => $vendorId,
                'vendor_listing_id' => $type === ListingRef::VENDOR ? $listing->getKey() : null,
                'admin_listing_id' => $type === ListingRef::ADMIN ? $listing->getKey() : null,
                'marketer_listing_id' => $type === ListingRef::MARKETER ? $listing->getKey() : null,
                'listing_type' => $type,
                'status' => 'submitted',
                'flash_price_currency' => $listing->currency,
                'max_quantity_per_customer' => 0,
                'submitted_at' => now(),
                ...$attributes,
            ]);
        });
    }

    private function notifySkipped(FlashSale $sale, Model $listing, string $minimum): void
    {
        $params = ['campaign' => $sale->name_en, 'product' => ListingRef::productName($listing), 'minimum' => $minimum];

        if ($listing instanceof VendorListing) {
            $this->notifier->vendor($listing->vendor_id, 'enrol_skipped', $params, route('partner.listings.edit', $listing->id));
        } elseif ($listing instanceof MarketerListing) {
            $this->notifier->marketer($listing->marketer_id, 'enrol_skipped', $params, route('marketer.dashboard'));
        }
    }

    private function optedIn(Builder $query, string $type): Builder
    {
        $table = $query->getModel()->getTable();

        return $query->whereExists(fn ($q) => $q->from('listing_promo_consents')
            ->whereColumn('listing_promo_consents.listing_id', $table.'.id')
            ->where('listing_promo_consents.listing_type', $type)
            ->where('listing_promo_consents.opted_in', true));
    }

    private function withOffers(Builder $query, string $type): Builder
    {
        $table = $query->getModel()->getTable();

        return $query->whereExists(fn ($q) => $q->from('listing_quantity_offers')
            ->whereColumn('listing_quantity_offers.listing_id', $table.'.id')
            ->where('listing_quantity_offers.listing_type', $type)
            ->where('listing_quantity_offers.is_active', true));
    }
}
