<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Centred prose with a readable max width.
 */
class RichTextTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'rich_text';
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
            SlotDefinition::make('content', 'text_block'),
        ];
    }

    public function settingsSchema(): array
    {
        return SectionSettings::spacingFields();
    }

    public function layout(): array
    {
        $centered = Layout::grid(12, 2, [Layout::cell('content', 2, 0, 8, 2, 'text')]);

        return [
            'desktop' => $centered,
            'tablet' => Layout::grid(12, 2, [Layout::cell('content', 1, 0, 10, 2, 'text')]),
            'mobile' => Layout::single('content', 'text', 3),
        ];
    }
}
