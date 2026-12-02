<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class ProductRowKind extends BlockKind
{
    public const SOURCES = ['best_sellers', 'new_arrivals', 'top_rated', 'trending', 'category', 'brand', 'flash_sale', 'manual'];

    public function code(): string
    {
        return 'product_row';
    }

    public function role(): string
    {
        return 'products';
    }

    public function icon(): string
    {
        return 'squares-plus';
    }

    public function fields(): array
    {
        $sources = [];
        foreach (self::SOURCES as $source) {
            $sources[$source] = "admin.page_builder.fields.options.source.{$source}";
        }

        return [
            Field::textI18n('title'),
            Field::make('source', 'product_source')->options($sources)->default('best_sellers'),
            Field::make('category_id', 'category')->showWhen(['source' => ['best_sellers', 'new_arrivals', 'top_rated', 'trending', 'category']]),
            Field::make('brand_id', 'brand')->showWhen(['source' => ['best_sellers', 'new_arrivals', 'top_rated', 'trending', 'brand']]),
            Field::make('flash_sale_id', 'flash_sale')->showWhen(['source' => 'flash_sale']),
            Field::make('products', 'products')->showWhen(['source' => 'manual']),
            Field::number('max_products', 1, 50)->default(12),
            Field::number('items_per_row', 2, 8)->default(4),
            Field::toggle('show_view_all')->default(true),
            Field::link('view_all_url'),
            Field::toggle('scrollable_row')->default(true),
            Field::toggle('show_ratings')->default(true),
            Field::toggle('show_discount_badge')->default(true),
        ];
    }
}
