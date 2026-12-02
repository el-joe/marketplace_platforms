<?php

namespace App\Services\PageBuilder;

use App\Models\Admin;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PageRevision;
use App\Models\PageSection;
use App\Models\PaidAdBooking;
use App\Models\PaidAdSlot;
use App\Services\Ads\AdSlotBlockGuard;
use App\Services\Shared\PageCacheService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Full page snapshots (SPEC §4): sections, blocks AND every child row (slides, ad images, products,
 * categories, brands, sellers), and in-place restore that keeps block ids so paid-ad slots, analytics
 * and block revisions stay attached.
 */
class PageSnapshotService
{
    /**
     * Child tables of a block and the columns that reference other tables.
     * `nullable` references are nulled when the target is gone; `required` ones drop the row.
     *
     * @var array<string, array{table: string, nullable: array<string, string>, required: array<string, string>}>
     */
    private const CHILDREN = [
        'slides' => [
            'table' => 'slider_slides',
            'nullable' => [
                'desktop_file_id' => 'files', 'desktop_file_id_en' => 'files', 'desktop_file_id_ar' => 'files',
                'mobile_file_id' => 'files', 'mobile_file_id_en' => 'files', 'mobile_file_id_ar' => 'files',
            ],
            'required' => [],
        ],
        'ad_images' => [
            'table' => 'ad_image_items',
            'nullable' => [
                'file_id' => 'files', 'file_id_en' => 'files', 'file_id_ar' => 'files',
                'mobile_file_id_en' => 'files', 'mobile_file_id_ar' => 'files',
            ],
            'required' => [],
        ],
        'products' => ['table' => 'page_block_products', 'nullable' => [], 'required' => ['product_variant_id' => 'product_variants']],
        'categories' => ['table' => 'page_block_categories', 'nullable' => [], 'required' => ['category_id' => 'categories']],
        'brands' => ['table' => 'page_block_brands', 'nullable' => [], 'required' => ['brand_id' => 'brands']],
        'sellers' => ['table' => 'page_block_sellers', 'nullable' => [], 'required' => ['seller_id' => 'vendors']],
    ];

    public function __construct(
        private readonly PageCacheService $pageCache,
        private readonly AdSlotBlockGuard $adSlotGuard,
    ) {}

