<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Rail of brand logos.
 */
class BrandStripTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'brand_strip';
    }

    public function category(): string
    {
        return 'discovery';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('brands', 'brand_strip')->overrides(['title' => ['hidden' => true]]),
        ];
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::single('brands', 'brands', 1, ['cols' => 8, 'rows' => 1]),
            'tablet' => Layout::single('brands', 'brands', 1, ['cols' => 6, 'rows' => 1]),
            'mobile' => Layout::single('brands', 'brands', 1, ['cols' => 4, 'rows' => 1]),
        ];
    }
}
