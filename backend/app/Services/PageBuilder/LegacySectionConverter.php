<?php

namespace App\Services\PageBuilder;

use App\Models\Admin;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PageSection;
use App\Services\PageBuilder\Templates\SectionTemplate;
use App\Services\PageBuilder\Templates\SectionTemplateRegistry;
use App\Services\Shared\PageCacheService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Legacy → v2 conversion (SPEC §5). Idempotent. Never deletes a block, slide, image or section:
 * it only sets `template_key` / `slot_key`, splits multi-block stack sections and wraps loose blocks
 * into sections of their own. Block ids, config and children are untouched.
 */
class LegacySectionConverter
{
    /** A stack section holding exactly one block of this type becomes this template. */
    public const SINGLE_BLOCK_TEMPLATES = [
        'hero_slider' => ['hero_full', 'slider'],
        'full_banner' => ['banner_full', 'banner'],
        'image_slider' => ['image_carousel', 'images'],
        'product_row' => ['product_carousel', 'products'],
        'flash_sale' => ['flash_sale', 'sale'],
        'mega_deals' => ['mega_deals', 'deals'],
        'ad_images_2col' => ['banner_duo', 'tiles'],
        'ad_images_3col' => ['banner_trio', 'tiles'],
        'ad_images_4col' => ['banner_quad', 'tiles'],
        'category_pills' => ['category_circles', 'categories'],
        'brand_strip' => ['brand_strip', 'brands'],
        'quick_entries' => ['quick_entries', 'entries'],
        'search_trends' => ['search_trends', 'trends'],
        'countdown_timer' => ['countdown_banner', 'countdown'],
        'countdown_deal' => ['countdown_banner', 'countdown'],
        'video_banner' => ['video_spotlight', 'video'],
        'text_block' => ['rich_text', 'content'],
        'newsletter_signup' => ['newsletter', 'form'],
        'divider' => ['divider', 'line'],
        'app_download_banner' => ['app_download', 'app'],
        'value_props' => ['value_props', 'props'],
        'featured_marketers' => ['featured_marketers', 'marketers'],
        'classified_showcase' => ['classifieds_showcase', 'classifieds'],
        'placement_banner' => ['placement_banner', 'placement'],
        // deal_of_day, promo_tiles, sponsored_grid and unknown types have no single-slot template: legacy_stack.
    ];

    /** Column sections matching (widths, block type per column) become this template. */
    public const COLUMN_SHAPES = [
        ['widths' => '2/3 1/3', 'types' => ['hero_slider', 'full_banner'], 'template' => 'hero_side_banner', 'slots' => ['slider', 'banner']],
        ['widths' => '1/3 1/3 1/3', 'types' => ['promo_tiles', 'mega_deals', 'promo_tiles'], 'template' => 'deals_cluster', 'slots' => ['left', 'center', 'right']],
    ];

    public function __construct(
        private readonly SectionTemplateRegistry $templates,
        private readonly PageSnapshotService $snapshots,
        private readonly PageCacheService $pageCache,
    ) {}

    /**
     * True when the page still has something to convert.
     */
    public function needsConversion(Page $page): bool
    {
        return PageSection::where('page_id', $page->id)->whereNull('template_key')->exists()
            || PageBlock::where('page_id', $page->id)->whereNull('section_id')->exists();
    }

