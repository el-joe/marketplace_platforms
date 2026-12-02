<?php

namespace App\Services\PageBuilder;

use App\Models\AdImageItem;
use App\Models\Admin;
use App\Models\PageBlock;
use App\Models\PageBlockBrand;
use App\Models\PageBlockCategory;
use App\Models\PageBlockProduct;
use App\Models\SliderSlide;
use App\Services\Ads\AdSlotBlockGuard;
use App\Services\PageBuilder\Kinds\BlockKind;
use App\Services\PageBuilder\Kinds\BlockKindRegistry;
use App\Services\PageBuilder\Templates\Field;
use App\Services\PageBuilder\Templates\SectionTemplateRegistry;
use App\Services\PageBuilder\Templates\SlotDefinition;
use App\Services\PageBuilderService as AdminPageBuilderService;
use App\Services\Shared\PageCacheService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves the content of one block (config, items and picked products / categories / brands) against its
 * kind schema, and enforces the template's item rules (SPEC §1 "Fixed items", §8):
 * fixed-item slots can be edited but never grow or shrink; slider-style slots stay within min/max.
 */
class BlockContentService
{
    public function __construct(
        private readonly BlockKindRegistry $kinds,
        private readonly SectionTemplateRegistry $templates,
        private readonly PageCacheService $pageCache,
        private readonly AdSlotBlockGuard $adSlotGuard,
        private readonly AdminPageBuilderService $adminService,
    ) {}

    public function kindOf(PageBlock $block): BlockKind
    {
        return $this->kinds->get($block->block_type);
    }

    /**
     * The template slot a block fills, or null for blocks of legacy / un-converted sections.
     */
    public function slotOf(PageBlock $block): ?SlotDefinition
    {
        if (! $block->slot_key || ! $block->section_id) {
            return null;
        }

        return $this->templates->find($block->section?->template_key)?->slot($block->slot_key);
    }

    /**
     * Validation rules for the content payload of this block.
     *
     * @return array<string, mixed>
     */
    public function rules(PageBlock $block): array
    {
        return $this->kindOf($block)->rules($this->slotOf($block));
    }

    /**
     * @param  array{config?: array<string, mixed>, items?: list<array<string, mixed>>, products?: list<string>, categories?: list<string>, brands?: list<string>}  $data  validated with rules()
     *
     * @throws ValidationException|AdBookingConfirmationRequired
     */
    public function save(PageBlock $block, array $data, Admin $admin, bool $confirmed = false): PageBlock
    {
        $kind = $this->kindOf($block);
        $slot = $this->slotOf($block);
        $afterCommit = [];

        DB::transaction(function () use ($block, $data, $admin, $confirmed, $kind, $slot, &$afterCommit) {
            $config = $block->config ?? [];
            $oldSource = $config['source'] ?? null;

            if (array_key_exists('config', $data)) {
                $config = $this->mergeConfig($kind, $slot, $config, (array) $data['config']);
            }

            if (array_key_exists('items', $data) && $kind->hasItems()) {
                // Validated wildcard data is rebuilt rule by rule, so restore the submitted order first.
                $items = (array) $data['items'];
                ksort($items);
                $items = array_values($items);

                if ($kind->storesItemsInConfig()) {
                    $config = $this->saveConfigItems($kind, $slot, $config, $items);
                } else {
                    $afterCommit = $this->saveTableItems($block, $kind, $slot, $items, $admin, $confirmed);
                }
            }

            $block->config = $kind->sanitizeConfig($config);
            $block->updated_by_admin_id = $admin->id;
            $block->save();

            foreach (['products', 'categories', 'brands'] as $list) {
                if (array_key_exists($list, $data) && in_array($list, $kind->childLists(), true)) {
                    $ids = (array) $data[$list];
                    ksort($ids);
                    $this->syncChildList($block, $list, array_values($ids), $admin);
                }
            }

            // A source other than "manual" makes the hand-picked list meaningless (same as the pre-v2 editor).
            $newSource = $block->config['source'] ?? null;
            if ($oldSource === 'manual' && $newSource !== null && $newSource !== 'manual' && ! array_key_exists('products', $data)) {
                PageBlockProduct::where('page_block_id', $block->id)->delete();
            }

            $this->adminService->writeBlockRevision($block, $admin, 'config_updated');

            if ($block->page) {
                $block->page->forceFill(['last_edited_by_admin_id' => $admin->id])->save();
            }
        });

        foreach ($afterCommit as $callback) {
            $callback();
        }

        $this->pageCache->bustBlock($block);

        return $block->refresh();
    }

