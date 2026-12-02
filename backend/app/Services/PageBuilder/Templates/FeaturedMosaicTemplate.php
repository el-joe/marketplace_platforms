<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Mosaic: one large image (2/3, full height) and two stacked images (1/3).
 */
class FeaturedMosaicTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'featured_mosaic';
    }

    public function category(): string
    {
        return 'banners';
    }

    public function origin(): string
    {
        return 'custom';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('tiles', 'ad_images_3col')->fixed(3)->overrides(['title' => ['hidden' => true]]),
        ];
    }

    public function layout(): array
    {
        $wide = Layout::grid(12, 4, [
            Layout::cell('tiles', 0, 0, 8, 4, 'image', 0),
            Layout::cell('tiles', 8, 0, 4, 2, 'image', 1),
            Layout::cell('tiles', 8, 2, 4, 2, 'image', 2),
        ]);

        return [
            'desktop' => $wide,
            'tablet' => $wide,
            'mobile' => Layout::grid(12, 5, [
                Layout::cell('tiles', 0, 0, 12, 3, 'image', 0),
                Layout::cell('tiles', 0, 3, 6, 2, 'image', 1),
                Layout::cell('tiles', 6, 3, 6, 2, 'image', 2),
            ]),
        ];
    }

    public function defaults(): array
    {
        return ['slots' => ['tiles' => ['config' => ['aspect_ratio' => '16:9']]]];
    }
}
