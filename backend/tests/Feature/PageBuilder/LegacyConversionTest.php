<?php

namespace Tests\Feature\PageBuilder;

use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PageRevision;
use App\Models\PageSection;
use App\Services\PageBuilder\LegacySectionConverter;
use App\Services\PageBuilder\Presets\HomePresetInstaller;

/**
 * SPEC §5: legacy sections / loose blocks → template-managed sections, without losing anything.
 */
class LegacyConversionTest extends PageBuilderV2TestCase
{
    private function converter(): LegacySectionConverter
    {
        return app(LegacySectionConverter::class);
    }

    /**
     * The production UAE home: stack sections, a "2/3 1/3" hero row, a "1/3 1/3 1/3" deals row, a
     * multi-block stack, an unknown column shape, an empty section and loose blocks.
     *
     * @return array{page: Page, blocks: array<string, PageBlock>, sections: array<string, PageSection>}
     */
    private function productionShape(): array
    {
        $page = $this->homePage();
        $s = [];
        $b = [];

        $s['hero'] = $this->legacySection($page, 0, ['layout' => 'columns', 'columns_config' => ['columns' => 2, 'widths' => '2/3 1/3'], 'background_color' => '#ffffff']);
        $b['hero_slider'] = $this->block($page, $s['hero'], 'hero_slider', 0, ['column_index' => 0]);
        $b['hero_banner'] = $this->block($page, $s['hero'], 'full_banner', 0, ['column_index' => 1]);
        $this->slide($b['hero_slider'], 0);
        $this->slide($b['hero_slider'], 1);

        $s['deals'] = $this->legacySection($page, 1, ['layout' => 'columns', 'columns_config' => ['columns' => 3, 'widths' => '1/3 1/3 1/3']]);
        $b['deals_left'] = $this->block($page, $s['deals'], 'promo_tiles', 0, ['column_index' => 0, 'config' => ['tiles' => [['label_en' => 'A'], ['label_en' => 'B']]]]);
        $b['deals_center'] = $this->block($page, $s['deals'], 'mega_deals', 0, ['column_index' => 1]);
        $b['deals_right'] = $this->block($page, $s['deals'], 'promo_tiles', 0, ['column_index' => 2]);

        $s['row'] = $this->legacySection($page, 2, ['name' => 'Best sellers row']);
        $b['row'] = $this->block($page, $s['row'], 'product_row', 0, ['config' => ['title_en' => 'Best sellers', 'title_ar' => 'الأكثر مبيعاً', 'source' => 'best_sellers']]);

        $s['multi'] = $this->legacySection($page, 3, ['name' => 'Mixed', 'is_visible' => false, 'background_color' => '#fff4e5', 'background_image_url_en' => 'https://cdn.example.test/bg.webp']);
        $b['multi_tiles'] = $this->block($page, $s['multi'], 'ad_images_4col', 0);
        $b['multi_deal'] = $this->block($page, $s['multi'], 'deal_of_day', 1);
        $b['multi_text'] = $this->block($page, $s['multi'], 'text_block', 2, ['is_visible' => false]);
        foreach (range(0, 5) as $i) {
            $this->adImage($b['multi_tiles'], $i); // 6 tiles in a template that shows 4
        }

        $s['odd'] = $this->legacySection($page, 4, ['layout' => 'columns', 'columns_config' => ['columns' => 2, 'widths' => '1/2 1/2']]);
        $b['odd_a'] = $this->block($page, $s['odd'], 'product_row', 0, ['column_index' => 0]);
        $b['odd_b'] = $this->block($page, $s['odd'], 'product_row', 0, ['column_index' => 1]);

        $s['empty'] = $this->legacySection($page, 5, ['name' => 'Empty']);

        $b['loose_visible'] = $this->block($page, null, 'brand_strip', 0);
        $b['loose_hidden'] = $this->block($page, null, 'newsletter_signup', 1, ['is_visible' => false]);

        return ['page' => $page, 'blocks' => $b, 'sections' => $s];
    }

