<?php

namespace App\Services\PageBuilder;

use App\Models\Admin;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PageSection;
use App\Models\PaidAdBooking;
use App\Services\Ads\AdSlotBlockGuard;
use App\Services\PageBuilder\Kinds\BlockKind;
use App\Services\PageBuilder\Kinds\BlockKindRegistry;
use App\Services\PageBuilder\Templates\Field;
use App\Services\PageBuilder\Templates\SectionSettings;
use App\Services\PageBuilder\Templates\SectionTemplate;
use App\Services\PageBuilder\Templates\SectionTemplateRegistry;
use App\Services\PageBuilderService as AdminPageBuilderService;
use App\Services\Shared\PageCacheService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Section instances (SPEC §1 layers B–D): add a section from a template, edit its settings,
 * enable/disable, duplicate, delete and reorder. The structure of a section always comes from its template.
 */
class SectionInstanceService
{
    /** Kinds whose data moves by the minute: keep the page skeleton cache short. */
    private const SHORT_TTL_KINDS = ['flash_sale', 'mega_deals', 'deal_of_day', 'countdown_timer', 'product_row'];

    public function __construct(
        private readonly SectionTemplateRegistry $templates,
        private readonly BlockKindRegistry $kinds,
        private readonly BlockContentService $content,
        private readonly PageCacheService $pageCache,
        private readonly AdSlotBlockGuard $adSlotGuard,
        private readonly AdminPageBuilderService $adminService,
    ) {}

    /**
     * Add a section built from a template: the section row plus one block per slot, filled with the
     * template defaults (optionally overridden, e.g. by a preset).
     *
     * @param  int|null  $position  0-based index among the page's sections; null = at the end
     * @param  array{name_en?: string, name_ar?: string, settings?: array<string, mixed>, background_color?: ?string, slots?: array<string, array{config?: array<string, mixed>, items?: list<array<string, mixed>>, products?: list<string>, categories?: list<string>, brands?: list<string>}>}  $overrides
     * @param  bool|null  $visible  null = hidden on published pages, visible on drafts
     *
     * @throws ValidationException
     */
    public function create(Page $page, string $templateKey, ?int $position, Admin $admin, array $overrides = [], ?bool $visible = null): PageSection
    {
        $template = $this->templates->find($templateKey);

        if ($template === null) {
            throw ValidationException::withMessages(['template_key' => [__('admin.page_builder.v2.errors.unknown_template')]]);
        }
        if ($template->isLegacy()) {
            throw ValidationException::withMessages(['template_key' => [__('admin.page_builder.v2.errors.template_not_addable')]]);
        }
        if (! $template->allowsPageType((string) $page->page_type)) {
            throw ValidationException::withMessages(['template_key' => [__('admin.page_builder.v2.errors.template_not_allowed')]]);
        }

        $section = DB::transaction(function () use ($page, $template, $position, $admin, $overrides, $visible) {
            $defaults = $template->defaults();

            $section = new PageSection([
                'page_id' => $page->id,
                'name' => $overrides['name_en'] ?? __($template->name(), [], 'en'),
                'name_en' => $overrides['name_en'] ?? __($template->name(), [], 'en'),
                'name_ar' => $overrides['name_ar'] ?? __($template->name(), [], 'ar'),
                'position' => 0,
                'is_visible' => $visible ?? ! $page->isPublished(),
                'background_color' => $overrides['background_color'] ?? null,
                'layout' => $template->legacyProjection()['layout'] ?? 'stack',
                'columns_config' => $template->legacyColumnsConfig(),
                'template_key' => $template->key(),
                'template_version' => $template->version(),
                'settings' => $this->cleanSettings($template, array_merge($defaults['settings'] ?? [], $overrides['settings'] ?? [])),
                'device_target' => 'all',
            ]);
            $section->save();

            $this->insertAt($page, $section, $position);

            foreach ($template->slots() as $index => $slot) {
                $kind = $this->kinds->get($slot->kind);
                $slotDefaults = $defaults['slots'][$slot->key] ?? [];
                $slotOverrides = $overrides['slots'][$slot->key] ?? [];

                $block = PageBlock::create([
                    'page_id' => $page->id,
                    'section_id' => $section->id,
                    'slot_key' => $slot->key,
                    'block_type' => $slot->kind,
                    'position' => $index,
                    'column_index' => $template->legacyColumnOf($slot->key),
                    'config' => array_merge($kind->defaultConfig(), $slotDefaults['config'] ?? [], $slotOverrides['config'] ?? []),
                    'is_visible' => true,
                    'device_target' => 'all',
                    'audience' => 'all',
                    'cache_ttl_seconds' => in_array($slot->kind, self::SHORT_TTL_KINDS, true) ? 60 : 300,
                    'created_by_admin_id' => $admin->id,
                ]);

                $items = $slotOverrides['items'] ?? $slotDefaults['items'] ?? null;
                if ($items === null && ! ($kind->storesItemsInConfig() && ! empty($block->config[$kind->configItemsKey()]))) {
                    $items = $this->content->blankItems($kind, $slot);
                }
                if ($items !== null) {
                    $this->content->seedItems($block, $items);
                }

                foreach (['products', 'categories', 'brands'] as $list) {
                    if (! empty($slotOverrides[$list]) && in_array($list, $kind->childLists(), true)) {
                        $this->content->save($block, [$list => $slotOverrides[$list]], $admin);
                    }
                }

                $this->adminService->writeBlockRevision($block, $admin, 'created');
            }

            $this->touchPage($page, $admin);

            return $section;
        });

        $this->pageCache->bustPage($page);

        return $section->refresh();
    }

