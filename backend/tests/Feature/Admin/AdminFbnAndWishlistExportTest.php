<?php

namespace Tests\Feature\Admin;

use App\Enums\FbnInboundRequestStatus;
use App\Enums\FbnStorageFeeStatus;
use App\Models\Admin;
use App\Models\FbnInboundRequest;
use App\Models\FbnStorageFee;
use App\Models\WishlistGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * Client note M1-5: export buttons (Excel / CSV / Word / PDF-print) on the
 * FBN storage fees, FBN inbound and wishlist admin pages.
 */
class AdminFbnAndWishlistExportTest extends TestCase
{
    use RefreshDatabase;

    private MarketplaceScenario $scenario;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scenario = MarketplaceScenario::make()->build();

        foreach (['fbn.view', 'fbn_storage_fees.view', 'wishlists.view', 'vendors.assigned_only'] as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'admin']);
        }
        $this->admin = Admin::factory()->create();
        $this->admin->givePermissionTo(['fbn.view', 'fbn_storage_fees.view', 'wishlists.view']);
    }

    public function test_storage_fees_export_in_every_format_and_respects_status_filter(): void
    {
        $this->fee(FbnStorageFeeStatus::Paid, ['units_stored' => 777]);
        $this->fee(FbnStorageFeeStatus::Pending, ['units_stored' => 555]);

        $csv = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.fbn.storage-fees.index', ['export' => 'csv', 'status' => FbnStorageFeeStatus::Paid->value]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString($this->scenario->vendor->store_name, $csv);
        $this->assertStringContainsString('777', $csv);
        $this->assertStringNotContainsString('555', $csv);

        foreach (['excel', 'word', 'pdf'] as $format) {
            $this->actingAs($this->admin, 'admin')
                ->get(route('admin.fbn.storage-fees.index', ['export' => $format]))
                ->assertOk();
        }
    }

    public function test_inbound_export_lists_requests(): void
    {
        FbnInboundRequest::create([
            'request_number' => 'INB-EXPORT-1',
            'vendor_id' => $this->scenario->vendor->id,
            'vendor_listing_id' => $this->scenario->vendorListingFbn->id,
            'warehouse_id' => $this->scenario->platformWarehouse->id,
            'quantity_requested' => 10,
            'quantity_received' => 0,
            'status' => FbnInboundRequestStatus::Submitted,
        ]);

        $csv = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.fbn.inbound.index', ['export' => 'csv']))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('INB-EXPORT-1', $csv);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.fbn.inbound.index', ['export' => 'excel']))
            ->assertOk();
    }

    public function test_wishlist_export_and_pdf_print_view(): void
    {
        WishlistGroup::create([
            'customer_id' => $this->scenario->customer->id,
            'name' => 'Eid Gifts Export',
            'is_default' => false,
            'is_public' => true,
        ]);

        $csv = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.wishlist.index', ['export' => 'csv']))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('Eid Gifts Export', $csv);

        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.wishlist.index', ['export' => 'pdf']))
            ->assertOk();
        $this->assertStringContainsString('text/html', $response->headers->get('Content-Type'));
        $html = $response->streamedContent();
        $this->assertStringContainsString('Eid Gifts Export', $html);
        $this->assertStringContainsString('window.print()', $html);
    }

    public function test_index_pages_show_the_export_dropdown_with_pdf(): void
    {
        foreach (['admin.fbn.storage-fees.index', 'admin.fbn.inbound.index', 'admin.wishlist.index'] as $route) {
            $this->actingAs($this->admin, 'admin')
                ->get(route($route))
                ->assertOk()
                ->assertSee('export=pdf', false);
        }
    }

    public function test_export_requires_page_permission(): void
    {
        $other = Admin::factory()->create();

        $this->actingAs($other, 'admin')
            ->get(route('admin.wishlist.index', ['export' => 'csv']))
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function fee(FbnStorageFeeStatus $status, array $attributes = []): FbnStorageFee
    {
        return FbnStorageFee::create($attributes + [
            'vendor_id' => $this->scenario->vendor->id,
            'warehouse_inventory_id' => $this->scenario->vendorListingFbnInventory->id,
            'month' => now()->subMonths(random_int(1, 120))->startOfMonth()->toDateString(),
            'units_stored' => 4,
            'rate_per_unit' => 100,
            'total_fee' => 12.5,
            'currency' => 'AED',
            'status' => $status,
        ]);
    }
}
