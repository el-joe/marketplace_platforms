<?php

namespace App\Services\ProductLink;

use App\Models\Category;
use App\Models\Country;
use App\Models\ProductLinkCommissionRule;
use App\Models\ShareLinkClick;
use App\Models\VendorListing;
use App\Services\Checkout\CartLineSource;
use App\Services\LastClickAttributionService;
use App\Support\Scope\ScopeMatcher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * WS12 #24: remembers that a storefront session arrived through a vendor's own product link / QR code, and decides
 * at checkout which cart lines earn the platform-commission discount.
 *
 * Reuses the marketer referral mechanics (LastClickAttributionService): the storefront's X-Session-Id identifies the
 * visitor and the click lives in the cache for the attribution window. One slot per session + vendor + product, so
 * the latest click on that vendor's product link wins (last touch).
 *
 * A line qualifies when ALL of these hold:
 *  - the country has an active rule for the line's section (M2-22: nearest ancestor section, else the country
 *    default) covering the line's sale model (fbm / fbn / cross_dock);
 *  - the customer buys the vendor's own listing (not a marketer's listing of it, not a platform listing);
 *  - this session clicked THAT vendor's link for THAT product inside the rule's window;
 *  - no marketer referral link was clicked after it (precedence: the most recent link wins; a newer marketer link
 *    means the marketer brought the customer, so no vendor discount); a newer Nawy promotion link (M2-20) likewise.
 */
class ProductLinkAttributionService
{
    public function __construct(private readonly LastClickAttributionService $marketerAttribution) {}

    public function recordClick(VendorListing $listing, string $sessionId, string $channel): void
    {
        $productId = $listing->productVariant?->product_id;
        if (! $productId) {
            return;
        }

        Cache::put(self::key($sessionId, (string) $listing->vendor_id, (string) $productId), [
            'vendor_id' => (string) $listing->vendor_id,
            'product_id' => (string) $productId,
            'listing_id' => (string) $listing->id,
            'channel' => $channel === ProductShareLinkService::CHANNEL_QR ? ProductShareLinkService::CHANNEL_QR : ProductShareLinkService::CHANNEL_LINK,
            'clicked_at' => now()->toISOString(),
        ], now()->addDays(self::retentionDays()));

        // M2-22: persistent stats (section, seller, channel).
        ShareLinkClick::record([
            'subject_type' => 'vendor_listing',
            'subject_id' => (string) $listing->id,
            'owner_type' => 'vendor',
            'owner_id' => (string) $listing->vendor_id,
            'country_id' => $listing->country_id,
            'category_type' => ProductLinkCommissionRule::CATEGORY_PRODUCT,
            'category_id' => $listing->productVariant?->product?->category_id,
            'channel' => $channel === ProductShareLinkService::CHANNEL_QR ? ProductShareLinkService::CHANNEL_QR : ProductShareLinkService::CHANNEL_LINK,
        ], $sessionId);
    }

