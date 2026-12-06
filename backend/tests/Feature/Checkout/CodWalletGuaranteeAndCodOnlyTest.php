<?php

namespace Tests\Feature\Checkout;

use App\Models\Activity;
use App\Models\Admin;
use App\Models\CartItem;
use App\Models\DeliveryAssignment;
use App\Models\LedgerEntry;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\ShippingCarrier;
use App\Models\WalletTransaction;
use App\Services\Customer\CartService;
use App\Services\Customer\CodNonReceiptFeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * Client notes M1-3 (COD wallet guarantee + non-receipt fee) and M1-12 (COD-only products).
 * The scenario customer holds 50,000 AED in the wallet; the vendor line costs 1,000.
 */
class CodWalletGuaranteeAndCodOnlyTest extends TestCase
{
    use RefreshDatabase;

    private MarketplaceScenario $scenario;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $this->scenario = MarketplaceScenario::make()->build();
        $this->scenario->country->update(['site_code' => 'ae-'.Str::lower(Str::random(6))]);
        $this->actingAs($this->scenario->customer, 'customer');

        $cart = app(CartService::class)->getOrCreateCart($this->scenario->customer, $this->scenario->country->id, $this->scenario->country->currency_code);
        CartItem::create([
            'cart_id' => $cart->id,
            'vendor_listing_id' => $this->scenario->vendorListingFbp->id,
            'quantity' => 1,
            'unit_price' => (int) $this->scenario->vendorListingFbp->getRawOriginal('price'),
            'added_at' => now(),
        ]);
    }

    private function url(string $path): string
    {
        return "/api/customer/v1/{$this->scenario->country->site_code}/checkout/{$path}";
    }

    private function placeOrder(string $gatewayCode): TestResponse
    {
        return $this->postJson($this->url('place-order'), [
            'address_id' => $this->scenario->customerAddress->id,
            'country_payment_gateway_id' => $this->scenario->countryPaymentGateways[$gatewayCode]->id,
            'idempotency_key' => (string) Str::uuid(),
        ]);
    }

    /** @return array<string, mixed>|null */
    private function paymentOption(TestResponse $response, string $code): ?array
    {
        return collect($response->json('data.payment_options'))->firstWhere('gateway_code', $code);
    }

    private function setCodSettings(?float $minimum, ?float $fee = null): void
    {
        $this->scenario->countryPaymentGateways['cod']->update([
            'cod_min_wallet_balance' => $minimum,
            'cod_non_receipt_fee' => $fee,
        ]);
    }

    // ── M1-3: wallet guarantee ────────────────────────────────────────────────

    public function test_cod_is_unavailable_with_a_reason_when_the_wallet_is_below_the_minimum(): void
    {
        $this->setCodSettings(60000);

        $options = $this->getJson($this->url('payment-options'))->assertOk();
        $cod = $this->paymentOption($options, 'cod');
        $this->assertFalse($cod['is_available']);
        $this->assertStringContainsString('60,000', $cod['unavailable_reason']);
        $this->assertSame(60000, $cod['cod_min_wallet_balance']);

        $prepare = $this->postJson($this->url('prepare'), [
            'address_id' => $this->scenario->customerAddress->id,
            'country_payment_gateway_id' => $this->scenario->countryPaymentGateways['stripe']->id,
        ])->assertOk();
        $preparedCod = collect($prepare->json('data.available_payment_gateways'))->firstWhere('gateway_code', 'cod');
        $this->assertFalse($preparedCod['is_available']);
        $this->assertNotEmpty($preparedCod['unavailable_reason']);

        $this->placeOrder('cod')
            ->assertStatus(422)
            ->assertJsonPath('errors.error_code', 'cod_wallet_minimum_required');
        $this->assertSame(0, Order::count());
    }

    public function test_cod_is_accepted_when_the_wallet_meets_the_minimum(): void
    {
        $this->setCodSettings(50000);

        $cod = $this->paymentOption($this->getJson($this->url('payment-options'))->assertOk(), 'cod');
        $this->assertTrue($cod['is_available']);

        $this->placeOrder('cod')->assertCreated();
        $this->assertSame(1, Order::count());
    }

    public function test_zero_or_empty_minimum_keeps_cod_unrestricted(): void
    {
        $this->scenario->customerWallet->update(['balance' => 0]);
        $this->setCodSettings(0);

        $cod = $this->paymentOption($this->getJson($this->url('payment-options'))->assertOk(), 'cod');
        $this->assertTrue($cod['is_available']);

        $this->setCodSettings(null);
        $this->placeOrder('cod')->assertCreated();
    }

    public function test_the_minimum_is_checked_against_the_wallet_in_the_order_currency_only(): void
    {
        $this->setCodSettings(100);
        $this->scenario->customerWallet->update(['currency' => 'USD']);

        $this->placeOrder('cod')->assertStatus(422);
        $this->assertSame(0, Order::count());
    }

    // ── M1-12: COD-only products ──────────────────────────────────────────────

    public function test_cod_only_cart_offers_and_accepts_only_cash_on_delivery(): void
    {
        $this->scenario->product->update(['is_cod_only' => true]);

        $options = $this->getJson($this->url('payment-options'))->assertOk();
        $this->assertSame(['cod'], collect($options->json('data.payment_options'))->pluck('gateway_code')->all());
        $this->assertTrue($options->json('data.cod_only'));
        $this->assertNotEmpty($options->json('data.cod_only_message'));

        $prepare = $this->postJson($this->url('prepare'), [
            'address_id' => $this->scenario->customerAddress->id,
            'country_payment_gateway_id' => $this->scenario->countryPaymentGateways['cod']->id,
        ])->assertOk();
        $this->assertSame(['cod'], collect($prepare->json('data.available_payment_gateways'))->pluck('gateway_code')->all());
        $this->assertTrue($prepare->json('data.cod_only'));

        foreach (['stripe', 'wallet', 'bank_transfer'] as $gateway) {
            $this->placeOrder($gateway)->assertStatus(422);
        }
        $this->assertSame(0, Order::count());

        $this->placeOrder('cod')->assertCreated();
    }

    public function test_cart_without_cod_only_products_keeps_every_gateway(): void
    {
        $options = $this->getJson($this->url('payment-options'))->assertOk();

        $this->assertFalse($options->json('data.cod_only'));
        $this->assertContains('stripe', collect($options->json('data.payment_options'))->pluck('gateway_code')->all());
    }

    // ── M1-3: admin settings ──────────────────────────────────────────────────

    public function test_admin_saves_cod_settings_only_on_the_cod_gateway(): void
    {
        $admin = $this->adminWith(['settings.view', 'settings.edit']);

        $this->actingAs($admin, 'admin')
            ->putJson(route('admin.payment-gateways.update', $this->scenario->countryPaymentGateways['cod']), [
                'cod_min_wallet_balance' => '20.50',
                'cod_non_receipt_fee' => '15',
            ])->assertOk();

        $cod = $this->scenario->countryPaymentGateways['cod']->fresh();
        $this->assertEquals(20.5, $cod->cod_min_wallet_balance);
        $this->assertEquals(15, $cod->cod_non_receipt_fee);

        $this->actingAs($admin, 'admin')
            ->putJson(route('admin.payment-gateways.update', $this->scenario->countryPaymentGateways['stripe']), [
                'cod_min_wallet_balance' => '20',
            ])->assertOk();
        $this->assertNull($this->scenario->countryPaymentGateways['stripe']->fresh()->cod_min_wallet_balance);

        $this->actingAs($admin, 'admin')
            ->putJson(route('admin.payment-gateways.update', $this->scenario->countryPaymentGateways['cod']), [
                'cod_non_receipt_fee' => '-1',
            ])->assertUnprocessable()->assertJsonValidationErrors('cod_non_receipt_fee');
    }

    // ── M1-3: non-receipt fee ─────────────────────────────────────────────────

    public function test_admin_deducts_the_non_receipt_fee_once_per_refused_cod_order(): void
    {
        $this->setCodSettings(null, 25);
        $order = $this->placedCodOrder();
        $this->failDelivery($order, 'customer_refused');
        $admin = $this->adminWith(['orders.view', 'orders.edit']);

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.orders.cod-non-receipt-fee', $order->id))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertEquals(49975, $this->scenario->customerWallet->fresh()->balance);
        $transaction = WalletTransaction::where('source_type', CodNonReceiptFeeService::SOURCE_TYPE)->sole();
        $this->assertEquals(25, $transaction->amount);
        $this->assertSame($order->id, $transaction->source_id);
        $this->assertSame($admin->id, $transaction->performed_by_admin_id);

        $ledger = LedgerEntry::where('reference_id', $order->id)->where('description', 'like', 'COD non-receipt fee%')->get();
        $this->assertCount(2, $ledger);
        $this->assertEquals($ledger->sum('debit'), $ledger->sum('credit'));

        $order->refresh();
        $this->assertEquals(25, $order->cod_non_receipt_fee_amount);
        $this->assertNotNull($order->cod_non_receipt_fee_charged_at);

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.orders.cod-non-receipt-fee', $order->id))
            ->assertUnprocessable();
        $this->assertEquals(49975, $this->scenario->customerWallet->fresh()->balance);
        $this->assertSame(1, WalletTransaction::where('source_type', CodNonReceiptFeeService::SOURCE_TYPE)->count());
    }

    public function test_non_receipt_fee_never_takes_the_wallet_below_zero(): void
    {
        $this->setCodSettings(null, 25);
        $order = $this->placedCodOrder();
        $this->failDelivery($order, 'customer_not_home');
        $this->scenario->customerWallet->update(['balance' => 10]);

        $this->actingAs($this->adminWith(['orders.view', 'orders.edit']), 'admin')
            ->postJson(route('admin.orders.cod-non-receipt-fee', $order->id))
            ->assertOk();

        $this->assertEquals(0, $this->scenario->customerWallet->fresh()->balance);
        $this->assertEquals(10, $order->fresh()->cod_non_receipt_fee_amount);
        $log = Activity::where('event', 'cod_non_receipt_shortfall')->sole();
        $this->assertEquals(15, $log->properties['shortfall']);
    }

    public function test_non_receipt_fee_is_refused_without_a_customer_caused_failed_delivery_or_a_configured_fee(): void
    {
        $order = $this->placedCodOrder();
        $admin = $this->adminWith(['orders.view', 'orders.edit']);

        // Fee configured, but no failed delivery yet.
        $this->setCodSettings(null, 25);
        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.orders.cod-non-receipt-fee', $order->id))
            ->assertUnprocessable();

        // A failure the customer did not cause does not count either.
        $this->failDelivery($order, 'damaged_package');
        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.orders.cod-non-receipt-fee', $order->id))
            ->assertUnprocessable();

        // Refused delivery, but the fee is 0 (feature off).
        $this->failDelivery($order, 'customer_refused');
        $this->setCodSettings(null, 0);
        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.orders.cod-non-receipt-fee', $order->id))
            ->assertUnprocessable();

        $this->assertEquals(50000, $this->scenario->customerWallet->fresh()->balance);
        $this->assertNull($order->fresh()->cod_non_receipt_fee_charged_at);
    }

    public function test_settings_orders_tab_points_to_the_cod_rules(): void
    {
        $this->actingAs($this->adminWith(['settings.view']), 'admin')
            ->get(route('admin.settings.index', ['tab' => 'orders']))
            ->assertOk()
            ->assertSee(route('admin.payment-gateways.index'), false);
    }

    public function test_non_receipt_fee_requires_the_orders_edit_permission(): void
    {
        $this->setCodSettings(null, 25);
        $order = $this->placedCodOrder();
        $this->failDelivery($order, 'customer_refused');

        $this->actingAs($this->adminWith(['orders.view']), 'admin')
            ->postJson(route('admin.orders.cod-non-receipt-fee', $order->id))
            ->assertForbidden();

        $this->assertEquals(50000, $this->scenario->customerWallet->fresh()->balance);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function placedCodOrder(): Order
    {
        $number = $this->placeOrder('cod')->assertCreated()->json('data.order_number');

        return Order::where('order_number', $number)->firstOrFail();
    }

    private function failDelivery(Order $order, string $reason): void
    {
        $subOrder = $order->subOrders()->firstOrFail();
        $carrier = ShippingCarrier::create(['name' => 'Test Carrier', 'code' => 'tc-'.Str::random(6), 'is_active' => true]);
        $shipment = Shipment::create([
            'sub_order_id' => $subOrder->id,
            'carrier_id' => $carrier->id,
            'tracking_number' => 'TRK-'.Str::random(10),
            'weight_grams' => 500,
            'shipping_cost_actual' => 0,
            'status' => 'failed',
        ]);

        DeliveryAssignment::create([
            'shipment_id' => $shipment->id,
            'sub_order_id' => $subOrder->id,
            'agent_id' => $this->scenario->deliveryAgent->id,
            'status' => DeliveryAssignment::STATUS_FAILED,
            'assigned_at' => now(),
            'failed_at' => now(),
            'failure_reason' => $reason,
            'otp_attempts' => 0,
        ]);
    }

    /** @param  array<int, string>  $permissions */
    private function adminWith(array $permissions): Admin
    {
        foreach ([...$permissions, 'vendors.assigned_only'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'admin']);
        }
        $admin = Admin::factory()->create();
        $admin->givePermissionTo($permissions);

        return $admin;
    }
}