    public function test_production_shape_is_converted_in_place(): void
    {
        ['page' => $page, 'blocks' => $b, 'sections' => $s] = $this->productionShape();
        $blockIds = PageBlock::where('page_id', $page->id)->pluck('id')->sort()->values()->all();
        $configs = PageBlock::where('page_id', $page->id)->pluck('config', 'id')->all();

        $report = $this->converter()->convertPage($page, $this->admin);

        // Nothing deleted, ids and config untouched.
        $this->assertSame($blockIds, PageBlock::where('page_id', $page->id)->pluck('id')->sort()->values()->all());
        $this->assertEquals($configs, PageBlock::where('page_id', $page->id)->pluck('config', 'id')->all());
        $this->assertSame(0, PageBlock::onlyTrashed()->where('page_id', $page->id)->count());
        $this->assertSame(2, $b['hero_slider']->slides()->count());
        $this->assertSame(6, $b['multi_tiles']->adImageItems()->count(), 'Extra tiles are kept, never deleted.');

        // Known column shapes.
        $hero = $s['hero']->fresh();
        $this->assertSame('hero_side_banner', $hero->template_key);
        $this->assertSame('columns', $hero->layout);
        $this->assertSame('#ffffff', $hero->background_color);
        $this->assertSame('slider', $b['hero_slider']->fresh()->slot_key);
        $this->assertSame('banner', $b['hero_banner']->fresh()->slot_key);
        $this->assertSame(1, $b['hero_banner']->fresh()->column_index);

        $this->assertSame('deals_cluster', $s['deals']->fresh()->template_key);
        $this->assertSame(['left', 'center', 'right'], [$b['deals_left']->fresh()->slot_key, $b['deals_center']->fresh()->slot_key, $b['deals_right']->fresh()->slot_key]);

        // Single-block stack: the block title becomes the section heading (the config keeps it too).
        $row = $s['row']->fresh();
        $this->assertSame('product_carousel', $row->template_key);
        $this->assertSame('Best sellers row', $row->name);
        $this->assertEquals(['title_en' => 'Best sellers', 'title_ar' => 'الأكثر مبيعاً'], $row->settings);
        $this->assertSame('products', $b['row']->fresh()->slot_key);

        // Multi-block stack: first block keeps the row, the rest get their own sections right after, same visibility.
        $this->assertSame('banner_quad', $s['multi']->fresh()->template_key);
        $this->assertSame($s['multi']->id, $b['multi_tiles']->fresh()->section_id);
        $dealSection = $b['multi_deal']->fresh()->section;
        $textSection = $b['multi_text']->fresh()->section;
        $this->assertNotSame($s['multi']->id, $dealSection->id);
        $this->assertSame('legacy_stack', $dealSection->template_key);
        $this->assertSame('block_1', $b['multi_deal']->fresh()->slot_key);
        $this->assertSame('rich_text', $textSection->template_key);
        $this->assertFalse($dealSection->is_visible);
        $this->assertFalse($textSection->is_visible);
        $this->assertFalse($b['multi_text']->fresh()->is_visible, 'Block visibility is not changed.');
        $this->assertSame('split', $dealSection->legacy_source['origin']);
        // Split-off sections copy the background colour, not the background image (the first keeps both).
        $this->assertSame(['#fff4e5', '#fff4e5'], [$dealSection->background_color, $textSection->background_color]);
        $this->assertNull($dealSection->background_image_url_en);
        $this->assertNull($textSection->background_image_url_en);
        $this->assertSame('https://cdn.example.test/bg.webp', $s['multi']->fresh()->background_image_url_en);

        // Unknown column shape and empty section.
        $odd = $s['odd']->fresh();
        $this->assertSame('legacy_columns', $odd->template_key);
        $this->assertSame(['columns' => 2, 'widths' => '1/2 1/2'], $odd->columnsConfigArray());
        $this->assertSame(['block_1', 'block_2'], [$b['odd_a']->fresh()->slot_key, $b['odd_b']->fresh()->slot_key]);
        $this->assertSame('legacy_stack', $s['empty']->fresh()->template_key);
        $this->assertTrue($s['empty']->fresh()->is_visible);

        // Loose blocks: own sections at the end, hidden because the page had real sections.
        $looseA = $b['loose_visible']->fresh()->section;
        $looseB = $b['loose_hidden']->fresh()->section;
        $this->assertSame('brand_strip', $looseA->template_key);
        $this->assertSame('newsletter', $looseB->template_key);
        $this->assertFalse($looseA->is_visible);
        $this->assertFalse($looseB->is_visible);
        $this->assertTrue($b['loose_visible']->fresh()->is_visible);
        $this->assertSame('Brand strip', $looseA->name);
        $this->assertSame('شريط العلامات التجارية', $looseA->name_ar);

        // Order: hero, deals, row, multi, +deal, +text, odd, empty, loose…
        $this->assertSame(
            [$s['hero']->id, $s['deals']->id, $s['row']->id, $s['multi']->id, $dealSection->id, $textSection->id, $s['odd']->id, $s['empty']->id, $looseA->id, $looseB->id],
            PageSection::where('page_id', $page->id)->orderBy('position')->pluck('id')->all(),
        );
        $this->assertSame(range(0, 9), PageSection::where('page_id', $page->id)->orderBy('position')->pluck('position')->all());

        $this->assertEquals(['changed' => true, 'had_sections' => true, 'split' => 2, 'loose' => 2, 'hidden' => 2], array_intersect_key($report, array_flip(['changed', 'had_sections', 'split', 'loose', 'hidden'])));
        $this->assertSame(3, $report['legacy']); // deal_of_day (split off), the odd columns shape, the empty section
        $this->assertFalse(app(HomePresetInstaller::class)->isUncurated($page), 'A curated home is never reset automatically.');
    }

