<?php

namespace Tests\Feature\BrandRequests;

use App\Enums\BrandRequestStatus;
use App\Models\Admin;
use App\Models\Brand;
use App\Models\BrandRequest;
use App\Models\VendorAdmin;
use App\Notifications\BrandRequestReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * Vendor submits a brand request from the partner panel; admin approves or rejects it.
 */
class BrandRequestFlowTest extends TestCase
{
    use RefreshDatabase;

    private MarketplaceScenario $s;

    private VendorAdmin $vendorAdmin;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Notification::fake();

        $this->s = MarketplaceScenario::make()->build();
        $this->s->vendor->forceFill(['onboarding_completed_at' => now()])->save();

        $this->vendorAdmin = VendorAdmin::create([
            'vendor_id' => $this->s->vendor->id, 'name' => 'Vendor User', 'email' => 'v-'.Str::random(8).'@example.test',
            'password' => bcrypt('password'), 'role' => 'owner', 'is_owner' => true, 'is_active' => true,
        ]);
        foreach (['listings.view', 'listings.create'] as $permission) {
            $this->vendorAdmin->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'vendor']));
        }

        Permission::firstOrCreate(['name' => 'vendors.assigned_only', 'guard_name' => 'admin']);
        $this->admin = Admin::factory()->create();
        foreach (['brand_requests.view', 'brand_requests.review'] as $permission) {
            $this->admin->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'admin']));
        }
    }

    public function test_vendor_submits_and_admin_approval_creates_brand_with_logo(): void
    {
        $this->actingAs($this->vendorAdmin, 'vendor')
            ->post(route('partner.brand-requests.store'), [
                'name_en' => 'Zephyr Audio',
                'name_ar' => 'زفير أوديو',
                'website' => 'https://zephyr.example',
                'logo' => UploadedFile::fake()->image('logo.png'),
            ])
            ->assertRedirect(route('partner.brand-requests.index'));

        $brandRequest = BrandRequest::query()->where('name_en', 'Zephyr Audio')->firstOrFail();
        $this->assertSame($this->s->vendor->id, $brandRequest->vendor_id);
        $this->assertTrue($brandRequest->isPending());

        $this->actingAs($this->vendorAdmin, 'vendor')
            ->get(route('partner.brand-requests.index'))
            ->assertOk()
            ->assertSee('Zephyr Audio');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.brand-requests.index'))
            ->assertOk()
            ->assertSee('Zephyr Audio');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.brand-requests.approve', $brandRequest->id))
            ->assertRedirect();

        $brandRequest->refresh();
        $brand = Brand::query()->where('name_en', 'Zephyr Audio')->firstOrFail();
        $this->assertSame(BrandRequestStatus::Approved, $brandRequest->status);
        $this->assertSame($brand->id, $brandRequest->brand_id);
        $this->assertSame($this->admin->id, $brandRequest->reviewed_by_admin_id);
        $this->assertSame('زفير أوديو', $brand->name_ar);
        $this->assertSame('zephyr-audio', $brand->slug);
        $this->assertNotNull($brand->logo_media_id);
        Storage::disk('public')->assertExists($brand->logo_media_id);

        Notification::assertSentTo($this->vendorAdmin, BrandRequestReviewed::class,
            fn (BrandRequestReviewed $n) => $n->notificationType() === 'brand_request_approved');

        // Reviewed requests cannot be approved again.
        $this->actingAs($this->admin, 'admin')->post(route('admin.brand-requests.approve', $brandRequest->id));
        $this->assertSame(1, Brand::query()->where('name_en', 'Zephyr Audio')->count());
    }

    public function test_approval_links_existing_brand_instead_of_duplicating(): void
    {
        $brandRequest = BrandRequest::factory()->create([
            'vendor_id' => $this->s->vendor->id,
            'name_en' => strtoupper($this->s->brand->name_en),
        ]);
        $brandCount = Brand::query()->count();

        $this->actingAs($this->admin, 'admin')->post(route('admin.brand-requests.approve', $brandRequest->id));

        $this->assertSame($this->s->brand->id, $brandRequest->fresh()->brand_id);
        $this->assertSame($brandCount, Brand::query()->count());
    }

    public function test_admin_rejects_with_reason_and_vendor_is_notified(): void
    {
        $brandRequest = BrandRequest::factory()->create(['vendor_id' => $this->s->vendor->id]);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.brand-requests.reject', $brandRequest->id), ['rejection_reason' => 'short'])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.brand-requests.reject', $brandRequest->id), ['rejection_reason' => 'Not an authorised distributor of this brand.'])
            ->assertRedirect();

        $brandRequest->refresh();
        $this->assertSame(BrandRequestStatus::Rejected, $brandRequest->status);
        $this->assertSame('Not an authorised distributor of this brand.', $brandRequest->rejection_reason);
        $this->assertNull($brandRequest->brand_id);
        $this->assertFalse(Brand::query()->where('name_en', $brandRequest->name_en)->exists());

        Notification::assertSentTo($this->vendorAdmin, BrandRequestReviewed::class,
            fn (BrandRequestReviewed $n) => $n->notificationType() === 'brand_request_rejected');
    }

    public function test_admin_without_permission_cannot_review(): void
    {
        $brandRequest = BrandRequest::factory()->create(['vendor_id' => $this->s->vendor->id]);
        $viewer = Admin::factory()->create();

        $this->actingAs($viewer, 'admin')
            ->post(route('admin.brand-requests.approve', $brandRequest->id))
            ->assertForbidden();
    }
}
