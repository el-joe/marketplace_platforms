<?php

namespace App\Services\Checkout;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\PaymentGatewayRule;
use App\Support\Scope\ScopeMatcher;
use Illuminate\Support\Collection;

/**
 * Client item 7: which payment gateways a cart may use, by the sub-type and category of its lines.
 *
 * A cart line's scope: platform (admin) listing → nawy_options; marketer listing → marketer; vendor listing whose
 * category is a Global category (in_global) → global, else vendor. A rule matches a line when the scope is equal
 * and the rule has no category or the category is the line's category or one of its ancestors. Rules with a
 * country only count in that country.
 *
 *  - No rules for a gateway → allowed (previous behaviour).
 *  - A matching BLOCK rule (is_allowed = false) on any line → the gateway is hidden for the whole cart.
 *  - The gateway has ALLOW rules → it is offered only when every cart line matches one of them.
 */
class PaymentGatewayRuleService
{
    /**
     * @param  iterable<CartItem>  $items
     * @return list<string> gateway ids (payment_gateways.id) the cart must not use
     */
    public function blockedGatewayIds(iterable $items, ?string $countryId): array
    {
        $rules = PaymentGatewayRule::query()
            ->where(fn ($q) => $q->whereNull('country_id')->when($countryId, fn ($q) => $q->orWhere('country_id', $countryId)))
            ->get();
        if ($rules->isEmpty()) {
            return [];
        }

        $lines = collect($items)->map(fn (CartItem $item) => $this->describe($item))->filter()->values();
        if ($lines->isEmpty()) {
            return [];
        }

        return $rules->groupBy('payment_gateway_id')
            ->filter(fn (Collection $gatewayRules) => ! $this->allows($gatewayRules, $lines))
            ->keys()->map(fn ($id) => (string) $id)->values()->all();
    }

    public function allowsGateway(?string $gatewayId, iterable $items, ?string $countryId): bool
    {
        return ! in_array((string) $gatewayId, $this->blockedGatewayIds($items, $countryId), true);
    }

    /** @param Collection<int, array{scope: string, chain: list<string>}> $lines */
    private function allows(Collection $rules, Collection $lines): bool
    {
        $matches = fn (PaymentGatewayRule $rule, array $line) => $rule->scope === $line['scope']
            && ($rule->category_id === null || in_array($rule->category_id, $line['chain'], true));

        foreach ($rules->where('is_allowed', false) as $block) {
            if ($lines->contains(fn ($line) => $matches($block, $line))) {
                return false;
            }
        }

        $allowRules = $rules->where('is_allowed', true);

        return $allowRules->isEmpty()
            || $lines->every(fn ($line) => $allowRules->contains(fn ($allow) => $matches($allow, $line)));
    }

    /** @return array{scope: string, chain: list<string>}|null */
    public function describe(CartItem $item): ?array
    {
        $listing = $item->marketerListing ?? $item->adminListing ?? $item->vendorListing;
        if (! $listing) {
            return null;
        }

        $category = $listing->productVariant?->product?->category;
        $scope = match (true) {
            $item->marketer_listing_id !== null => PaymentGatewayRule::SCOPE_MARKETER,
            $item->admin_listing_id !== null => PaymentGatewayRule::SCOPE_NAWY_OPTIONS,
            (bool) $category?->in_global => PaymentGatewayRule::SCOPE_GLOBAL,
            default => PaymentGatewayRule::SCOPE_VENDOR,
        };

        return ['scope' => $scope, 'chain' => ScopeMatcher::chain(Category::class, $category?->id)];
    }
}
