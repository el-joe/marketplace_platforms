<?php

namespace App\Services\PageBuilder\Templates;

/**
 * 16:9 video with a title and call-to-action overlay.
 */
class VideoSpotlightTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'video_spotlight';
    }

    public function category(): string
    {
        return 'engagement';
    }

    public function origin(): string
    {
        return 'amazon';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('video', 'video_banner'),
        ];
    }

    public function settingsSchema(): array
    {
        return SectionSettings::spacingFields();
    }

    public function layout(): array
    {
        return Layout::same(Layout::single('video', 'video', 5));
    }
}
