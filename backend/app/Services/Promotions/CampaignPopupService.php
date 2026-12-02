<?php

namespace App\Services\Promotions;

use App\Models\FlashSale;
use App\Models\FlashSalePopupView;
use App\Models\FlashSaleSubmission;
use App\Models\FlashSaleTarget;
use App\Models\FlashSaleVendorInvitition;
use App\Models\Marketer;
use App\Models\MarketerListing;
use App\Models\Vendor;
use App\Models\VendorListing;
use App\Support\Scope\ScopeMatcher;
use Illuminate\Support\Facades\Storage;

/**
 * Seller dashboard campaign popup (client note M2-17, PROMO-ENGINE P-10): shown on every dashboard open while the
 * campaign accepts submissions or is approved / live, to the vendors and marketers the admin targeted (all /
 * selected / all except, optionally only sellers with listings in the campaign scope), until the seller has a
 * listing in the campaign.
 */
class CampaignPopupService
{
    public const VISIBLE_STATUSES = ['submission_open', 'approved', 'live'];

    public function __construct(private readonly CampaignScopeService $scope) {}

    /**
     * @return list<array{id: string, name: string, image_url: ?string, link_url: string, countdown_to: ?string, countdown_label: string}>
     */
    public function popupsFor(string $viewerType, string $viewerId, bool $recordView = true): array
    {
        $seller = $viewerType === 'marketer' ? Marketer::find($viewerId) : Vendor::find($viewerId);
        if ($seller === null) {
            return [];
        }

        $modeColumn = $viewerType === 'marketer' ? 'popup_marketer_mode' : 'popup_vendor_mode';

        $popups = [];
        $sales = FlashSale::query()
            ->where('popup_enabled', true)
            ->whereIn('status', self::VISIBLE_STATUSES)
            ->where($modeColumn, '!=', 'none')
            ->where(fn ($q) => $q->whereNull('country_id')->orWhere('country_id', $seller->country_id))
            ->where(fn ($q) => $q->whereNull('sale_ends_at')->orWhere('sale_ends_at', '>', now()))
            ->orderBy('sale_starts_at')
            ->get();

        foreach ($sales as $sale) {
            if (! $this->targets($sale, $viewerType, $viewerId) || $this->hasJoined($sale, $viewerType, $viewerId)) {
                continue;
            }
            if ($sale->popup_only_in_scope_sellers && ! $this->hasListingInScope($sale, $viewerType, $viewerId)) {
                continue;
            }

            $popups[] = $this->present($sale, $viewerType);

            if ($recordView) {
                $view = FlashSalePopupView::firstOrCreate(['flash_sale_id' => $sale->id, 'viewer_type' => $viewerType, 'viewer_id' => $viewerId]);
                $view->increment('views_count', 1, ['last_viewed_at' => now()]);
            }
        }

        return $popups;
    }

    /** Record the CTA click; a vendor gets an invitation so the campaign page opens. Returns the target URL. */
    public function click(FlashSale $sale, string $viewerType, string $viewerId): string
    {
        FlashSalePopupView::updateOrCreate(
            ['flash_sale_id' => $sale->id, 'viewer_type' => $viewerType, 'viewer_id' => $viewerId],
            ['clicked_at' => now()]
        );

        if ($viewerType === 'vendor') {
            FlashSaleVendorInvitition::firstOrCreate(
                ['flash_sale_id' => $sale->id, 'vendor_id' => $viewerId],
                ['invitation_type' => 'manual', 'status' => 'accepted', 'invited_at' => now(), 'responded_at' => now(), 'slots_allocated' => $sale->max_products_per_seller]
            );
        }

        return $this->linkFor($sale, $viewerType);
    }

    public function targets(FlashSale $sale, string $viewerType, string $viewerId): bool
    {
        $mode = $viewerType === 'marketer' ? $sale->popup_marketer_mode : $sale->popup_vendor_mode;
        if ($mode === 'none' || $mode === null) {
            return false;
        }

        $purpose = $viewerType === 'marketer' ? FlashSaleTarget::PURPOSE_POPUP_MARKETER : FlashSaleTarget::PURPOSE_POPUP_VENDOR;

        return ScopeMatcher::matches($mode, $this->scope->targetIds($sale, $purpose), [$viewerId]);
    }

    private function hasJoined(FlashSale $sale, string $viewerType, string $viewerId): bool
    {
        $query = FlashSaleSubmission::where('flash_sale_id', $sale->id)->whereNotIn('status', ['withdrawn', 'rejected']);

        return $viewerType === 'marketer'
            ? $query->whereIn('marketer_listing_id', MarketerListing::where('marketer_id', $viewerId)->select('id'))->exists()
            : $query->where('vendor_id', $viewerId)->exists();
    }

    private function hasListingInScope(FlashSale $sale, string $viewerType, string $viewerId): bool
    {
        $query = $viewerType === 'marketer'
            ? MarketerListing::where('marketer_listings.marketer_id', $viewerId)->where('marketer_listings.status', 'active')
            : VendorListing::where('vendor_listings.vendor_id', $viewerId)->where('vendor_listings.status', 'active');

        return $this->scope->constrainListingQuery($query, $sale)->exists();
    }

    /** @return array{id: string, name: string, image_url: ?string, link_url: string, countdown_to: ?string, countdown_label: string} */
    private function present(FlashSale $sale, string $viewerType): array
    {
        $locale = app()->getLocale();
        $path = $locale === 'ar' ? ($sale->popup_image_ar_path ?: $sale->popup_image_en_path) : ($sale->popup_image_en_path ?: $sale->popup_image_ar_path);

        [$to, $label] = match (true) {
            $sale->status?->value === 'submission_open' && $sale->submission_closes_at?->isFuture() => [$sale->submission_closes_at, __('promotions.popup.closes_in')],
            $sale->sale_starts_at?->isFuture() => [$sale->sale_starts_at, __('promotions.popup.starts_in')],
            default => [$sale->sale_ends_at, __('promotions.popup.ends_in')],
        };

        return [
            'id' => $sale->id,
            'name' => (string) localized($sale),
            'image_url' => $path ? Storage::disk('public')->url($path) : null,
            'link_url' => $viewerType === 'marketer' ? route('marketer.campaign-popups.click', $sale->id) : route('partner.campaign-popups.click', $sale->id),
            'countdown_to' => $to?->toIso8601String(),
            'countdown_label' => $label,
        ];
    }

    private function linkFor(FlashSale $sale, string $viewerType): string
    {
        if ($sale->popup_link_url) {
            return $sale->popup_link_url;
        }

        return $viewerType === 'marketer' ? route('marketer.listings.index') : route('partner.flash-sales.show', $sale->id);
    }
}
