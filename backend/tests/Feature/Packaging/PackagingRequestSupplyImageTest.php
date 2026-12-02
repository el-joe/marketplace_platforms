<?php

namespace Tests\Feature\Packaging;

use App\Models\Admin;
use App\Models\PackagingSupply;
use App\Models\PackagingSupplyRequest;
use App\Models\PackagingSupplyRequestItem;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Client note M1-6: the admin packaging supply requests show the requested
 * supply's image with the request data (list + detail).
 */
class PackagingRequestSupplyImageTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private PackagingSupplyRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['packaging.manage', 'vendors.assigned_only'] as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'admin']);
        }
        $this->admin = Admin::factory()->create();
        $this->admin->givePermissionTo('packaging.manage');

        $supply = PackagingSupply::factory()->create(['image_path' => 'packaging-supplies/box-photo.png']);
        $this->request = PackagingSupplyRequest::create([
            'request_number' => 'PKG-IMG-1',
            'vendor_id' => Vendor::factory()->create()->id,
            'status' => 'pending',
            'total_cost' => 1,
            'delivery_fee' => 0,
            'currency' => 'OMR',
        ]);
        PackagingSupplyRequestItem::create([
            'request_id' => $this->request->id,
            'packaging_supply_id' => $supply->id,
            'quantity' => 2,
            'unit_cost' => 1,
            'line_total' => 2,
        ]);
    }

    public function test_detail_page_shows_the_supply_image(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.packaging.requests.show', $this->request))
            ->assertOk()
            ->assertSee('packaging-supplies/box-photo.png', false);
    }

    public function test_requests_datatable_shows_supply_thumbnails(): void
    {
        $row = $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.packaging.requests.datatable'), ['draw' => 1, 'start' => 0, 'length' => 10])
            ->assertOk()
            ->json('data.0');

        $this->assertStringContainsString('packaging-supplies/box-photo.png', $row['items_count']);
    }
}
