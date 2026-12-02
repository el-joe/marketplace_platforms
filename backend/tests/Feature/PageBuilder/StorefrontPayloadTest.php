<?php

namespace Tests\Feature\PageBuilder;

use App\Models\PageSection;
use App\Services\PageBuilder\PagePreviewLink;
use App\Services\PageBuilder\SectionInstanceService;
use Illuminate\Support\Facades\Cache;

/**
 * SPEC §7: GET {country}/home keeps every pre-v2 field and adds the v2 ones; signed preview.
 */
class StorefrontPayloadTest extends PageBuilderV2TestCase
{
    private function sections(): SectionInstanceService
    {
        return app(SectionInstanceService::class);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function homeSections(array $headers = []): array
    {
        Cache::flush();

        return $this->getJson('/api/customer/v1/uae/home', $headers)->assertOk()->json('data.page_builder.sections');
    }

    public function test_template_section_exposes_slots_settings_and_the_unchanged_legacy_projection(): void
    {
        $page = $this->homePage();
        $section = $this->sections()->create($page, 'hero_side_stack', null, $this->admin, ['settings' => ['spacing' => 'compact']], true);
        $slider = $section->blocks()->where('slot_key', 'slider')->sole();
        $tiles = $section->blocks()->where('slot_key', 'tiles')->sole();
        $slider->slides()->first()->update(['title_en' => 'Hello']);
        $tiles->adImageItems()->orderBy('position')->first()->update(['title_en' => 'Tile', 'cta_label_en' => 'Shop', 'cta_label_ar' => 'تسوق', 'text_color' => '#ffffff', 'text_position' => 'left', 'subtitle_en' => 'Sub', 'badge_label_en' => 'New']);

        $payload = $this->homeSections()[0];

        // v2 fields
        $this->assertSame('hero_side_stack', $payload['template']);
        $this->assertSame(1, $payload['template_version']);
        $this->assertSame('all', $payload['device_target']);
        $this->assertSame([
            'title' => ['en' => null, 'ar' => null], 'subtitle' => ['en' => null, 'ar' => null],
            'cta' => ['label' => ['en' => null, 'ar' => null], 'url' => null],
            'heading_style' => 'plain', 'accent_color' => null, 'spacing' => 'compact', 'container' => 'boxed',
        ], $payload['settings']);
        $this->assertSame(['slider', 'tiles'], array_keys($payload['slots']));
        $this->assertSame($slider->id, $payload['slots']['slider']['id']);
        $this->assertSame('Hello', $payload['slots']['slider']['slides'][0]['title']['en']);

        // ad image items: pre-v2 keys plus the v2 ones
        $item = $payload['slots']['tiles']['items'][0];
        $this->assertSame(['ar' => null, 'en' => 'Tile'], $item['title']);
        $this->assertSame(['ar' => 'تسوق', 'en' => 'Shop'], $item['cta_label']);
        $this->assertSame(['ar' => null, 'en' => 'Sub'], $item['subtitle']);
        $this->assertSame(['ar' => null, 'en' => 'New'], $item['badge']);
        $this->assertSame(['ar' => null, 'en' => null], $item['mobile_url']);
        $this->assertSame(['#ffffff', 'left'], [$item['text_color'], $item['text_position']]);
        foreach (['id', 'position', 'url', 'link_url', 'link_open_new_tab', 'alt_text', 'show_title_overlay', 'aspect_ratio', 'is_paid'] as $legacyKey) {
            $this->assertArrayHasKey($legacyKey, $item);
        }

        // legacy projection: same keys and meaning as before v2
        foreach (['id', 'name', 'name_i18n', 'position', 'layout', 'columns_config', 'background_color', 'background_image_url', 'background_image_type', 'columns', 'blocks'] as $legacyKey) {
            $this->assertArrayHasKey($legacyKey, $payload);
        }
        $this->assertSame('columns', $payload['layout']);
        $this->assertSame(['columns' => 2, 'widths' => '2/3 1/3'], $payload['columns_config']);
        $this->assertSame([], $payload['blocks']);
        $this->assertCount(2, $payload['columns']);
        $this->assertSame($payload['slots']['slider'], $payload['columns'][0][0]);
        $this->assertSame($payload['slots']['tiles'], $payload['columns'][1][0]);
        $this->assertSame('hero_slider', $payload['columns'][0][0]['block_type']);
    }

    public function test_unconverted_sections_keep_their_old_shape_with_a_null_template(): void
    {
        $page = $this->homePage();
        $stack = $this->legacySection($page, 0);
        $divider = $this->block($page, $stack, 'divider', 0, ['config' => ['style' => 'dashed']]);
        $text = $this->block($page, $stack, 'text_block', 1, ['config' => ['content_html_en' => '<p>Hi</p>']]);
        $columns = $this->legacySection($page, 1, ['layout' => 'columns', 'columns_config' => ['columns' => 2, 'widths' => '1/2 1/2']]);
        $left = $this->block($page, $columns, 'divider', 0, ['column_index' => 0]);
        $right = $this->block($page, $columns, 'divider', 0, ['column_index' => 1]);

        [$first, $second] = $this->homeSections();

        $this->assertNull($first['template']);
        $this->assertSame('stack', $first['layout']);
        $this->assertSame([$divider->id, $text->id], array_column($first['blocks'], 'id'));
        $this->assertSame([], $first['columns']);
        $this->assertSame(['block_1', 'block_2'], array_keys($first['slots']));
        $this->assertSame(['style' => 'dashed'], $first['blocks'][0]['config']);

        $this->assertSame('columns', $second['layout']);
        $this->assertSame([[$left->id], [$right->id]], array_map(fn (array $column) => array_column($column, 'id'), $second['columns']));
        $this->assertSame([], $second['blocks']);
        $this->assertSame(['columns' => 2, 'widths' => '1/2 1/2'], $second['columns_config']);
    }

    public function test_section_heading_is_mirrored_into_the_block_for_pre_v2_clients(): void
    {
        $page = $this->homePage();
        $this->sections()->create($page, 'category_circles', null, $this->admin, [
            'settings' => ['title_en' => 'Shop by category', 'title_ar' => 'تسوق حسب الفئة'],
        ], true);

        $payload = $this->homeSections()[0];

        $this->assertSame(['en' => 'Shop by category', 'ar' => 'تسوق حسب الفئة'], $payload['settings']['title']);
        $this->assertSame('stack', $payload['layout']);
        $this->assertSame(['ar' => 'تسوق حسب الفئة', 'en' => 'Shop by category'], $payload['blocks'][0]['title']);
        $this->assertSame('category_pills', $payload['blocks'][0]['block_type']);
    }

    public function test_hidden_scheduled_and_device_targeted_sections_are_filtered_server_side(): void
    {
        $page = $this->homePage();
        $make = fn (array $attributes): PageSection => tap(
            $this->sections()->create($page, 'divider', null, $this->admin, [], true),
            fn (PageSection $section) => $section->update($attributes),
        );

        $live = $make([]);
        $make(['is_visible' => false]);
        $make(['visible_from' => now()->addHour()]);
        $make(['visible_until' => now()->subHour()]);
        $desktop = $make(['device_target' => 'desktop']);
        $mobile = $make(['device_target' => 'mobile']);
        $app = $make(['device_target' => 'app']);
        $hiddenBlock = $make([]);
        $hiddenBlock->blocks()->update(['is_visible' => false]);

        $this->assertSame([$live->id, $desktop->id], array_column($this->homeSections(['User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64)']), 'id'));
        $this->assertSame([$live->id, $mobile->id], array_column($this->homeSections(['User-Agent' => 'Mozilla/5.0 (iPhone)']), 'id'));
        $this->assertSame(
            [$live->id, $mobile->id, $app->id],
            array_column($this->homeSections(['User-Agent' => 'NawyApp/1.0.0 (Mobile; Android)']), 'id'),
            'Sections that target the app are only returned to the app.',
        );
    }

    public function test_new_kinds_are_hydrated(): void
    {
        $page = $this->homePage();
        $this->sections()->create($page, 'value_props', null, $this->admin, [], true);
        $this->sections()->create($page, 'placement_banner', null, $this->admin, [], true);
        $this->sections()->create($page, 'featured_marketers', null, $this->admin, ['settings' => ['title_en' => 'Celebrity stores']], true);
        $this->sections()->create($page, 'flash_sale', null, $this->admin, [], true);
        $this->sections()->create($page, 'product_carousel', null, $this->admin, ['settings' => ['cta_url' => '/deals']], true);

        [$props, $placement, $marketers, $sale, $products] = $this->homeSections();

        $this->assertCount(4, $props['slots']['props']['items']);
        $this->assertSame(['icon', 'title', 'text'], array_keys($props['slots']['props']['items'][0]));
        $this->assertSame(['en' => 'Fast delivery', 'ar' => 'توصيل سريع'], $props['slots']['props']['items'][0]['title']);

        $this->assertSame('homepage_midpage', $placement['slots']['placement']['placement']);
        $this->assertSame([], $placement['slots']['placement']['banners']);

        $this->assertSame([], $marketers['slots']['marketers']['marketers']);
        $this->assertSame('Celebrity stores', $marketers['slots']['marketers']['title']['en']);

        $this->assertArrayHasKey('sale', $sale['slots']['sale']);
        $this->assertNull($sale['slots']['sale']['sale'], 'No live flash sale.');

        $this->assertSame('/deals', $products['slots']['products']['view_all_url']);
    }

    public function test_signed_preview_returns_draft_pages_and_hidden_sections_only_with_a_valid_signature(): void
    {
        $page = $this->homePage(['status' => 'draft', 'is_default' => false]);
        $visible = $this->sections()->create($page, 'divider', null, $this->admin, [], true);
        $hidden = $this->sections()->create($page, 'divider', null, $this->admin, [], false);

        $this->getJson('/api/customer/v1/uae/home')->assertOk()->assertJsonPath('data.page_builder', null);

        $link = $this->actingAsAdmin()->getJson(route('admin.page-builder.pages.preview-url', $page).'?hidden=1&lang=ar&device=mobile')
            ->assertOk()->json('data');

        $this->assertStringContainsString("/uae-ar/page-preview/{$page->id}?", $link['storefront_url']);
        $this->assertStringContainsString('signature=', $link['storefront_url']);
        $this->assertSame(['expires', 'hidden', 'signature'], collect(array_keys($link['query']))->sort()->values()->all());

        $preview = $this->getJson($link['api_path'].'&device=mobile')->assertOk();
        $preview->assertJsonPath('data.preview.page_id', $page->id)
            ->assertJsonPath('data.preview.hidden', true)
            ->assertJsonPath('data.page_builder.sections.1.is_hidden', true);
        $this->assertSame([$visible->id, $hidden->id], array_column($preview->json('data.page_builder.sections'), 'id'));
        $this->assertStringContainsString('no-store', (string) $preview->headers->get('Cache-Control'));

        // Without hidden=1 only live sections come back.
        $plain = app(PagePreviewLink::class)->make($page, false);
        $this->assertSame([$visible->id], array_column($this->getJson($plain['api_path'])->assertOk()->json('data.page_builder.sections'), 'id'));

        // Tampering (asking for hidden sections with a link that was not signed for it), a missing signature and an expired link are refused.
        $this->getJson($plain['api_path'].'&hidden=1')->assertForbidden();
        $this->getJson("/api/public/v1/page-preview/{$page->id}")->assertForbidden();
        $this->travel(PagePreviewLink::TTL_MINUTES + 1)->minutes();
        $this->getJson($link['api_path'])->assertForbidden();
    }
}
