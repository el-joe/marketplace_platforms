<?php

namespace Tests\Feature;

use App\Enums\CancelActor;
use App\Models\Admin;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SubOrder;
use App\Models\Vendor;
use App\Models\VendorAdmin;
use App\Models\WarrantyPurchase;
use App\Services\Customer\CartService;
use App\Services\OrderStateMachine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * M2-23: "My warranties" — the customer warranty list exposes the provider
 * (selling vendor or platform), remaining coverage time and plan details,
 * and only ever returns the authenticated customer's own records.
 */
class CustomerWarrantyListTest extends TestCase
{
    use RefreshDatabase;

    private MarketplaceScenario $scenario;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $this->scenario = MarketplaceScenario::make()->build();
        $this->scenario->country->update(['site_code' => 'ae-'.Str::lower(Str::random(6))]);
    }

    private function url(string $path): string
    {
        return "/api/customer/v1/{$this->scenario->country->site_code}/{$path}";
    }

    private function buyAndDeliverVendorItemWithWarranty(): WarrantyPurchase
    {
        $scenario = $this->scenario;
        $this->actingAs($scenario->customer, 'customer');

        $cart = app(CartService::class)
            ->getOrCreateCart($scenario->customer, $scenario->country->id, $scenario->country->currency_code);

        CartItem::create([
            'cart_id' => $cart->id,
            'vendor_listing_id' => $scenario->vendorListingFbp->id,
            'quantity' => 1,
            'unit_price' => (int) $scenario->vendorListingFbp->getRawOriginal('price'),
            'warranty_plan_id' => $scenario->warrantyPlanFlat->id,
            'added_at' => now(),
        ]);

        $response = $this->postJson($this->url('checkout/place-order'), [
            'address_id' => $scenario->customerAddress->id,
            'country_payment_gateway_id' => $scenario->countryPaymentGateways['wallet']->id,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertStatus(201);

        $orderNumber = $response->json('data.order.order_number') ?? $response->json('data.order_number');
        $order = Order::where('order_number', $orderNumber)->firstOrFail();

        /** @var SubOrder $subOrder */
        $subOrder = $order->subOrders()->where('seller_type', 'vendor')->firstOrFail();
        $machine = app(OrderStateMachine::class);
        foreach (['confirmed', 'processing', 'packed', 'shipped', 'delivered'] as $step) {
            $machine->transition($subOrder, $step, CancelActor::System);
        }

        return WarrantyPurchase::where('order_item_id', $subOrder->items()->firstOrFail()->id)->firstOrFail();
    }

    public function test_list_shows_vendor_provider_remaining_time_and_coverage_details(): void
    {
        $purchase = $this->buyAndDeliverVendorItemWithWarranty();
        $this->assertSame('active', $purchase->status);

        $response = $this->getJson($this->url('warranty/purchases'))->assertOk();

        $response->assertJsonCount(1, 'data.items');
        $item = $response->json('data.items.0');

        $this->assertSame($purchase->id, $item['id']);
        $this->assertSame('vendor', $item['provider']['type']);
        $this->assertSame($this->scenario->vendor->id, $item['provider']['id']);
        $this->assertSame($this->scenario->vendor->store_name, $item['provider']['name']);
        $this->assertSame(12, $item['provider']['warranty_months']);

        // Vendor warranty (12 months) runs first, so extended coverage has
        // not started yet; remaining time counts to coverage_ends_at.
        $this->assertFalse($item['coverage_started']);
        $this->assertSame((int) today()->diffInDays($purchase->coverage_ends_at), $item['remaining']['days']);
        $this->assertGreaterThanOrEqual(23, $item['remaining']['months']);
        $this->assertNotNull($item['coverage_starts_at']);
        $this->assertNotNull($item['coverage_ends_at']);
        $this->assertArrayHasKey('features', $item['plan']);
    }

    public function test_expired_warranties_are_listed_without_remaining_time(): void
    {
        $purchase = $this->buyAndDeliverVendorItemWithWarranty();
        $purchase->update([
            'status' => 'expired',
            'coverage_starts_at' => now()->subYears(2),
            'coverage_ends_at' => now()->subDay(),
        ]);

        $this->getJson($this->url('warranty/purchases'))
            ->assertOk()
            ->assertJsonPath('data.items.0.status', 'expired')
            ->assertJsonPath('data.items.0.remaining', null);
    }

    public function test_list_requires_authentication(): void
    {
        $this->getJson($this->url('warranty/purchases'))->assertUnauthorized();
    }

    public function test_customer_only_sees_own_warranties(): void
    {
        $purchase = $this->buyAndDeliverVendorItemWithWarranty();

        $otherCustomer = Customer::create([
            'name' => 'Other Customer',
            'email' => 'other-'.Str::lower(Str::random(8)).'@example.test',
            'phone' => '+9715'.fake()->numerify('########'),
            'password' => Hash::make('password'),
            'country_id' => $this->scenario->country->id,
            'status' => 'active',
        ]);

        $this->actingAs($otherCustomer, 'customer');

        $this->getJson($this->url('warranty/purchases'))
            ->assertOk()
            ->assertJsonCount(0, 'data.items');

        $this->getJson($this->url('warranties/'.$purchase->id))->assertNotFound();
    }

    private function vendorOwner(Vendor $vendor): VendorAdmin
    {
        return VendorAdmin::create([
            'vendor_id' => $vendor->id, 'name' => 'V', 'email' => 'v-'.Str::random(8).'@example.test',
            'password' => bcrypt('password'), 'role' => 'owner', 'is_owner' => true, 'is_active' => true,
        ]);
    }

    public function test_vendor_sees_warranty_purchases_on_own_products_only(): void
    {
        $purchase = $this->buyAndDeliverVendorItemWithWarranty();
        $orderNumber = $purchase->order->order_number;

        $this->actingAs($this->vendorOwner($this->scenario->vendor), 'vendor')
            ->get(route('partner.warranty-purchases.index'))
            ->assertOk()
            ->assertSee($orderNumber);

        $otherVendor = Vendor::factory()->create(['vendor_type' => $this->scenario->vendor->vendor_type]);
        $this->actingAs($this->vendorOwner($otherVendor), 'vendor')
            ->get(route('partner.warranty-purchases.index'))
            ->assertOk()
            ->assertDontSee($orderNumber);
    }

    public function test_admin_warranty_purchase_page_shows_providing_vendor(): void
    {
        $purchase = $this->buyAndDeliverVendorItemWithWarranty();

        Permission::firstOrCreate(['name' => 'warranty_plans.view', 'guard_name' => 'admin']);
        $admin = Admin::factory()->create();
        $admin->givePermissionTo('warranty_plans.view');
        $this->withoutVite();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.warranty-purchases.show', $purchase->id))
            ->assertOk()
            ->assertSee(__('admin.warranty_purchases_section.provider_info'))
            ->assertSee($this->scenario->vendor->store_name);

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.warranty-purchases.datatable'), ['draw' => 1, 'start' => 0, 'length' => 10])
            ->assertOk()
            ->assertSee(e($this->scenario->vendor->store_name), false);
    }
}
