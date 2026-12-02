<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Hero slider (2/3) with a side banner (1/3) of the same height; banner drops below on mobile.
 */
class HeroSideBannerTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'hero_side_banner';
    }

    public function category(): string
    {
        return 'hero';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('slider', 'hero_slider')->items(1, 8),
            SlotDefinition::make('banner', 'full_banner'),
        ];
    }

    public function settingsSchema(): array
    {
        return SectionSettings::spacingFields();
    }

    public function layout(): array
    {
        $wide = Layout::grid(12, 4, [
            Layout::cell('slider', 0, 0, 8, 4, 'slider'),
            Layout::cell('banner', 8, 0, 4, 4, 'image'),
        ]);

        return [
            'desktop' => $wide,
            'tablet' => $wide,
            'mobile' => Layout::grid(12, 5, [
                Layout::cell('slider', 0, 0, 12, 3, 'slider'),
                Layout::cell('banner', 0, 3, 12, 2, 'image'),
            ]),
        ];
    }

    public function legacyProjection(): array
    {
        return ['layout' => 'columns', 'widths' => '2/3 1/3', 'columns' => [['slider'], ['banner']]];
    }

    public function defaults(): array
    {
        return ['slots' => [
            'banner' => ['config' => ['aspect_ratio' => '3:4', 'mobile_aspect_ratio' => '2:1']],
        ]];
    }
}