    /**
     * Convert one page. With `$dryRun` nothing is written and the report says what would happen.
     *
     * @return array{page_id: string, page: string, changed: bool, had_sections: bool, converted: int, split: int, legacy: int, hidden: int, loose: int, sections: list<array{section: string, template: string, action: string}>}
     */
    public function convertPage(Page $page, ?Admin $by = null, bool $dryRun = false): array
    {
        $report = [
            'page_id' => $page->id,
            'page' => (string) $page->name,
            'changed' => false,
            'had_sections' => PageSection::where('page_id', $page->id)->exists(),
            'converted' => 0, 'split' => 0, 'legacy' => 0, 'hidden' => 0, 'loose' => 0,
            'sections' => [],
        ];

        if (! $this->needsConversion($page)) {
            return $report;
        }

        $run = function () use ($page, $by, $dryRun, &$report) {
            if (! $dryRun) {
                $this->snapshots->record($page, $this->actorId($page, $by), 'Before v2 conversion');
            }

            $sections = PageSection::where('page_id', $page->id)->orderBy('position')->orderBy('created_at')->get();
            $blocksBySection = PageBlock::where('page_id', $page->id)
                ->whereNotNull('section_id')
                ->orderBy('column_index')
                ->orderBy('position')
                ->get()
                ->groupBy('section_id');

            // The final order of section ids; split-off and loose-block sections are spliced in.
            $order = [];

            foreach ($sections as $section) {
                $order[] = $section->id;

                if ($section->template_key) {
                    continue; // rule 1
                }

                $blocks = $blocksBySection->get($section->id, collect())->values();
                $source = $this->legacySource($section, $blocks);

                if ($blocks->isEmpty()) {
                    // rule 5
                    $this->apply($section, 'legacy_stack', [], $source, $dryRun);
                    $this->note($report, $section->name, 'legacy_stack', 'empty', legacy: true);

                    continue;
                }

                if ($section->layout === 'columns') {
                    // rule 4
                    [$template, $slotKeys] = $this->matchColumns($section, $blocks);
                    $this->apply($section, $template, $this->pair($blocks, $slotKeys), $source, $dryRun);
                    $this->note($report, $section->name, $template, 'columns', legacy: $template === 'legacy_columns');

                    continue;
                }

                // rules 2 + 3: the first block keeps the section row, the others get sections right after it.
                $ordered = $blocks->sortBy('position')->values();
                $first = $ordered->first();

                [$template, $slotKey] = $this->matchSingle($first);
                $this->apply($section, $template, [[$first, $slotKey]], $source, $dryRun);
                $this->note($report, $section->name, $template, 'stack', legacy: $template === 'legacy_stack');

                foreach ($ordered->slice(1) as $block) {
                    [$template, $slotKey] = $this->matchSingle($block);
                    $name = $this->templateName($template);

                    $new = $this->newSection($page, $name, (bool) $section->is_visible, $template, [
                        'origin' => 'split',
                        'from_section_id' => $section->id,
                        'block_id' => $block->id,
                    ], $block, $slotKey, $dryRun, $section->background_color);

                    $order[] = $new;
                    $report['split']++;
                    $this->note($report, $name['en'], $template, 'split', legacy: $template === 'legacy_stack');
                }
            }

            // rule 6: loose blocks, appended after the real sections in block order.
            $loose = PageBlock::where('page_id', $page->id)->whereNull('section_id')->orderBy('position')->get();

            foreach ($loose as $block) {
                [$template, $slotKey] = $this->matchSingle($block);
                $name = $this->templateName($template);
                // Before v2 the storefront never rendered loose blocks of a page that had sections.
                $visible = $report['had_sections'] ? false : (bool) $block->is_visible;

                $new = $this->newSection($page, $name, $visible, $template, [
                    'origin' => 'loose_block',
                    'block_id' => $block->id,
                    'block_position' => (int) $block->position,
                    'block_was_visible' => (bool) $block->is_visible,
                ], $block, $slotKey, $dryRun);

                $order[] = $new;
                $report['loose']++;
                if ($report['had_sections']) {
                    $report['hidden']++;
                }
                $this->note($report, $name['en'], $template, 'loose', legacy: $template === 'legacy_stack');
            }

            if (! $dryRun) {
                foreach (array_values(array_filter($order)) as $position => $sectionId) {
                    PageSection::whereKey($sectionId)->update(['position' => $position]);
                }
            }

            $report['changed'] = true;
        };

        $dryRun ? $run() : DB::transaction($run);

        if (! $dryRun) {
            $this->pageCache->bustPage($page);
        }

        return $report;
    }

    /**
     * @return array{0: string, 1: string} template key, slot key
     */
    private function matchSingle(PageBlock $block): array
    {
        return self::SINGLE_BLOCK_TEMPLATES[$block->block_type] ?? ['legacy_stack', 'block_1'];
    }

    /**
     * @param  Collection<int, PageBlock>  $blocks  ordered by column_index, position
     * @return array{0: string, 1: list<string>} template key, slot key per block (same order as $blocks)
     */
    private function matchColumns(PageSection $section, Collection $blocks): array
    {
        $widths = preg_replace('/\s+/', ' ', trim((string) ($section->columnsConfigArray()['widths'] ?? '')));
        $byColumn = $blocks->groupBy(fn (PageBlock $block) => (int) $block->column_index)->sortKeys()->values();

        // A known shape has exactly one block per column, in the expected order.
        if ($byColumn->every(fn (Collection $column) => $column->count() === 1)) {
            $types = $byColumn->map(fn (Collection $column) => $column->first()->block_type)->all();

            foreach (self::COLUMN_SHAPES as $shape) {
                if ($shape['widths'] === $widths && $shape['types'] === $types) {
                    return [$shape['template'], $shape['slots']];
                }
            }
        }

        return ['legacy_columns', array_map(fn (int $i) => 'block_'.($i + 1), range(0, $blocks->count() - 1))];
    }

    /**
     * @param  Collection<int, PageBlock>  $blocks
     * @param  list<string>  $slotKeys
     * @return list<array{0: PageBlock, 1: string}>
     */
    private function pair(Collection $blocks, array $slotKeys): array
    {
        return $blocks->values()->map(fn (PageBlock $block, int $index) => [$block, $slotKeys[$index]])->all();
    }

