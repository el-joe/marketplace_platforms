<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\CartUpsellSetting;
use App\Services\CartRecommendationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * NW-15 / M1-01: the cart shows the Nawy Options strip whenever it has items — the admin's picks, or the
 * country's top in-stock admin listings while nothing is picked — unless the country turned it off.
 */
class CartUpsellNawyOptionsTest extends TestCase
{
    use RefreshDatabase;

    private function cartWithVendorItem(MarketplaceScenario $scenario): Cart
    {
        $scenario->country->forceFill(['site_code' => $scenario->country->site_code ?: 'uae'])->save();
        $cart = Cart::create(['user_id' => $scenario->customer->id, 'country_id' => $scenario->country->id, 'currency' => 'AED', 'subtotal' => 0, 'discount' => 0, 'estimated_shipping' => 0, 'estimated_tax' => 0, 'estimated_total' => 0]);
        CartItem::create([
            'cart_id' => $cart->id,
            'vendor_listing_id' => $scenario->vendorListingFbp->id,
            'quantity' => 1,
            'unit_price' => (int) $scenario->vendorListingFbp->price,
            'added_at' => now(),
        ]);

        return $cart;
    }

    /** @return array<string, mixed>|null */
    private function nawyOptions(Cart $cart): ?array
    {
        Cache::flush();
        $sections = app(CartRecommendationService::class)->getRecommendations($cart, null, false);

        return collect($sections)->firstWhere('section_type', 'nawy_options');
    }

    public function test_cart_shows_nawy_options_even_when_admin_picked_nothing(): void
    {
        $scenario = MarketplaceScenario::make()->build();

        $section = $this->nawyOptions($this->cartWithVendorItem($scenario));

        $this->assertNotNull($section);
        $this->assertContains($scenario->adminListing->id, array_column($section['listings'], 'listing_id'));
    }

    public function test_strip_is_hidden_when_the_country_turned_it_off(): void
    {
        $scenario = MarketplaceScenario::make()->build();
        CartUpsellSetting::create(['country_id' => $scenario->country->id, 'is_enabled' => false, 'max_items' => 12]);

        $this->assertNull($this->nawyOptions($this->cartWithVendorItem($scenario)));
    }
}
