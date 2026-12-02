<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class VideoBannerKind extends BlockKind
{
    public function code(): string
    {
        return 'video_banner';
    }

    public function role(): string
    {
        return 'video';
    }

    public function icon(): string
    {
        return 'play-circle';
    }

    public function fields(): array
    {
        return [
            Field::make('video_url', 'text')->max(500)->rules(['url']),
            Field::imageUrls('poster', ['en' => 'poster_url', 'ar' => 'poster_url_ar']),
            Field::textI18n('title'),
            Field::textI18n('subtitle'),
            Field::textI18n('cta_label', 80),
            Field::link('cta_url'),
            Field::toggle('autoplay')->default(true),
            Field::toggle('muted')->default(true),
        ];
    }
}
