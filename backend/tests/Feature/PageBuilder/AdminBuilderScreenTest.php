<?php

namespace Tests\Feature\PageBuilder;

use App\Models\Category;
use App\Models\PageSection;
use App\Services\PageBuilder\Presets\HomePagePreset;
use App\Services\PageBuilder\SectionInstanceService;
use Illuminate\Support\Facades\Storage;

/**
 * The v2 builder screen at `admin/page-builder` and the small read endpoints its pickers rely on
 * (docs/page-builder-v2/SPEC.md §8).
 */
class AdminBuilderScreenTest extends PageBuilderV2TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_index_renders_the_v2_builder_with_its_bootstrap_data_for_a_manager(): void
    {
        $page = $this->homePage();

        $response = $this->actingAsAdmin()->get(route('admin.page-builder.index'))->assertOk();

        $response
            ->assertSee('id="pb2-app"', false)
            ->assertSee('window.PB2', false)
            ->assertSee($page->id, false)
            ->assertSee('"canManage":true', false)
            ->assertSee('id="pb2-publish"', false)
            ->assertSee('id="pb2-reset"', false)
            ->assertSee('id="pb2-new-page"', false)
            ->assertSee('id="create-page-modal"', false)
            ->assertSee('id="version-drawer"', false)
            ->assertSee(__('admin.page_builder.v2.ui.topbar.reset'))
            // The pre-v2 free-form editor is gone.
            ->assertDontSee('id="pb-editor"', false)
            ->assertDontSee('id="add-section-btn"', false);
    }

    public function test_index_hides_every_write_action_from_an_admin_who_can_only_view_pages(): void
    {
        $this->homePage();
        $viewer = $this->adminWith(['pages.view']);

        $this->actingAsAdmin($viewer)->get(route('admin.page-builder.index'))
            ->assertOk()
            ->assertSee('id="pb2-app"', false)
            ->assertSee('data-readonly="true"', false)
            ->assertSee('"canManage":false', false)
            ->assertSee('id="pb2-preview"', false)
            ->assertSee('id="pb2-history"', false)
            ->assertDontSee('id="pb2-publish"', false)
            ->assertDontSee('id="pb2-reset"', false)
            ->assertDontSee('id="pb2-new-page"', false)
            ->assertDontSee('id="pb2-delete-page"', false)
            ->assertDontSee('id="pb2-settings"', false)
            ->assertDontSee('id="create-page-modal"', false)
            ->assertDontSee('id="edit-page-modal"', false);
    }

    public function test_index_is_refused_without_the_pages_view_permission(): void
    {
        $outsider = $this->adminWith([]);

        $this->actingAsAdmin($outsider)->getJson(route('admin.page-builder.index'))->assertForbidden();
    }

    public function test_arabic_admins_get_the_builder_strings_in_arabic(): void
    {
        $this->actingAs($this->admin, 'admin')->withSession(['locale' => 'ar'])
            ->get(route('admin.page-builder.index'))
            ->assertOk()
            ->assertSee(__('admin.page_builder.v2.ui.topbar.reset', [], 'ar'))
            ->assertSee(__('admin.page_builder.v2.ui.structure.title', [], 'ar'));
    }

    public function test_reset_to_default_after_edits_returns_the_preset_sections_in_the_documented_order(): void
    {
        Storage::fake('public');
        $page = $this->homePage(['status' => 'draft', 'published_at' => null]);
        $preset = array_column(app(HomePagePreset::class)->sections(), 'template');

        $this->actingAsAdmin()->postJson(route('admin.page-builder.pages.reset-default', $page))->assertOk();

        // An admin then reorders, removes, adds and renames sections.
        $sections = PageSection::where('page_id', $page->id)->orderBy('position')->get();
        $this->postJson(route('admin.page-builder.pages.sections.reorder', $page), ['sections' => $sections->pluck('id')->reverse()->values()->all()])->assertOk();
        $this->deleteJson(route('admin.page-builder.sections.delete', $sections[1]))->assertOk();
        $this->deleteJson(route('admin.page-builder.sections.delete', $sections[5]))->assertOk();
        app(SectionInstanceService::class)->create($page, 'banner_duo', 0, $this->admin);
        $this->putJson(route('admin.page-builder.sections.update', $sections[0]), ['name_en' => 'My hero', 'settings' => ['spacing' => 'compact']])->assertOk();

        $response = $this->postJson(route('admin.page-builder.pages.reset-default', $page))->assertOk();

        $this->assertCount(20, $preset);
        $this->assertSame($preset, array_column($response->json('data.sections'), 'template'));
        $this->assertSame(
            $preset,
            PageSection::where('page_id', $page->id)->orderBy('position')->pluck('template_key')->all(),
        );
        $this->assertSame(0, PageSection::where('page_id', $page->id)->where('name_en', 'My hero')->count());
        $this->assertTrue(collect($response->json('data.sections'))->every(fn (array $section) => $section['is_visible']));
        $this->assertTrue($response->json('data.page.can_reset_default'));
    }

    public function test_picker_search_results_carry_the_storefront_path_the_link_field_stores(): void
    {
        $category = Category::factory()->create(['name_en' => 'Zeta phones', 'slug' => 'zeta-phones']);

        $result = collect($this->actingAsAdmin()->getJson(route('admin.page-builder.search.categories', ['q' => 'Zeta']))->assertOk()->json('results'))
            ->firstWhere('id', $category->id);

        $this->assertSame('/zeta-phones', $result['path']);
        $this->assertSame('Zeta phones', $result['text']);
    }

    public function test_banner_search_lists_banners_of_the_page_country_for_the_banner_field(): void
    {
        Storage::fake('public');
        $page = $this->homePage();
        $this->actingAsAdmin()->postJson(route('admin.page-builder.pages.reset-default', $page))->assertOk();

        $results = $this->getJson(route('admin.page-builder.search.banners', ['q' => 'Home side', 'country_id' => $this->country->id]))
            ->assertOk()
            ->json('results');

        $this->assertCount(1, $results);
        $this->assertSame('Home side banner (default)', $results[0]['text']);
        $this->assertNotEmpty($results[0]['image_url']);

        $this->getJson(route('admin.page-builder.search.banners', ['q' => 'no such banner']))->assertOk()->assertJsonCount(0, 'results');
    }

    public function test_structure_names_the_records_picked_in_single_picker_fields(): void
    {
        $page = $this->homePage();
        $category = Category::factory()->create(['name_en' => 'Zeta phones', 'slug' => 'zeta-phones']);
        $section = app(SectionInstanceService::class)->create($page, 'product_carousel', null, $this->admin);
        $block = $section->blocks()->sole();

        $this->actingAsAdmin()->postJson(route('admin.page-builder.blocks.content', $block), [
            'config' => ['source' => 'category', 'category_id' => $category->id],
        ])->assertOk()->assertJsonPath('data.block.config_labels.category_id', 'Zeta phones');

        $this->getJson(route('admin.page-builder.pages.structure', $page))
            ->assertOk()
            ->assertJsonPath('data.sections.0.slots.0.config_labels.category_id', 'Zeta phones');
    }
}