    /**
     * Validation rules of the section form: common columns at the top level, template settings under `settings.`.
     *
     * @return array<string, mixed>
     */
    public function settingsRules(PageSection $section): array
    {
        $rules = ['settings' => ['sometimes', 'array']];

        foreach (SectionSettings::commonFields() as $field) {
            $rules += $field->validationRules('');
        }

        foreach ($this->settingsSchema($section) as $field) {
            $rules += $field->validationRules('settings.');
        }

        return $rules;
    }

    /**
     * @return list<Field>
     */
    public function settingsSchema(PageSection $section): array
    {
        return $section->template()?->settingsSchema() ?? SectionSettings::spacingFields();
    }

    /**
     * Save the section form (heading, background, spacing, device, schedule, admin label).
     *
     * @param  array<string, mixed>  $data  validated with settingsRules()
     */
    public function updateSettings(PageSection $section, array $data, Admin $admin): PageSection
    {
        $attributes = [];

        foreach (['name_en', 'name_ar', 'background_color', 'background_image_url_en', 'background_image_url_ar', 'background_image_type', 'device_target', 'visible_from', 'visible_until'] as $key) {
            if (array_key_exists($key, $data)) {
                $attributes[$key] = $data[$key];
            }
        }

        if (array_key_exists('name_en', $attributes)) {
            $attributes['name_en'] = $attributes['name_en'] ?: $section->name;
            $attributes['name'] = $attributes['name_en'];
        }
        if (array_key_exists('background_image_url_en', $attributes)) {
            $attributes['background_image_url'] = $attributes['background_image_url_en'];
        }
        if (array_key_exists('background_image_type', $attributes)) {
            $attributes['background_image_type'] = $attributes['background_image_type'] ?: 'section';
        }
        if (array_key_exists('device_target', $attributes)) {
            $attributes['device_target'] = $attributes['device_target'] ?: 'all';
        }

        if (array_key_exists('settings', $data)) {
            $allowed = [];
            foreach ($this->settingsSchema($section) as $field) {
                array_push($allowed, ...$field->inputKeys());
            }

            $attributes['settings'] = array_merge(
                $section->settings ?? [],
                array_intersect_key((array) $data['settings'], array_flip($allowed)),
            );
        }

        $section->update($attributes);

        if ($section->page) {
            $this->touchPage($section->page, $admin);
            $this->pageCache->bustPage($section->page);
        }

        return $section->refresh();
    }

    /**
     * Enable or disable a section. Disabling one that holds active paid-ad bookings needs confirmation.
     *
     * @throws AdBookingConfirmationRequired
     */
    public function setVisibility(PageSection $section, bool $visible, Admin $admin, bool $confirmed = false): PageSection
    {
        $blocks = $section->blocks()->get();
        $hiding = ! $visible && $section->is_visible;

        if ($hiding && ! $confirmed) {
            $bookings = $this->bookingsOn($blocks);
            if ($bookings->isNotEmpty()) {
                throw new AdBookingConfirmationRequired(
                    $bookings,
                    __('admin.ad_slots.hide_block_warning', ['count' => $bookings->count()]),
                );
            }
        }

        $section->update(['is_visible' => $visible]);

        if ($hiding) {
            $blocks->each(fn (PageBlock $block) => $this->adSlotGuard->onBlockHidden($block, 'section_hidden'));
        }

        if ($section->page) {
            $this->touchPage($section->page, $admin);
            $this->pageCache->bustPage($section->page);
        }

        return $section->refresh();
    }

