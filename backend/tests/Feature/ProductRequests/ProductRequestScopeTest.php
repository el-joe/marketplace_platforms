<?php

namespace Tests\Feature\ProductRequests;

use App\Models\Admin;
use App\Models\Category;
use App\Models\ProductCategoryPlacement;
use App\Models\ProductImage;
use App\Models\ProductRequest;
use App\Models\VendorAdmin;
use App\Services\Catalog\ProductRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * Client item 13: the requester picks a product section (General / Global); approval places the
 * product in that section when its primary category is not flagged for it.
 */
class ProductRequestScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_request_is_validated_by_scope_and_approval_creates_global_placement(): void
    {
        Storage::fake('public');
        Notification::fake();
        $s = MarketplaceScenario::make()->build();
        $s->vendor->forceFill(['onboarding_completed_at' => now()])->save();
        $s->category->forceFill(['in_general' => true, 'in_global' => false, 'in_nawy_options' => false])->save();
        $globalCategory = Category::factory()->create(['is_active' => true, 'in_general' => false, 'in_global' => true, 'in_nawy_options' => false]);

        $vendorAdmin = VendorAdmin::create([
            'vendor_id' => $s->vendor->id, 'name' => 'Vendor User', 'email' => 'v-'.Str::random(8).'@example.test',
            'password' => bcrypt('password'), 'role' => 'owner', 'is_owner' => true, 'is_active' => true,
        ]);
        foreach (['listings.view', 'listings.create'] as $permission) {
            $vendorAdmin->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'vendor']));
        }

        $payload = fn (string $categoryId) => [
            'name_en' => 'Imported Kettle', 'name_ar' => 'غلاية مستوردة', 'category_scope' => Category::SCOPE_GLOBAL,
            'category_id' => $categoryId,
            'description_en' => '<p>An imported stainless steel electric kettle with a 1.7 litre capacity.</p>',
            'images' => [ProductImage::query()->create(['path' => ProductRequest::uploadDirectoryFor($vendorAdmin).'/front-'.Str::random(6).'.jpg', 'disk' => 'public', 'position' => 0, 'is_primary' => false])->id],
        ];

        $this->actingAs($vendorAdmin, 'vendor')
            ->post(route('partner.product-requests.store'), $payload($s->category->id))
            ->assertSessionHasErrors('category_id');

        $this->actingAs($vendorAdmin, 'vendor')
            ->post(route('partner.product-requests.store'), $payload($globalCategory->id))
            ->assertSessionHasNoErrors();

        $productRequest = ProductRequest::query()->where('name_en', 'Imported Kettle')->sole();
        $this->assertSame(Category::SCOPE_GLOBAL, $productRequest->category_scope);

        // The admin files the product under a general-only primary category.
        DB::transaction(fn () => app(ProductRequestService::class)->markApproved($productRequest, $s->product, Admin::factory()->create()));

        $this->assertDatabaseHas('product_category_placements', [
            'product_id' => $s->product->id,
            'category_id' => $globalCategory->id,
            'scope' => Category::SCOPE_GLOBAL,
        ]);
        $this->assertSame(1, ProductCategoryPlacement::where('product_id', $s->product->id)->count());
    }
}
