<?php

namespace App\Services\Marketer;

use App\Enums\ClassifiedListingStatus;
use App\Enums\CouponCustomerEligibility;
use App\Enums\CouponScope;
use App\Enums\CouponType;
use App\Enums\MarketerType;
use App\Models\AffiliatePromoCode;
use App\Models\Category;
use App\Models\ClassifiedCategory;
use App\Models\ClassifiedInquiry;
use App\Models\ClassifiedListing;
use App\Models\Coupon;
use App\Models\Marketer;
use App\Models\MarketerCampaign;
use App\Models\MarketerCampaignInvitation;
use App\Models\MarketerCampaignSample;
use App\Models\Vendor;
use App\Models\VendorListing;
use App\Services\Campaign\CampaignSampleService;
use App\Services\Inventory\InventoryService;
use App\Services\MarketerCampaignService;
use App\Support\Marketer\CampaignOwner;
use App\Support\Marketer\CampaignSource;
use App\Support\Scope\ScopeMatcher;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * M2-01 open affiliate pool ("offers market") and M2-05 classified opportunities.
 *
 * An offer is an open campaign (open_to_affiliates) a vendor listed in the pool with its own commission rate
 * (prefilled from vendor_listings.affiliate_commission_percentage, never below the admin minimum) and an optional
 * buyer discount the vendor funds. Marketers of the offer's country whose job sections cover the item browse
 * offers and claim them: the claim joins the campaign (MarketerCampaignService::joinOpenCampaign()) and hands out
 * the referral link, QR code and a code (a vendor-funded product coupon tied to the invitation).
 *
 * Min-stock guard: max(category min_stock_for_campaign, setting affiliate_pool_min_stock) + stock reserved for
 * undispatched samples. Below it an offer cannot be published, is hidden from the pool and paused by the stock
 * sweep (MonitorCampaignStockJob -> checkStockAndUpdateStatus()).
 *
 * Client defaults (Wave 2): influencers may claim pool offers and are paid the offer rate per sale; the code gives
 * the buyer the vendor-funded discount.
 */
class AffiliatePoolService
{
    public const SORTS = ['commission', 'best_selling', 'newest', 'category'];

    public function __construct(
        private readonly MarketerCampaignService $campaigns,
        private readonly MarketerCommissionCalculator $calculator,
        private readonly MarketerScopeService $scope,
    ) {}

    // ── Stock guard ─────────────────────────────────────────────────────────

    public function minStockFor(VendorListing $listing): int
    {
        $category = $listing->productVariant?->product?->category;
        $base = max((int) ($category?->min_stock_for_campaign ?? 10), (int) setting('affiliate_pool_min_stock', 10));

        return $base + app(CampaignSampleService::class)->pendingReservedQty($listing);
    }

    public function stockOk(VendorListing $listing): bool
    {
        return app(InventoryService::class)->availableStock($listing) >= $this->minStockFor($listing);
    }

    // ── Vendor: publish ─────────────────────────────────────────────────────

