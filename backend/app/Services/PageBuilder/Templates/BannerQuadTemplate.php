<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Four equal tiles ("More reasons to shop"); 2×2 on tablet and mobile.
 */
class BannerQuadTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'banner_quad';
    }

    public function category(): string
    {
        return 'banners';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('tiles', 'ad_images_4col')->fixed(4)->overrides(['title' => ['hidden' => true]]),
        ];
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::itemGrid('tiles', 4, 4, 'image', 2),
            'tablet' => Layout::itemGrid('tiles', 4, 2, 'image', 2),
            'mobile' => Layout::itemGrid('tiles', 4, 2, 'image', 2),
        ];
    }

    public function defaults(): array
    {
        return ['slots' => ['tiles' => ['config' => ['aspect_ratio' => '1:1']]]];
    }
}
