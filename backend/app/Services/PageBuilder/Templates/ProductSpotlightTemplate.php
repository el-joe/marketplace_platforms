<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Portrait banner (1/4) beside a product rail (3/4); banner moves on top on mobile.
 */
class ProductSpotlightTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'product_spotlight';
    }

    public function category(): string
    {
        return 'products';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('banner', 'ad_images_2col')->fixed(1)->overrides(['title' => ['hidden' => true]]),
            SlotDefinition::make('products', 'product_row')->overrides(['title' => ['hidden' => true], 'scrollable_row' => ['hidden' => true]]),
        ];
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::grid(12, 4, [
                Layout::cell('banner', 0, 0, 3, 4, 'image', 0),
                Layout::cell('products', 3, 0, 9, 4, 'products', null, ['cols' => 4, 'rows' => 1]),
            ]),
            'tablet' => Layout::grid(12, 4, [
                Layout::cell('banner', 0, 0, 4, 4, 'image', 0),
                Layout::cell('products', 4, 0, 8, 4, 'products', null, ['cols' => 3, 'rows' => 1]),
            ]),
            // Banner on top with a landscape crop.
            'mobile' => Layout::grid(12, 5, [
                Layout::cell('banner', 0, 0, 12, 2, 'image', 0),
                Layout::cell('products', 0, 2, 12, 3, 'products', null, ['cols' => 2, 'rows' => 1]),
            ]),
        ];
    }

    public function legacyProjection(): array
    {
        return ['layout' => 'columns', 'widths' => '1/4 3/4', 'columns' => [['banner'], ['products']]];
    }

    public function defaults(): array
    {
        return ['slots' => [
            'banner' => ['config' => ['aspect_ratio' => '3:4']],
            'products' => ['config' => ['source' => 'new_arrivals', 'max_products' => 10, 'items_per_row' => 4, 'scrollable_row' => true, 'show_view_all' => true]],
        ]];
    }
}
