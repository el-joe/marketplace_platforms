<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Two banners split 60% / 40%; stacked on mobile.
 */
class BannerSplitTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'banner_split';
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
            SlotDefinition::make('tiles', 'ad_images_2col')->fixed(2)->overrides(['title' => ['hidden' => true]]),
        ];
    }

    public function layout(): array
    {
        $wide = Layout::grid(12, 2, [
            Layout::cell('tiles', 0, 0, 7, 2, 'image', 0),
            Layout::cell('tiles', 7, 0, 5, 2, 'image', 1),
        ]);

        return [
            'desktop' => $wide,
            'tablet' => $wide,
            'mobile' => Layout::itemGrid('tiles', 2, 1, 'image', 2),
        ];
    }

    public function defaults(): array
    {
        return ['slots' => ['tiles' => ['config' => ['aspect_ratio' => '21:9']]]];
    }
}