    /**
     * Copy a section with its blocks and every child row, right below the original.
     * Paid items and ad bindings are not carried over; the copy is hidden on published pages.
     *
     * @throws ValidationException
     */
    public function duplicate(PageSection $section, Admin $admin): PageSection
    {
        $template = $section->template();

        if ($template === null || $template->isLegacy()) {
            throw ValidationException::withMessages(['section' => [__('admin.page_builder.v2.errors.legacy_no_duplicate')]]);
        }

        $page = $section->page()->firstOrFail();

        $copy = DB::transaction(function () use ($section, $page, $admin) {
            $copy = $section->replicate(['legacy_source']);
            $copy->name_en = trim(($section->name_en ?: $section->name).' (Copy)');
            $copy->name_ar = trim(($section->name_ar ?: $section->name).' (نسخة)');
            $copy->name = $copy->name_en;
            $copy->is_visible = $page->isPublished() ? false : $section->is_visible;
            $copy->save();

            $this->insertAt($page, $copy, $this->indexOf($page, $section) + 1);

            foreach ($section->blocks()->with(['slides', 'adImageItems', 'blockProducts', 'blockCategories', 'blockBrands', 'blockSellers'])->get() as $block) {
                $this->copyBlock($block, $copy, $admin);
            }

            $this->touchPage($page, $admin);

            return $copy;
        });

        $this->pageCache->bustPage($page);

        return $copy->refresh();
    }

    /**
     * Remove a section and its blocks (blocks are soft-deleted, so "Version history → restore" brings them back).
     * Active paid-ad bookings on its blocks need confirmation and are then cancelled with the usual refund flow.
     *
     * @throws AdBookingConfirmationRequired
     */
    public function delete(PageSection $section, Admin $admin, bool $confirmed = false): void
    {
        $page = $section->page()->first();
        $blocks = $section->blocks()->get();
        $bookings = $this->bookingsOn($blocks);

        if ($bookings->isNotEmpty() && ! $confirmed) {
            throw new AdBookingConfirmationRequired(
                $bookings,
                __('admin.page_builder.v2.messages.section_has_bookings', ['count' => $bookings->count()]),
                __('admin.ad_slots.prorated_refund_hint'),
            );
        }

        $withSlots = $blocks->filter(fn (PageBlock $block) => $this->adSlotGuard->slotsOnBlock($block)->isNotEmpty());

        DB::transaction(function () use ($section, $blocks, $page, $admin) {
            $blocks->each->delete();
            $section->delete();

            if ($page) {
                $this->renumber($page);
                $this->touchPage($page, $admin);
            }
        });

        $withSlots->each(fn (PageBlock $block) => $this->adSlotGuard->onBlockDeleted($block, $admin->id));

        if ($page) {
            $this->pageCache->bustPage($page);
        }
    }

    /**
     * @param  list<string>  $orderedSectionIds  every section id of the page, in the new order
     *
     * @throws ValidationException
     */
    public function reorder(Page $page, array $orderedSectionIds, Admin $admin): void
    {
        $current = PageSection::where('page_id', $page->id)->pluck('id')->all();
        $ordered = array_values(array_unique($orderedSectionIds));

        if (count($ordered) !== count($current) || array_diff($current, $ordered) !== []) {
            throw ValidationException::withMessages(['sections' => [__('admin.page_builder.v2.errors.reorder_mismatch')]]);
        }

        DB::transaction(function () use ($ordered, $page, $admin) {
            foreach ($ordered as $position => $id) {
                PageSection::whereKey($id)->update(['position' => $position]);
            }
            $this->touchPage($page, $admin);
        });

        $this->pageCache->bustPage($page);
    }

    /**
     * Active paid-ad bookings on any of the given blocks.
     *
     * @param  Collection<int, PageBlock>  $blocks
     * @return Collection<int, PaidAdBooking>
     */
    public function bookingsOn(Collection $blocks): Collection
    {
        return $blocks->flatMap(fn (PageBlock $block) => $this->adSlotGuard->activeBookingsOnBlock($block))->values();
    }

