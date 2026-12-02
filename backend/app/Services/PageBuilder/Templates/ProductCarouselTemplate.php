<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Header (title, view all) and a horizontally scrolling product rail; optional ribbon heading.
 */
class ProductCarouselTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'product_carousel';
    }

    public function category(): string
    {
        return 'products';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('products', 'product_row')->overrides(['title' => ['hidden' => true], 'scrollable_row' => ['hidden' => true]]),
        ];
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::single('products', 'products', 3, ['cols' => 6, 'rows' => 1]),
            'tablet' => Layout::single('products', 'products', 3, ['cols' => 4, 'rows' => 1]),
            'mobile' => Layout::single('products', 'products', 3, ['cols' => 2, 'rows' => 1]),
        ];
    }

    public function defaults(): array
    {
        return ['slots' => ['products' => ['config' => ['source' => 'best_sellers', 'max_products' => 12, 'items_per_row' => 6, 'scrollable_row' => true, 'show_view_all' => true]]]];
    }
}
