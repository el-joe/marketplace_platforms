<?php

namespace Tests\Feature\Admin;

use App\Enums\ReturnRequestReason;
use App\Enums\ReturnRequestStatus;
use App\Enums\ReturnRequestType;
use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ReturnRequest;
use App\Models\ReturnRequestItem;
use App\Models\SubOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * Client note M1-6: admin returns (list + detail) show the returned product's image.
 */
class AdminReturnProductImageTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private ReturnRequest $returnRequest;

    protected function setUp(): void
    {
        parent::setUp();

        $scenario = MarketplaceScenario::make()->build();

        foreach (['returns.view', 'vendors.assigned_only'] as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'admin']);
        }
        $this->admin = Admin::factory()->create();
        $this->admin->givePermissionTo('returns.view');

        $order = Order::create([
            'customer_id' => $scenario->customer->id,
            'country_id' => $scenario->country->id,
            'order_number' => 'ORD-RET-'.Str::random(6),
            'status' => 'delivered',
            'currency' => 'AED',
            'subtotal' => 1000,
            'shipping' => 0,
            'tax' => 0,
            'total' => 1000,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'shipping_address_snapshot' => [],
            'ip_address' => '127.0.0.1',
            'placed_at' => now(),
        ]);
        $subOrder = SubOrder::create([
            'order_id' => $order->id,
            'sub_order_number' => 'SO-RET-'.Str::random(6),
            'vendor_id' => $scenario->vendor->id,
            'status' => 'delivered',
            'fulfillment_model' => 'fbm',
            'subtotal' => 1000,
            'shipping' => 0,
            'tax' => 0,
            'platform_commission' => 0,
            'vendor_payout' => 1000,
        ]);
        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'sub_order_id' => $subOrder->id,
            'product_variant_id' => $scenario->variants[0]->id,
            'vendor_listing_id' => $scenario->vendorListingFbp->id,
            'vendor_id' => $scenario->vendor->id,
            'sku' => $scenario->vendorListingFbp->productVariant->sku,
            'quantity' => 1,
            'unit_price' => 1000,
            'line_subtotal' => 1000,
            'line_discount' => 0,
            'line_tax' => 0,
            'line_total' => 1000,
            'commission_rate_pct' => 0,
            'commission_amount' => 0,
            'product_snapshot' => ['title' => 'Returned phone'],
        ]);

        $this->returnRequest = ReturnRequest::create([
            'return_number' => 'RET-IMG-1',
            'order_id' => $order->id,
            'sub_order_id' => $subOrder->id,
            'customer_id' => $scenario->customer->id,
            'vendor_id' => $scenario->vendor->id,
            'reason' => ReturnRequestReason::Defective,
            'return_type' => ReturnRequestType::Refund,
            'status' => ReturnRequestStatus::Requested,
        ]);
        ReturnRequestItem::create([
            'return_request_id' => $this->returnRequest->id,
            'order_item_id' => $orderItem->id,
            'quantity' => 1,
        ]);
    }

    public function test_return_detail_shows_the_returned_products_image(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.returns.show', $this->returnRequest))
            ->assertOk()
            ->assertSee('Returned phone')
            ->assertSee('products/variant-black-1.jpg', false);
    }

    public function test_returns_datatable_shows_a_product_thumbnail(): void
    {
        $row = $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.returns.datatable'), ['draw' => 1, 'start' => 0, 'length' => 10])
            ->assertOk()
            ->json('data.0');

        $this->assertStringContainsString('products/variant-black-1.jpg', $row['items_count']);
    }
}
