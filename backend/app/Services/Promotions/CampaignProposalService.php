<?php

namespace App\Services\Promotions;

use App\Models\Admin;
use App\Models\CampaignProposal;
use App\Models\CampaignProposalItem;
use App\Models\CampaignProposalMessage;
use App\Models\FlashSale;
use App\Models\FlashSaleSubmission;
use App\Models\FlashSaleTarget;
use App\Models\FlashSaleVendorInvitition;
use App\Models\PaidAdSlot;
use App\Models\Vendor;
use App\Models\VendorListing;
use App\Services\Ads\AdBookingService;
use App\Services\Inventory\InventoryService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Vendor campaign proposals (client note M2-18, PROMO-ENGINE P-11):
 * draft → submitted → under_review → changes_requested ↺ submitted → accepted | rejected; withdrawn by the vendor.
 * Accepting creates a draft campaign scoped to the vendor (origin vendor_proposal) with the proposed products,
 * charges the fixed fee (wallet, else next statement) and, when a banner placement was chosen, a draft ad booking.
 */
class CampaignProposalService
{
    public function __construct(
        private readonly PromotionNotifier $notifier,
        private readonly CampaignProposalFeeService $fees,
        private readonly CampaignScopeService $scope,
    ) {}

    /**
     * Create or update the vendor's proposal (draft / changes_requested only) with its items.
     *
     * @param  array<string, mixed>  $data  validated
     */
    public function save(Vendor $vendor, array $data, ?CampaignProposal $proposal = null): CampaignProposal
    {
        if ($proposal !== null && ! in_array($proposal->status, CampaignProposal::VENDOR_EDITABLE, true)) {
            throw ValidationException::withMessages(['status' => __('promotions.proposals.not_editable')]);
        }

        return DB::transaction(function () use ($vendor, $data, $proposal) {
            $attributes = [
                'vendor_id' => $vendor->id,
                'country_id' => $vendor->country_id,
                'currency' => $vendor->country?->currency_code ?? 'AED',
                'title' => $data['title'],
                'campaign_type' => $data['campaign_type'],
                'proposed_start_at' => $data['proposed_start_at'] ?? null,
                'proposed_days' => (int) ($data['proposed_days'] ?? 7),
                'fee_model' => $data['fee_model'],
                'fee_fixed_amount' => in_array($data['fee_model'], ['fixed', 'both'], true) ? (float) ($data['fee_fixed_amount'] ?? 0) : 0,
                'fee_percent' => in_array($data['fee_model'], ['percent_of_sales', 'both'], true) ? (float) ($data['fee_percent'] ?? 0) : 0,
                'needs_banner' => (bool) ($data['needs_banner'] ?? false),
                'banner_pricing_model' => ($data['needs_banner'] ?? false) ? ($data['banner_pricing_model'] ?? null) : null,
                'banner_period' => ($data['needs_banner'] ?? false) ? ($data['banner_period'] ?? null) : null,
                'banner_placement' => ($data['needs_banner'] ?? false) ? ($data['banner_placement'] ?? null) : null,
                'paid_ad_slot_id' => ($data['needs_banner'] ?? false) ? ($data['paid_ad_slot_id'] ?? null) : null,
                'notes' => $data['notes'] ?? null,
            ];

            $proposal = $proposal ? tap($proposal)->update($attributes) : CampaignProposal::create($attributes + ['status' => 'draft']);

            $proposal->items()->delete();
            foreach ($data['items'] ?? [] as $item) {
                $listing = VendorListing::where('id', $item['vendor_listing_id'])->where('vendor_id', $vendor->id)->first();
                if ($listing === null) {
                    continue;
                }
                $proposal->items()->create([
                    'vendor_listing_id' => $listing->id,
                    'proposed_discount_type' => $item['proposed_discount_type'] ?? 'percent',
                    'proposed_discount_value' => $item['proposed_discount_value'] ?? null,
                    'proposed_price' => $this->proposedPrice($listing, $item),
                    'max_quantity' => $item['max_quantity'] ?? null,
                    'quantity_offer_snapshot' => app(QuantityOfferService::class)->present($listing, true) ?: null,
                ]);
            }

            return $proposal->fresh('items');
        });
    }

