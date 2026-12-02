<?php

namespace Tests\Feature\PageBuilder;

use App\Models\AdImageItem;
use App\Models\Brand;
use App\Models\File;
use App\Models\PageBlock;
use App\Models\PageBlockBrand;
use App\Models\PageSection;
use App\Models\SliderSlide;
use App\Services\PageBuilder\SectionInstanceService;

/**
 * SPEC §8: admin JSON endpoints for section instances and block content.
 */
class SectionInstanceEndpointsTest extends PageBuilderV2TestCase
{
    private function sections(): SectionInstanceService
    {
        return app(SectionInstanceService::class);
    }

    private function file(): File
    {
        return File::create(['key' => 'pb/'.uniqid().'.webp', 'path' => 'pb/'.uniqid().'.webp', 'storage_type' => 'public', 'file_type' => 'ad_image', 'size' => 10]);
    }

    public function test_library_lists_templates_with_layouts_and_schemas_in_the_admin_language(): void
    {
        $response = $this->actingAsAdmin()->getJson(route('admin.page-builder.templates'))->assertOk();

        $templates = collect($response->json('data.templates'))->keyBy('key');
        $this->assertCount(35, $templates);

        $hero = $templates['hero_side_stack'];
        $this->assertSame('Hero + two stacked tiles', $hero['name']);
        $this->assertSame('hero', $hero['category']);
        $this->assertSame(3, $hero['block_count']);
        $this->assertSame(['desktop', 'tablet', 'mobile'], array_keys($hero['layout']));
        $this->assertSame(['slider', 'tiles'], array_column($hero['slots'], 'key'));
        $this->assertSame(2, $hero['slots'][1]['fixed_items']);
        $this->assertSame('ad_images', $hero['slots'][1]['item_store']);
        $this->assertSame(['file_id_en', 'file_id_ar', 'mobile_file_id_en', 'mobile_file_id_ar'], array_values($hero['slots'][1]['item_fields'][0]['keys']));
        $this->assertSame('Image', $hero['slots'][1]['item_fields'][0]['label']);
        $this->assertTrue($templates['legacy_stack']['is_legacy']);

        $this->withSession(['locale' => 'ar'])->getJson(route('admin.page-builder.templates'))
            ->assertOk()
            ->assertJsonPath('data.templates.0.name', 'سلايدر رئيسي');
    }

    public function test_adding_a_section_creates_one_block_per_slot_with_fixed_items_hidden_on_a_published_page(): void
    {
        $page = $this->homePage();
        $existing = $this->sections()->create($page, 'divider', null, $this->admin);

        $response = $this->actingAsAdmin()
            ->postJson(route('admin.page-builder.pages.sections.store', $page), ['template_key' => 'hero_side_stack', 'position' => 0])
            ->assertCreated();

        $section = PageSection::findOrFail($response->json('data.section.id'));
        $this->assertSame('hero_side_stack', $section->template_key);
        $this->assertFalse($section->is_visible, 'New sections are hidden on published pages.');
        $this->assertSame(0, $section->position);
        $this->assertSame(1, $existing->fresh()->position);
        $this->assertSame('columns', $section->layout);
        $this->assertSame(['columns' => 2, 'widths' => '2/3 1/3'], $section->columnsConfigArray());

        $blocks = $section->blocks()->get()->keyBy('slot_key');
        $this->assertSame(['slider', 'tiles'], $blocks->keys()->all());
        $this->assertSame('hero_slider', $blocks['slider']->block_type);
        $this->assertSame(1, $blocks['tiles']->column_index);
        $this->assertSame(1, $blocks['slider']->slides()->count(), 'A slider starts with its minimum number of slides.');
        $this->assertSame(2, $blocks['tiles']->adImageItems()->count());
        $this->assertSame('2:1', $blocks['tiles']->config['aspect_ratio']);

        $response->assertJsonPath('data.section.status.hidden', true)
            ->assertJsonPath('data.section.status.incomplete', true)
            ->assertJsonPath('data.section.slots.1.fixed_items', 2)
            ->assertJsonCount(2, 'data.section.slots.1.items');

        // Draft pages get visible sections.
        $draft = $this->homePage(['status' => 'draft', 'is_default' => false]);
        $this->postJson(route('admin.page-builder.pages.sections.store', $draft), ['template_key' => 'banner_duo'])
            ->assertCreated()
            ->assertJsonPath('data.section.is_visible', true);
    }

