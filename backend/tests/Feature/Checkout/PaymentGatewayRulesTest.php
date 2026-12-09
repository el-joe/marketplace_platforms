<?php

namespace Tests\Feature\Checkout;

use App\Models\Admin;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Country;
use App\Models\PaymentGatewayRule;
use App\Services\Customer\CartService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * Client item 7: payment gateways allowed / blocked per cart-line sub-type (Nawy Options, Global, vendor, marketer),
 * category subtree and country — applied to the API payment options, the web prepare step and place-order.
 */
class PaymentGatewayRulesTest extends TestCase
{
    use RefreshDatabase;

    private MarketplaceScenario $scenario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->scenario = MarketplaceScenario::make()->build();
        $this->scenario->country->update(['site_code' => 'ae-'.Str::lower(Str::random(6))]);
        $this->actingAs($this->scenario->customer, 'customer');
    }

    private function addToCart(string $column, string $listingId, float $price): void
    {
        $cart = app(CartService::class)->getOrCreateCart($this->scenario->customer, $this->scenario->country->id, $this->scenario->country->currency_code);
        CartItem::create(['cart_id' => $cart->id, $column => $listingId, 'quantity' => 1, 'unit_price' => $price, 'added_at' => now()]);
    }

    private function addVendorLine(): void
    {
        $this->addToCart('vendor_listing_id', $this->scenario->vendorListingFbp->id, (float) $this->scenario->vendorListingFbp->getRawOriginal('price'));
    }

    private function rule(string $scope, bool $allowed, array $extra = []): PaymentGatewayRule
    {
        return PaymentGatewayRule::create(['payment_gateway_id' => $this->scenario->paymentGateways['stripe']->id, 'scope' => $scope, 'is_allowed' => $allowed] + $extra);
    }

    /** @return list<string> */
    private function offeredCodes(): array
    {
        return collect($this->getJson("/api/customer/v1/{$this->scenario->country->site_code}/checkout/payment-options")->assertOk()->json('data.payment_options'))
            ->pluck('gateway_code')->all();
    }

    /** @return list<string> */
    private function preparedCodes(): array
    {
        return collect($this->postJson("/api/customer/v1/{$this->scenario->country->site_code}/checkout/prepare", [
            'address_id' => $this->scenario->customerAddress->id,
            'country_payment_gateway_id' => $this->scenario->countryPaymentGateways['cod']->id,
        ])->assertOk()->json('data.available_payment_gateways'))->pluck('gateway_code')->all();
    }

    public function test_without_rules_every_gateway_stays_available(): void
    {
        $this->addVendorLine();

        $this->assertContains('stripe', $this->offeredCodes());
        $this->assertContains('stripe', $this->preparedCodes());
    }

    public function test_a_block_rule_on_a_parent_category_hides_the_gateway_everywhere_and_place_order_refuses_it(): void
    {
        $parent = Category::create(['id' => (string) Str::uuid(), 'name_en' => 'Parent', 'name_ar' => 'أب', 'slug' => 'parent-'.Str::random(6), 'is_active' => true]);
        $this->scenario->category->update(['parent_id' => $parent->id]);
        $this->rule(PaymentGatewayRule::SCOPE_VENDOR, false, ['category_id' => $parent->id]);
        $this->addVendorLine();

        $this->assertNotContains('stripe', $this->offeredCodes());
        $this->assertNotContains('stripe', $this->preparedCodes());
        $this->assertContains('cod', $this->offeredCodes());

        $this->postJson("/api/customer/v1/{$this->scenario->country->site_code}/checkout/place-order", [
            'address_id' => $this->scenario->customerAddress->id,
            'country_payment_gateway_id' => $this->scenario->countryPaymentGateways['stripe']->id,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertStatus(422)->assertJsonPath('message', __('common.exceptions.checkout.gateway_not_allowed_for_cart'));
    }

    public function test_block_rules_for_another_scope_category_or_country_do_not_apply(): void
    {
        $other = Category::create(['id' => (string) Str::uuid(), 'name_en' => 'Other', 'name_ar' => 'أخرى', 'slug' => 'other-'.Str::random(6), 'is_active' => true]);
        $otherCountry = Country::query()->whereKeyNot($this->scenario->country->id)->first() ?? Country::factory()->create();
        $this->rule(PaymentGatewayRule::SCOPE_MARKETER, false);
        $this->rule(PaymentGatewayRule::SCOPE_VENDOR, false, ['category_id' => $other->id]);
        $this->rule(PaymentGatewayRule::SCOPE_VENDOR, false, ['country_id' => $otherCountry->id]);
        $this->addVendorLine();

        $this->assertContains('stripe', $this->offeredCodes());
    }

    public function test_a_vendor_listing_in_a_global_category_counts_as_global(): void
    {
        $this->scenario->category->update(['in_global' => true]);
        $this->rule(PaymentGatewayRule::SCOPE_GLOBAL, false);
        $this->addVendorLine();

        $this->assertNotContains('stripe', $this->offeredCodes());
    }

    public function test_an_allow_rule_offers_the_gateway_only_when_every_line_matches(): void
    {
        $this->rule(PaymentGatewayRule::SCOPE_NAWY_OPTIONS, true);
        $admin = $this->scenario->adminListing;
        $this->addToCart('admin_listing_id', $admin->id, (float) $admin->getRawOriginal('price'));

        $this->assertContains('stripe', $this->offeredCodes());

        $this->addVendorLine();
        $this->assertNotContains('stripe', $this->offeredCodes());
        $this->assertContains('cod', $this->offeredCodes());
    }

    public function test_admin_adds_and_deletes_rules(): void
    {
        $this->withoutMiddleware(PreventRequestForgery::class);
        foreach (['settings.view', 'settings.edit', 'vendors.assigned_only'] as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'admin']);
        }
        $admin = Admin::factory()->create();
        $admin->givePermissionTo(['settings.view', 'settings.edit']);

        $this->actingAs($admin, 'admin')->get(route('admin.payment-gateways.rules.index'))
            ->assertOk()->assertSee(__('admin.payment_gateway_rules.help_allow'));

        $this->actingAs($admin, 'admin')->post(route('admin.payment-gateways.rules.store'), [
            'payment_gateway_id' => $this->scenario->paymentGateways['stripe']->id,
            'scope' => 'marketer',
            'category_id' => $this->scenario->category->id,
            'country_id' => '',
            'is_allowed' => '0',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $rule = PaymentGatewayRule::sole();
        $this->assertSame('marketer', $rule->scope);
        $this->assertFalse($rule->is_allowed);
        $this->assertNull($rule->country_id);

        $this->actingAs($admin, 'admin')->post(route('admin.payment-gateways.rules.store'), ['payment_gateway_id' => $this->scenario->paymentGateways['stripe']->id, 'scope' => 'bogus', 'is_allowed' => '1'])
            ->assertSessionHasErrors('scope');

        $this->actingAs($admin, 'admin')->delete(route('admin.payment-gateways.rules.destroy', $rule))->assertRedirect();
        $this->assertSame(0, PaymentGatewayRule::count());
    }
}
