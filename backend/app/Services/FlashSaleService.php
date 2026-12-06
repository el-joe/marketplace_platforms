<?php

namespace App\Services;

use App\Enums\FlashSaleStatus;
use App\Enums\VendorGlobalStatus;
use App\Jobs\FlashSaleAutoEnrolJob;
use App\Jobs\FlashSaleInviteBulkJob;
use App\Jobs\SubmissionApprovedNotificationJob;
use App\Jobs\SubmissionRejectedNotificationJob;
use App\Models\Admin;
use App\Models\AdminListing;
use App\Models\Country;
use App\Models\FlashSale;
use App\Models\FlashSaleOrder;
use App\Models\FlashSaleSubmission;
use App\Models\FlashSaleSubmissionHistory;
use App\Models\FlashSaleVendorInvitition;
use App\Models\MarketerListing;
use App\Models\OrderItem;
use App\Models\Vendor;
use App\Models\VendorListing;
use App\Services\Promotions\CampaignScopeService;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FlashSaleService
{
    // ─────────────────────────────────────────────────────────────────────────
    // CRUD
    // ─────────────────────────────────────────────────────────────────────────

    public function create(array $data, Admin $admin): FlashSale
    {
        $this->validateTimeline($data);

        return FlashSale::create([
            ...$data,
            'status' => FlashSaleStatus::Draft->value,
            'created_by_admin_id' => $admin->id,
            'updated_by_admin_id' => $admin->id,
            'approved_slots_count' => 0,
            'eligible_categories' => $data['eligible_categories'] ?? null,
            // Categories ticked on the create form limit the campaign (the engine reads the scope mode).
            'category_scope_mode' => empty($data['eligible_categories']) ? 'all' : 'selected',
            'eligible_seller_tiers' => $data['eligible_seller_tiers'] ?? null,
            // NW-25 (client M2-17): a new campaign announces itself on every vendor's dashboard by default;
            // the admin narrows or turns it off, and sets the image, on the Campaign engine tab.
            'popup_enabled' => $data['popup_enabled'] ?? true,
            'popup_vendor_mode' => $data['popup_vendor_mode'] ?? 'all',
        ]);
    }

    public function update(FlashSale $sale, array $data, Admin $admin): FlashSale
    {
        if (in_array($sale->status?->value, [FlashSaleStatus::Live->value, FlashSaleStatus::Ended->value, FlashSaleStatus::Cancelled->value], true)) {
            throw new \LogicException(__('admin.flash_sales.cannot_update_status', ['status' => $sale->status?->value]));
        }

        $sale->update([
            ...$data,
            'updated_by_admin_id' => $admin->id,
        ]);

        return $sale->fresh();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Status transitions
    // ─────────────────────────────────────────────────────────────────────────

    public function transition(FlashSale $sale, string $newStatus, Admin $admin, string $reason = ''): FlashSale
    {
        if (! $sale->canTransitionTo($newStatus)) {
            throw new \LogicException(__('admin.flash_sales.cannot_transition', ['from' => $sale->status?->value, 'to' => $newStatus]));
        }

        $updates = [
            'status' => $newStatus,
            'updated_by_admin_id' => $admin->id,
        ];

        // Starting a sale before its scheduled time starts it now, so the live price
        // resolver (which also checks sale_starts_at) applies the flash prices at once.
        if ($newStatus === FlashSaleStatus::Live->value && ($sale->sale_starts_at === null || $sale->sale_starts_at->isFuture())) {
            $updates['sale_starts_at'] = now();
        }

        if ($newStatus === 'cancelled') {
            $updates['cancelled_at'] = now();
            $updates['cancellation_reason'] = $reason;
        }

        DB::transaction(function () use ($sale, $updates, $newStatus) {
            $sale->update($updates);
            $this->syncSubmissionStatusesWithSale($sale, $newStatus);
        });

        // M2-12 / M2-03: opening submissions enrols opted-in listings and pulls quantity offers.
        if ($newStatus === FlashSaleStatus::SubmissionOpen->value) {
            FlashSaleAutoEnrolJob::dispatch($sale->id);
        }

        return $sale->fresh();
    }

    /**
     * A manual admin transition moves the sale's submissions the same way FlashSaleSchedulerJob does,
     * so a sale switched to live by hand starts charging its flash prices and one ended by hand stops.
     */
    private function syncSubmissionStatusesWithSale(FlashSale $sale, string $newStatus): void
    {
        if ($newStatus === FlashSaleStatus::Live->value) {
            $sale->submissions()->where('status', 'approved')->update(['status' => 'live']);
        }

        if (in_array($newStatus, [FlashSaleStatus::Ended->value, FlashSaleStatus::Cancelled->value], true)) {
            $sale->submissions()->whereIn('status', ['live', 'active'])->update(['status' => 'ended']);
        }
    }

    public function openSubmissions(FlashSale $sale, Admin $admin): FlashSale
    {
        $sale = $this->transition($sale, 'submission_open', $admin);
        $this->inviteEligibleVendors($sale);

        return $sale;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Vendor invitations
    // ─────────────────────────────────────────────────────────────────────────

    public function inviteEligibleVendors(FlashSale $sale): int
    {
        $query = $this->buildEligibleVendorQuery($sale);

        $alreadyInvited = FlashSaleVendorInvitition::where('flash_sale_id', $sale->id)->pluck('vendor_id');
        if ($alreadyInvited->isNotEmpty()) {
            $query->whereNotIn('vendors.id', $alreadyInvited);
        }

        $newIds = [];
        $query->chunkById(200, function ($vendors) use ($sale, &$newIds) {
            foreach ($vendors as $vendor) {
                FlashSaleVendorInvitition::create([
                    'flash_sale_id' => $sale->id,
                    'vendor_id' => $vendor->id,
                    'invitation_type' => 'auto',
                    'status' => 'pending',
                    'invited_at' => now(),
                    'slots_allocated' => $sale->max_products_per_seller ?? null,
                ]);
                $newIds[] = $vendor->id;
            }
        });

        if (! empty($newIds)) {
            FlashSaleInviteBulkJob::dispatch($sale->id, $newIds);
        }

        return count($newIds);
    }

    public function countEligibleVendors(FlashSale $sale): int
    {
        $alreadyInvited = FlashSaleVendorInvitition::where('flash_sale_id', $sale->id)->pluck('vendor_id');
        $query = $this->buildEligibleVendorQuery($sale);
        if ($alreadyInvited->isNotEmpty()) {
            $query->whereNotIn('vendors.id', $alreadyInvited);
        }

        return $query->count();
    }

    private function buildEligibleVendorQuery(FlashSale $sale): Builder
    {
        $query = Vendor::where('global_status', VendorGlobalStatus::Active->value);

        if ($sale->country_id) {
            $query->where('country_id', $sale->country_id);
        }

        if ($sale->min_seller_rating !== null) {
            $query->where('store_rating_avg', '>=', $sale->min_seller_rating);
        }

        if (! empty($sale->eligible_seller_tiers)) {
            $thresholds = config('flash_sales.tier_thresholds', []);
            $query->where(function ($q) use ($sale, $thresholds) {
                foreach ($sale->eligible_seller_tiers as $tier) {
                    $t = $thresholds[$tier] ?? null;
                    if (! $t) {
                        continue;
                    }
                    $q->orWhere(function ($inner) use ($t) {
                        $inner->where('total_sales', '>=', $t['min_total_sales'])
                            ->where('store_rating_avg', '>=', $t['min_rating']);
                        if ($t['min_sla_compliance'] > 0) {
                            $inner->where('sla_compliance_pct', '>=', $t['min_sla_compliance']);
                        }
                        if ($t['max_strikes'] !== PHP_INT_MAX) {
                            $inner->where('strikes_count', '<=', $t['max_strikes']);
                        }
                    });
                }
            });
        }

        // M2-16: category (all / selected / all except, sub-categories included), fulfillment-model and vendor scope.
        app(CampaignScopeService::class)->constrainVendorQuery($query, $sale);

        return $query;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Submission review
    // ─────────────────────────────────────────────────────────────────────────

    public function reviewSubmission(
        FlashSaleSubmission $submission,
        string $decision,
        array $data,
        Admin $admin
    ): FlashSaleSubmission {
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new \InvalidArgumentException(__('admin.flash_sales.decision_invalid'));
        }

        $flashSale = $submission->flashSale;

        if ($flashSale->status?->value === FlashSaleStatus::Live->value) {
            throw new \LogicException(__('admin.flash_sales.cannot_review_while_live'));
        }

        $fromStatus = $submission->status?->value;

        DB::transaction(function () use ($submission, $decision, $data, $admin, $flashSale, $fromStatus) {
            if ($decision === 'approved') {
                if ((float) $submission->calculated_discount_pct < (float) $flashSale->min_discount_pct) {
                    throw new \LogicException(__('admin.flash_sales.discount_too_low_min', ['pct' => $flashSale->min_discount_pct]));
                }
                if ($flashSale->max_total_slots && $flashSale->approved_slots_count >= $flashSale->max_total_slots) {
                    throw new \LogicException(__('admin.flash_sales.slot_limit_reached_sale'));
                }

                $submission->update([
                    'status' => 'approved',
                    'reviewed_at' => now(),
                    'reviewed_by_admin_id' => $admin->id,
                    'approved_at' => now(),
                    'admin_notes' => $data['admin_notes'] ?? null,
                ]);

                $flashSale->increment('approved_slots_count');
                SubmissionApprovedNotificationJob::dispatch($submission->id);
            } else {
                if (empty($data['rejection_code'])) {
                    throw new \InvalidArgumentException(__('admin.flash_sales.rejection_code_required'));
                }

                $submission->update([
                    'status' => 'rejected',
                    'reviewed_at' => now(),
                    'reviewed_by_admin_id' => $admin->id,
                    'rejection_reason' => $data['rejection_reason'] ?? null,
                    'rejection_code' => $data['rejection_code'],
                    'admin_notes' => $data['admin_notes'] ?? null,
                ]);

                SubmissionRejectedNotificationJob::dispatch($submission->id);
            }

            FlashSaleSubmissionHistory::create([
                'flash_sale_submission_id' => $submission->id,
                'from_status' => $fromStatus,
                'to_status' => $decision === 'approved' ? 'approved' : 'rejected',
                'changed_by_user_id' => $admin->id,
                'changed_by_role' => 'admin',
                'reason' => $data['rejection_reason'] ?? ($data['admin_notes'] ?? null),
            ]);
        });

        return $submission->fresh();
    }

    public function bulkReview(array $submissionIds, string $decision, array $data, Admin $admin): array
    {
        $result = ['approved' => 0, 'rejected' => 0, 'failed' => 0];

        foreach ($submissionIds as $id) {
            $submission = FlashSaleSubmission::find($id);
            if (! $submission) {
                $result['failed']++;

                continue;
            }
            try {
                $this->reviewSubmission($submission, $decision, $data, $admin);
                $result[$decision === 'approved' ? 'approved' : 'rejected']++;
            } catch (\Throwable) {
                $result['failed']++;
            }
        }

        return $result;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Internal helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function validateTimeline(array $data): void
    {
        $fields = [
            'submission_opens_at' => __('admin.flash_sales.timeline_fields.submission_opens_at'),
            'submission_closes_at' => __('admin.flash_sales.timeline_fields.submission_closes_at'),
            'review_deadline_at' => __('admin.flash_sales.timeline_fields.review_deadline_at'),
            'sale_starts_at' => __('admin.flash_sales.timeline_fields.sale_starts_at'),
            'sale_ends_at' => __('admin.flash_sales.timeline_fields.sale_ends_at'),
        ];

        $timestamps = array_map(
            fn ($k) => isset($data[$k]) ? strtotime($data[$k]) : null,
            array_flip($fields)
        );

        $keys = array_keys($fields);
        $values = array_values($timestamps);

        for ($i = 0; $i < count($keys) - 1; $i++) {
            if ($values[$i] !== null && $values[$i + 1] !== null && $values[$i] >= $values[$i + 1]) {
                throw new \InvalidArgumentException(
                    __('admin.flash_sales.timeline_order_invalid', [
                        'first' => array_values($fields)[$i],
                        'second' => array_values($fields)[$i + 1],
                    ])
                );
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Discount analysis (delegates to FakeDiscountDetectionService)
    // ─────────────────────────────────────────────────────────────────────────

    public function analyzeDiscount(FlashSaleSubmission $submission): array
    {
        return app(FakeDiscountDetectionService::class)->analyze($submission);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Manual vendor invite
    // ─────────────────────────────────────────────────────────────────────────

    public function inviteVendorManually(FlashSale $sale, string $vendorId): FlashSaleVendorInvitition
    {
        $existing = FlashSaleVendorInvitition::where('flash_sale_id', $sale->id)
            ->where('vendor_id', $vendorId)
            ->first();

        if ($existing) {
            return $existing;
        }

        return FlashSaleVendorInvitition::create([
            'flash_sale_id' => $sale->id,
            'vendor_id' => $vendorId,
            'invitation_type' => 'manual',
            'status' => 'pending',
            'invited_at' => now(),
            'slots_allocated' => $sale->max_products_per_seller ?? null,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Customer-facing: batched "is this product in a live flash sale" check
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Batched check, mirroring
     * PageBuilderService::activeMegaDealProductIds()'s shape: given a batch
     * of product ids, returns which ones currently have a `live`
     * FlashSaleSubmission (whose parent FlashSale is also `live`), keyed by
     * product id, with the value being that submission's parent
     * FlashSale.sale_ends_at — the countdown source of truth.
     *
     * A FlashSaleSubmission belongs to exactly one listing via
     * vendor_listing_id XOR admin_listing_id, so this runs one query per
     * listing type (never per-product) and merges the results.
     *
     * @param  Collection<int,string>|array<int,string>  $productIds
     * @return Collection<string,Carbon> product_id => sale_ends_at
     */
    public function activeFlashSaleEndsAtByProduct($productIds, ?Country $country = null): Collection
    {
        $productIds = collect($productIds)->filter()->unique()->values();

        if ($productIds->isEmpty()) {
            return collect();
        }

        $countryScope = fn ($q) => $country
            ? $q->where(fn ($qq) => $qq->whereNull('flash_sales.country_id')->orWhere('flash_sales.country_id', $country->id))
            : $q;

        $viaVendor = $countryScope(
            DB::table('flash_sale_submissions')
                ->join('flash_sales', 'flash_sales.id', '=', 'flash_sale_submissions.flash_sale_id')
                ->join('vendor_listings', 'vendor_listings.id', '=', 'flash_sale_submissions.vendor_listing_id')
                ->join('product_variants', 'product_variants.id', '=', 'vendor_listings.product_variant_id')
                ->where('flash_sale_submissions.status', 'live')
                ->where('flash_sales.status', 'live')
                ->whereIn('product_variants.product_id', $productIds)
        )->select('product_variants.product_id', 'flash_sales.sale_ends_at')->get();

        $viaAdmin = $countryScope(
            DB::table('flash_sale_submissions')
                ->join('flash_sales', 'flash_sales.id', '=', 'flash_sale_submissions.flash_sale_id')
                ->join('admin_listings', 'admin_listings.id', '=', 'flash_sale_submissions.admin_listing_id')
                ->join('product_variants', 'product_variants.id', '=', 'admin_listings.product_variant_id')
                ->where('flash_sale_submissions.status', 'live')
                ->where('flash_sales.status', 'live')
                ->whereIn('product_variants.product_id', $productIds)
        )->select('product_variants.product_id', 'flash_sales.sale_ends_at')->get();

        return $viaVendor->concat($viaAdmin)
            ->keyBy('product_id')
            ->map(fn ($row) => Carbon::parse($row->sale_ends_at));
    }

    /**
     * Single-product convenience wrapper around
     * activeFlashSaleEndsAtByProduct() — used by the PDP detail resource
     * path, which only ever needs one product's worth of the same check.
     */
    public function activeFlashSaleEndsAtForProduct(string $productId, ?Country $country = null): ?Carbon
    {
        return $this->activeFlashSaleEndsAtByProduct([$productId], $country)->get($productId);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Live flash pricing (client note M2-16 / D-05)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Submission statuses that sell at the flash price while the parent sale is live:
     * 'live' (FlashSaleSchedulerJob), 'active' (legacy TransitionFlashSaleStatusJob vocabulary)
     * and 'approved' (a sale switched live before its submissions were moved along).
     */
    public const SELLING_SUBMISSION_STATUSES = ['approved', 'live', 'active'];

    /**
     * Request-scoped cache of every selling submission, keyed "vendor:{id}" / "admin:{id}".
     * The service is bound scoped, so a queue worker never reuses it across jobs.
     *
     * @var Collection<string, FlashSaleSubmission>|null
     */
    private ?Collection $sellingSubmissions = null;

    /**
     * Selling submissions: parent sale live and inside its sale window, flash price set and
     * stock left (quantity_sold below max_quantity_total).
     */
    public function sellingSubmissionsQuery(): Builder
    {
        $now = now();

        return FlashSaleSubmission::query()
            ->whereIn('flash_sale_submissions.status', self::SELLING_SUBMISSION_STATUSES)
            ->where('flash_sale_submissions.flash_price', '>', 0)
            ->whereColumn('flash_sale_submissions.quantity_sold', '<', 'flash_sale_submissions.max_quantity_total')
            ->whereHas('flashSale', fn ($q) => $q->where('status', FlashSaleStatus::Live->value)
                ->where(fn ($w) => $w->whereNull('sale_starts_at')->orWhere('sale_starts_at', '<=', $now))
                ->where(fn ($w) => $w->whereNull('sale_ends_at')->orWhere('sale_ends_at', '>', $now)));
    }

    /**
     * The submission currently pricing $listing at its flash price, or null. Only returned
     * when the flash price is below the listing's regular price.
     */
    public function liveSubmissionForListing(VendorListing|AdminListing|null $listing): ?FlashSaleSubmission
    {
        if ($listing === null) {
            return null;
        }

        $this->sellingSubmissions ??= $this->sellingSubmissionsQuery()
            ->where('flash_sale_submissions.source', '!=', 'quantity_offer') // M2-03: quantity-campaign entries carry no flash price
            ->with('flashSale:id,name_en,name_ar,sale_ends_at,status')
            ->orderBy('flash_price')
            ->get()
            ->groupBy(fn (FlashSaleSubmission $s) => match (true) {
                $s->vendor_listing_id !== null => 'vendor:'.$s->vendor_listing_id,
                $s->admin_listing_id !== null => 'admin:'.$s->admin_listing_id,
                default => 'marketer:'.$s->marketer_listing_id,
            })
            ->map(fn (Collection $group) => $group->first());

        $submission = $this->sellingSubmissions->get($this->listingKey($listing));

        if ($submission === null || (float) $submission->flash_price >= $this->regularPrice($listing)) {
            return null;
        }

        return $submission;
    }

    /** Forget the request cache (after quantity_sold changed in this request). */
    public function forgetLivePricing(): void
    {
        $this->sellingSubmissions = null;
    }

    /**
     * The listing's regular (non-campaign) selling price.
     */
    public function regularPrice(VendorListing|AdminListing $listing): float
    {
        return (float) ($listing instanceof AdminListing ? $listing->getRawOriginal('price') : $listing->price);
    }

    /**
     * Price pair a customer surface shows: during a live flash sale the flash price is the
     * current price and the regular price is struck through; otherwise the listing's own
     * price and compare_at_price.
     *
     * @return array{price: int|float, compare_at_price: int|float|null, flash_sale_submission_id: ?string}
     */
    public function customerPricing(VendorListing|AdminListing $listing): array
    {
        $submission = $this->liveSubmissionForListing($listing);

        if ($submission !== null) {
            return [
                'price' => Money::number($submission->flash_price),
                'compare_at_price' => Money::number($this->regularPrice($listing)),
                'flash_sale_submission_id' => $submission->id,
            ];
        }

        return [
            'price' => Money::number($this->regularPrice($listing)),
            'compare_at_price' => $listing->compare_at_price !== null ? Money::number($listing->compare_at_price) : null,
            'flash_sale_submission_id' => null,
        ];
    }

    /**
     * Whether a cart line of $quantity may be charged at $submission's flash price: enough
     * campaign stock left and within the per-customer limit (counting what the customer
     * already bought in this sale and has not had released).
     */
    public function lineQualifies(FlashSaleSubmission $submission, int $quantity, ?string $customerId): bool
    {
        $remaining = (int) $submission->max_quantity_total - (int) $submission->quantity_sold;

        if ($quantity < 1 || $quantity > $remaining) {
            return false;
        }

        $perCustomer = (int) ($submission->max_quantity_per_customer ?? 0);

        if ($perCustomer <= 0) {
            return true;
        }

        $alreadyBought = $customerId !== null ? $this->customerPurchasedQuantity($submission->id, $customerId) : 0;

        return $alreadyBought + $quantity <= $perCustomer;
    }

    /** Units of $submissionId the customer holds from earlier orders (net of releases). */
    public function customerPurchasedQuantity(string $submissionId, string $customerId): int
    {
        return (int) FlashSaleOrder::query()
            ->join('order_items', 'order_items.id', '=', 'flash_sale_orders.order_item_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('flash_sale_orders.flash_sale_submission_id', $submissionId)
            ->where('orders.customer_id', $customerId)
            ->sum(DB::raw('flash_sale_orders.quantity - flash_sale_orders.released_quantity'));
    }

    /**
     * Checkout: lock the submission row and confirm it still sells $quantity to this customer
     * at the price the cart was charged. Throws a DomainException (shown as a 422) otherwise.
     */
    public function lockForCheckout(string $submissionId, VendorListing|AdminListing|MarketerListing $listing, int|float $chargedUnitPrice, int $quantity, string $customerId): FlashSaleSubmission
    {
        $submission = FlashSaleSubmission::whereKey($submissionId)->lockForUpdate()->first();

        $stillSelling = $submission !== null
            && $this->sellingSubmissionsQuery()->whereKey($submissionId)->exists()
            && in_array($this->listingKey($listing), [
                'vendor:'.$submission->vendor_listing_id,
                'admin:'.$submission->admin_listing_id,
                'marketer:'.$submission->marketer_listing_id,
            ], true)
            && abs((float) $submission->flash_price - (float) $chargedUnitPrice) < 0.00005
            && $this->lineQualifies($submission, $quantity, $customerId);

        if (! $stillSelling) {
            throw new \DomainException(__('common.exceptions.checkout.price_changed', [], 'Prices have changed since you last viewed this order.'));
        }

        return $submission;
    }

    /**
     * Record a flash-priced order line: FlashSaleOrder row + atomic quantity_sold increment
     * (the submission row must already be locked by lockForCheckout()). A sale that sells
     * out is marked sold_out.
     */
    public function recordSale(FlashSaleSubmission $submission, OrderItem $orderItem, string $currency, int|float $regularUnitPrice): FlashSaleOrder
    {
        $flashSaleOrder = FlashSaleOrder::create([
            'flash_sale_submission_id' => $submission->id,
            'flash_sale_id' => $submission->flash_sale_id,
            'order_item_id' => $orderItem->id,
            'quantity' => (int) $orderItem->quantity,
            'currency' => $currency,
            'flash_price' => $submission->flash_price,
            'original_price' => $regularUnitPrice,
            'discount_amount' => Money::number(max(0, round((float) $regularUnitPrice - (float) $submission->flash_price, 4))),
        ]);

        FlashSaleSubmission::whereKey($submission->id)->increment('quantity_sold', (int) $orderItem->quantity);

        FlashSaleSubmission::whereKey($submission->id)
            ->whereIn('status', self::SELLING_SUBMISSION_STATUSES)
            ->whereColumn('quantity_sold', '>=', 'max_quantity_total')
            ->update(['status' => 'sold_out', 'sold_out_at' => now()]);

        $this->forgetLivePricing();

        return $flashSaleOrder;
    }

    /**
     * Give flash-sale stock back for cancelled / refunded / returned order items. Idempotent:
     * each FlashSaleOrder tracks released_quantity, so a line is never released beyond what
     * it sold. $quantities (order_item_id => qty) limits a partial return; omitted = all.
     *
     * @param  array<int, string>  $orderItemIds
     * @param  array<string, int>|null  $quantities
     */
    public function releaseForOrderItems(array $orderItemIds, ?array $quantities = null): void
    {
        if ($orderItemIds === []) {
            return;
        }

        DB::transaction(function () use ($orderItemIds, $quantities) {
            $rows = FlashSaleOrder::whereIn('order_item_id', $orderItemIds)
                ->whereColumn('released_quantity', '<', 'quantity')
                ->lockForUpdate()
                ->get();

            foreach ($rows as $row) {
                $open = (int) $row->quantity - (int) $row->released_quantity;
                $release = $quantities === null ? $open : min($open, max(0, (int) ($quantities[$row->order_item_id] ?? 0)));

                if ($release <= 0) {
                    continue;
                }

                $submission = FlashSaleSubmission::whereKey($row->flash_sale_submission_id)->lockForUpdate()->first();

                $row->update([
                    'released_quantity' => (int) $row->released_quantity + $release,
                    'released_at' => now(),
                ]);

                if ($submission === null) {
                    continue;
                }

                FlashSaleSubmission::whereKey($submission->id)->update([
                    'quantity_sold' => DB::raw('GREATEST(quantity_sold - '.(int) $release.', 0)'),
                ]);

                // A sold-out line whose sale is still running goes back on sale.
                if ($submission->status?->value === 'sold_out' && $submission->flashSale?->isLive()) {
                    $submission->update(['status' => 'live', 'sold_out_at' => null]);
                }
            }
        });

        $this->forgetLivePricing();
    }

    private function listingKey(VendorListing|AdminListing|MarketerListing $listing): string
    {
        return match (true) {
            $listing instanceof AdminListing => 'admin:',
            $listing instanceof MarketerListing => 'marketer:',
            default => 'vendor:',
        }.$listing->id;
    }
}