    /**
     * @param  array<string, CartLineSource>  $cartLineSources  keyed by cart item id
     * @return array<string, array{rule: ProductLinkCommissionRule, channel: string, clicked_at: Carbon}> keyed by cart item id
     */
    public function resolveForCart(array $cartLineSources, Country $country, ?string $sessionId): array
    {
        if (! $sessionId || $cartLineSources === []) {
            return [];
        }

        // M2-22: rules per section — the nearest section with a rule wins, else the country default.
        $rules = ProductLinkCommissionRule::query()
            ->where('country_id', $country->id)
            ->where('category_type', ProductLinkCommissionRule::CATEGORY_PRODUCT)
            ->where('is_active', true)
            ->get();
        if ($rules->isEmpty() && ! self::commissionFree()) {
            return [];
        }

        $marketerClickedAt = $this->latestMarketerClick($sessionId);
        $platformPromo = app(PlatformPromoAttributionService::class);

        $attributions = [];
        foreach ($cartLineSources as $cartItemId => $source) {
            if (! $source->sellable instanceof VendorListing) {
                continue;
            }

            $product = $source->sellable->productVariant?->product;
            $rule = self::effectiveRule(ProductLinkCommissionRule::resolveFrom($rules, ScopeMatcher::chain(Category::class, $product?->category_id), $source->fulfillmentModel));
            if (! $rule) {
                continue;
            }

            $productId = $product?->id ?? $source->sellable->productVariant?->product_id;
            $click = $productId ? Cache::get(self::key($sessionId, (string) $source->sellable->vendor_id, (string) $productId)) : null;
            if (! is_array($click) || empty($click['clicked_at'])) {
                continue;
            }

            $clickedAt = Carbon::parse($click['clicked_at']);
            if ($clickedAt->lt(now()->subDays($rule->attribution_window_days))) {
                continue;
            }

            if ($marketerClickedAt && $marketerClickedAt->gt($clickedAt)) {
                continue;
            }

            // M2-20: a newer Nawy promotion link on this vendor / product means the platform brought the buyer.
            $platformClickedAt = $platformPromo->latestClickAt($sessionId, (string) $source->sellable->vendor_id, (string) $productId);
            if ($platformClickedAt && $platformClickedAt->gt($clickedAt)) {
                continue;
            }

            $attributions[(string) $cartItemId] = ['rule' => $rule, 'channel' => (string) $click['channel'], 'clicked_at' => $clickedAt];
        }

        return $attributions;
    }

    /** M2-22: the active rule that covers this listing (its section, nearest ancestor first, else the country default). */
    public function ruleForListing(VendorListing $listing): ?ProductLinkCommissionRule
    {
        $rules = ProductLinkCommissionRule::query()
            ->where('country_id', $listing->country_id)
            ->where('category_type', ProductLinkCommissionRule::CATEGORY_PRODUCT)
            ->where('is_active', true)
            ->get();

        return self::effectiveRule(ProductLinkCommissionRule::resolveFrom(
            $rules,
            ScopeMatcher::chain(Category::class, $listing->productVariant?->product?->category_id),
            $listing->fulfillment_model?->value,
        ));
    }

    /** Client item 7: own-link sales are commission-free by default (Admin → Settings → vendors). */
    public static function commissionFree(): bool
    {
        return (bool) setting('vendor_own_link_commission_free', true);
    }

    /**
     * While own-link sales are commission-free, the matched rule (or, with no rule, an unsaved default one covering
     * every sale model) waives the whole commission; its attribution window still applies.
     */
    private static function effectiveRule(?ProductLinkCommissionRule $rule): ?ProductLinkCommissionRule
    {
        if (! self::commissionFree()) {
            return $rule;
        }

        $free = $rule ? clone $rule : new ProductLinkCommissionRule([
            'category_type' => ProductLinkCommissionRule::CATEGORY_PRODUCT,
            'fulfillment_models' => ProductLinkCommissionRule::FULFILLMENT_MODELS,
            'attribution_window_days' => ProductLinkCommissionRule::DEFAULT_WINDOW_DAYS,
            'is_active' => true,
        ]);
        $free->discount_type = ProductLinkCommissionRule::TYPE_ZERO;

        return $free;
    }

    /** Cache lifetime of a click: the longest active window (never shorter than the default). */
    public static function retentionDays(): int
    {
        $longest = (int) ProductLinkCommissionRule::query()->where('is_active', true)->max('attribution_window_days');

        return min(ProductLinkCommissionRule::MAX_WINDOW_DAYS, max(ProductLinkCommissionRule::DEFAULT_WINDOW_DAYS, $longest));
    }

    private function latestMarketerClick(string $sessionId): ?Carbon
    {
        $click = $this->marketerAttribution->clickFor($sessionId, 'product');
        if (! $click || empty($click['clicked_at'])) {
            return null;
        }

        $clickedAt = Carbon::parse($click['clicked_at']);
        $windowDays = (int) setting('marketer_attribution_window_days', LastClickAttributionService::DEFAULT_ATTRIBUTION_WINDOW_DAYS);

        return $clickedAt->gte(now()->subDays($windowDays)) ? $clickedAt : null;
    }

    private static function key(string $sessionId, string $vendorId, string $productId): string
    {
        return "product_link_click:{$sessionId}:{$vendorId}:{$productId}";
    }
}
