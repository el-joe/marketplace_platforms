<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\ShippingMethod;
use App\Services\Customer\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * Client item 12 (abaya exception): a made-to-order offer's preparation days extend the delivery estimate.
 */
class PreparationDaysDeliveryEstimateTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function cartEstimate(?int $preparationDays): string
    {
        Carbon::setTestNow(Carbon::parse('2026-11-23 10:00:00', 'Asia/Dubai'));
        $scenario = MarketplaceScenario::make()->build();
        $scenario->country->update(['timezone' => 'Asia/Dubai']);
        $scenario->vendorListingFbp->update(['preparation_days' => $preparationDays]);

        $method = ShippingMethod::create([
            'name' => 'Standard', 'code' => 'std-'.Str::lower(Str::random(6)),
            'min_delivery_days' => 1, 'max_delivery_days' => 3, 'handling_time_hours' => 0,
        ]);

        $service = app(CartService::class);
        $cart = $service->getOrCreateCart($scenario->customer, $scenario->country->id, $scenario->country->currency_code);
        CartItem::create([
            'cart_id' => $cart->id, 'vendor_listing_id' => $scenario->vendorListingFbp->id, 'quantity' => 1,
            'unit_price' => (int) $scenario->vendorListingFbp->price, 'added_at' => now(),
            'selected_shipping_method_id' => $method->id,
        ]);

        return $service->buildShippingGroups($cart->fresh(), $scenario->country->id)[0]['shipping_method']['estimated_delivery_date'];
    }

    public function test_ready_stock_keeps_the_method_estimate(): void
    {
        $this->assertSame('2026-11-26', $this->cartEstimate(null));
    }

    public function test_made_to_order_offer_adds_its_preparation_days(): void
    {
        $this->assertSame('2026-12-03', $this->cartEstimate(7));
    }

    public function test_min_and_max_days_include_preparation_and_keep_null(): void
    {
        $method = new ShippingMethod(['min_delivery_days' => 2, 'max_delivery_days' => 4]);

        $this->assertSame(12, $method->minDaysWith(10));
        $this->assertSame(14, $method->maxDaysWith(10));
        $this->assertSame(2, $method->minDaysWith(null));
        $this->assertNull((new ShippingMethod)->maxDaysWith(10));
    }
}
