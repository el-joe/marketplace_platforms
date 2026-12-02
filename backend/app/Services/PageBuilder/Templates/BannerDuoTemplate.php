<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Two equal banners side by side; stacked on mobile.
 */
class BannerDuoTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'banner_duo';
    }

    public function category(): string
    {
        return 'banners';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('tiles', 'ad_images_2col')->fixed(2)->overrides(['title' => ['hidden' => true]]),
        ];
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::itemGrid('tiles', 2, 2, 'image', 2),
            'tablet' => Layout::itemGrid('tiles', 2, 2, 'image', 2),
            'mobile' => Layout::itemGrid('tiles', 2, 1, 'image', 2),
        ];
    }

    public function defaults(): array
    {
        return ['slots' => ['tiles' => ['config' => ['aspect_ratio' => '2:1']]]];
    }
}
