<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Tinted band with a rail of category circles (two rows on mobile).
 */
class CategoryCirclesTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'category_circles';
    }

    public function category(): string
    {
        return 'discovery';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('categories', 'category_pills')->overrides(['title' => ['hidden' => true]]),
        ];
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::single('categories', 'categories', 2, ['cols' => 10, 'rows' => 1]),
            'tablet' => Layout::single('categories', 'categories', 2, ['cols' => 6, 'rows' => 1]),
            'mobile' => Layout::single('categories', 'categories', 3, ['cols' => 4, 'rows' => 2]),
        ];
    }

    public function defaults(): array
    {
        return ['slots' => ['categories' => ['config' => ['max_items' => 14]]]];
    }
}
