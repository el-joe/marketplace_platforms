<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\QuickEntriesBlock;
use App\Services\PageBuilder\Templates\Field;
use App\Services\PageBuilder\Templates\SlotDefinition;

class QuickEntriesKind extends BlockKind
{
    public function code(): string
    {
        return QuickEntriesBlock::CODE;
    }

    public function role(): string
    {
        return 'image';
    }

    public function icon(): string
    {
        return 'squares-plus';
    }

    public function itemStore(): ?string
    {
        return self::STORE_CONFIG_ITEMS;
    }

    public function maxItems(): int
    {
        return QuickEntriesBlock::MAX_ITEMS;
    }

    public function fields(): array
    {
        return [Field::textI18n('title')];
    }

    public function itemFields(): array
    {
        return [
            Field::select('key', [...QuickEntriesBlock::STANDARD_KEYS, 'custom'], 'quick_entry_key')->required(),
            Field::toggle('is_visible')->default(true),
            Field::textI18n('title', 60),
            Field::textI18n('subtitle', 80),
            Field::select('icon', QuickEntriesBlock::ICONS, 'quick_entry_icon'),
            Field::imageUrls('image', ['en' => 'image_url_en', 'ar' => 'image_url_ar'])->recommend(600, 192),
            Field::textI18n('alt_text', 120),
            Field::link('link_override')->showWhen(['key' => QuickEntriesBlock::STANDARD_KEYS]),
            Field::link('link_url')->showWhen(['key' => 'custom']),
        ];
    }

    public function requiredItemFields(): array
    {
        return ['image'];
    }

    public function defaultConfig(): array
    {
        return QuickEntriesBlock::defaultConfig();
    }

    public function rules(?SlotDefinition $slot = null): array
    {
        $rules = parent::rules($slot);
        $link = ['nullable', 'string', 'max:500', 'regex:#^(/(?!/)|https://)#'];
        $rules['items.*.link_override'] = $link;
        $rules['items.*.link_url'] = $link;

        return $rules;
    }
}
