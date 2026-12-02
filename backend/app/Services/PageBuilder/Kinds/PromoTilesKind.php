<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class PromoTilesKind extends BlockKind
{
    public function code(): string
    {
        return 'promo_tiles';
    }

    public function role(): string
    {
        return 'image';
    }

    public function icon(): string
    {
        return 'squares-2x2';
    }

    public function itemStore(): ?string
    {
        return self::STORE_CONFIG_TILES;
    }

    public function maxItems(): int
    {
        return 12;
    }

    public function fields(): array
    {
        return [
            Field::textI18n('title'),
            Field::textI18n('cta_label', 80),
            Field::link('cta_url'),
            Field::number('grid_cols', 1, 6)->default(2),
            Field::number('grid_rows', 1, 6)->default(2),
        ];
    }

    public function itemFields(): array
    {
        return [
            Field::imageUrls('image', ['en' => 'image_url_en', 'ar' => 'image_url_ar']),
            Field::textI18n('label', 100),
            Field::textI18n('badge_label', 60),
            Field::textI18n('cta_label', 60),
            Field::link('link_url'),
        ];
    }

    public function requiredItemFields(): array
    {
        return ['image'];
    }
}