    /**
     * Create the initial items of a new block without any count check (template defaults, presets, duplicates).
     *
     * @param  list<array<string, mixed>>  $items
     */
    public function seedItems(PageBlock $block, array $items): void
    {
        $kind = $this->kindOf($block);

        if (! $kind->hasItems()) {
            return;
        }

        if ($kind->storesItemsInConfig()) {
            $config = $block->config ?? [];
            $config[$kind->configItemsKey()] = array_map(
                fn (array $item) => $this->onlyItemKeys($kind, $item, []),
                array_values($items),
            );
            $block->config = $config;
            $block->save();

            return;
        }

        foreach (array_values($items) as $position => $item) {
            $this->writeItemRow($block, $kind, null, $item, $position);
        }
    }

    /**
     * Blank items a new block of this slot starts with.
     *
     * @return list<array<string, mixed>>
     */
    public function blankItems(BlockKind $kind, ?SlotDefinition $slot): array
    {
        $count = $slot?->fixedItems ?? $slot?->minItems ?? 0;

        return array_map(fn (int $index) => $kind->defaultItem($index), $count > 0 ? range(0, $count - 1) : []);
    }

    /**
     * Items beyond the template's fixed count (left over from the pre-v2 editor): the "remove extra" action.
     *
     * @throws ValidationException|AdBookingConfirmationRequired
     */
    public function removeExtraItems(PageBlock $block, Admin $admin, bool $confirmed = false): int
    {
        $kind = $this->kindOf($block);
        $slot = $this->slotOf($block);
        $fixed = $slot?->fixedItems;

        if ($fixed === null || ! $kind->hasItems() || $this->itemCount($block, $kind) <= $fixed) {
            throw ValidationException::withMessages(['items' => [__('admin.page_builder.v2.errors.no_extra_items')]]);
        }

        $removed = 0;
        $afterCommit = [];

        DB::transaction(function () use ($block, $kind, $fixed, $admin, $confirmed, &$removed, &$afterCommit) {
            if ($kind->storesItemsInConfig()) {
                $config = $block->config ?? [];
                $items = array_values((array) ($config[$kind->configItemsKey()] ?? []));
                $removed = count($items) - $fixed;
                $config[$kind->configItemsKey()] = array_slice($items, 0, $fixed);
                $block->config = $config;
            } else {
                $extras = $this->itemQuery($block, $kind)->orderBy('position')->get()->slice($fixed)->values();
                $afterCommit = $this->deleteItemRows($block, $extras, $admin, $confirmed);
                $removed = $extras->count();
            }

            $block->updated_by_admin_id = $admin->id;
            $block->save();
            $this->adminService->writeBlockRevision($block, $admin, 'config_updated', 'Removed extra items');
        });

        foreach ($afterCommit as $callback) {
            $callback();
        }

        $this->pageCache->bustBlock($block);

        return $removed;
    }

    /**
     * Guard for the pre-v2 "add slide / add image" endpoints.
     *
     * @throws ValidationException
     */
    public function assertCanAddItem(PageBlock $block): void
    {
        $slot = $this->slotOf($block);
        if ($slot === null) {
            return;
        }

        $count = $this->itemCount($block, $this->kindOf($block));

        if ($slot->fixedItems !== null && $count >= $slot->fixedItems) {
            throw ValidationException::withMessages(['items' => [__('admin.page_builder.v2.errors.fixed_items', ['count' => $slot->fixedItems])]]);
        }
        if ($slot->maxItems !== null && $count >= $slot->maxItems) {
            throw ValidationException::withMessages(['items' => [__('admin.page_builder.v2.errors.max_items', ['max' => $slot->maxItems])]]);
        }
    }

