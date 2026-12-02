<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class HeroSliderKind extends BlockKind
{
    public function code(): string
    {
        return 'hero_slider';
    }

    public function role(): string
    {
        return 'slider';
    }

    public function icon(): string
    {
        return 'squares-2x2';
    }

    public function itemStore(): ?string
    {
        return self::STORE_SLIDES;
    }

    public function maxItems(): int
    {
        return 8;
    }

    public function fields(): array
    {
        return [
            Field::number('autoplay_seconds', 0, 60)->default(4),
            Field::toggle('show_dots')->default(true),
            Field::toggle('show_arrows')->default(true),
            Field::toggle('loop')->default(true),
            Field::make('height_desktop', 'text')->max(10)->default('480px'),
        ];
    }

    public function itemFields(): array
    {
        return [
            Field::imageFiles('image', [
                'en' => 'desktop_file_id_en', 'ar' => 'desktop_file_id_ar',
                'mobile_en' => 'mobile_file_id_en', 'mobile_ar' => 'mobile_file_id_ar',
            ]),
            Field::textI18n('badge_label', 100),
            Field::textI18n('title'),
            Field::textI18n('subtitle', 500),
            Field::textI18n('cta_label', 100),
            Field::link('cta_url'),
            Field::toggle('cta_open_new_tab')->default(false),
            Field::color('text_color')->default('#ffffff'),
            Field::select('text_position', ['left', 'center', 'right'], 'text_position')->default('left'),
            Field::make('overlay_opacity', 'number')->rules(['numeric', 'between:0,1'])->default(0.3),
            Field::toggle('is_active')->default(true),
            Field::datetime('visible_from'),
            Field::datetime('visible_until')->rules(['after_or_equal:items.*.visible_from']),
        ];
    }

    public function requiredItemFields(): array
    {
        return ['image'];
    }
}
