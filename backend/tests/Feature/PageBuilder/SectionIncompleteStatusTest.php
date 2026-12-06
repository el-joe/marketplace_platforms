<?php

namespace Tests\Feature\PageBuilder;

use App\Models\PageSection;
use App\Services\PageBuilder\SectionInstanceService;

class SectionIncompleteStatusTest extends PageBuilderV2TestCase
{
    private function structure(PageSection $section): array
    {
        return $this->actingAsAdmin()
            ->getJson(route('admin.page-builder.pages.structure', $section->page_id))
            ->assertOk()
            ->json('data.sections.0');
    }

    public function test_empty_app_download_section_is_incomplete_with_an_empty_state_issue(): void
    {
        $section = app(SectionInstanceService::class)->create($this->homePage(), 'app_download', null, $this->admin);

        $payload = $this->structure($section);

        $this->assertTrue($payload['status']['incomplete']);
        $issue = collect($payload['issues'])->firstWhere('code', 'store_links_missing');
        $this->assertSame('warning', $issue['level']);
        $this->assertTrue($issue['blocking']);
        $this->assertTrue($issue['empty']);
    }

    public function test_quick_entries_without_images_are_incomplete_and_hidden_ones_are_skipped(): void
    {
        $section = app(SectionInstanceService::class)->create($this->homePage(), 'quick_entries', null, $this->admin);

        $payload = $this->structure($section);
        $this->assertTrue($payload['status']['incomplete']);
        $this->assertContains('item_missing', array_column($payload['issues'], 'code'));

        $block = $section->blocks()->sole();
        $config = $block->config;
        foreach ($config['items'] as $i => $item) {
            $config['items'][$i]['is_visible'] = 0;
        }
        $block->update(['config' => $config]);

        $this->assertNotContains('item_missing', array_column($this->structure($section)['issues'], 'code'));
    }

    public function test_text_naming_another_countrys_currency_raises_a_non_blocking_warning(): void
    {
        $this->country->update(['currency_code' => 'OMR']);
        $section = app(SectionInstanceService::class)->create($this->homePage(), 'quick_entries', null, $this->admin);
        $block = $section->blocks()->sole();
        $config = $block->config;
        $config['items'][0]['subtitle_ar'] = 'للطلبات فوق 100 د.إ';
        $block->update(['config' => $config]);

        $issue = collect($this->structure($section)['issues'])->firstWhere('code', 'currency_mismatch');

        $this->assertNotNull($issue);
        $this->assertFalse($issue['blocking']);
    }
}