    /**
     * Guard for the pre-v2 "delete slide / delete image" endpoints.
     *
     * @throws ValidationException
     */
    public function assertCanRemoveItem(PageBlock $block): void
    {
        $slot = $this->slotOf($block);
        if ($slot === null) {
            return;
        }

        $count = $this->itemCount($block, $this->kindOf($block));

        if ($slot->fixedItems !== null && $count <= $slot->fixedItems) {
            throw ValidationException::withMessages(['items' => [__('admin.page_builder.v2.errors.fixed_items', ['count' => $slot->fixedItems])]]);
        }
        if ($slot->minItems !== null && $count <= $slot->minItems) {
            throw ValidationException::withMessages(['items' => [__('admin.page_builder.v2.errors.min_items', ['min' => $slot->minItems])]]);
        }
    }

    /**
     * Guard for the pre-v2 "save block config" endpoint: tiles kept in the config of a template-managed
     * block obey the same count rules as the v2 content endpoint.
     *
     * @param  array<string, mixed>  $newConfig
     *
     * @throws ValidationException
     */
    public function assertConfigItemCount(PageBlock $block, array $newConfig): void
    {
        $kind = $this->kindOf($block);
        $slot = $this->slotOf($block);

        if ($slot === null || ! $kind->storesItemsInConfig()) {
            return;
        }

        $this->assertItemCount(
            $slot,
            $this->itemCount($block, $kind),
            count((array) ($newConfig[$kind->configItemsKey()] ?? [])),
        );
    }

