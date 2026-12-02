<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Classified sections placed on the home surface, each with its newest ads.
 */
class ClassifiedsShowcaseTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'classifieds_showcase';
    }

    public function category(): string
    {
        return 'marketplace';
    }

    public function origin(): string
    {
        return 'existing';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('classifieds', 'classified_showcase')->overrides(['title' => ['hidden' => true]]),
        ];
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::single('classifieds', 'products', 4, ['cols' => 4, 'rows' => 1]),
            'tablet' => Layout::single('classifieds', 'products', 4, ['cols' => 3, 'rows' => 1]),
            'mobile' => Layout::single('classifieds', 'products', 4, ['cols' => 2, 'rows' => 1]),
        ];
    }
}
