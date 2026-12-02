<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Spacer or line between sections.
 */
class DividerTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'divider';
    }

    public function category(): string
    {
        return 'engagement';
    }

    public function origin(): string
    {
        return 'existing';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('line', 'divider'),
        ];
    }

    public function settingsSchema(): array
    {
        return SectionSettings::spacingFields();
    }

    public function layout(): array
    {
        return Layout::same(Layout::single('line', 'text', 1));
    }
}
