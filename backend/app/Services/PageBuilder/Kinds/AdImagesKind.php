<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

/**
 * Shared schema of the image-tile kinds whose items are ad_image_items rows.
 */
abstract class AdImagesKind extends BlockKind
{
    public const ASPECT_RATIOS = ['1:1', '4:3', '3:4', '16:9', '2:1', '3:1', '4:1', '21:9'];

    public function role(): string
    {
        return 'image';
    }

    public function icon(): string
    {
        return 'photo';
    }

    public function itemStore(): ?string
    {
        return self::STORE_AD_IMAGES;
    }

    public function fields(): array
    {
        return [
            Field::textI18n('title'),
            Field::select('aspect_ratio', self::ASPECT_RATIOS, 'aspect_ratio')->default($this->defaultAspectRatio()),
        ];
    }

    public function itemFields(): array
    {
        return [
            Field::imageFiles('image', [
                'en' => 'file_id_en', 'ar' => 'file_id_ar',
                'mobile_en' => 'mobile_file_id_en', 'mobile_ar' => 'mobile_file_id_ar',
            ]),
            Field::textI18n('title'),
            Field::textI18n('subtitle'),
            Field::textI18n('badge_label', 100),
            Field::textI18n('cta_label', 80),
            Field::link('link_url'),
            Field::toggle('link_open_new_tab')->default(false),
            Field::textI18n('alt_text'),
            Field::toggle('show_title_overlay')->default(true),
            Field::color('text_color'),
            Field::select('text_position', ['left', 'center', 'right', 'bottom-left', 'bottom-center', 'bottom-right'], 'text_position'),
            Field::toggle('is_active')->default(true),
        ];
    }

    public function requiredItemFields(): array
    {
        return ['image'];
    }

    protected function defaultAspectRatio(): string
    {
        return '4:3';
    }
}