    public function submit(CampaignProposal $proposal, Model $actor): void
    {
        if (! in_array($proposal->status, CampaignProposal::VENDOR_EDITABLE, true)) {
            throw ValidationException::withMessages(['status' => __('promotions.proposals.not_editable')]);
        }
        if (! $proposal->items()->exists()) {
            throw ValidationException::withMessages(['items' => __('promotions.proposals.products_required')]);
        }
        if (! $proposal->chargesFixedFee() && ! $proposal->chargesPercentFee()) {
            throw ValidationException::withMessages(['fee_model' => __('promotions.proposals.fee_required')]);
        }

        $proposal->update(['status' => 'submitted', 'submitted_at' => now()]);
        $this->notifier->admins('campaign_proposals.review', 'proposal_submitted', [
            'vendor' => $proposal->vendor?->store_name ?? '',
            'title' => $proposal->title,
        ], route('admin.campaign-proposals.show', $proposal->id));
    }

    public function withdraw(CampaignProposal $proposal): void
    {
        if (in_array($proposal->status, ['accepted', 'rejected', 'withdrawn'], true)) {
            throw ValidationException::withMessages(['status' => __('promotions.proposals.not_editable')]);
        }
        $proposal->update(['status' => 'withdrawn']);
    }

    public function addMessage(CampaignProposal $proposal, string $authorType, ?Model $author, string $body): CampaignProposalMessage
    {
        $message = $proposal->messages()->create(['author_type' => $authorType, 'author_id' => $author?->getKey(), 'body' => $body]);

        $params = ['title' => $proposal->title];
        if ($authorType === 'admin') {
            $this->notifier->vendor($proposal->vendor_id, 'proposal_message', $params, route('partner.campaign-proposals.show', $proposal->id));
        } else {
            $this->notifier->admins('campaign_proposals.review', 'proposal_message', $params, route('admin.campaign-proposals.show', $proposal->id));
        }

        return $message;
    }

    /**
     * Admin decision: under_review | changes_requested | rejected | accepted.
     */
    public function review(CampaignProposal $proposal, string $decision, ?string $reply, Admin $admin): CampaignProposal
    {
        $allowed = match ($decision) {
            'under_review' => ['submitted'],
            'changes_requested', 'rejected', 'accepted' => ['submitted', 'under_review'],
            default => [],
        };
        if (! in_array($proposal->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => __('promotions.proposals.not_editable')]);
        }
        if (in_array($decision, ['changes_requested', 'rejected'], true) && blank($reply)) {
            throw ValidationException::withMessages(['admin_reply' => __('promotions.admin.reply_placeholder')]);
        }

        DB::transaction(function () use ($proposal, $decision, $reply, $admin) {
            $proposal->update([
                'status' => $decision,
                'admin_reply' => $reply ?: $proposal->admin_reply,
                'reviewed_by_admin_id' => $admin->id,
                'reviewed_at' => now(),
            ]);
            if (filled($reply)) {
                $proposal->messages()->create(['author_type' => 'admin', 'author_id' => $admin->id, 'body' => $reply]);
            }
            if ($decision === 'accepted') {
                $this->createCampaign($proposal, $admin);
            }
        });

        if ($decision === 'accepted') {
            $this->fees->chargeFixed($proposal->fresh());
        }

        $this->notifier->vendor($proposal->vendor_id, 'proposal_'.$decision, ['title' => $proposal->title], route('partner.campaign-proposals.show', $proposal->id));

