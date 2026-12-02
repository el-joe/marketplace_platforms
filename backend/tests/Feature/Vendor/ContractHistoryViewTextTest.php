<?php

namespace Tests\Feature\Vendor;

use App\Models\Admin;
use App\Models\ClassifiedContractTemplate;
use App\Models\Vendor;
use App\Models\VendorAdmin;
use App\Models\VendorContract;
use App\Services\Vendor\CategoryContractService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * Client note M2-26: contract history has a "View contract text" button that opens
 * the exact signed version; the text is not shown inline in the history table.
 */
class ContractHistoryViewTextTest extends TestCase
{
    use RefreshDatabase;

    private MarketplaceScenario $scenario;

    private VendorAdmin $owner;

    private VendorContract $contract;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['vendors.assigned_only', 'vendors.view'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'admin']);
        }

        $this->scenario = MarketplaceScenario::make()->build();
        $this->scenario->vendor->update(['global_status' => 'active', 'onboarding_completed_at' => now(), 'vendor_type' => 'product_vendor']);

        $template = ClassifiedContractTemplate::create([
            'name' => 'Product terms',
            'category_scope' => 'product',
            'version' => 1,
            'content_en' => 'EN {{vendor.store_name}} signed by {{vendor.signer_name}} v{{contract.version}}',
            'content_ar' => 'AR {{vendor.store_name}} وقّعه {{vendor.signer_name}} v{{contract.version}}',
            'is_active' => true,
            'is_published' => true,
            'variables_schema' => ClassifiedContractTemplate::variableKeys(),
            'created_by_admin_id' => Admin::factory()->create()->id,
        ]);
        $this->scenario->category->update(['contract_template_id' => $template->id]);

        $this->owner = $this->vendorAdmin($this->scenario->vendor);
        $this->contract = app(CategoryContractService::class)->sign(
            $this->scenario->vendor, $this->owner, 'product', $this->scenario->category->id, 'en', 'Owner Name', '127.0.0.1', 'phpunit',
        );
    }

    private function vendorAdmin(Vendor $vendor): VendorAdmin
    {
        return VendorAdmin::create([
            'vendor_id' => $vendor->id, 'name' => 'Vendor Owner',
            'email' => 'owner-'.Str::random(6).'@example.test', 'password' => bcrypt('password'),
            'role' => 'owner', 'is_owner' => true, 'is_active' => true,
        ]);
    }

    public function test_partner_history_has_view_text_button_without_inline_text(): void
    {
        $this->actingAs($this->owner, 'vendor')
            ->get(route('partner.contracts.history'))
            ->assertOk()
            ->assertSee(__('partner.contracts.view_text'))
            ->assertSee(route('partner.contracts.signed', $this->contract), false)
            ->assertDontSee('signed by Owner Name');

        $this->actingAs($this->owner, 'vendor')
            ->get(route('partner.contracts.signed', $this->contract))
            ->assertOk()
            ->assertSee('signed by Owner Name');
    }

    public function test_other_vendor_cannot_open_the_signed_text(): void
    {
        $otherVendor = Vendor::factory()->create(['global_status' => 'active', 'onboarding_completed_at' => now()]);

        $this->actingAs($this->vendorAdmin($otherVendor), 'vendor')
            ->get(route('partner.contracts.signed', $this->contract))
            ->assertNotFound();
    }

    public function test_admin_opens_signed_text_from_vendor_contract_history(): void
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo('vendors.view');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.vendors.contracts.index', $this->scenario->vendor))
            ->assertOk()
            ->assertSee(route('admin.vendors.contracts.show', [$this->scenario->vendor, $this->contract]), false)
            ->assertDontSee('signed by Owner Name');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.vendors.contracts.show', [$this->scenario->vendor, $this->contract]))
            ->assertOk()
            ->assertSee('signed by Owner Name');

        $otherVendor = Vendor::factory()->create();
        $this->actingAs($admin, 'admin')
            ->get(route('admin.vendors.contracts.show', [$otherVendor, $this->contract]))
            ->assertNotFound();
    }

    public function test_admin_without_vendor_permission_cannot_open_signed_text(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin')
            ->get(route('admin.vendors.contracts.show', [$this->scenario->vendor, $this->contract]))
            ->assertForbidden();
    }
}
