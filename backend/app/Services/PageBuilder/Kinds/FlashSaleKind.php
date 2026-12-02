<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class FlashSaleKind extends BlockKind
{
    public function code(): string
    {
        return 'flash_sale';
    }

    public function role(): string
    {
        return 'products';
    }

    public function icon(): string
    {
        return 'bolt';
    }

    public function fields(): array
    {
        return [
            Field::make('flash_sale_id', 'flash_sale')->help('admin.page_builder.fields.help.flash_sale_id'),
            Field::number('max_items_shown', 1, 50)->default(8),
            Field::number('items_per_row', 2, 8)->default(4),
            Field::toggle('show_countdown')->default(true),
            Field::toggle('show_stock_bar')->default(true),
            Field::color('background_color'),
            Field::textI18n('badge_label', 60),
        ];
    }
}