    public function itemCount(PageBlock $block, ?BlockKind $kind = null): int
    {
        $kind ??= $this->kindOf($block);

        if (! $kind->hasItems()) {
            return 0;
        }

        return $kind->storesItemsInConfig()
            ? count((array) (($block->config ?? [])[$kind->configItemsKey()] ?? []))
            : $this->itemQuery($block, $kind)->count();
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function mergeConfig(BlockKind $kind, ?SlotDefinition $slot, array $config, array $input): array
    {
        foreach ($kind->fields() as $field) {
            if ($field->isChildList() || $slot?->isHidden($field->name)) {
                continue;
            }

            foreach ($field->inputKeys() as $key) {
                if (array_key_exists($key, $input)) {
                    $config[$key] = $this->castValue($field, $input[$key]);
                }
            }
        }

        return $config;
    }

    /**
     * Items stored inside the block config are positional: the payload is the whole list.
     *
     * @param  array<string, mixed>  $config
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function saveConfigItems(BlockKind $kind, ?SlotDefinition $slot, array $config, array $items): array
    {
        $key = $kind->configItemsKey();
        $existing = array_values((array) ($config[$key] ?? []));

        $this->assertItemCount($slot, count($existing), count($items));

        $config[$key] = array_map(
            fn (int $index) => $this->onlyItemKeys($kind, $items[$index], is_array($existing[$index] ?? null) ? $existing[$index] : []),
            array_keys($items),
        );

        return $config;
    }

    /**
     * Items stored in slider_slides / ad_image_items are addressed by id.
     * Fixed-item slots: rows are updated (or created up to N), never removed, and keep their position.
     * Other slots: the payload is the whole list, in order; rows left out are deleted.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<\Closure(): void> callbacks to run after the transaction commits
     */
    private function saveTableItems(PageBlock $block, BlockKind $kind, ?SlotDefinition $slot, array $items, Admin $admin, bool $confirmed): array
    {
        $existing = $this->itemQuery($block, $kind)->orderBy('position')->get()->keyBy('id');
        $ids = array_values(array_filter(array_column($items, 'id')));

        if (array_diff($ids, $existing->keys()->all()) !== [] || count($ids) !== count(array_unique($ids))) {
            throw ValidationException::withMessages(['items' => [__('admin.page_builder.v2.errors.unknown_item')]]);
        }

        $newCount = count($items) - count($ids);
        $fixed = $slot?->fixedItems !== null;
        $afterCommit = [];

        if ($fixed) {
            // Partial payloads are fine: untouched rows stay.
            if ($newCount > 0 && $existing->count() + $newCount > $slot->fixedItems) {
                throw ValidationException::withMessages(['items' => [__('admin.page_builder.v2.errors.fixed_items', ['count' => $slot->fixedItems])]]);
            }

            $nextPosition = (int) $existing->max('position') + 1;
            foreach ($items as $item) {
                $row = isset($item['id']) ? $existing->get($item['id']) : null;
                $this->writeItemRow($block, $kind, $row, $item, $row ? (int) $row->position : $nextPosition++);
            }

            return $afterCommit;
        }

        $this->assertItemCount($slot, $existing->count(), count($items));

        $removed = $existing->reject(fn (Model $row) => in_array($row->id, $ids, true))->values();
        $afterCommit = $this->deleteItemRows($block, $removed, $admin, $confirmed);

        $rankedIds = [];
        foreach ($items as $position => $item) {
            $row = isset($item['id']) ? $existing->get($item['id']) : null;
            $rankedIds[] = $this->writeItemRow($block, $kind, $row, $item, $position)->id;
        }

        $afterCommit[] = fn () => $this->adSlotGuard->onItemsReordered($block, $rankedIds);

        return $afterCommit;
    }

    /**
     * Delete slides / ad images, refusing (409) when one of them carries an active paid-ad booking
     * that has not been confirmed.
     *
     * @param  Collection<int, Model>  $rows
     * @return list<\Closure(): void>
     */
    private function deleteItemRows(PageBlock $block, Collection $rows, Admin $admin, bool $confirmed): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        $ranks = [];
        $bookings = collect();
        foreach ($rows as $row) {
            $rank = $row instanceof SliderSlide
                ? $this->adSlotGuard->slideVisualRank($row)
                : $this->adSlotGuard->adImageVisualRank($row);

            if ($rank) {
                $found = $this->adSlotGuard->activeBookingsAtPosition($block->id, $rank);
                if ($found->isNotEmpty()) {
                    $ranks[] = $rank;
                    $bookings = $bookings->merge($found);
                }
            }
        }

        if ($bookings->isNotEmpty() && ! $confirmed) {
            throw new AdBookingConfirmationRequired(
                $bookings,
                __('admin.ad_slots.delete_item_with_bookings', ['count' => $bookings->count()]),
                __('admin.ad_slots.prorated_refund_hint'),
            );
        }

        $rows->each->delete();

        return array_map(
            fn (int $rank) => fn () => $this->adSlotGuard->onItemDeleted($block, $rank, $admin->id),
            $ranks,
        );
    }

