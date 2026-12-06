<?php

namespace Tests\Feature\PageBuilder;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\File;
use App\Models\PageBlockBrand;
use App\Models\PageSection;
use App\Models\Setting;
use App\Services\PageBuilder\SectionInstanceService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Fields the Figma home design needs on top of SPEC §7 (all additive in the storefront payload):
 * eyebrow chips, block-level banner copy, quick-entry subtitles, store links, ISO end dates,
 * a brand link the storefront serves, and the default home copy itself.
 */
class DesignFidelityFieldsTest extends PageBuilderV2TestCase
{
    private function sections(): SectionInstanceService
    {
        return app(SectionInstanceService::class);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function homeSections(): array
    {
        Cache::flush();

        return $this->getJson('/api/customer/v1/uae/home')->assertOk()->json('data.page_builder.sections');
    }

    public function test_hero_slide_badge_is_editable_and_returned_next_to_the_existing_slide_keys(): void
    {
        $page = $this->homePage();
        $section = $this->sections()->create($page, 'hero_full', null, $this->admin, [], true);
        $block = $section->blocks()->sole();
        $slide = $block->slides()->firstOrFail();
        $file = File::create(['key' => 'h.jpg', 'path' => 'h.jpg', 'storage_type' => 'public', 'file_type' => 'page_builder', 'size' => 10]);

        $this->actingAsAdmin()->postJson(route('admin.page-builder.blocks.content', $block), ['items' => [[
            'id' => $slide->id,
            'desktop_file_id_en' => $file->id,
            'badge_label_en' => 'MEGA SALE', 'badge_label_ar' => 'تخفيضات كبرى',
            'title_en' => 'Up to 50% off',
        ]]])->assertOk();

        $payload = $this->homeSections()[0]['slots']['slider']['slides'][0];

        $this->assertSame(['ar' => 'تخفيضات كبرى', 'en' => 'MEGA SALE'], $payload['badge']);
        $this->assertSame('Up to 50% off', $payload['title']['en']);
        $this->assertArrayHasKey('text_color', $payload);
        $this->assertArrayHasKey('text_position', $payload);

        $schema = $this->getJson(route('admin.page-builder.pages.structure', $page))->assertOk()->json('data.sections.0.slots.0.item_fields');
        $this->assertContains('badge_label', array_column($schema, 'name'), 'Admins can edit the eyebrow chip.');
    }

    public function test_full_banner_block_copy_overrides_the_banner_and_adds_eyebrow_and_text_colour(): void
    {
        Storage::fake('public');
        $page = $this->homePage();
        $banner = Banner::create([
            'country_id' => $this->country->id, 'name' => 'B', 'placement_code' => Banner::PAGE_BUILDER_PLACEMENT,
            'title_en' => 'Banner title', 'subtitle_en' => 'Banner subtitle', 'cta_label_en' => 'Banner CTA',
            'starts_at' => now()->subDay(), 'ends_at' => now()->addYear(), 'status' => 'active',
            'device_target' => 'all', 'audience' => 'all', 'priority' => 0, 'created_by_admin_id' => $this->admin->id,
        ]);
        File::create(['key' => 'b.jpg', 'path' => 'b.jpg', 'storage_type' => 'public', 'file_type' => 'banner_desktop_en', 'size' => 10, 'model_type' => Banner::class, 'model_id' => $banner->id]);
        $section = $this->sections()->create($page, 'banner_full', null, $this->admin, ['slots' => ['banner' => ['config' => ['banner_id' => $banner->id]]]], true);
        $block = $section->blocks()->sole();

        $plain = $this->homeSections()[0]['slots']['banner']['banner'];
        $this->assertSame('Banner title', $plain['title']['en']);
        $this->assertSame(['ar' => null, 'en' => null], $plain['badge']);
        $this->assertNull($plain['text_color']);

        $this->actingAsAdmin()->postJson(route('admin.page-builder.blocks.content', $block), ['config' => [
            'badge_label_en' => 'FRAGRANCE WEEK', 'title_en' => 'Scents from AED 79', 'text_color' => '#0d3d45', 'text_position' => 'left',
        ]])->assertOk();

        $overridden = $this->homeSections()[0]['slots']['banner']['banner'];
        $this->assertSame('Scents from AED 79', $overridden['title']['en']);
        $this->assertSame('Banner subtitle', $overridden['subtitle']['en'], 'Fields left empty keep the banner\'s own copy.');
        $this->assertSame('Banner CTA', $overridden['cta_label']['en']);
        $this->assertSame('FRAGRANCE WEEK', $overridden['badge']['en']);
        $this->assertSame('#0d3d45', $overridden['text_color']);
        $this->assertSame('left', $overridden['text_position']);
    }

    public function test_quick_entries_expose_subtitle_and_icon_and_promo_tiles_a_cta_label(): void
    {
        $page = $this->homePage();
        $this->sections()->create($page, 'quick_entries', null, $this->admin, ['slots' => ['entries' => ['items' => [
            ['key' => 'custom', 'is_visible' => 1, 'icon' => 'clock', 'title_en' => "Today's deals", 'title_ar' => 'عروض اليوم', 'subtitle_en' => 'New offers every morning', 'link_url' => '/deals'],
            ['key' => 'custom', 'is_visible' => 1, 'icon' => 'not-an-icon', 'title_en' => 'Plain', 'link_url' => '/category'],
        ]]]], true);
        $cluster = $this->sections()->create($page, 'deals_cluster', null, $this->admin, ['slots' => ['right' => ['items' => [
            ['image_url_en' => 'https://example.test/a.webp', 'label_en' => 'Smartwatches', 'badge_label_en' => 'Up to 35% off', 'cta_label_en' => 'Shop now', 'cta_label_ar' => 'تسوّق الآن', 'link_url' => '/deals'],
            ['image_url_en' => 'https://example.test/b.webp', 'label_en' => 'Backpacks'],
        ]]]], true);

        [$entries, $deals] = $this->homeSections();

        $first = $entries['slots']['entries']['entries'][0];
        $this->assertSame(['key', 'title', 'href', 'image_url', 'subtitle', 'icon', 'alt'], array_keys($first), 'Existing keys first, new keys appended.');
        $this->assertSame('/deals', $first['href']);
        $this->assertSame(['en' => 'New offers every morning', 'ar' => 'New offers every morning'], $first['subtitle']);
        $this->assertSame('clock', $first['icon']);
        $this->assertNull($entries['slots']['entries']['entries'][1]['icon'], 'Unknown icons are dropped.');
        $this->assertSame(['en' => null, 'ar' => null], $entries['slots']['entries']['entries'][1]['subtitle']);

        $tiles = $deals['slots']['right']['tiles'];
        $this->assertSame(['ar' => 'تسوّق الآن', 'en' => 'Shop now'], $tiles[0]['cta_label']);
        $this->assertSame(['ar' => null, 'en' => 'Up to 35% off'], $tiles[0]['badge']);
        $this->assertSame(['ar' => null, 'en' => null], $tiles[1]['cta_label']);
        $this->assertNotNull($cluster->id);
    }

    public function test_app_download_store_links_fall_back_to_settings_and_stay_null_without_a_url(): void
    {
        $page = $this->homePage();
        $section = $this->sections()->create($page, 'app_download', null, $this->admin, ['slots' => ['app' => ['config' => ['badge_label_en' => 'NAWY APP', 'title_en' => 'Shop faster on the app']]]], true);
        $block = $section->blocks()->sole();

        $payload = $this->homeSections()[0]['slots']['app'];
        $this->assertSame('NAWY APP', $payload['badge']['en']);
        $this->assertNull($payload['app_store_url'], 'No block link and an empty setting: no badge.');
        $this->assertNull($payload['play_store_url']);

        Setting::updateOrCreate(['key' => 'app_store_url'], ['value' => 'https://apps.apple.com/app/id1', 'category' => 'business', 'is_public' => true]);
        Setting::updateOrCreate(['key' => 'play_store_url'], ['value' => 'not a url', 'category' => 'business', 'is_public' => true]);

        $payload = $this->homeSections()[0]['slots']['app'];
        $this->assertSame('https://apps.apple.com/app/id1', $payload['app_store_url']);
        $this->assertNull($payload['play_store_url'], 'A setting that is not a URL never becomes a link.');

        $block->update(['config' => ['app_store_url' => 'https://apps.apple.com/app/id2'] + $block->config]);
        $this->assertSame('https://apps.apple.com/app/id2', $this->homeSections()[0]['slots']['app']['app_store_url'], 'The block\'s own link wins.');
    }

    public function test_countdown_kinds_send_an_iso_end_date_beside_the_stored_one(): void
    {
        Carbon::setTestNow('2026-12-02 10:00:00');
        $page = $this->homePage();
        $ends = now()->addDays(3)->format('Y-m-d H:i:s');
        $this->sections()->create($page, 'countdown_banner', null, $this->admin, ['slots' => ['countdown' => ['config' => ['title_en' => 'Sale', 'ends_at' => $ends]]]], true);
        $this->sections()->create($page, 'mega_deals', null, $this->admin, ['slots' => ['deals' => ['config' => ['ends_at' => $ends]]]], true);
        $this->sections()->create($page, 'deal_of_day', null, $this->admin, [], true);

        [$countdown, $mega, $deal] = $this->homeSections();
        $expected = Carbon::parse($ends)->toIso8601String();

        $this->assertSame($ends, $countdown['slots']['countdown']['config']['ends_at'], 'The stored value is untouched.');
        $this->assertSame($expected, $countdown['slots']['countdown']['ends_at_iso']);
        $this->assertMatchesRegularExpression('/[+-]\d{2}:\d{2}$/', $countdown['slots']['countdown']['ends_at_iso']);
        $this->assertSame($expected, $mega['slots']['deals']['ends_at_iso']);
        $this->assertArrayHasKey('ends_at_iso', $deal['slots']['deal']);
        $this->assertNull($deal['slots']['deal']['ends_at_iso'], 'No end date set.');
    }

    public function test_brand_strip_brands_carry_a_link_the_storefront_serves_and_keep_browse_url(): void
    {
        $page = $this->homePage();
        $section = $this->sections()->create($page, 'brand_strip', null, $this->admin, [], true);
        $brand = Brand::create(['name_ar' => 'ب', 'name_en' => 'Nova & Co', 'slug' => 'nova-co', 'is_active' => true]);
        PageBlockBrand::create(['page_block_id' => $section->blocks()->sole()->id, 'brand_id' => $brand->id, 'position' => 0]);

        $payload = $this->homeSections()[0]['slots']['brands']['brands'][0];

        $this->assertSame("/browse/brand/{$brand->id}", $payload['browse_url']);
        $this->assertSame('/search?q=Nova%20%26%20Co', $payload['storefront_url']);
    }

    public function test_default_home_carries_the_design_copy_in_both_languages(): void
    {
        Storage::fake('public');
        $page = $this->homePage();

        $this->actingAsAdmin()->postJson(route('admin.page-builder.pages.reset-default', $page))->assertOk();

        $sections = PageSection::where('page_id', $page->id)->orderBy('position')->get()->keyBy('template_key');
        $all = PageSection::where('page_id', $page->id)->orderBy('position')->get();

        // Hero: eyebrow chip on the first slide, dark copy on the light side banner.
        $slide = $sections['hero_side_banner']->blocks()->where('slot_key', 'slider')->sole()->slides()->orderBy('position')->first();
        $this->assertSame('MEGA ELECTRONICS SALE', $slide->badge_label_en);
        $this->assertSame('خصم حتى 50% على أفضل الأجهزة', $slide->title_ar);
        $sideBanner = $sections['hero_side_banner']->blocks()->where('slot_key', 'banner')->sole()->config;
        $this->assertSame('FRAGRANCE WEEK', $sideBanner['badge_label_en']);
        $this->assertSame('#0d3d45', $sideBanner['text_color']);

        // Four quick entries, the last one a link to the deals page.
        $entries = $sections['quick_entries']->blocks()->sole()->config['items'];
        $this->assertSame(['celebrity_stores', 'global_categories', 'classifieds', 'custom'], array_column($entries, 'key'));
        $this->assertSame('/deals', $entries[3]['link_url']);
        $this->assertSame("Today's deals", $entries[3]['title_en']);
        $this->assertSame('Shop what the stars love', $entries[0]['subtitle_en']);

        $this->assertSame(12, $sections['category_circles']->blocks()->sole()->config['max_items']);
        $this->assertSame(8, $sections['brand_strip']->blocks()->sole()->config['max_items']);

        // Deals cluster: coral offer lines, "Top picks" with a CTA per tile.
        $cluster = $sections['deals_cluster']->blocks()->get()->keyBy('slot_key');
        $this->assertSame('Up to 40% off', $cluster['left']->config['tiles'][0]['badge_label_en']);
        $this->assertSame('Top picks', $cluster['right']->config['title_en']);
        $this->assertSame('تسوّق الآن', $cluster['right']->config['tiles'][0]['cta_label_ar']);

        // Dark captions on the two yellow-art tiles, white on the others.
        $trio = $sections['banner_trio']->blocks()->sole()->adImageItems()->orderBy('position')->pluck('text_color')->all();
        $this->assertSame(['#ffffff', '#0d3d45', '#ffffff'], $trio);
        $mosaic = $sections['featured_mosaic']->blocks()->sole()->adImageItems()->orderBy('position')->get();
        $this->assertSame(['#ffffff', '#0d3d45', '#ffffff'], $mosaic->pluck('text_color')->all());
        $this->assertSame('HOME MAKEOVER', $mosaic[0]->badge_label_en);
        $this->assertSame('JUST IN', $sections['product_spotlight']->blocks()->where('slot_key', 'banner')->sole()->adImageItems()->sole()->badge_label_en);

        // Every "View all" of the default home points at a storefront route.
        $routes = ['/deals', '/category', '/marketers', '/classified'];
        foreach ($all as $section) {
            $url = $section->settings['cta_url'] ?? null;
            if ($url !== null) {
                $this->assertContains($url, $routes, "{$section->template_key} links to {$url}");
            }
        }
        foreach (['category_circles', 'flash_sale', 'product_spotlight', 'brand_strip', 'product_grid'] as $template) {
            $this->assertNotEmpty($sections[$template]->settings['cta_url'] ?? null, "{$template} has a View all link");
        }
        $this->assertSame(2, $all->where('template_key', 'product_carousel')->filter(fn (PageSection $s) => ! empty($s->settings['cta_url']))->count());

        $props = $sections['value_props']->blocks()->sole()->config['items'];
        $this->assertSame(['Fast delivery', 'Secure payment', 'Easy returns', 'Genuine products'], array_column($props, 'title_en'));

        $this->assertSame('NAWY APP', $sections['app_download']->blocks()->sole()->config['badge_label_en']);
        $this->assertArrayNotHasKey('app_store_url', array_filter($sections['app_download']->blocks()->sole()->config), 'No placeholder store links in the preset.');
        $this->assertSame('Get the best deals first', $sections['newsletter']->blocks()->sole()->config['title_en']);
    }
}
