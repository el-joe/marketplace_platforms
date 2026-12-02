<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Hero slider (2/3) beside a column of two stacked tiles (1/3); tiles sit side by side under the slider on mobile.
 */
class HeroSideStackTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'hero_side_stack';
    }

    public function category(): string
    {
        return 'hero';
    }

    public function origin(): string
    {
        return 'custom';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('slider', 'hero_slider')->items(1, 8),
            SlotDefinition::make('tiles', 'ad_images_2col')->fixed(2),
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
            Layout::cell('tiles', 8, 0, 4, 2, 'image', 0),
            Layout::cell('tiles', 8, 2, 4, 2, 'image', 1),
        ]);

        return [
            'desktop' => $wide,
            'tablet' => $wide,
            'mobile' => Layout::grid(12, 5, [
                Layout::cell('slider', 0, 0, 12, 3, 'slider'),
                Layout::cell('tiles', 0, 3, 6, 2, 'image', 0),
                Layout::cell('tiles', 6, 3, 6, 2, 'image', 1),
            ]),
        ];
    }

    public function legacyProjection(): array
    {
        return ['layout' => 'columns', 'widths' => '2/3 1/3', 'columns' => [['slider'], ['tiles']]];
    }

    public function defaults(): array
    {
        return ['slots' => [
            'tiles' => ['config' => ['aspect_ratio' => '2:1']],
        ]];
    }
}