    /**
     * @param  array{commission_rate: float|string, buyer_discount_type?: ?string, buyer_discount_value?: float|string|null, influencers_allowed?: bool, max_commission_budget?: float|string|null, ends_at?: ?string, title?: ?string, notes?: ?string}  $data
     *
     * @throws ValidationException
     */
    public function publish(Vendor $vendor, VendorListing $listing, array $data): MarketerCampaign
    {
        abort_unless((string) $listing->vendor_id === (string) $vendor->id, 403);

        $minRate = (float) setting('min_affiliate_commission_percentage', 0);
        $rate = round((float) $data['commission_rate'], 2);
        if ($rate <= 0 || $rate < $minRate) {
            throw ValidationException::withMessages(['commission_rate' => __('affiliate_pool.errors.rate_below_min', ['min' => $minRate])]);
        }

        if (! $this->stockOk($listing)) {
            throw ValidationException::withMessages(['listing' => __('affiliate_pool.errors.stock_below_guard', ['min' => $this->minStockFor($listing)])]);
        }

        $live = MarketerCampaign::query()
            ->where('vendor_listing_id', $listing->id)
            ->where('listed_in_pool', true)
            ->whereIn('status', ['pending_admin', 'active', 'auto_approved', 'paused'])
            ->exists();
        if ($live) {
            throw ValidationException::withMessages(['listing' => __('affiliate_pool.errors.already_listed')]);
        }

        $discountType = in_array($data['buyer_discount_type'] ?? null, ['percent', 'amount'], true) ? $data['buyer_discount_type'] : null;
        $discountValue = $discountType ? round((float) ($data['buyer_discount_value'] ?? 0), 2) : null;
        if ($discountType !== null && ($discountValue <= 0 || ($discountType === 'percent' && $discountValue > 90))) {
            throw ValidationException::withMessages(['buyer_discount_value' => __('affiliate_pool.errors.discount_invalid')]);
        }

        return DB::transaction(function () use ($vendor, $listing, $data, $rate, $discountType, $discountValue) {
            try {
                $campaign = $this->campaigns->createCampaign(CampaignOwner::vendor($vendor), CampaignSource::vendorListing($listing->id), [
                    'country_id' => $listing->country_id,
                    'currency' => $listing->currency,
                    'max_commission_budget' => (float) ($data['max_commission_budget'] ?? 0),
                    'ends_at' => $data['ends_at'] ?? null,
                    'open_to_affiliates' => true,
                    'marketer_ids' => [],
                    'title' => $data['title'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]);
            } catch (\RuntimeException $e) {
                throw ValidationException::withMessages(['listing' => $e->getMessage()]);
            }

            $campaign->update([
                'listed_in_pool' => true,
                'offer_commission_rate' => $rate,
                'offer_buyer_discount_type' => $discountType,
                'offer_buyer_discount_value' => $discountValue,
                'offer_influencers_allowed' => (bool) ($data['influencers_allowed'] ?? true),
                'pool_published_at' => now(),
            ]);

            // The vendor's percentage on the listing is the default of its next offer.
            $listing->update(['affiliate_commission_percentage' => $rate]);

            return $campaign->fresh();
        });
    }

    // ── Marketer: browse ────────────────────────────────────────────────────

    /**
     * Live pool offers (and other open product campaigns) of the marketer's country that his job sections cover
     * and whose listing passes the stock guard, sorted.
     *
     * @param  array{q?: ?string, category_id?: ?string, sort?: ?string, has_samples?: bool, pool_only?: bool}  $filters
     */
    public function browse(Marketer $marketer, array $filters = [], int $perPage = 24, int $page = 1): LengthAwarePaginator
    {
        $q = trim((string) ($filters['q'] ?? ''));

        $campaigns = MarketerCampaign::query()
            ->where('campaign_category', 'product')
            ->where('open_to_affiliates', true)
            ->whereIn('status', ['active', 'auto_approved'])
            ->whereNotNull('vendor_listing_id')
            ->where('country_id', $marketer->country_id)
            ->when($filters['pool_only'] ?? false, fn ($x) => $x->where('listed_in_pool', true))
            ->when($q !== '', fn ($x) => $x->whereHas('vendorListing.productVariant.product', fn ($p) => $p->where('name_ar', 'like', "%{$q}%")->orWhere('name_en', 'like', "%{$q}%")))
            ->with(['vendorListing.productVariant.product.category', 'vendorListing.vendor:id,name,store_name', 'materials'])
            ->latest()
            ->limit(400)
            ->get();

        $joined = MarketerCampaignInvitation::query()
            ->where('marketer_id', $marketer->id)
            ->whereIn('campaign_id', $campaigns->pluck('id'))
            ->whereIn('status', ['pending', 'accepted'])
            ->pluck('id', 'campaign_id');

        $sold = DB::table('order_items')
            ->whereIn('vendor_listing_id', $campaigns->pluck('vendor_listing_id')->filter()->unique())
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('vendor_listing_id, sum(quantity) as units')
            ->groupBy('vendor_listing_id')
            ->pluck('units', 'vendor_listing_id');

        $rows = $campaigns
            ->filter(fn (MarketerCampaign $c) => $c->vendorListing && $this->scope->allowsCampaign($marketer, $c))
            ->filter(fn (MarketerCampaign $c) => $this->mayClaim($marketer, $c))
            ->filter(fn (MarketerCampaign $c) => ! $c->listed_in_pool || $this->stockOk($c->vendorListing))
            ->when($filters['category_id'] ?? null, fn (Collection $rows, string $categoryId) => $rows->filter(
                fn (MarketerCampaign $c) => in_array($categoryId, ScopeMatcher::chain(Category::class, $c->vendorListing?->productVariant?->product?->category_id), true)
            ))
            ->when($filters['has_samples'] ?? false, fn (Collection $rows) => $rows->filter(fn (MarketerCampaign $c) => $this->samplesLeft($c, $marketer) > 0))
            ->map(function (MarketerCampaign $c) use ($marketer, $joined, $sold) {
                $listing = $c->vendorListing;
                $price = (float) $listing->price;
                $result = $this->calculator->compute($marketer, $c, $price, 1);

                return [
                    'campaign' => $c,
                    'listing' => $listing,
                    'product' => $listing->productVariant?->product,
                    'price' => $price,
                    'currency' => $c->currency,
                    'rate' => $result->rate,
                    'commission' => $result->perCampaign ? 0.0 : $result->net,
                    'commission_per_campaign' => $result->perCampaign,
                    'units_30d' => (int) ($sold[$listing->id] ?? 0),
                    'samples_left' => $this->samplesLeft($c, $marketer),
                    'joined_invitation_id' => $joined[$c->id] ?? null,
                    'category_name' => $listing->productVariant?->product?->category ? localized($listing->productVariant->product->category) : '',
                ];
            });

        $rows = match ($filters['sort'] ?? 'commission') {
            'best_selling' => $rows->sortByDesc('units_30d'),
            'newest' => $rows->sortByDesc(fn ($r) => $r['campaign']->pool_published_at ?? $r['campaign']->created_at),
            'category' => $rows->sortBy('category_name'),
            default => $rows->sortByDesc('commission'),
        };

        return $this->paginate($rows->values(), $perPage, $page);
    }

    /**
     * M2-05: classified listings of the marketer's country that he may promote now: their campaign is open to all
     * affiliates (joinable) or already invited him. Sorted by the commission he would earn at the listed price
     * (same calculator as the real sale), by demand (inquiries + views in 30 days; a classified item sells once),
     * by best-selling section (items of the section sold in 90 days), by newest or by section.
     *
     * @param  array{q?: ?string, category_id?: ?string, sort?: ?string}  $filters
     */
    public function classifiedOpportunities(Marketer $marketer, array $filters = [], int $perPage = 24, int $page = 1): LengthAwarePaginator
    {
        $q = trim((string) ($filters['q'] ?? ''));

        $invitedCampaignIds = MarketerCampaignInvitation::query()
            ->where('marketer_id', $marketer->id)
            ->whereIn('status', ['pending', 'accepted'])
            ->pluck('id', 'campaign_id');

        $campaigns = MarketerCampaign::query()
            ->where('campaign_category', 'classified')
            ->whereIn('status', ['active', 'auto_approved'])
            ->where('country_id', $marketer->country_id)
            ->where(fn ($x) => $x->where('open_to_affiliates', true)->orWhereIn('id', $invitedCampaignIds->keys()))
            ->whereHas('classifiedListing', fn ($l) => $l->where('status', ClassifiedListingStatus::Active->value)
                ->where(fn ($e) => $e->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->when($q !== '', fn ($t) => $t->where(fn ($w) => $w->where('title_ar', 'like', "%{$q}%")->orWhere('title_en', 'like', "%{$q}%"))))
            ->with(['classifiedListing.classifiedCategory', 'classifiedListing.images'])
            ->latest()
            ->limit(400)
            ->get();

        $inquiries = ClassifiedInquiry::query()
            ->whereIn('classified_listing_id', $campaigns->pluck('classified_listing_id')->filter()->unique())
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('classified_listing_id, count(*) as total')
            ->groupBy('classified_listing_id')
            ->pluck('total', 'classified_listing_id');

        // NW-20 "best-selling": a classified item sells once, so rank by how many items of its section sold in 90 days.
        $soldBySection = ClassifiedListing::query()
            ->where('status', ClassifiedListingStatus::Sold->value)
            ->where('sold_at', '>=', now()->subDays(90))
            ->whereIn('classified_category_id', $campaigns->pluck('classifiedListing.classified_category_id')->filter()->unique())
            ->selectRaw('classified_category_id, count(*) as total')
            ->groupBy('classified_category_id')
            ->pluck('total', 'classified_category_id');

        $rows = $campaigns
            ->filter(fn (MarketerCampaign $c) => $c->classifiedListing && $this->scope->allowsCampaign($marketer, $c))
            ->when($filters['category_id'] ?? null, fn (Collection $rows, string $categoryId) => $rows->filter(
                fn (MarketerCampaign $c) => in_array($categoryId, ScopeMatcher::chain(ClassifiedCategory::class, $c->classifiedListing->classified_category_id), true)
            ))
            ->map(function (MarketerCampaign $c) use ($marketer, $invitedCampaignIds, $inquiries, $soldBySection) {
                $listing = $c->classifiedListing;
                $invitationId = $invitedCampaignIds[$c->id] ?? null;
                $invitation = $invitationId ? MarketerCampaignInvitation::find($invitationId) : null;
                $result = $this->calculator->compute($marketer, $c, (float) $listing->price, 1, $invitation);

                return [
                    'campaign' => $c,
                    'listing' => $listing,
                    'price' => (float) $listing->price,
                    'currency' => $c->currency,
                    'commission' => $result->net,
                    'commission_fee' => $result->fee,
                    'commission_per_campaign' => $result->perCampaign,
                    'demand' => (int) ($inquiries[$listing->id] ?? 0) * 10 + (int) $listing->views_count,
                    'inquiries_30d' => (int) ($inquiries[$listing->id] ?? 0),
                    'section_sold_90d' => (int) ($soldBySection[$listing->classified_category_id] ?? 0),
                    'invitation_id' => $invitationId,
                    'joinable' => (bool) $c->open_to_affiliates && $this->mayClaim($marketer, $c),
                    'section' => $this->classifiedPath($listing->classifiedCategory),
                ];
            });

        $rows = match ($filters['sort'] ?? 'commission') {
            'demand' => $rows->sortByDesc('demand'),
            'best_selling' => $rows->sortByDesc(fn ($r) => [$r['section_sold_90d'], $r['demand']]),
            'newest' => $rows->sortByDesc(fn ($r) => $r['listing']->created_at),
            'category' => $rows->sortBy('section'),
            default => $rows->sortByDesc('commission'),
        };

        return $this->paginate($rows->values(), $perPage, $page);
    }

    // ── Marketer: claim ─────────────────────────────────────────────────────

    /**
     * Join an open campaign / claim a pool offer: returns the accepted invitation (link + QR) and, for a pool offer,
     * the claim code. Idempotent: claiming twice returns the same invitation and code.
     *
     * @return array{invitation: MarketerCampaignInvitation, code: ?AffiliatePromoCode, sample: ?MarketerCampaignSample}
     *
     * @throws ValidationException
     */
    public function claim(MarketerCampaign $campaign, Marketer $marketer, bool $wantsSample = false): array
    {
        if (! $this->scope->allowsCampaign($marketer, $campaign)) {
            throw ValidationException::withMessages(['campaign' => __('marketer_jobs.errors.out_of_scope')]);
        }

        if ($campaign->listed_in_pool && $campaign->vendorListing && ! $this->stockOk($campaign->vendorListing)) {
            throw ValidationException::withMessages(['campaign' => __('affiliate_pool.errors.offer_paused')]);
        }

        try {
            $invitation = $this->campaigns->joinOpenCampaign($campaign, $marketer);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['campaign' => $e->getMessage()]);
        }

        $code = $campaign->listed_in_pool ? $this->ensureCode($campaign, $invitation) : null;
        $sample = $wantsSample && $campaign->listed_in_pool ? $this->requestSample($campaign, $invitation, $marketer) : null;

        return ['invitation' => $invitation->fresh(), 'code' => $code, 'sample' => $sample];
    }

    /** The claim code: a vendor-funded product coupon (when the offer has a buyer discount) tied to the invitation. */
    public function ensureCode(MarketerCampaign $campaign, MarketerCampaignInvitation $invitation): ?AffiliatePromoCode
    {
        $existing = AffiliatePromoCode::where('marketer_campaign_invitation_id', $invitation->id)->first();
        if ($existing) {
            return $existing;
        }

        $listing = $campaign->vendorListing;
        if (! $listing) {
            return null;
        }

        do {
            $codeValue = 'NW'.strtoupper(Str::random(8));
        } while (Coupon::where('code', $codeValue)->exists() || AffiliatePromoCode::where('code', $codeValue)->exists());

        return DB::transaction(function () use ($campaign, $invitation, $listing, $codeValue) {
            $type = $campaign->offer_buyer_discount_type;
            $value = (float) ($campaign->offer_buyer_discount_value ?? 0);
            $coupon = null;

            if ($type && $value > 0) {
                $coupon = Coupon::create([
                    'code' => $codeValue,
                    'name' => 'Offers market — '.$codeValue,
                    'type' => $type === 'percent' ? CouponType::Percentage : CouponType::FixedAmount,
                    'value' => $value,
                    'currency' => $campaign->currency,
                    'scope' => CouponScope::Product,
                    'vendor_id' => $listing->vendor_id,
                    'country_ids' => [$campaign->country_id],
                    'usage_limit_per_customer' => 1,
                    'times_used' => 0,
                    'customer_eligibility' => CouponCustomerEligibility::All,
                    'funded_by' => 'vendor',
                    'valid_from' => now(),
                    'valid_until' => $campaign->ends_at,
                    'is_active' => true,
                    'is_stackable' => false,
                    'created_by_user_id' => $invitation->marketer_id,
                ]);
                $coupon->products()->syncWithoutDetaching([$listing->productVariant?->product_id]);
            }

            return AffiliatePromoCode::create([
                'marketer_id' => $invitation->marketer_id,
                'code' => $codeValue,
                'type' => $type === 'amount' ? 'fixed' : 'percentage',
                'value' => $value,
                'currency' => $campaign->currency,
                'times_used' => 0,
                'is_active' => true,
                'valid_from' => now(),
                'valid_until' => $campaign->ends_at,
                'marketer_campaign_invitation_id' => $invitation->id,
                'marketer_campaign_id' => $campaign->id,
                'vendor_listing_id' => $listing->id,
                'coupon_id' => $coupon?->id,
                'funded_by' => 'vendor',
            ]);
        });
    }

    /** The invitation a claim code (coupon) belongs to, for attribution of an order that used it. */
    public function invitationForCoupon(?string $couponId): ?MarketerCampaignInvitation
    {
        if (! $couponId) {
            return null;
        }

        $code = AffiliatePromoCode::where('coupon_id', $couponId)->whereNotNull('marketer_campaign_invitation_id')->first();

        return $code ? MarketerCampaignInvitation::with(['campaign', 'marketer.marketerProfile'])->find($code->marketer_campaign_invitation_id) : null;
    }

    /** Deactivate (or reactivate) the claim codes of an offer with its campaign status. */
    public function syncCodes(MarketerCampaign $campaign): void
    {
        $active = in_array($campaign->status, ['active', 'auto_approved'], true);
        $couponIds = AffiliatePromoCode::where('marketer_campaign_id', $campaign->id)->pluck('coupon_id')->filter();

        AffiliatePromoCode::where('marketer_campaign_id', $campaign->id)->update(['is_active' => $active]);
        if ($couponIds->isNotEmpty()) {
            Coupon::whereIn('id', $couponIds)->update(['is_active' => $active]);
        }
    }

    // ── Samples ─────────────────────────────────────────────────────────────

    /** Free samples still available on the offer for this marketer's type (listing quota minus requests made). */
    public function samplesLeft(MarketerCampaign $campaign, Marketer $marketer): int
    {
        $listing = $campaign->vendorListing;
        if (! $campaign->listed_in_pool || ! $listing) {
            return 0;
        }

        $quota = $this->isInfluencerOnly($marketer)
            ? (int) ($listing->influencer_sample_quota ?? 0)
            : (int) ($listing->affiliate_sample_quota ?? 0);

        $used = MarketerCampaignSample::query()
            ->where('campaign_id', $campaign->id)
            ->whereNotNull('request_status')
            ->where('request_status', '!=', 'declined')
            ->count();

        return max(0, $quota - $used);
    }

    public function requestSample(MarketerCampaign $campaign, MarketerCampaignInvitation $invitation, Marketer $marketer): ?MarketerCampaignSample
    {
        $existing = MarketerCampaignSample::where('invitation_id', $invitation->id)->whereNotNull('request_status')->first();
        if ($existing) {
            return $existing;
        }

        if ($this->samplesLeft($campaign, $marketer) <= 0) {
            throw ValidationException::withMessages(['sample' => __('affiliate_pool.errors.no_samples_left')]);
        }

        return MarketerCampaignSample::create([
            'campaign_id' => $campaign->id,
            'invitation_id' => $invitation->id,
            'sample_owner' => 'marketer',
            'sample_type' => MarketerCampaignSample::TYPE_INFLUENCER,
            'quantity' => 1,
            'status' => 'pending',
            'request_status' => 'requested',
            'requested_at' => now(),
        ]);
    }

    public function decideSample(MarketerCampaignSample $sample, bool $approve): void
    {
        if ($sample->request_status !== 'requested') {
            return;
        }

        $sample->update($approve
            ? ['request_status' => 'approved']
            : ['request_status' => 'declined', 'status' => 'cancelled', 'cancelled_at' => now()]);
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    /** Influencer-only marketers may only claim pool offers that allow influencers. */
    public function mayClaim(Marketer $marketer, MarketerCampaign $campaign): bool
    {
        return ! $this->isInfluencerOnly($marketer) || ($campaign->listed_in_pool && $campaign->offer_influencers_allowed);
    }

    private function isInfluencerOnly(Marketer $marketer): bool
    {
        $held = array_map(fn (MarketerType $t) => $t->value, MarketerType::heldBy($marketer));

        return $held === [MarketerType::Influencer->value];
    }

    private function classifiedPath(?ClassifiedCategory $category): string
    {
        $names = [];
        $guard = 0;
        while ($category && $guard++ < 6) {
            array_unshift($names, localized($category));
            $category = $category->parent_id ? ClassifiedCategory::find($category->parent_id) : null;
        }

        return implode(' › ', $names);
    }

    private function paginate(Collection $rows, int $perPage, int $page): LengthAwarePaginator
    {
        return new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page, [
            'path' => request()->url(),
            'query' => request()->query(),
        ]);
    }
}
