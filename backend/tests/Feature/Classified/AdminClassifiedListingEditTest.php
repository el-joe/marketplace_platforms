<?php

namespace Tests\Feature\Classified;

use App\Models\Admin;
use App\Models\ClassifiedCategory;
use App\Models\ClassifiedListing;
use App\Models\Customer;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\Support\MarketplaceScenario;
use Tests\TestCase;

/**
 * Client item 22 (2026-12-09): admin translates classified ads and moves them to another category.
 */
class AdminClassifiedListingEditTest extends TestCase
{
    use RefreshDatabase;

    private ClassifiedListing $listing;

    private ClassifiedCategory $child;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);

        foreach (['classifieds.view', 'classifieds.manage', 'vendors.assigned_only'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'admin']);
        }

        $scenario = MarketplaceScenario::make()->build();
        $parent = ClassifiedCategory::factory()->create(['name_en' => 'Vehicles', 'name_ar' => 'مركبات']);
        $this->child = ClassifiedCategory::factory()->create(['name_en' => 'Cars', 'name_ar' => 'سيارات', 'parent_id' => $parent->id]);
        $other = ClassifiedCategory::factory()->create();

        $this->listing = ClassifiedListing::create([
            'listing_number' => 'CL-'.Str::upper(Str::random(8)), 'seller_type' => Customer::class,
            'seller_id' => $scenario->customer->id, 'classified_category_id' => $other->id,
            'country_id' => $scenario->country->id, 'listing_purpose' => 'sale', 'title_en' => 'Ad', 'title_ar' => 'إعلان',
            'price' => 10, 'currency' => 'AED', 'price_negotiable' => false, 'status' => 'pending_review',
        ]);
    }

    private function admin(array $permissions): Admin
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo($permissions);

        return $admin;
    }

    public function test_admin_with_manage_permission_translates_and_recategorizes(): void
    {
        $admin = $this->admin(['classifieds.view', 'classifieds.manage']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.classifieds.listings.edit', $this->listing))
            ->assertOk()
            ->assertSee($this->child->parent->name.' › '.$this->child->name);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.classifieds.listings.update', $this->listing), [
                'title_en' => 'Toyota Camry 2020',
                'title_ar' => 'تويوتا كامري 2020',
                'description_en' => 'Clean car',
                'description_ar' => 'سيارة نظيفة',
                'classified_category_id' => $this->child->id,
            ])
            ->assertRedirect(route('admin.classifieds.listings.show', $this->listing));

        $this->listing->refresh();
        $this->assertSame('تويوتا كامري 2020', $this->listing->title_ar);
        $this->assertSame('سيارة نظيفة', $this->listing->description_ar);
        $this->assertSame($this->child->id, $this->listing->classified_category_id);
    }

    public function test_view_only_admin_cannot_edit(): void
    {
        $this->actingAs($this->admin(['classifieds.view']), 'admin')
            ->put(route('admin.classifieds.listings.update', $this->listing), [
                'title_en' => 'X', 'title_ar' => 'س', 'classified_category_id' => $this->child->id,
            ])
            ->assertForbidden();

        $this->assertSame('Ad', $this->listing->refresh()->title_en);
    }
}
