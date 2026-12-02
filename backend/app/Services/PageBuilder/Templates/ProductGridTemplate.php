<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Header and a two-row product grid (6 columns desktop, 4 tablet, 2 mobile).
 */
class ProductGridTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'product_grid';
    }

    public function category(): string
    {
        return 'products';
    }

    public function origin(): string
    {
        return 'amazon';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('products', 'product_row')->overrides(['title' => ['hidden' => true], 'scrollable_row' => ['hidden' => true], 'items_per_row' => ['hidden' => true]]),
        ];
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::single('products', 'products', 6, ['cols' => 6, 'rows' => 2]),
            'tablet' => Layout::single('products', 'products', 6, ['cols' => 4, 'rows' => 2]),
            'mobile' => Layout::single('products', 'products', 6, ['cols' => 2, 'rows' => 2]),
        ];
    }

    public function defaults(): array
    {
        return ['slots' => ['products' => ['config' => ['source' => 'trending', 'max_products' => 12, 'items_per_row' => 6, 'scrollable_row' => false, 'show_view_all' => true]]]];
    }
}
