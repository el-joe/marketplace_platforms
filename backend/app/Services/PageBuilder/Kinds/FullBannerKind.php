<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class FullBannerKind extends BlockKind
{
    public function code(): string
    {
        return 'full_banner';
    }

    public function role(): string
    {
        return 'image';
    }

    public function icon(): string
    {
        return 'photo';
    }

    public function fields(): array
    {
        return [
            Field::make('banner_id', 'banner'),
            Field::textI18n('badge_label', 100),
            Field::textI18n('title')->label('admin.page_builder.fields.banner_title_override'),
            Field::textI18n('subtitle')->label('admin.page_builder.fields.banner_subtitle_override'),
            Field::textI18n('cta_label', 80)->label('admin.page_builder.fields.banner_cta_label_override'),
            Field::color('text_color'),
            Field::select('text_position', ['left', 'center', 'right'], 'text_position'),
            Field::select('aspect_ratio', AdImagesKind::ASPECT_RATIOS, 'aspect_ratio')->default('4:1'),
            Field::select('mobile_aspect_ratio', AdImagesKind::ASPECT_RATIOS, 'aspect_ratio')->default('2:1'),
        ];
    }
}
