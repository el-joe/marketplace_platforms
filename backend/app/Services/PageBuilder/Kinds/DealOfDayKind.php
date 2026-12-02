<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class DealOfDayKind extends BlockKind
{
    public function code(): string
    {
        return 'deal_of_day';
    }

    public function role(): string
    {
        return 'products';
    }

    public function icon(): string
    {
        return 'star';
    }

    public function fields(): array
    {
        $sources = [];
        foreach (['best_sellers', 'new_arrivals', 'top_rated', 'trending', 'flash_sale', 'manual'] as $source) {
            $sources[$source] = "admin.page_builder.fields.options.source.{$source}";
        }

        return [
            Field::textI18n('title'),
            Field::datetime('ends_at'),
            Field::make('source', 'product_source')->options($sources)->default('best_sellers'),
            Field::make('flash_sale_id', 'flash_sale')->showWhen(['source' => 'flash_sale']),
            Field::make('products', 'products')->showWhen(['source' => 'manual']),
            Field::number('max_products', 1, 20)->default(1),
        ];
    }
}
