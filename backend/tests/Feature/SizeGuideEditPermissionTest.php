<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\SizeGuide;
use App\Models\Vendor;
use App\Models\VendorAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * Client note M2-27: the admin grants or withholds a vendor's permission to modify
 * the standard (abaya) size chart; without it the vendor can only use it as-is.
 */
class SizeGuideEditPermissionTest extends TestCase
{
    use RefreshDatabase;

    private MarketplaceScenario $s;

    protected function setUp(): void
    {
        parent::setUp();
        $this->s = MarketplaceScenario::make()->build();
    }

    private function owner(Vendor $vendor): VendorAdmin
    {
        $admin = VendorAdmin::create([
            'vendor_id' => $vendor->id, 'name' => 'V', 'email' => 'v-'.Str::random(8).'@example.test',
            'password' => bcrypt('password'), 'role' => 'owner', 'is_owner' => true, 'is_active' => true,
        ]);
        foreach (['listings.view', 'listings.edit'] as $name) {
            $admin->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'vendor']));
        }

        return $admin;
    }

    /**
     * @return array<string, mixed>
     */
    private function customPayload(): array
    {
        return [
            'name' => 'My abayas',
            'unit' => 'in',
            'columns' => json_encode([['key' => 'length', 'label_en' => 'Length', 'label_ar' => 'الطول', 'is_measurement' => true]]),
            'rows' => json_encode([['size_label' => 'XS', 'values' => ['length' => '999']]]),
        ];
    }

    public function test_vendors_may_edit_sizes_by_default(): void
    {
        $this->assertTrue($this->s->vendor->fresh()->can_edit_size_guides);

        $this->actingAs($this->owner($this->s->vendor), 'vendor')
            ->post(route('partner.size-guides.store'), $this->customPayload())
            ->assertRedirect();

        $guide = SizeGuide::where('vendor_id', $this->s->vendor->id)->with('rows')->sole();
        $this->assertSame('in', $guide->unit);
        $this->assertSame(['XS'], $guide->rows->pluck('size_label')->all());
    }

    public function test_locked_vendor_always_gets_the_standard_template_values(): void
    {
        $this->s->vendor->update(['can_edit_size_guides' => false]);
        $owner = $this->owner($this->s->vendor);
        $template = SizeGuide::abayaTemplate();

        $this->actingAs($owner, 'vendor')
            ->get(route('partner.size-guides.create'))
            ->assertOk()
            ->assertSee(__('partner.size_guides.sizes_locked_notice'));

        $this->actingAs($owner, 'vendor')
            ->post(route('partner.size-guides.store'), $this->customPayload())
            ->assertRedirect();

        $guide = SizeGuide::where('vendor_id', $this->s->vendor->id)->with('rows')->sole();
        $this->assertSame('My abayas', $guide->name);
        $this->assertSame($template['unit'], $guide->unit);
        $this->assertSame(array_column($template['columns'], 'key'), array_column($guide->columns, 'key'));
        $this->assertSame(array_column($template['rows'], 'size_label'), $guide->rows->pluck('size_label')->all());

        $this->actingAs($owner, 'vendor')
            ->put(route('partner.size-guides.update', $guide), $this->customPayload())
            ->assertRedirect();

        $this->assertSame(array_column($template['rows'], 'size_label'), $guide->fresh()->rows->pluck('size_label')->all());
    }

    public function test_admin_toggles_the_permission_from_the_vendor_profile(): void
    {
        foreach (['vendors.view', 'vendors.edit', 'vendors.assigned_only'] as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'admin']);
        }
        $admin = Admin::factory()->create();
        $admin->givePermissionTo(['vendors.view', 'vendors.edit']);
        $vendor = $this->s->vendor;

        $this->actingAs($admin, 'admin')
            ->get(route('admin.vendors.show', $vendor))
            ->assertOk()
            ->assertSee('name="can_edit_size_guides"', false);

        $this->actingAs($admin, 'admin')
            ->putJson(route('admin.vendors.update', $vendor), [
                'store_name' => $vendor->store_name,
                'store_slug' => $vendor->store_slug,
                'can_edit_size_guides' => '0',
            ])
            ->assertOk();

        $this->assertFalse($vendor->fresh()->can_edit_size_guides);
    }
}