    public function test_conversion_writes_a_full_snapshot_first_and_is_idempotent(): void
    {
        ['page' => $page, 'blocks' => $b] = $this->productionShape();

        $this->converter()->convertPage($page, $this->admin);

        $revision = PageRevision::where('page_id', $page->id)->sole();
        $this->assertSame('Before v2 conversion', $revision->publish_reason);
        $this->assertCount(6, $revision->sections_snapshot);
        $this->assertNull($revision->sections_snapshot[0]['template_key']);
        $this->assertCount(2, $revision->children_snapshot[$b['hero_slider']->id]['slides']);

        $sections = PageSection::where('page_id', $page->id)->orderBy('position')->get()->toArray();
        $second = $this->converter()->convertPage($page, $this->admin);

        $this->assertFalse($second['changed']);
        $this->assertSame(1, PageRevision::where('page_id', $page->id)->count());
        $this->assertEquals($sections, PageSection::where('page_id', $page->id)->orderBy('position')->get()->toArray());
    }

    public function test_loose_only_page_keeps_block_order_and_visibility(): void
    {
        $page = $this->homePage();
        $hero = $this->block($page, null, 'hero_slider', 0);
        $hidden = $this->block($page, null, 'countdown_deal', 1, ['is_visible' => false]);
        $promo = $this->block($page, null, 'promo_tiles', 2);
        $unknown = $this->block($page, null, 'sponsored_grid', 3);

        $report = $this->converter()->convertPage($page, $this->admin);

        $sections = PageSection::where('page_id', $page->id)->orderBy('position')->get();
        $this->assertSame(['hero_full', 'countdown_banner', 'legacy_stack', 'legacy_stack'], $sections->pluck('template_key')->all());
        $this->assertSame([true, false, true, true], $sections->pluck('is_visible')->all());
        $this->assertSame([$hero->id, $hidden->id, $promo->id, $unknown->id], $sections->map(fn (PageSection $s) => $s->blocks()->sole()->id)->all());
        $this->assertSame('countdown_deal', $hidden->fresh()->block_type, 'The block type is kept; only the slot is assigned.');
        $this->assertSame('countdown', $hidden->fresh()->slot_key);
        $this->assertSame(0, PageBlock::where('page_id', $page->id)->whereNull('section_id')->count());
        $this->assertSame(0, $report['hidden']);
        $this->assertFalse($report['had_sections']);
        $this->assertTrue(app(HomePresetInstaller::class)->isUncurated($page), 'A home made only of loose blocks gets the default preset.');
    }

    public function test_dry_run_changes_nothing_and_the_command_reports(): void
    {
        ['page' => $page] = $this->productionShape();

        $this->artisan('page-builder:convert-legacy', ['--dry-run' => true, '--page' => $page->id])
            ->expectsOutputToContain('1 of 1 page(s) would be converted.')
            ->assertSuccessful();

        $this->assertSame(0, PageSection::where('page_id', $page->id)->whereNotNull('template_key')->count());
        $this->assertSame(2, PageBlock::where('page_id', $page->id)->whereNull('section_id')->count());
        $this->assertSame(0, PageRevision::count());

        $this->artisan('page-builder:convert-legacy', ['--page' => $page->id])
            ->expectsOutputToContain('1 of 1 page(s) converted.')
            ->assertSuccessful();

        $this->assertSame(0, PageSection::where('page_id', $page->id)->whereNull('template_key')->count());
    }
}
