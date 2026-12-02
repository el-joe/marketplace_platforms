<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class BrandStripKind extends BlockKind
{
    public function code(): string
    {
        return 'brand_strip';
    }

    public function role(): string
    {
        return 'brands';
    }

    public function icon(): string
    {
        return 'building-storefront';
    }

    public function fields(): array
    {
        return [
            Field::textI18n('title'),
            Field::make('brands', 'brands'),
            Field::number('max_items', 1, 40)->default(10),
            Field::toggle('show_logo_only')->default(true),
        ];
    }
}