        return $proposal->fresh();
    }

    private function createCampaign(CampaignProposal $proposal, Admin $admin): FlashSale
    {
        $start = $proposal->proposed_start_at && $proposal->proposed_start_at->gt(now()->addHours(3))
            ? $proposal->proposed_start_at->copy()
            : now()->addDay()->startOfHour();
        $end = $start->copy()->addDays(max(1, (int) $proposal->proposed_days));

        $sale = FlashSale::create([
            'country_id' => $proposal->country_id,
            'name_en' => $proposal->title,
            'name_ar' => $proposal->title,
            'description_en' => __('promotions.admin.proposal_origin', ['title' => $proposal->title], 'en'),
            'description_ar' => __('promotions.admin.proposal_origin', ['title' => $proposal->title], 'ar'),
            'status' => 'draft',
            'campaign_type' => $proposal->campaign_type,
            'origin' => 'vendor_proposal',
            'campaign_proposal_id' => $proposal->id,
            'vendor_scope_mode' => 'selected',
            'submission_opens_at' => $start->copy()->subHours(3),
            'submission_closes_at' => $start->copy()->subHours(2),
            'review_deadline_at' => $start->copy()->subHour(),
            'sale_starts_at' => $start,
            'sale_ends_at' => $end,
            'min_discount_pct' => 0,
            'created_by_admin_id' => $admin->id,
            'updated_by_admin_id' => $admin->id,
            'approved_slots_count' => 0,
        ]);

        $this->scope->syncTargets($sale, FlashSaleTarget::PURPOSE_VENDOR_SCOPE, 'vendor', [$proposal->vendor_id]);

        FlashSaleVendorInvitition::firstOrCreate(
            ['flash_sale_id' => $sale->id, 'vendor_id' => $proposal->vendor_id],
            ['invitation_type' => 'manual', 'status' => 'submitted', 'invited_at' => now(), 'responded_at' => now()]
        );

        foreach ($proposal->items()->with('vendorListing')->get() as $item) {
            /** @var CampaignProposalItem $item */
            $listing = $item->vendorListing;
            if ($listing === null) {
                continue;
            }
            $regular = (float) $listing->price;
            $flash = $sale->offersPriceDiscount() && $item->proposed_price !== null ? min((float) $item->proposed_price, $regular) : $regular;

            FlashSaleSubmission::create([
                'flash_sale_id' => $sale->id,
                'vendor_id' => $proposal->vendor_id,
                'vendor_listing_id' => $listing->id,
                'listing_type' => 'vendor',
                'source' => $flash < $regular ? 'proposal' : 'quantity_offer',
                'status' => 'submitted',
                'flash_price' => $flash,
                'original_price' => $regular,
                'calculated_discount_pct' => $regular > 0 ? round(($regular - $flash) / $regular * 100, 2) : 0,
                'flash_price_currency' => $listing->currency,
                'max_quantity_per_customer' => 0,
                'max_quantity_total' => $item->max_quantity ?: max(1, app(InventoryService::class)->availableStock($listing)),
                'quantity_offer_snapshot' => $item->quantity_offer_snapshot,
                'submitted_at' => now(),
            ]);
        }

        $bookingId = null;
        if ($proposal->needs_banner && $proposal->paid_ad_slot_id) {
            try {
                $slot = PaidAdSlot::find($proposal->paid_ad_slot_id);
                if ($slot) {
                    $booking = app(AdBookingService::class)->createDraft($slot, $proposal->vendor, Carbon::parse($start), Carbon::parse($end), null, 'payout_deduction', $admin);
                    $bookingId = $booking->id;
                }
            } catch (\Throwable $e) {
                Log::warning('Campaign proposal banner booking draft failed', ['proposal' => $proposal->id, 'error' => $e->getMessage()]);
                $proposal->messages()->create(['author_type' => 'admin', 'author_id' => $admin->id, 'body' => 'Banner booking draft could not be created: '.$e->getMessage()]);
            }
        }

        $proposal->update(['flash_sale_id' => $sale->id, 'paid_ad_booking_id' => $bookingId]);

        return $sale;
    }

    /** @param array<string, mixed> $item */
    private function proposedPrice(VendorListing $listing, array $item): ?float
    {
        $value = isset($item['proposed_discount_value']) && $item['proposed_discount_value'] !== '' ? (float) $item['proposed_discount_value'] : null;
        if ($value === null || $value <= 0) {
            return null;
        }
        $regular = (float) $listing->price;
        $discount = ($item['proposed_discount_type'] ?? 'percent') === 'amount' ? $value : round($regular * $value / 100, 2);

        return max(0, round($regular - $discount, 2));
    }
}
