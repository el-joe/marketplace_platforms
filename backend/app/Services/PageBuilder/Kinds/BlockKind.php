<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;
use App\Services\PageBuilder\Templates\SlotDefinition;
use Illuminate\Validation\Rule;

/**
 * A block type with a declared field schema (SPEC §3). The storefront data of a kind is resolved by
 * App\Services\Shared\PageBuilderService::hydrateBlock(); this class only describes what an admin edits.
 */
abstract class BlockKind
{
    public const STORE_SLIDES = 'slides';

    public const STORE_AD_IMAGES = 'ad_images';

    public const STORE_CONFIG_TILES = 'config:tiles';

    public const STORE_CONFIG_ITEMS = 'config:items';

    /** The block_type code. */
    abstract public function code(): string;

    /** Wireframe role of the block (see Layout::ROLES). */
    abstract public function role(): string;

    public function icon(): string
    {
        return 'cube';
    }

    /**
     * Block config fields.
     *
     * @return list<Field>
     */
    public function fields(): array
    {
        return [];
    }

    /**
     * Fields of one tile / slide.
     *
     * @return list<Field>
     */
    public function itemFields(): array
    {
        return [];
    }

    /** Where items live: slides | ad_images | config:tiles | config:items | null (no items). */
    public function itemStore(): ?string
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultConfig(): array
    {
        $config = [];
        foreach ($this->fields() as $field) {
            if ($field->defaultValue() !== null && ! $field->isChildList()) {
                $config[$field->inputKeys()[0]] = $field->defaultValue();
            }
        }

        return $config;
    }

    /**
     * A blank item for position `$index` (0-based) of a new block.
     *
     * @return array<string, mixed>
     */
    public function defaultItem(int $index): array
    {
        $item = [];
        foreach ($this->itemFields() as $field) {
            if ($field->defaultValue() !== null) {
                $item[$field->inputKeys()[0]] = $field->defaultValue();
            }
        }

        return $item;
    }

    public function labelKey(): string
    {
        return "admin.page_builder.kinds.{$this->code()}.name";
    }

    /** Lang key of the one-line "what this block needs" hint shown in the library preview. */
    public function needsKey(): string
    {
        return "admin.page_builder.kinds.{$this->code()}.needs";
    }

    public function hasItems(): bool
    {
        return $this->itemStore() !== null;
    }

    public function storesItemsInConfig(): bool
    {
        return in_array($this->itemStore(), [self::STORE_CONFIG_TILES, self::STORE_CONFIG_ITEMS], true);
    }

    /** Config key holding the items when they are stored in the block config. */
    public function configItemsKey(): ?string
    {
        return match ($this->itemStore()) {
            self::STORE_CONFIG_TILES => 'tiles',
            self::STORE_CONFIG_ITEMS => 'items',
            default => null,
        };
    }

    /**
     * Child lists (products / categories / brands) the kind manages through pickers.
     *
     * @return list<string>
     */
    public function childLists(): array
    {
        return array_values(array_map(
            fn (Field $field) => $field->type,
            array_filter($this->fields(), fn (Field $field) => $field->isChildList()),
        ));
    }

    /**
     * Config keys an admin may write (everything else already in the config is preserved).
     *
     * @return list<string>
     */
    public function configKeys(): array
    {
        $keys = [];
        foreach ($this->fields() as $field) {
            if (! $field->isChildList()) {
                array_push($keys, ...$field->inputKeys());
            }
        }

        return $keys;
    }

    /**
     * Item keys an admin may write.
     *
     * @return list<string>
     */
    public function itemKeys(): array
    {
        $keys = [];
        foreach ($this->itemFields() as $field) {
            array_push($keys, ...$field->inputKeys());
        }

        return $keys;
    }

    /**
     * Validation rules for the content payload `{config, items, products, categories, brands}`.
     *
     * @return array<string, mixed>
     */
    public function rules(?SlotDefinition $slot = null): array
    {
        $rules = ['config' => ['sometimes', 'array']];

        foreach ($this->fields() as $field) {
            if ($slot?->isHidden($field->name)) {
                continue;
            }
            $rules += $field->validationRules('config.');
        }

        if ($this->hasItems()) {
            $list = ['sometimes', 'array'];
            if ($slot?->fixedItems !== null) {
                $list[] = 'max:'.$slot->fixedItems;
            } else {
                if ($slot?->minItems !== null) {
                    $list[] = 'min:'.$slot->minItems;
                }
                $list[] = 'max:'.($slot?->maxItems ?? $this->maxItems());
            }
            $rules['items'] = $list;
            $rules['items.*'] = ['array'];
            $rules['items.*.id'] = $this->storesItemsInConfig() ? ['prohibited'] : ['nullable', 'uuid'];

            foreach ($this->itemFields() as $field) {
                $rules += $field->validationRules('items.*.');
            }
        }

        foreach ($this->childLists() as $list) {
            [$table, $max] = match ($list) {
                'products' => ['product_variants', 50],
                'categories' => ['categories', 40],
                default => ['brands', 40],
            };
            $rules[$list] = ['sometimes', 'array', "max:{$max}"];
            $rules["{$list}.*"] = ['uuid', 'distinct', Rule::exists($table, 'id')];
        }

        return $rules;
    }

    /** Upper bound of items when the slot does not set one. */
    public function maxItems(): int
    {
        return 24;
    }

    /**
     * Last-chance clean-up of the merged config before it is saved.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public function sanitizeConfig(array $config): array
    {
        return $config;
    }

    /**
     * Fields an item must have to be complete (drives the "incomplete" chip); logical field names.
     *
     * @return list<string>
     */
    public function requiredItemFields(): array
    {
        return [];
    }

    /**
     * Schema for the admin UI, labels resolved in the current locale.
     *
     * @return array<string, mixed>
     */
    public function toArray(?SlotDefinition $slot = null): array
    {
        $visible = fn (Field $field) => ! $slot?->isHidden($field->name);

        return [
            'code' => $this->code(),
            'label' => __($this->labelKey()),
            'needs' => __($this->needsKey()),
            'icon' => $this->icon(),
            'role' => $this->role(),
            'item_store' => $this->itemStore(),
            'child_lists' => $this->childLists(),
            'required_item_fields' => $this->requiredItemFields(),
            'fields' => array_values(array_map(fn (Field $f) => $f->toArray(), array_filter($this->fields(), $visible))),
            'item_fields' => array_values(array_map(fn (Field $f) => $f->toArray(), $this->itemFields())),
            'default_config' => (object) $this->defaultConfig(),
        ];
    }
}
