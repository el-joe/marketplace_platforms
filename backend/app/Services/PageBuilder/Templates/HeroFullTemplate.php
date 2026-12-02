<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Full-width hero slider (1–8 slides); peek carousel on mobile.
 */
class HeroFullTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'hero_full';
    }

    public function category(): string
    {
        return 'hero';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('slider', 'hero_slider')->items(1, 8),
        ];
    }

    public function settingsSchema(): array
    {
        return SectionSettings::spacingFields();
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::single('slider', 'slider', 4),
            'tablet' => Layout::single('slider', 'slider', 4),
            // Peek carousel: the next slide shows at the edge.
            'mobile' => Layout::grid(12, 3, [
                Layout::cell('slider', 0, 0, 11, 3, 'slider', 0),
                Layout::cell('slider', 11, 0, 11, 3, 'slider', 1),
            ], true),
        ];
    }
}