    /**
     * Everything needed to bring the page back exactly as it is now.
     *
     * @return array{blocks: list<array<string, mixed>>, sections: list<array<string, mixed>>, children: array<string, array<string, list<array<string, mixed>>>>, page: array<string, mixed>}
     */
    public function capture(Page $page): array
    {
        $blocks = PageBlock::where('page_id', $page->id)->orderBy('position')->get();
        $sections = PageSection::where('page_id', $page->id)->orderBy('position')->get();
        $blockIds = $blocks->pluck('id')->all();

        $children = [];
        foreach ($blockIds as $blockId) {
            $children[$blockId] = [];
        }

        if ($blockIds !== []) {
            foreach (self::CHILDREN as $key => $definition) {
                $rows = DB::table($definition['table'])
                    ->whereIn('page_block_id', $blockIds)
                    ->orderBy('position')
                    ->get();

                foreach ($rows as $row) {
                    $children[$row->page_block_id][$key][] = (array) $row;
                }
            }
        }

        return [
            'blocks' => $blocks->map(fn (PageBlock $block) => $this->serializeBlock($block))->all(),
            'sections' => $sections->map(fn (PageSection $section) => $this->serializeSection($section))->all(),
            'children' => $children,
            'page' => [
                'id' => $page->id,
                'name' => $page->name,
                'slug' => $page->slug,
                'page_type' => $page->page_type,
                'status' => $page->status?->value ?? $page->getRawOriginal('status'),
                'version' => (int) $page->version,
                'country_id' => $page->country_id,
                'reference_id' => $page->reference_id,
                'seo_title' => $page->seo_title,
                'seo_description' => $page->seo_description,
                'og_image_url' => $page->og_image_url,
                'captured_at' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * Append a revision holding a full snapshot of the page as it is now.
     */
    public function record(Page $page, string $adminId, ?string $reason = null, ?int $version = null): PageRevision
    {
        $snapshot = $this->capture($page);

        return PageRevision::create([
            'page_id' => $page->id,
            'version' => $version ?? (int) $page->version,
            'blocks_snapshot' => $snapshot['blocks'],
            'sections_snapshot' => $snapshot['sections'],
            'children_snapshot' => $snapshot['children'],
            'page_snapshot' => $snapshot['page'],
            'published_by_admin_id' => $adminId,
            'publish_reason' => $reason !== null && $reason !== '' ? mb_substr($reason, 0, 255) : null,
        ]);
    }

    /**
     * Rebuild the page from a revision IN PLACE: sections and blocks that still exist (even soft-deleted)
     * keep their ids; blocks that are not part of the revision are soft-deleted; child rows are replaced
     * when the revision carries them (revisions written before v2 do not — their children are left as they are).
     *
     * Paid-ad slots follow the block ids, so only what the restore actually removes matters: a block that
     * is not part of the revision, or the slide / ad image a slot is bound to. Active bookings on those
     * need confirmation and are then cancelled with the usual refund flow (as section delete / reset do).
     *
     * @throws AdBookingConfirmationRequired
     */
    public function restore(PageRevision $revision, Admin $admin, bool $confirmed = false): void
    {
        $impact = $this->adImpactOfRestore($revision);

        if ($impact['bookings']->isNotEmpty() && ! $confirmed) {
            throw new AdBookingConfirmationRequired(
                $impact['bookings'],
                __('admin.page_builder.v2.messages.restore_has_bookings', ['count' => $impact['bookings']->count()]),
                __('admin.ad_slots.prorated_refund_hint'),
            );
        }

        DB::transaction(function () use ($revision, $admin) {
            $page = $revision->page()->firstOrFail();

            $sectionRows = is_array($revision->sections_snapshot) ? $revision->sections_snapshot : [];
            $blockRows = is_array($revision->blocks_snapshot) ? $revision->blocks_snapshot : [];
            $children = is_array($revision->children_snapshot) ? $revision->children_snapshot : null;

            // ── Sections ────────────────────────────────────────────────────
            $existingSections = PageSection::where('page_id', $page->id)->get()->keyBy('id');
            $keptSectionIds = [];

            foreach ($sectionRows as $row) {
                $section = isset($row['id']) ? ($existingSections->get($row['id']) ?? PageSection::find($row['id'])) : null;

                if ($section !== null && $section->page_id !== $page->id) {
                    $section = null; // the id now belongs to another page: recreate under a new id
                    unset($row['id']);
                }

                $section ??= new PageSection;
                if (! $section->exists && isset($row['id'])) {
                    $section->id = $row['id'];
                }

                $section->forceFill($this->sectionAttributes($row, $page->id))->save();
                $keptSectionIds[] = $section->id;
            }

            // ── Blocks ──────────────────────────────────────────────────────
            $existingBlocks = PageBlock::withTrashed()->where('page_id', $page->id)->get()->keyBy('id');
            $keptBlockIds = [];

            foreach ($blockRows as $index => $row) {
                $block = isset($row['id']) ? ($existingBlocks->get($row['id']) ?? PageBlock::withTrashed()->find($row['id'])) : null;

                if ($block !== null && $block->page_id !== $page->id) {
                    $block = null;
                    unset($row['id']);
                }

                $block ??= new PageBlock;
                if (! $block->exists) {
                    if (isset($row['id'])) {
                        $block->id = $row['id'];
                    }
                    $block->created_by_admin_id = $admin->id;
                }

                $sectionId = $row['section_id'] ?? null;
                $sectionId = $sectionId !== null && in_array($sectionId, $keptSectionIds, true) ? $sectionId : null;

                $block->forceFill($this->blockAttributes($row, $page->id, $sectionId, $index));
                $block->updated_by_admin_id = $admin->id;
                $block->deleted_at = null;
                $block->save();

                $keptBlockIds[] = $block->id;

                if ($children !== null && isset($row['id'])) {
                    $this->restoreChildren($block->id, $children[$row['id']] ?? []);
                }
            }

            PageBlock::where('page_id', $page->id)->whereNotIn('id', $keptBlockIds)->get()->each->delete();
            PageSection::where('page_id', $page->id)->whereNotIn('id', $keptSectionIds)->delete();

            $page->version = (int) $page->version + 1;
            $page->last_edited_by_admin_id = $admin->id;
            $page->save();

            $this->record($page, $admin->id, 'Restored from version '.$revision->version);
        });

        foreach ($impact['blocks'] as $block) {
            $this->adSlotGuard->onBlockDeleted($block, $admin->id);
        }

        foreach ($impact['items'] as [$block, $itemPosition]) {
            $this->adSlotGuard->onItemDeleted($block, $itemPosition, $admin->id);
        }

        $this->pageCache->bustPage($revision->page()->firstOrFail());
    }

    /**
     * What restoring this revision takes away from the page's paid-ad slots: blocks with slots that are
     * not in the revision (they get soft-deleted), item positions whose bound slide / ad image is not in
     * the revision's children, and the active bookings on either.
     *
     * @return array{bookings: Collection<int, PaidAdBooking>, blocks: list<PageBlock>, items: list<array{0: PageBlock, 1: int}>}
     */
    public function adImpactOfRestore(PageRevision $revision): array
    {
        $impact = ['bookings' => collect(), 'blocks' => [], 'items' => []];

        $blocks = PageBlock::where('page_id', $revision->page_id)->get()->keyBy('id');
        $slotsByBlock = $blocks->isEmpty()
            ? collect()
            : PaidAdSlot::whereIn('page_block_id', $blocks->keys())->whereNull('deleted_at')->get()->groupBy('page_block_id');

        if ($slotsByBlock->isEmpty()) {
            return $impact;
        }

        $blockRows = is_array($revision->blocks_snapshot) ? $revision->blocks_snapshot : [];
        $keptBlockIds = array_filter(array_column($blockRows, 'id'));
        $children = is_array($revision->children_snapshot) ? $revision->children_snapshot : null;

        foreach ($slotsByBlock as $blockId => $slots) {
            $block = $blocks->get($blockId);

            if (! in_array($blockId, $keptBlockIds, true)) {
                $impact['blocks'][] = $block;
                $impact['bookings'] = $impact['bookings']->concat($this->adSlotGuard->activeBookingsOnBlock($block));

                continue;
            }

            if ($children === null) {
                continue; // pre-v2 revision: child rows are left as they are
            }

            $restoredItemIds = array_column([
                ...array_filter($children[$blockId]['slides'] ?? [], 'is_array'),
                ...array_filter($children[$blockId]['ad_images'] ?? [], 'is_array'),
            ], 'id');

            $positions = $slots
                ->filter(fn (PaidAdSlot $slot) => $slot->bound_item_id !== null
                    && $slot->item_position !== null
                    && ! in_array($slot->bound_item_id, $restoredItemIds, true))
                ->pluck('item_position')
                ->unique();

            foreach ($positions as $position) {
                $impact['items'][] = [$block, (int) $position];
                $impact['bookings'] = $impact['bookings']->concat($this->adSlotGuard->activeBookingsAtPosition($blockId, (int) $position));
            }
        }

        $impact['bookings'] = $impact['bookings']->unique('id')->values();

        return $impact;
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $children
     */
    private function restoreChildren(string $blockId, array $children): void
    {
        foreach (self::CHILDREN as $key => $definition) {
            $rows = array_values(array_filter($children[$key] ?? [], fn ($row) => is_array($row) && isset($row['id'])));
            $table = $definition['table'];

            DB::table($table)
                ->where('page_block_id', $blockId)
                ->whereNotIn('id', array_column($rows, 'id'))
                ->delete();

            if ($rows === []) {
                continue;
            }

            // Which referenced rows still exist (one query per referenced column).
            $existing = [];
            foreach ([...$definition['nullable'], ...$definition['required']] as $column => $target) {
                $ids = array_values(array_unique(array_filter(array_column($rows, $column))));
                $existing[$column] = $ids === [] ? [] : DB::table($target)->whereIn('id', $ids)->pluck('id')->map(fn ($id) => (string) $id)->all();
            }

            foreach ($rows as $row) {
                foreach ($definition['required'] as $column => $target) {
                    if (! in_array((string) ($row[$column] ?? ''), $existing[$column], true)) {
                        continue 2;
                    }
                }
                foreach ($definition['nullable'] as $column => $target) {
                    if (isset($row[$column]) && ! in_array((string) $row[$column], $existing[$column], true)) {
                        $row[$column] = null;
                    }
                }

                $row['page_block_id'] = $blockId;
                $id = $row['id'];
                unset($row['id']);

                DB::table($table)->updateOrInsert(['id' => $id], $row);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeBlock(PageBlock $block): array
    {
        return [
            'id' => $block->id,
            'block_type' => $block->block_type,
            'section_id' => $block->section_id,
            'slot_key' => $block->slot_key,
            'column_index' => $block->column_index !== null ? (int) $block->column_index : null,
            'position' => (int) $block->position,
            'config' => $block->config ?? [],
            'is_visible' => (bool) $block->is_visible,
            'visible_from' => optional($block->visible_from)->toIso8601String(),
            'visible_until' => optional($block->visible_until)->toIso8601String(),
            'device_target' => $block->device_target,
            'audience' => $block->audience,
            'app_context_key' => $block->app_context_key,
            'country_override' => $block->country_override,
            'cache_ttl_seconds' => (int) $block->cache_ttl_seconds,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSection(PageSection $section): array
    {
        return [
            'id' => $section->id,
            'name' => $section->name,
            'name_en' => $section->name_en,
            'name_ar' => $section->name_ar,
            'position' => (int) $section->position,
            'is_visible' => (bool) $section->is_visible,
            'background_color' => $section->background_color,
            'background_image_url' => $section->background_image_url,
            'background_image_url_en' => $section->background_image_url_en,
            'background_image_url_ar' => $section->background_image_url_ar,
            'background_image_type' => $section->background_image_type,
            'padding_top' => (int) $section->padding_top,
            'padding_bottom' => (int) $section->padding_bottom,
            'max_width' => $section->max_width,
            'layout' => $section->layout,
            'columns_config' => $section->columnsConfigArray(),
            'template_key' => $section->template_key,
            'template_version' => (int) ($section->template_version ?? 1),
            'settings' => $section->settings,
            'device_target' => $section->device_target ?: 'all',
            'visible_from' => optional($section->visible_from)->toIso8601String(),
            'visible_until' => optional($section->visible_until)->toIso8601String(),
            'legacy_source' => $section->legacy_source,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function sectionAttributes(array $row, string $pageId): array
    {
        $name = $row['name'] ?? $row['name_en'] ?? 'Section';

        return [
            'page_id' => $pageId,
            'name' => $name,
            'name_en' => $row['name_en'] ?? $name,
            'name_ar' => $row['name_ar'] ?? $name,
            'position' => (int) ($row['position'] ?? 0),
            'is_visible' => (bool) ($row['is_visible'] ?? true),
            'background_color' => $row['background_color'] ?? null,
            'background_image_url' => $row['background_image_url'] ?? null,
            'background_image_url_en' => $row['background_image_url_en'] ?? $row['background_image_url'] ?? null,
            'background_image_url_ar' => $row['background_image_url_ar'] ?? $row['background_image_url'] ?? null,
            'background_image_type' => $row['background_image_type'] ?? 'section',
            'padding_top' => (int) ($row['padding_top'] ?? 0),
            'padding_bottom' => (int) ($row['padding_bottom'] ?? 0),
            'max_width' => $row['max_width'] ?? null,
            'layout' => $row['layout'] ?? 'stack',
            'columns_config' => $row['columns_config'] ?? null,
            'template_key' => $row['template_key'] ?? null,
            'template_version' => (int) ($row['template_version'] ?? 1),
            'settings' => $row['settings'] ?? null,
            'device_target' => $row['device_target'] ?? 'all',
            'visible_from' => $row['visible_from'] ?? null,
            'visible_until' => $row['visible_until'] ?? null,
            'legacy_source' => $row['legacy_source'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function blockAttributes(array $row, string $pageId, ?string $sectionId, int $index): array
    {
        return [
            'page_id' => $pageId,
            'section_id' => $sectionId,
            'slot_key' => $row['slot_key'] ?? null,
            'block_type' => $row['block_type'] ?? 'text_block',
            'column_index' => (int) ($row['column_index'] ?? 0),
            'position' => (int) ($row['position'] ?? $index),
            'config' => $row['config'] ?? [],
            'is_visible' => (bool) ($row['is_visible'] ?? true),
            'visible_from' => $row['visible_from'] ?? null,
            'visible_until' => $row['visible_until'] ?? null,
            'device_target' => $row['device_target'] ?? 'all',
            'audience' => $row['audience'] ?? 'all',
            'app_context_key' => $row['app_context_key'] ?? null,
            'country_override' => $row['country_override'] ?? null,
            'cache_ttl_seconds' => (int) ($row['cache_ttl_seconds'] ?? 300),
        ];
    }
}
