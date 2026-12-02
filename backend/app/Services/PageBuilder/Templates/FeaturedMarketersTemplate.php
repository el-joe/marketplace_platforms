<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Titled rail of celebrity-store avatars (the marketers featured for the country).
 */
class FeaturedMarketersTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'featured_marketers';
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
            SlotDefinition::make('marketers', 'featured_marketers')->overrides(['title' => ['hidden' => true]]),
        ];
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::single('marketers', 'avatars', 2, ['cols' => 8, 'rows' => 1]),
            'tablet' => Layout::single('marketers', 'avatars', 2, ['cols' => 6, 'rows' => 1]),
            'mobile' => Layout::single('marketers', 'avatars', 2, ['cols' => 4, 'rows' => 1]),
        ];
    }
}
