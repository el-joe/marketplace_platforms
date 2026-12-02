<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Brand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Client note M2-24: the brand logo is uploaded in the create form and saved
 * in one step (no "save the brand first" round trip).
 */
class BrandCreateWithLogoTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['brands.view', 'brands.create', 'brands.edit'] as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'admin']);
        }
        $this->admin = Admin::factory()->create();
        $this->admin->givePermissionTo(['brands.view', 'brands.create']);
    }

    public function test_create_form_offers_logo_upload(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.brands.create'))
            ->assertOk()
            ->assertSee('name="logo"', false)
            ->assertSee('multipart/form-data', false);
    }

    public function test_brand_is_created_with_its_logo_in_one_request(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.brands.store'), [
                'name_en' => 'Logo Brand',
                'name_ar' => 'علامة بشعار',
                'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
            ]);

        $brand = Brand::where('name_en', 'Logo Brand')->firstOrFail();
        $response->assertRedirect(route('admin.brands.edit', $brand->id));

        $this->assertNotNull($brand->logo_media_id);
        $this->assertStringStartsWith('brands/'.$brand->id.'/logo_', $brand->logo_media_id);
        Storage::disk('public')->assertExists($brand->logo_media_id);
    }

    public function test_brand_can_still_be_created_without_a_logo(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.brands.store'), ['name_en' => 'Plain Brand', 'name_ar' => 'علامة'])
            ->assertRedirect();

        $this->assertNull(Brand::where('name_en', 'Plain Brand')->value('logo_media_id'));
    }

    public function test_non_image_logo_is_rejected(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.brands.store'), [
                'name_en' => 'Bad Logo',
                'name_ar' => 'شعار سيء',
                'logo' => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors('logo');

        $this->assertDatabaseMissing('brands', ['name_en' => 'Bad Logo']);
    }
}
