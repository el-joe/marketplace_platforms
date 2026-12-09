<?php

namespace Tests\Feature\ProductRequests;

use App\Enums\ProductRequestStatus;
use App\Models\Admin;
use App\Models\Category;
use App\Models\MarketerAdmin;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductRequest;
use App\Models\VendorAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * Client item 14: vendors and marketers submit the admin product form (variants, specifications,
 * highlights, images) as a product request; admin approval creates the product from it.
 */
class ProductRequestFullFormTest extends TestCase
{
    use RefreshDatabase;

    private MarketplaceScenario $s;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Notification::fake();

        $this->s = MarketplaceScenario::make()->build();
        $this->s->vendor->forceFill(['onboarding_completed_at' => now()])->save();
        $this->s->marketer->forceFill(['onboarding_completed_at' => now()])->save();
        $this->s->category->forceFill(['is_active' => true, 'in_general' => true, 'in_global' => false, 'in_nawy_options' => false])->save();
    }

    private function vendorAdmin(): VendorAdmin
    {
        $vendorAdmin = VendorAdmin::create([
            'vendor_id' => $this->s->vendor->id, 'name' => 'Vendor User', 'email' => 'v-'.Str::random(8).'@example.test',
            'password' => bcrypt('password'), 'role' => 'owner', 'is_owner' => true, 'is_active' => true,
        ]);
        foreach (['listings.view', 'listings.create'] as $permission) {
            $vendorAdmin->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'vendor']));
        }

        return $vendorAdmin;
    }

    private function marketerAdmin(): MarketerAdmin
    {
        return MarketerAdmin::create([
            'marketer_id' => $this->s->marketer->id, 'name' => 'Marketer User', 'email' => 'm-'.Str::random(8).'@example.test',
            'password' => bcrypt('password'), 'is_owner' => true, 'is_active' => true,
        ]);
    }

    private function reviewer(): Admin
    {
        Permission::firstOrCreate(['name' => 'vendors.assigned_only', 'guard_name' => 'admin']);
        $permissions = ['product_requests.view', 'product_requests.review', 'products.create'];
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'admin']);
        }
        $admin = Admin::factory()->create();
        $admin->givePermissionTo($permissions);

        return $admin;
    }

    /**
     * @return list<string>
     */
    private function upload(string $panel, string $guard, VendorAdmin|MarketerAdmin $user, int $count): array
    {
        $files = array_map(fn (int $i) => UploadedFile::fake()->image("photo-{$i}.jpg"), range(1, $count));

        return $this->actingAs($user, $guard)
            ->postJson(route($panel.'.product-requests.upload-image'), ['images' => $files])
            ->assertOk()
            ->json('ids');
    }

    /**
     * @return array<string, mixed>
     */
    private function fullForm(array $imageIds, array $variantImageIds = [], array $overrides = []): array
    {
        return array_merge([
            'name_en' => 'Trail Running Shoe',
            'name_ar' => 'حذاء جري للمسارات',
            'category_scope' => Category::SCOPE_GENERAL,
            'category_id' => $this->s->category->id,
            'brand_id' => $this->s->brand->id,
            'model_number' => 'TR-200',
            'description_en' => '<p>Light trail shoe.</p><script>alert(1)</script>',
            'description_ar' => '<p>حذاء خفيف.</p>',
            'short_desc_en' => 'Light and grippy.',
            'short_desc_ar' => 'خفيف وثابت.',
            'is_hazardous' => '0',
            'is_age_restricted' => '0',
            'has_variants' => '1',
            'variants' => [
                ['variant_name' => 'Red / 42', 'variant_name_ar' => 'أحمر / 42', 'sku' => '', 'barcode' => '', 'weight_grams' => '450', 'is_default' => '1', 'is_active' => '1', 'image_ids' => $variantImageIds],
                ['variant_name' => 'Blue / 43', 'variant_name_ar' => 'أزرق / 43', 'sku' => '', 'barcode' => '', 'weight_grams' => '460', 'is_default' => '0', 'is_active' => '1'],
            ],
            'specifications' => [
                ['key_en' => 'Material', 'key_ar' => 'المادة', 'value_en' => 'Mesh', 'value_ar' => 'شبك'],
            ],
            'highlights' => [
                ['text_en' => 'Waterproof', 'text_ar' => 'مقاوم للماء'],
            ],
            'notes' => 'Please list under running.',
            'images' => $imageIds,
        ], $overrides);
    }

    public function test_vendor_full_form_is_stored_as_payload_and_approval_creates_the_product(): void
    {
        $vendorAdmin = $this->vendorAdmin();
        $this->actingAs($vendorAdmin, 'vendor')->get(route('partner.product-requests.create'))->assertOk();

        $imageIds = $this->upload('partner', 'vendor', $vendorAdmin, 2);
        $variantImageIds = $this->upload('partner', 'vendor', $vendorAdmin, 1);

        $this->actingAs($vendorAdmin, 'vendor')
            ->post(route('partner.product-requests.store'), $this->fullForm($imageIds, $variantImageIds))
            ->assertSessionHasNoErrors();

        $productRequest = ProductRequest::sole();
        $this->assertSame(ProductRequestStatus::Pending, $productRequest->status);
        $this->assertSame('Light trail shoe.', $productRequest->description);
        $this->assertCount(2, $productRequest->images);
        $this->assertCount(2, $productRequest->payload['variants']);
        $this->assertSame('Mesh', $productRequest->payload['specifications'][0]['value_en']);
        $this->assertStringNotContainsString('<script', $productRequest->payload['description_en']);
        $this->assertSame($imageIds, $productRequest->payload['images']);

        $this->actingAs($this->reviewer(), 'admin')
            ->post(route('admin.product-requests.create-product', $productRequest->id), ['status' => 'active'])
            ->assertRedirect(route('admin.product-requests.show', $productRequest->id))
            ->assertSessionHas('success');

        $productRequest->refresh();
        $product = Product::query()->where('name_en', 'Trail Running Shoe')->sole();
        $this->assertSame(ProductRequestStatus::Approved, $productRequest->status);
        $this->assertSame($product->id, $productRequest->product_id);
        $this->assertSame('active', $product->status->value ?? $product->status);
        $this->assertSame($this->s->category->id, $product->category_id);
        $this->assertTrue((bool) $product->has_variants);
        $this->assertSame(['Red / 42', 'Blue / 43'], $product->variants()->orderBy('position')->pluck('variant_name')->all());
        $this->assertDatabaseHas('product_specifications', ['product_id' => $product->id, 'key_en' => 'Material', 'value_ar' => 'شبك']);
        $this->assertDatabaseHas('product_highlights', ['product_id' => $product->id, 'text_en' => 'Waterproof']);
        $this->assertSame(3, ProductImage::query()->where('product_id', $product->id)->count());
        $this->assertSame(1, ProductImage::query()->whereKey($variantImageIds)->whereNotNull('product_variant_id')->count());
    }

    public function test_marketer_full_form_request_is_approved_into_a_product(): void
    {
        $marketerAdmin = $this->marketerAdmin();
        $this->actingAs($marketerAdmin, 'marketer')->get(route('marketer.product-requests.create'))->assertOk();

        $imageIds = $this->upload('marketer', 'marketer', $marketerAdmin, 1);

        $this->actingAs($marketerAdmin, 'marketer')
            ->post(route('marketer.product-requests.store'), $this->fullForm($imageIds, overrides: ['has_variants' => '0', 'variants' => []]))
            ->assertSessionHasNoErrors();

        $productRequest = ProductRequest::sole();
        $this->assertSame($this->s->marketer->id, $productRequest->marketer_id);

        $this->actingAs($this->reviewer(), 'admin')
            ->post(route('admin.product-requests.create-product', $productRequest->id), ['status' => 'draft'])
            ->assertSessionHas('success');

        $product = $productRequest->fresh()->product;
        $this->assertNotNull($product);
        $this->assertSame(1, $product->variants()->count());
    }

    public function test_vendor_cannot_pick_a_nawy_options_only_category_or_delete_another_teams_image(): void
    {
        $vendorAdmin = $this->vendorAdmin();
        $nawyOnly = Category::factory()->create(['is_active' => true, 'in_general' => false, 'in_global' => false, 'in_nawy_options' => true]);
        $imageIds = $this->upload('partner', 'vendor', $vendorAdmin, 1);

        $this->actingAs($vendorAdmin, 'vendor')
            ->get(route('partner.product-requests.create'))
            ->assertOk()
            ->assertDontSee($nawyOnly->id);

        $this->actingAs($vendorAdmin, 'vendor')
            ->post(route('partner.product-requests.store'), $this->fullForm($imageIds, overrides: ['category_id' => $nawyOnly->id]))
            ->assertSessionHasErrors('category_id');
        $this->assertSame(0, ProductRequest::count());

        $marketerImageId = $this->upload('marketer', 'marketer', $this->marketerAdmin(), 1)[0];
        $this->actingAs($vendorAdmin, 'vendor')
            ->deleteJson(route('partner.product-requests.delete-image', $marketerImageId))
            ->assertNotFound();
        $this->assertDatabaseHas('product_images', ['id' => $marketerImageId]);
    }

    public function test_vendor_edits_a_rejected_request_and_it_goes_back_to_pending(): void
    {
        $vendorAdmin = $this->vendorAdmin();
        $imageIds = $this->upload('partner', 'vendor', $vendorAdmin, 1);
        $this->actingAs($vendorAdmin, 'vendor')->post(route('partner.product-requests.store'), $this->fullForm($imageIds));
        $productRequest = ProductRequest::sole();
        $productRequest->update(['status' => ProductRequestStatus::Rejected, 'rejection_reason' => 'Add the colour names.']);

        $this->actingAs($vendorAdmin, 'vendor')
            ->get(route('partner.product-requests.edit', $productRequest->id))
            ->assertOk()
            ->assertSee('Trail Running Shoe')
            ->assertSee('Mesh');

        $this->actingAs($vendorAdmin, 'vendor')
            ->put(route('partner.product-requests.update', $productRequest->id), $this->fullForm($imageIds, overrides: ['name_en' => 'Trail Running Shoe V2']))
            ->assertRedirect(route('partner.product-requests.show', $productRequest->id))
            ->assertSessionHasNoErrors();

        $productRequest->refresh();
        $this->assertSame(ProductRequestStatus::Pending, $productRequest->status);
        $this->assertNull($productRequest->rejection_reason);
        $this->assertSame('Trail Running Shoe V2', $productRequest->name_en);
        $this->assertSame('Trail Running Shoe V2', $productRequest->payload['name_en']);
    }
}