    /**
     * @throws ValidationException
     */
    private function assertItemCount(?SlotDefinition $slot, int $existing, int $incoming): void
    {
        if ($slot === null) {
            return;
        }

        if ($slot->fixedItems !== null) {
            // Never fewer than what is there, never more than the template's N (extras only leave via "remove extra").
            if ($incoming < $existing || $incoming > max($slot->fixedItems, $existing)) {
                throw ValidationException::withMessages(['items' => [__('admin.page_builder.v2.errors.fixed_items', ['count' => $slot->fixedItems])]]);
            }

            return;
        }

        if ($slot->minItems !== null && $incoming < $slot->minItems) {
            throw ValidationException::withMessages(['items' => [__('admin.page_builder.v2.errors.min_items', ['min' => $slot->minItems])]]);
        }
        if ($slot->maxItems !== null && $incoming > $slot->maxItems) {
            throw ValidationException::withMessages(['items' => [__('admin.page_builder.v2.errors.max_items', ['max' => $slot->maxItems])]]);
        }
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function writeItemRow(PageBlock $block, BlockKind $kind, ?Model $row, array $item, int $position): Model
    {
        $attributes = $this->onlyItemKeys($kind, $item, []);

        if ($kind->itemStore() === BlockKind::STORE_SLIDES) {
            // Legacy device-only columns follow the EN slot.
            if (array_key_exists('desktop_file_id_en', $attributes)) {
                $attributes['desktop_file_id'] = $attributes['desktop_file_id_en'];
            }
            if (array_key_exists('mobile_file_id_en', $attributes)) {
                $attributes['mobile_file_id'] = $attributes['mobile_file_id_en'];
            }
            foreach (['text_color' => '#ffffff', 'text_position' => 'left', 'overlay_opacity' => 0.30] as $column => $default) {
                if (array_key_exists($column, $attributes) && $attributes[$column] === null) {
                    $attributes[$column] = $default;
                }
            }
            $row ??= new SliderSlide(['page_block_id' => $block->id]);
        } else {
            if (array_key_exists('file_id_en', $attributes) || array_key_exists('file_id_ar', $attributes)) {
                $attributes['file_id'] = ($attributes['file_id_en'] ?? $row?->file_id_en) ?? ($attributes['file_id_ar'] ?? $row?->file_id_ar);
            }
            $row ??= new AdImageItem(['page_block_id' => $block->id]);
        }

        // NOT NULL boolean columns: an explicit null means "off".
        foreach ($kind->itemFields() as $field) {
            $key = $field->inputKeys()[0];
            if ($field->type === 'toggle' && array_key_exists($key, $attributes) && $attributes[$key] === null) {
                $attributes[$key] = false;
            }
        }

        $row->fill($attributes);
        $row->position = $position;
        $row->save();

        return $row;
    }

    /**
     * Keep only the keys the kind declares for an item (merged over what is already stored, so
     * system keys such as `is_paid` survive).
     *
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $existing
     * @return array<string, mixed>
     */
    private function onlyItemKeys(BlockKind $kind, array $item, array $existing): array
    {
        $result = $existing;

        foreach ($kind->itemFields() as $field) {
            foreach ($field->inputKeys() as $key) {
                if (array_key_exists($key, $item)) {
                    $result[$key] = $this->castValue($field, $item[$key]);
                }
            }
        }

        return $result;
    }

    private function castValue(Field $field, mixed $value): mixed
    {
        return match (true) {
            $value === null => null,
            $field->type === 'toggle' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            $field->type === 'number' => is_numeric($value) ? $value + 0 : $value,
            default => $value,
        };
    }

    /**
     * Replace a picked list (products / categories / brands) with the given ids, in order.
     *
     * @param  list<string>  $ids
     */
    private function syncChildList(PageBlock $block, string $list, array $ids, Admin $admin): void
    {
        [$model, $column, $extra] = match ($list) {
            'products' => [PageBlockProduct::class, 'product_variant_id', ['tab_index' => 0, 'added_by_admin_id' => $admin->id]],
            'categories' => [PageBlockCategory::class, 'category_id', []],
            default => [PageBlockBrand::class, 'brand_id', []],
        };

        $ids = array_values(array_unique($ids));
        $existing = $model::where('page_block_id', $block->id)->get()->keyBy($column);

        $model::where('page_block_id', $block->id)->whereNotIn($column, $ids)->delete();

        foreach ($ids as $position => $id) {
            if ($row = $existing->get($id)) {
                $model::whereKey($row->id)->update(['position' => $position]);

                continue;
            }

            $model::create(['page_block_id' => $block->id, $column => $id, 'position' => $position] + $extra);
        }
    }

    /**
     * @return Builder<SliderSlide>|Builder<AdImageItem>
     */
    private function itemQuery(PageBlock $block, BlockKind $kind): Builder
    {
        return $kind->itemStore() === BlockKind::STORE_SLIDES
            ? SliderSlide::where('page_block_id', $block->id)
            : AdImageItem::where('page_block_id', $block->id);
    }
}
