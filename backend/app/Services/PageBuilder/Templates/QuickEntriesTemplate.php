<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Three or four large entry tiles (celebrity stores, global, classifieds, custom).
 */
class QuickEntriesTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'quick_entries';
    }

    public function category(): string
    {
        return 'discovery';
    }

    public function origin(): string
    {
        return 'existing';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('entries', 'quick_entries')->items(1, 8)->overrides(['title' => ['hidden' => true]]),
        ];
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::itemGrid('entries', 3, 3, 'image', 2),
            'tablet' => Layout::itemGrid('entries', 3, 3, 'image', 2),
            'mobile' => Layout::rail('entries', 3, 5, 'image', 2),
        ];
    }
}
