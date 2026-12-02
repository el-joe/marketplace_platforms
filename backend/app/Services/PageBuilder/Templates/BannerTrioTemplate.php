<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Three equal banners; horizontal snap scroll on mobile.
 */
class BannerTrioTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'banner_trio';
    }

    public function category(): string
    {
        return 'banners';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('tiles', 'ad_images_3col')->fixed(3)->overrides(['title' => ['hidden' => true]]),
        ];
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::itemGrid('tiles', 3, 3, 'image', 2),
            'tablet' => Layout::itemGrid('tiles', 3, 3, 'image', 2),
            'mobile' => Layout::rail('tiles', 3, 9, 'image', 2),
        ];
    }

    public function defaults(): array
    {
        return ['slots' => ['tiles' => ['config' => ['aspect_ratio' => '4:3']]]];
    }
}