    /**
     * Keep only the keys the template's settings schema declares.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function cleanSettings(SectionTemplate $template, array $settings): array
    {
        $allowed = [];
        foreach ($template->settingsSchema() as $field) {
            array_push($allowed, ...$field->inputKeys());
        }

        return array_intersect_key($settings, array_flip($allowed));
    }

    private function copyBlock(PageBlock $block, PageSection $target, Admin $admin): void
    {
        $kind = $this->kinds->get($block->block_type);
        $slot = $this->content->slotOf($block);

        $copy = $block->replicate();
        $copy->section_id = $target->id;
        $copy->ab_test_id = null;
        $copy->ab_variant = null;
        $copy->created_by_admin_id = $admin->id;
        $copy->updated_by_admin_id = null;
        $copy->config = $this->withoutPaidFlags($kind, $block->config ?? []);
        $copy->save();

        // Paid creatives belong to an advertiser's booking on the original block: a fixed tile is copied
        // blank (the template still needs N tiles), a paid slide of a free list is skipped.
        $position = 0;
        foreach ($block->slides as $slide) {
            if ($slide->is_paid && $slot?->fixedItems === null) {
                continue;
            }
            $new = $slide->replicate();
            $new->page_block_id = $copy->id;
            $new->position = $position++;
            if ($slide->is_paid) {
                $new->forceFill($this->blankPaidItem($kind) + ['is_paid' => false]);
            }
            $new->save();
        }

        $position = 0;
        foreach ($block->adImageItems as $item) {
            if ($item->is_paid && $slot?->fixedItems === null) {
                continue;
            }
            $new = $item->replicate();
            $new->page_block_id = $copy->id;
            $new->position = $position++;
            if ($item->is_paid) {
                $new->forceFill($this->blankPaidItem($kind) + ['file_id' => null, 'is_paid' => false]);
            }
            $new->save();
        }

        foreach ([$block->blockProducts, $block->blockCategories, $block->blockBrands, $block->blockSellers] as $rows) {
            foreach ($rows as $row) {
                $new = $row->replicate();
                $new->page_block_id = $copy->id;
                if ($new->isFillable('added_by_admin_id')) {
                    $new->added_by_admin_id = $admin->id;
                }
                $new->save();
            }
        }

        $this->adminService->writeBlockRevision($copy, $admin, 'created', 'Duplicated from block '.$block->id);
    }

    /**
     * Null for every content column of a table-backed item (images, texts, links).
     *
     * @return array<string, null>
     */
    private function blankPaidItem(BlockKind $kind): array
    {
        $blank = [];
        foreach ($kind->itemFields() as $field) {
            if (in_array($field->type, ['image_i18n', 'text_i18n', 'textarea_i18n', 'link'], true)) {
                foreach ($field->inputKeys() as $key) {
                    $blank[$key] = null;
                }
            }
        }

        return $blank;
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function withoutPaidFlags(BlockKind $kind, array $config): array
    {
        $key = $kind->configItemsKey();

        if ($key !== null && is_array($config[$key] ?? null)) {
            $config[$key] = array_map(function ($item) {
                if (is_array($item) && ! empty($item['is_paid'])) {
                    $item['is_paid'] = false;
                }

                return $item;
            }, $config[$key]);
        }

        return $config;
    }

    /**
     * Put `$section` at index `$position` among the page's sections and renumber them 0..n-1.
     */
    private function insertAt(Page $page, PageSection $section, ?int $position): void
    {
        $ids = PageSection::where('page_id', $page->id)
            ->where('id', '!=', $section->id)
            ->orderBy('position')
            ->orderBy('created_at')
            ->pluck('id')
            ->all();

        $position = $position === null ? count($ids) : max(0, min($position, count($ids)));
        array_splice($ids, $position, 0, [$section->id]);

        foreach ($ids as $index => $id) {
            PageSection::whereKey($id)->update(['position' => $index]);
        }
    }

    private function indexOf(Page $page, PageSection $section): int
    {
        $index = PageSection::where('page_id', $page->id)
            ->orderBy('position')
            ->orderBy('created_at')
            ->pluck('id')
            ->search($section->id);

        return $index === false ? 0 : (int) $index;
    }

    private function renumber(Page $page): void
    {
        PageSection::where('page_id', $page->id)
            ->orderBy('position')
            ->orderBy('created_at')
            ->pluck('id')
            ->each(fn (string $id, int $index) => PageSection::whereKey($id)->update(['position' => $index]));
    }

    private function touchPage(Page $page, Admin $admin): void
    {
        $page->forceFill(['last_edited_by_admin_id' => $admin->id])->save();
    }
}
