<?php

namespace App\Services\ProductLink;

use App\Models\PlatformPromoLink;
use App\Models\ShareLinkClick;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * M2-20: remembers that a storefront session arrived through a Nawy promotion link. A store link covers every
 * product of that vendor; a listing link covers that product. Precedence with the marketer link and the vendor's own
 * product link is last touch: the newest click wins (ProductLinkAttributionService skips a vendor-link line with a
 * newer Nawy click; PlatformPromotionFeeService skips a line with a newer marketer click or a vendor-link discount).
 */
class PlatformPromoAttributionService
{
    public const DEFAULT_WINDOW_DAYS = 7;

    public function recordClick(PlatformPromoLink $link, string $sessionId, string $channel): void
    {
        $channel = $channel === 'qr' ? 'qr' : 'link';
        $productId = $link->subject_type === PlatformPromoLink::SUBJECT_LISTING
            ? (string) $link->listing?->productVariant?->product_id
            : null;

        if ($link->isLive()) {
            Cache::put(self::key($sessionId, (string) $link->vendor_id, $productId), [
                'link_id' => (string) $link->id,
                'channel' => $channel,
                'clicked_at' => now()->toISOString(),
            ], now()->addDays(self::windowDays()));
        }

        ShareLinkClick::record([
            'subject_type' => $link->subject_type,
            'subject_id' => (string) $link->subject_id,
            'owner_type' => 'platform',
            'owner_id' => $link->created_by_admin_id,
            'country_id' => $link->country_id,
            'category_type' => 'product',
            'category_id' => $link->listing?->productVariant?->product?->category_id,
            'channel' => $channel,
            'platform_promo_link_id' => (string) $link->id,
        ], $sessionId);
    }

    /**
     * The newest live Nawy click for this vendor's product (listing link) or store (store link) inside the window.
     *
     * @return array{link_id: string, channel: string, clicked_at: Carbon}|null
     */
    public function clickFor(?string $sessionId, string $vendorId, ?string $productId): ?array
    {
        if (! $sessionId) {
            return null;
        }

        $best = null;
        foreach ([self::key($sessionId, $vendorId, $productId), self::key($sessionId, $vendorId, null)] as $key) {
            $click = Cache::get($key);
            if (! is_array($click) || empty($click['clicked_at'])) {
                continue;
            }
            $at = Carbon::parse($click['clicked_at']);
            if ($at->lt(now()->subDays(self::windowDays()))) {
                continue;
            }
            if (! $best || $at->gt($best['clicked_at'])) {
                $best = ['link_id' => (string) $click['link_id'], 'channel' => (string) $click['channel'], 'clicked_at' => $at];
            }
        }

        return $best;
    }

    public function latestClickAt(?string $sessionId, string $vendorId, ?string $productId): ?Carbon
    {
        return $this->clickFor($sessionId, $vendorId, $productId)['clicked_at'] ?? null;
    }

    public static function windowDays(): int
    {
        return max(1, min(90, (int) setting('platform_promo_attribution_days', self::DEFAULT_WINDOW_DAYS)));
    }

    private static function key(string $sessionId, string $vendorId, ?string $productId): string
    {
        return "platform_promo_click:{$sessionId}:{$vendorId}:".($productId ?: 'store');
    }
}
