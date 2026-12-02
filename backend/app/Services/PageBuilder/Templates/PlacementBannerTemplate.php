<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Paid placement banner slot (homepage hero / secondary / mid-page), filled by the Banners and Ads modules.
 */
class PlacementBannerTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'placement_banner';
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
            SlotDefinition::make('placement', 'placement_banner'),
        ];
    }

    public function settingsSchema(): array
    {
        return SectionSettings::spacingFields();
    }

    public function layout(): array
    {
        return Layout::same(Layout::single('placement', 'image', 2));
    }

    public function defaults(): array
    {
        return ['slots' => ['placement' => ['config' => ['placement' => 'homepage_midpage']]]];
    }
}
