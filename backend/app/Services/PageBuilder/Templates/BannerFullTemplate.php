<?php

namespace App\Services\PageBuilder\Templates;

/**
 * One full-width banner picked from the Banners module.
 */
class BannerFullTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'banner_full';
    }

    public function category(): string
    {
        return 'banners';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('banner', 'full_banner'),
        ];
    }

    public function settingsSchema(): array
    {
        return SectionSettings::spacingFields();
    }

    public function layout(): array
    {
        return Layout::same(Layout::single('banner', 'image', 2));
    }
}
