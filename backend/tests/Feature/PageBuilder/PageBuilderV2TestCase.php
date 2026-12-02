<?php

namespace Tests\Feature\PageBuilder;

use App\Models\AdImageItem;
use App\Models\Admin;
use App\Models\Country;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PageSection;
use App\Models\SliderSlide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Shared fixtures for the Page Builder v2 tests (docs/page-builder-v2/SPEC.md).
 */
abstract class PageBuilderV2TestCase extends TestCase
{
    use RefreshDatabase;

    protected Country $country;

    protected Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->country = Country::factory()->create(['site_code' => 'uae', 'iso_code_2' => 'AE', 'is_active' => true]);
        $this->admin = $this->adminWith(['pages.view', 'pages.manage']);
    }

    /**
     * @param  list<string>  $permissions
     */
    protected function adminWith(array $permissions): Admin
    {
        // `vendors.assigned_only` is looked up on every admin request (ScopeAdminToAssignedVendor).
        foreach (['vendors.assigned_only', ...$permissions] as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'admin']);
        }
        $role = Role::firstOrCreate(['name' => 'pb_'.Str::random(8), 'guard_name' => 'admin']);
        $role->givePermissionTo($permissions);

        $admin = Admin::factory()->create();
        $admin->assignRole($role);

        return $admin;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function homePage(array $attributes = []): Page
    {
        return Page::create($attributes + [
            'country_id' => $this->country->id,
            'page_type' => 'home',
            'name' => 'Home',
            'slug' => 'home-'.Str::random(6),
            'status' => 'published',
            'published_at' => now(),
            'version' => 1,
            'is_default' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function legacySection(Page $page, int $position, array $attributes = []): PageSection
    {
        return PageSection::create($attributes + [
            'page_id' => $page->id,
            'name' => 'Section '.$position,
            'name_en' => 'Section '.$position,
            'position' => $position,
            'is_visible' => true,
            'layout' => 'stack',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function block(Page $page, ?PageSection $section, string $type, int $position = 0, array $attributes = []): PageBlock
    {
        return PageBlock::create($attributes + [
            'page_id' => $page->id,
            'section_id' => $section?->id,
            'column_index' => 0,
            'block_type' => $type,
            'position' => $position,
            'config' => [],
            'is_visible' => true,
            'device_target' => 'all',
            'audience' => 'all',
            'cache_ttl_seconds' => 60,
            'created_by_admin_id' => $this->admin->id,
        ]);
    }

    protected function slide(PageBlock $block, int $position, string $title = 'Slide'): SliderSlide
    {
        return SliderSlide::create(['page_block_id' => $block->id, 'position' => $position, 'title_en' => $title, 'is_active' => true]);
    }

    protected function adImage(PageBlock $block, int $position, string $title = 'Tile'): AdImageItem
    {
        return AdImageItem::create(['page_block_id' => $block->id, 'position' => $position, 'title_en' => $title, 'is_active' => true]);
    }

    protected function actingAsAdmin(?Admin $admin = null): static
    {
        return $this->actingAs($admin ?? $this->admin, 'admin')->withSession(['locale' => 'en']);
    }
}
