<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\VendorAdmin;
use App\Models\VendorDocumentCountryRequirement;
use App\Models\VendorDocumentType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * Client notes M2-8 / M2-32: admins can add and edit vendor document types, and a
 * newly added type appears on the vendor's profile documents tab.
 */
class VendorDocumentTypeManagementTest extends TestCase
{
    use RefreshDatabase;

    private MarketplaceScenario $scenario;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scenario = MarketplaceScenario::make()->build();

        foreach (['settings.view', 'settings.edit', 'vendors.assigned_only'] as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'admin']);
        }
        $this->admin = Admin::factory()->create();
        $this->admin->givePermissionTo(['settings.view', 'settings.edit']);
    }

    public function test_index_modal_fields_match_the_ids_the_script_uses(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.vendor-document-types.index'))
            ->assertOk()
            ->assertSee('id="dt-code"', false)
            ->assertSee('id="dt-name-en"', false)
            ->assertSee('id="dt-name-ar"', false)
            ->assertSee('id="dt-sort-order"', false)
            ->assertSee('id="dt-max-file-size-kb"', false)
            ->assertSee("getElementById('dt-code')", false);
    }

    public function test_admin_creates_a_type_that_vendors_then_see_on_their_documents_tab(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.vendor-document-types.store'), [
                'code' => 'municipality_permit',
                'name_en' => 'Municipality Permit',
                'name_ar' => 'تصريح البلدية',
                'accepted_file_types' => ['pdf'],
                'max_file_size_kb' => 2048,
                'requires_expiry_date' => 1,
                'sort_order' => 3,
            ])
            ->assertCreated();

        $type = VendorDocumentType::where('code', 'municipality_permit')->sole();
        $this->assertTrue($type->is_active);
        $this->assertTrue(VendorDocumentCountryRequirement::where('vendor_document_type_id', $type->id)
            ->where('country_id', $this->scenario->country->id)
            ->where('requirement_level', 'optional')
            ->exists());

        $vendorAdmin = VendorAdmin::create([
            'vendor_id' => $this->scenario->vendor->id,
            'name' => 'Owner',
            'email' => 'owner-'.Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'is_owner' => true,
            'is_active' => true,
        ]);

        $this->actingAs($vendorAdmin, 'vendor')
            ->get(route('partner.profile.index', ['tab' => 'documents']))
            ->assertOk()
            ->assertSee('Municipality Permit');
    }

    public function test_admin_updates_an_existing_type(): void
    {
        $type = VendorDocumentType::create([
            'code' => 'trade_license_x',
            'name_en' => 'Trade License',
            'name_ar' => 'رخصة تجارية',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($this->admin, 'admin')
            ->putJson(route('admin.vendor-document-types.update', $type), [
                'code' => 'trade_license_x',
                'name_en' => 'Commercial Trade License',
                'name_ar' => 'رخصة تجارية',
                'requires_expiry_date' => 0,
                'sort_order' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('code_changed', false);

        $this->assertSame('Commercial Trade License', $type->fresh()->name_en);
        $this->assertSame(2, (int) $type->fresh()->sort_order);
    }

    public function test_store_requires_settings_edit_permission(): void
    {
        $viewer = Admin::factory()->create();
        $viewer->givePermissionTo('settings.view');

        $this->actingAs($viewer, 'admin')
            ->postJson(route('admin.vendor-document-types.store'), [
                'code' => 'blocked', 'name_en' => 'Blocked', 'name_ar' => 'ممنوع',
            ])
            ->assertForbidden();
    }
}
