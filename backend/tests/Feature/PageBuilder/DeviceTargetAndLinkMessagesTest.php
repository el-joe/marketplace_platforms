<?php

namespace Tests\Feature\PageBuilder;

use App\Models\Country;
use App\Models\Page;
use App\Services\PageBuilder\SectionInstanceService;
use App\Services\Shared\PageBuilderService;

class DeviceTargetAndLinkMessagesTest extends PageBuilderV2TestCase
{
    /**
     * @return list<string> template keys of the sections the given client would receive
     */
    private function visibleFor(Page $page, string $device, bool $app = false): array
    {
        $skeleton = app(PageBuilderService::class)->previewSkeleton($page, $device, 'guest', ['app' => $app]);

        return array_column($skeleton['sections'], 'name');
    }

    public function test_device_targets_decide_where_a_section_shows(): void
    {
        $page = $this->homePage();
        $service = app(SectionInstanceService::class);
        foreach (['all', 'desktop', 'mobile', 'web', 'app'] as $target) {
            $section = $service->create($page, 'divider', null, $this->admin, [], true);
            $section->update(['device_target' => $target, 'name' => $target, 'name_en' => $target]);
        }

        $names = fn (array $found) => array_values(array_intersect(['all', 'desktop', 'mobile', 'web', 'app'], $found));

        $this->assertSame(['all', 'desktop', 'web'], $names($this->visibleFor($page, 'desktop')));
        $this->assertSame(['all', 'desktop', 'web'], $names($this->visibleFor($page, 'tablet')), 'A tablet follows the desktop.');
        $this->assertSame(['all', 'mobile', 'web'], $names($this->visibleFor($page, 'mobile')));
        $this->assertSame(['all', 'mobile', 'app'], $names($this->visibleFor($page, 'mobile', true)), 'The app never gets website-only sections.');
    }

    public function test_website_only_is_an_accepted_section_device_target(): void
    {
        $section = app(SectionInstanceService::class)->create($this->homePage(), 'divider', null, $this->admin);

        $this->actingAsAdmin()->putJson(route('admin.page-builder.sections.update', $section), ['device_target' => 'web'])->assertOk();

        $this->assertSame('web', $section->fresh()->device_target);
    }

    public function test_link_fields_share_one_clear_validation_message(): void
    {
        $section = app(SectionInstanceService::class)->create($this->homePage(), 'app_download', null, $this->admin);
        $block = $section->blocks()->sole();

        $this->actingAsAdmin()->postJson(route('admin.page-builder.blocks.content', $block), ['config' => ['app_store_url' => 'not a link']])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['config.app_store_url'])
            ->assertJsonPath('errors', fn ($e) => $e['config.app_store_url'][0] === __('admin.page_builder.invalid_link'));
    }

    public function test_links_on_the_storefront_domain_are_saved_as_paths(): void
    {
        config(['app.frontend_url' => 'https://nawyweb.com']);
        $section = app(SectionInstanceService::class)->create($this->homePage(), 'quick_entries', null, $this->admin);
        $block = $section->blocks()->sole();
        $items = $block->config['items'];
        $items[0] = ['key' => 'custom', 'link_url' => 'http://www.nawyweb.com/uae-ar/category/phones?sort=new'] + $items[0];
        $items[1] = ['key' => 'custom', 'link_url' => 'https://example.org/promo'] + $items[1];

        $this->actingAsAdmin()->postJson(route('admin.page-builder.blocks.content', $block), ['items' => $items])->assertOk();

        $saved = $block->fresh()->config['items'];
        $this->assertSame('/uae-ar/category/phones?sort=new', $saved[0]['link_url']);
        $this->assertSame('https://example.org/promo', $saved[1]['link_url'], 'Other domains stay absolute.');
    }

    public function test_quick_entry_alt_text_is_saved_and_returned_to_the_storefront(): void
    {
        $page = $this->homePage();
        $section = app(SectionInstanceService::class)->create($page, 'quick_entries', null, $this->admin);
        $block = $section->blocks()->sole();
        $items = $block->config['items'];
        $items[0] += ['alt_text_en' => 'Celebrity stores banner', 'alt_text_ar' => 'بانر متاجر المشاهير', 'image_url_en' => 'https://example.test/a.jpg'];

        $this->actingAsAdmin()->postJson(route('admin.page-builder.blocks.content', $block), ['items' => $items])->assertOk();

        $this->assertSame('بانر متاجر المشاهير', $block->fresh()->config['items'][0]['alt_text_ar']);
    }

    public function test_copy_check_lists_countries_that_already_have_a_page_with_the_name(): void
    {
        $page = $this->homePage(['name' => 'Eid']);
        $other = Country::factory()->create(['site_code' => 'omn', 'iso_code_2' => 'OM', 'is_active' => true]);
        Page::create(['country_id' => $other->id, 'page_type' => 'home', 'name' => 'Eid', 'slug' => 'eid', 'status' => 'draft', 'version' => 1]);

        $this->actingAsAdmin()->getJson(route('admin.page-builder.pages.copy-check', $page))
            ->assertOk()
            ->assertJsonPath('data.existing_country_ids', [$other->id]);
        $this->actingAsAdmin()->getJson(route('admin.page-builder.pages.copy-check', ['page' => $page, 'name' => 'Other']))
            ->assertJsonPath('data.existing_country_ids', []);
    }
}
