<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class AppDownloadBannerKind extends BlockKind
{
    public function code(): string
    {
        return 'app_download_banner';
    }

    public function role(): string
    {
        return 'text';
    }

    public function icon(): string
    {
        return 'device-phone-mobile';
    }

    public function fields(): array
    {
        return [
            Field::textI18n('badge_label', 60),
            Field::textI18n('title'),
            Field::textI18n('subtitle'),
            Field::color('background_color')->default('#11535F'),
            Field::make('app_store_url', 'text')->max(500)->rules(['url']),
            Field::make('play_store_url', 'text')->max(500)->rules(['url']),
            Field::imageUrls('phone_mockup', ['en' => 'phone_mockup_url', 'ar' => 'phone_mockup_url_ar']),
        ];
    }
}
