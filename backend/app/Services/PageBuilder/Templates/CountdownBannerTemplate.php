<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Full-width brand band with a title, a big timer and a call to action.
 */
class CountdownBannerTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'countdown_banner';
    }

    public function category(): string
    {
        return 'engagement';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('countdown', 'countdown_timer'),
        ];
    }

    public function settingsSchema(): array
    {
        return SectionSettings::spacingFields();
    }

    public function layout(): array
    {
        return Layout::same(Layout::single('countdown', 'countdown', 2));
    }
}
