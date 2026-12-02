<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Cloud of trending search chips.
 */
class SearchTrendsTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'search_trends';
    }

    public function category(): string
    {
        return 'discovery';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('trends', 'search_trends')->overrides(['title' => ['hidden' => true]]),
        ];
    }

    public function layout(): array
    {
        return Layout::same(Layout::single('trends', 'chips', 1));
    }
}
