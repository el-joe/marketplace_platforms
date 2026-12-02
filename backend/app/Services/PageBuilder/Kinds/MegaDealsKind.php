<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class MegaDealsKind extends BlockKind
{
    public function code(): string
    {
        return 'mega_deals';
    }

    public function role(): string
    {
        return 'products';
    }

    public function icon(): string
    {
        return 'fire';
    }

    public function fields(): array
    {
        return [
            Field::textI18n('title'),
            Field::datetime('ends_at'),
            Field::toggle('show_countdown')->default(true),
            Field::number('columns', 1, 6)->default(2),
            Field::toggle('show_view_all')->default(true),
            Field::link('view_all_url'),
            Field::make('products', 'products'),
        ];
    }
}
