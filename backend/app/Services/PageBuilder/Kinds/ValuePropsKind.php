<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class ValuePropsKind extends BlockKind
{
    public const ICONS = ['truck', 'shield-check', 'arrow-path', 'credit-card', 'headset', 'tag', 'gift', 'star', 'clock', 'globe', 'check-badge'];

    public function code(): string
    {
        return 'value_props';
    }

    public function role(): string
    {
        return 'text';
    }

    public function icon(): string
    {
        return 'check-badge';
    }

    public function itemStore(): ?string
    {
        return self::STORE_CONFIG_ITEMS;
    }

    public function maxItems(): int
    {
        return 6;
    }

    public function itemFields(): array
    {
        return [
            Field::select('icon', self::ICONS, 'value_prop_icon')->default('star'),
            Field::textI18n('title', 80),
            Field::textareaI18n('text', 200),
        ];
    }

    public function requiredItemFields(): array
    {
        return ['title'];
    }
}