    /**
     * Mark an existing section as an instance of `$templateKey` and bind its blocks to slots.
     * Layout, columns_config, column indexes, block config and children stay exactly as they are.
     *
     * @param  list<array{0: PageBlock, 1: string}>  $slots
     * @param  array<string, mixed>  $source
     */
    private function apply(PageSection $section, string $templateKey, array $slots, array $source, bool $dryRun): void
    {
        if ($dryRun) {
            return;
        }

        $template = $this->templates->get($templateKey);

        $section->forceFill([
            'template_key' => $templateKey,
            'template_version' => $template->version(),
            'settings' => $this->headingSettings($template, $slots) ?: null,
            'legacy_source' => $source,
        ])->save();

        foreach ($slots as [$block, $slotKey]) {
            PageBlock::whereKey($block->id)->update(['slot_key' => $slotKey]);
        }
    }

    /**
     * Create the section that wraps one block (split-off or loose). Returns the new section id
     * (null on a dry run). A split-off section passes the original section's background colour
     * (never its background image).
     *
     * @param  array{en: string, ar: string}  $name
     * @param  array<string, mixed>  $source
     */
    private function newSection(Page $page, array $name, bool $visible, string $templateKey, array $source, PageBlock $block, string $slotKey, bool $dryRun, ?string $backgroundColor = null): ?string
    {
        if ($dryRun) {
            return null;
        }

        $template = $this->templates->get($templateKey);

        $section = new PageSection;
        $section->forceFill([
            'page_id' => $page->id,
            'name' => $name['en'],
            'name_en' => $name['en'],
            'name_ar' => $name['ar'],
            'position' => 0,
            'is_visible' => $visible,
            'background_color' => $backgroundColor,
            'layout' => 'stack',
            'template_key' => $templateKey,
            'template_version' => $template->version(),
            'settings' => $this->headingSettings($template, [[$block, $slotKey]]) ?: null,
            'device_target' => 'all',
            'legacy_source' => $source,
        ])->save();

        PageBlock::whereKey($block->id)->update([
            'section_id' => $section->id,
            'slot_key' => $slotKey,
            'column_index' => 0,
        ]);

        return $section->id;
    }

    /**
     * Where a template shows the section heading instead of the block's own title, copy that title
     * into the section settings (the block config itself is left untouched).
     *
     * @param  list<array{0: PageBlock, 1: string}>  $slots
     * @return array<string, mixed>
     */
    private function headingSettings(SectionTemplate $template, array $slots): array
    {
        foreach ($slots as [$block, $slotKey]) {
            $slot = $template->slot($slotKey);
            $config = $block->config ?? [];

            if ($slot === null || ! $slot->isHidden('title')) {
                continue;
            }

            $settings = array_filter([
                'title_en' => $config['title_en'] ?? null,
                'title_ar' => $config['title_ar'] ?? null,
            ], fn ($value) => is_string($value) && trim($value) !== '');

            if ($settings !== []) {
                return $settings;
            }
        }

        return [];
    }

    /**
     * Pre-conversion snapshot of the section row and its block ids (audit / rollback).
     *
     * @param  Collection<int, PageBlock>  $blocks
     * @return array<string, mixed>
     */
    private function legacySource(PageSection $section, Collection $blocks): array
    {
        return [
            'origin' => 'section',
            'converted_at' => now()->toIso8601String(),
            'section' => [
                'name' => $section->name,
                'position' => (int) $section->position,
                'is_visible' => (bool) $section->is_visible,
                'layout' => $section->layout,
                'columns_config' => $section->columnsConfigArray(),
            ],
            'blocks' => $blocks->map(fn (PageBlock $block) => [
                'id' => $block->id,
                'block_type' => $block->block_type,
                'position' => (int) $block->position,
                'column_index' => (int) $block->column_index,
            ])->values()->all(),
        ];
    }

    /**
     * @return array{en: string, ar: string}
     */
    private function templateName(string $templateKey): array
    {
        $key = $this->templates->get($templateKey)->name();

        return ['en' => __($key, [], 'en'), 'ar' => __($key, [], 'ar')];
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function note(array &$report, ?string $section, string $template, string $action, bool $legacy): void
    {
        $report['converted']++;
        if ($legacy) {
            $report['legacy']++;
        }
        $report['sections'][] = ['section' => (string) $section, 'template' => $template, 'action' => $action];
    }

    /**
     * Who the "Before v2 conversion" revision is attributed to: the given admin, else whoever last
     * touched the page (a migration has no signed-in admin).
     */
    public function actorId(Page $page, ?Admin $by = null): string
    {
        return $by?->id
            ?? $page->last_edited_by_admin_id
            ?? $page->published_by_admin_id
            ?? PageBlock::withTrashed()->where('page_id', $page->id)->value('created_by_admin_id')
            ?? (string) Admin::query()->orderBy('created_at')->value('id');
    }
}