    public function test_legacy_and_unknown_templates_cannot_be_added(): void
    {
        $page = $this->homePage();

        $this->actingAsAdmin()
            ->postJson(route('admin.page-builder.pages.sections.store', $page), ['template_key' => 'legacy_stack'])
            ->assertUnprocessable()->assertJsonValidationErrors('template_key');
        $this->postJson(route('admin.page-builder.pages.sections.store', $page), ['template_key' => 'nope'])
            ->assertUnprocessable()->assertJsonValidationErrors('template_key');

        $this->assertSame(0, PageSection::count());
    }

    public function test_writes_need_pages_manage(): void
    {
        $page = $this->homePage();
        $section = $this->sections()->create($page, 'banner_duo', null, $this->admin);
        $block = $section->blocks()->first();
        $viewer = $this->adminWith(['pages.view']);

        $this->actingAsAdmin($viewer);
        $this->getJson(route('admin.page-builder.templates'))->assertOk();
        $this->getJson(route('admin.page-builder.pages.structure', $page))->assertOk();
        $this->postJson(route('admin.page-builder.pages.sections.store', $page), ['template_key' => 'banner_duo'])->assertForbidden();
        $this->putJson(route('admin.page-builder.sections.update', $section), ['name_en' => 'X'])->assertForbidden();
        $this->postJson(route('admin.page-builder.sections.duplicate', $section))->assertForbidden();
        $this->postJson(route('admin.page-builder.sections.toggle', $section))->assertForbidden();
        $this->deleteJson(route('admin.page-builder.sections.delete', $section))->assertForbidden();
        $this->postJson(route('admin.page-builder.pages.sections.reorder', $page), ['sections' => [$section->id]])->assertForbidden();
        $this->postJson(route('admin.page-builder.blocks.content', $block), ['config' => []])->assertForbidden();
        $this->postJson(route('admin.page-builder.pages.reset-default', $page))->assertForbidden();

        $this->actingAsAdmin($this->adminWith(['faqs.view']));
        $this->getJson(route('admin.page-builder.templates'))->assertForbidden();

        $this->assertSame(1, PageSection::count());
    }

    public function test_section_settings_are_saved_and_validated_against_the_template(): void
    {
        $page = $this->homePage();
        $section = $this->sections()->create($page, 'product_carousel', null, $this->admin);

        $this->actingAsAdmin()->putJson(route('admin.page-builder.sections.update', $section), [
            'name_en' => 'Best sellers', 'name_ar' => 'الأكثر مبيعاً',
            'background_color' => '#f5f5f5',
            'device_target' => 'mobile',
            'settings' => ['title_en' => 'Best sellers', 'title_ar' => 'الأكثر مبيعاً', 'heading_style' => 'ribbon', 'unknown' => 'x'],
        ])->assertOk()->assertJsonPath('data.section.settings.heading_style', 'ribbon');

        $section->refresh();
        $this->assertSame('Best sellers', $section->name);
        $this->assertSame('mobile', $section->device_target);
        $this->assertSame('ribbon', $section->settings['heading_style']);
        $this->assertArrayNotHasKey('unknown', $section->settings);

        $this->putJson(route('admin.page-builder.sections.update', $section), ['settings' => ['heading_style' => 'neon']])
            ->assertUnprocessable()->assertJsonValidationErrors('settings.heading_style');
        $this->putJson(route('admin.page-builder.sections.update', $section), ['device_target' => 'tv'])
            ->assertUnprocessable()->assertJsonValidationErrors('device_target');

        // Structure is owned by the template.
        $this->putJson(route('admin.page-builder.sections.update', $section), ['layout' => 'columns'])
            ->assertUnprocessable()->assertJsonValidationErrors('layout');
        $this->assertSame('stack', $section->fresh()->layout);
    }

