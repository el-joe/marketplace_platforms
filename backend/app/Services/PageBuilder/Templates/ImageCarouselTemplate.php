<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Titled horizontal carousel of image tiles (4–24 items).
 */
class ImageCarouselTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'image_carousel';
    }

    public function category(): string
    {
        return 'banners';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('images', 'image_slider')->items(4, 24)->overrides(['title' => ['hidden' => true]]),
        ];
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::rail('images', 7, 2, 'image', 2),
            'tablet' => Layout::rail('images', 5, 3, 'image', 2),
            'mobile' => Layout::rail('images', 4, 4, 'image', 2),
        ];
    }

    public function defaults(): array
    {
        return ['slots' => ['images' => ['config' => ['columns' => 6, 'rows' => 1, 'scrollable' => true, 'show_label' => true, 'image_shape' => 'rounded', 'size_preset' => 'medium']]]];
    }
}
