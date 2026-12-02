<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Band with copy, store badges and a phone mock-up.
 */
class AppDownloadTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'app_download';
    }

    public function category(): string
    {
        return 'engagement';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('app', 'app_download_banner'),
        ];
    }

    public function settingsSchema(): array
    {
        return SectionSettings::spacingFields();
    }

    public function layout(): array
    {
        return Layout::same(Layout::single('app', 'text', 3));
    }
}