    public function test_toggle_reorder_and_delete(): void
    {
        $page = $this->homePage();
        $a = $this->sections()->create($page, 'banner_duo', null, $this->admin, [], true);
        $b = $this->sections()->create($page, 'divider', null, $this->admin, [], true);
        $c = $this->sections()->create($page, 'newsletter', null, $this->admin, [], true);

        $this->actingAsAdmin()->postJson(route('admin.page-builder.sections.toggle', $a))
            ->assertOk()->assertJsonPath('data.section.is_visible', false);
        $this->postJson(route('admin.page-builder.sections.toggle', $a), ['is_visible' => true])
            ->assertOk()->assertJsonPath('data.section.is_visible', true);

        $this->postJson(route('admin.page-builder.pages.sections.reorder', $page), ['sections' => [$c->id, $a->id, $b->id]])->assertOk();
        $this->assertSame([$c->id, $a->id, $b->id], PageSection::where('page_id', $page->id)->orderBy('position')->pluck('id')->all());

        // The list must be exactly the page's sections.
        $this->postJson(route('admin.page-builder.pages.sections.reorder', $page), ['sections' => [$c->id, $a->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('sections');

        $blockIds = $a->blocks()->pluck('id');
        $this->deleteJson(route('admin.page-builder.sections.delete', $a))->assertOk();

        $this->assertNull(PageSection::find($a->id));
        $this->assertSame(0, PageBlock::whereIn('id', $blockIds)->count());
        $this->assertSame($blockIds->count(), PageBlock::onlyTrashed()->whereIn('id', $blockIds)->count(), 'Blocks are soft-deleted so a restore can bring them back.');
        $this->assertSame([0, 1], PageSection::where('page_id', $page->id)->orderBy('position')->pluck('position')->all());
    }

    public function test_duplicate_copies_every_child_row_right_below_and_hidden(): void
    {
        $page = $this->homePage();
        $first = $this->sections()->create($page, 'hero_side_stack', null, $this->admin, [], true);
        $strip = $this->sections()->create($page, 'brand_strip', null, $this->admin, [], true);
        $last = $this->sections()->create($page, 'divider', null, $this->admin, [], true);

        $file = $this->file();
        $tiles = $first->blocks()->where('slot_key', 'tiles')->first();
        $tiles->adImageItems()->orderBy('position')->get()->each(fn (AdImageItem $item, int $i) => $item->update([
            'file_id_en' => $file->id, 'title_en' => "Tile {$i}", 'cta_label_en' => 'Shop', 'text_color' => '#ffffff', 'is_paid' => $i === 1,
        ]));
        $slider = $first->blocks()->where('slot_key', 'slider')->first();
        $this->slide($slider, 1, 'Second');
        SliderSlide::create(['page_block_id' => $slider->id, 'position' => 2, 'title_en' => 'Paid', 'is_active' => true, 'is_paid' => true]);

        $brand = Brand::create(['name_ar' => 'ب', 'name_en' => 'Brand', 'slug' => 'brand-'.uniqid(), 'is_active' => true]);
        PageBlockBrand::create(['page_block_id' => $strip->blocks()->first()->id, 'brand_id' => $brand->id, 'position' => 0]);

        $response = $this->actingAsAdmin()->postJson(route('admin.page-builder.sections.duplicate', $first))->assertCreated();
        $copy = PageSection::findOrFail($response->json('data.section.id'));

        $this->assertFalse($copy->is_visible);
        $this->assertSame('hero_side_stack', $copy->template_key);
        $this->assertSame([$first->id, $copy->id, $strip->id, $last->id], PageSection::where('page_id', $page->id)->orderBy('position')->pluck('id')->all());

        $copyTiles = $copy->blocks()->where('slot_key', 'tiles')->first();
        $this->assertNotSame($tiles->id, $copyTiles->id);
        $items = $copyTiles->adImageItems()->orderBy('position')->get();
        $this->assertCount(2, $items, 'A fixed slot keeps its item count.');
        $this->assertSame(['Tile 0', $file->id, 'Shop', '#ffffff'], [$items[0]->title_en, $items[0]->file_id_en, $items[0]->cta_label_en, $items[0]->text_color]);
        $this->assertFalse($items[1]->is_paid);
        $this->assertNull($items[1]->file_id_en, 'A paid creative is not carried over: the tile is copied blank.');
        $this->assertNull($items[1]->title_en);

        $copySlides = $copy->blocks()->where('slot_key', 'slider')->first()->slides()->orderBy('position')->pluck('title_en')->all();
        $this->assertSame([null, 'Second'], $copySlides, 'Paid slides are skipped in the copy.');
        $this->assertSame(3, $slider->slides()->count(), 'The original is untouched.');

        $stripCopy = PageSection::findOrFail(
            $this->postJson(route('admin.page-builder.sections.duplicate', $strip))->assertCreated()->json('data.section.id')
        );
        $this->assertSame([$brand->id], $stripCopy->blocks()->first()->blockBrands()->pluck('brand_id')->all());
    }

    public function test_legacy_sections_cannot_be_duplicated(): void
    {
        $page = $this->homePage();
        $legacy = $this->legacySection($page, 0, ['template_key' => 'legacy_stack']);
        $this->block($page, $legacy, 'deal_of_day', 0, ['slot_key' => 'block_1']);

        $this->actingAsAdmin()->postJson(route('admin.page-builder.sections.duplicate', $legacy))
            ->assertUnprocessable()->assertJsonValidationErrors('section');

        $this->assertSame(1, PageSection::count());
    }

    public function test_fixed_items_can_be_edited_but_never_added_or_removed(): void
    {
        $page = $this->homePage();
        $section = $this->sections()->create($page, 'banner_duo', null, $this->admin);
        $block = $section->blocks()->sole();
        [$one, $two] = $block->adImageItems()->orderBy('position')->get()->all();
        $file = $this->file();
        $url = route('admin.page-builder.blocks.content', $block);

        // Edit one tile (partial payload) — the other stays.
        $this->actingAsAdmin()->postJson($url, [
            'config' => ['aspect_ratio' => '16:9'],
            'items' => [['id' => $two->id, 'file_id_en' => $file->id, 'title_en' => 'Second', 'title_ar' => 'الثاني', 'link_url' => '/deals', 'cta_label_en' => 'Shop']],
        ])->assertOk()->assertJsonPath('data.block.items.1.values.title_en', 'Second');

        $two->refresh();
        $this->assertSame([$file->id, $file->id, 'Second', '/deals', 'Shop', 1], [$two->file_id_en, $two->file_id, $two->title_en, $two->link_url, $two->cta_label_en, $two->position]);
        $this->assertSame('16:9', $block->fresh()->config['aspect_ratio']);
        $this->assertSame(2, $block->adImageItems()->count());

        // A third tile is refused, by the payload rule and by the service.
        $this->postJson($url, ['items' => [['id' => $one->id], ['id' => $two->id], ['title_en' => 'Third']]])
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->postJson($url, ['items' => [['title_en' => 'Third']]])
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertSame(2, $block->adImageItems()->count());

        // Someone else's item id is refused.
        $other = $this->sections()->create($page, 'banner_duo', null, $this->admin)->blocks()->sole()->adImageItems()->first();
        $this->postJson($url, ['items' => [['id' => $other->id, 'title_en' => 'Hijack']]])
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertNull($other->fresh()->title_en);

        // The pre-v2 child endpoints obey the same rule.
        $this->postJson(route('admin.page-builder.ad-images.save', $block), ['file_id_en' => $file->id])->assertUnprocessable();
        $this->deleteJson(route('admin.page-builder.ad-images.delete', $one))->assertUnprocessable();
        $this->assertSame(2, $block->adImageItems()->count());

        // Invalid values are rejected by the kind rules.
        $this->postJson($url, ['config' => ['aspect_ratio' => '7:5'], 'items' => [['id' => $one->id, 'text_color' => 'red', 'file_id_en' => 999999]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['config.aspect_ratio', 'items.0.text_color', 'items.0.file_id_en']);
    }

    public function test_tiles_stored_in_the_block_config_keep_the_templates_count(): void
    {
        $page = $this->homePage();
        $section = $this->sections()->create($page, 'deals_cluster', null, $this->admin);
        $left = $section->blocks()->where('slot_key', 'left')->sole();
        $url = route('admin.page-builder.blocks.content', $left);
        $this->assertCount(4, $left->config['tiles']);

        $tiles = fn (int $count): array => array_map(fn (int $i) => ['label_en' => "Tile {$i}", 'image_url_en' => "https://cdn.test/{$i}.webp", 'link_url' => '/deals'], range(1, $count));

        $this->actingAsAdmin()->postJson($url, ['config' => ['title_en' => 'In focus'], 'items' => $tiles(4)])->assertOk();
        $left->refresh();
        $this->assertSame('In focus', $left->config['title_en']);
        $this->assertSame(['Tile 1', 'Tile 2', 'Tile 3', 'Tile 4'], array_column($left->config['tiles'], 'label_en'));
        $this->assertSame(2, $left->config['grid_cols'], 'Config keys that were not sent are preserved.');

        $this->postJson($url, ['items' => $tiles(3)])->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->postJson($url, ['items' => $tiles(5)])->assertUnprocessable()->assertJsonValidationErrors('items');
        // …and through the pre-v2 config endpoint.
        $this->postJson(route('admin.page-builder.blocks.config', $left), ['config' => ['tiles' => $tiles(6)]])->assertUnprocessable();

        $this->assertCount(4, $left->fresh()->config['tiles']);
    }

    public function test_slider_slides_are_a_managed_list_within_the_templates_limits(): void
    {
        $page = $this->homePage();
        $section = $this->sections()->create($page, 'hero_full', null, $this->admin);
        $slider = $section->blocks()->sole();
        $first = $slider->slides()->sole();
        $url = route('admin.page-builder.blocks.content', $slider);

        $this->actingAsAdmin()->postJson($url, ['items' => [
            ['title_en' => 'New first'],
            ['id' => $first->id, 'title_en' => 'Old first'],
            ['title_en' => 'Third'],
        ]])->assertOk();

        $this->assertSame(['New first', 'Old first', 'Third'], $slider->slides()->orderBy('position')->pluck('title_en')->all());
        $this->assertSame(1, $first->fresh()->position, 'Existing slides keep their id when reordered.');

        // Dropping slides from the list deletes them; an empty list is below the minimum.
        $this->postJson($url, ['items' => [['id' => $first->id]]])->assertOk();
        $this->assertSame([$first->id], $slider->slides()->pluck('id')->all());

        $this->postJson($url, ['items' => []])->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->postJson($url, ['items' => array_fill(0, 9, ['title_en' => 'x'])])->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->deleteJson(route('admin.page-builder.slides.delete', $first))->assertUnprocessable();
        $this->assertSame(1, $slider->slides()->count());
    }

    public function test_extra_items_left_by_the_old_editor_are_kept_until_removed_explicitly(): void
    {
        $page = $this->homePage();
        $section = $this->legacySection($page, 0, ['template_key' => 'banner_duo']);
        $block = $this->block($page, $section, 'ad_images_2col', 0, ['slot_key' => 'tiles']);
        foreach (range(0, 3) as $i) {
            $this->adImage($block, $i, "Tile {$i}");
        }

        $this->actingAsAdmin()->getJson(route('admin.page-builder.blocks.content.show', $block))
            ->assertOk()
            ->assertJsonPath('data.block.extra_items', 2)
            ->assertJsonPath('data.block.items.2.is_extra', true);

        $this->postJson(route('admin.page-builder.blocks.remove-extra-items', $block))
            ->assertOk()->assertJsonPath('data.removed', 2);

        $this->assertSame(['Tile 0', 'Tile 1'], $block->adImageItems()->orderBy('position')->pluck('title_en')->all());
        $this->postJson(route('admin.page-builder.blocks.remove-extra-items', $block))->assertUnprocessable();
    }

    public function test_template_managed_sections_reject_structural_changes(): void
    {
        $page = $this->homePage();
        $section = $this->sections()->create($page, 'hero_side_stack', null, $this->admin);
        $other = $this->sections()->create($page, 'divider', null, $this->admin);
        $slider = $section->blocks()->where('slot_key', 'slider')->sole();

        $this->actingAsAdmin();
        $this->postJson(route('admin.page-builder.blocks.add'), ['page_id' => $page->id, 'block_type_code' => 'divider', 'position' => 5, 'section_id' => $section->id])->assertUnprocessable();
        $this->deleteJson(route('admin.page-builder.blocks.remove', $slider))->assertUnprocessable();
        $this->postJson(route('admin.page-builder.blocks.assign-column', $slider), ['column_index' => 1])->assertUnprocessable();
        $this->postJson(route('admin.page-builder.reorder'), ['page_id' => $page->id, 'blocks' => [['id' => $slider->id, 'position' => 0, 'section_id' => $other->id]]])->assertUnprocessable();

        $slider->refresh();
        $this->assertSame([$section->id, 0, null], [$slider->section_id, $slider->column_index, $slider->deleted_at]);
        $this->assertSame(3, PageBlock::where('page_id', $page->id)->count());
    }

    public function test_structure_reports_status_chips_and_current_values(): void
    {
        $page = $this->homePage();
        $hidden = $this->sections()->create($page, 'rich_text', null, $this->admin);
        $live = $this->sections()->create($page, 'rich_text', null, $this->admin, ['slots' => ['content' => ['config' => ['content_html_en' => '<p>Hello</p>']]]], true);
        $live->update(['visible_from' => now()->addDay(), 'device_target' => 'app']);

        $response = $this->actingAsAdmin()->getJson(route('admin.page-builder.pages.structure', $page))->assertOk();

        $response->assertJsonPath('data.page.id', $page->id)
            ->assertJsonPath('data.page.new_sections_hidden', true)
            ->assertJsonPath('data.needs_conversion', false)
            ->assertJsonCount(2, 'data.sections')
            ->assertJsonPath('data.sections.0.id', $hidden->id)
            ->assertJsonPath('data.sections.0.status.hidden', true)
            ->assertJsonPath('data.sections.0.status.incomplete', true)
            ->assertJsonPath('data.sections.0.issues.0.code', 'content_missing')
            ->assertJsonPath('data.sections.1.status.incomplete', false)
            ->assertJsonPath('data.sections.1.status.scheduled', true)
            ->assertJsonPath('data.sections.1.status.device', 'app')
            ->assertJsonPath('data.sections.1.slots.0.config.content_html_en', '<p>Hello</p>')
            ->assertJsonPath('data.sections.1.slots.0.kind', 'text_block');

        $this->assertSame(['hidden', 'incomplete'], array_column($response->json('data.sections.0.chips'), 'key'));
        $this->assertSame(['scheduled', 'device'], array_column($response->json('data.sections.1.chips'), 'key'));
    }
}
