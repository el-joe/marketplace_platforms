<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Section-level settings stored in page_sections.settings (SPEC §4) and their API shape (SPEC §7).
 */
final class SectionSettings
{
    public const DEFAULTS = [
        'title_en' => null, 'title_ar' => null,
        'subtitle_en' => null, 'subtitle_ar' => null,
        'cta_label_en' => null, 'cta_label_ar' => null,
        'cta_url' => null,
        'heading_style' => 'plain',
        'accent_color' => null,
        'spacing' => 'normal',
        'container' => 'boxed',
    ];

    /** `web` = the website on every device (desktop, tablet, mobile web) but not the mobile app; `tablet` follows `desktop`. */
    public const DEVICE_TARGETS = ['all', 'desktop', 'mobile', 'web', 'app'];

    /**
     * Title, subtitle, call to action and look of the heading.
     *
     * @return list<Field>
     */
    public static function headingFields(): array
    {
        return [
            Field::textI18n('title', 150),
            Field::textI18n('subtitle', 255),
            Field::textI18n('cta_label', 80),
            Field::link('cta_url'),
            Field::select('heading_style', ['plain', 'ribbon'])->default('plain'),
            Field::color('accent_color'),
            ...self::spacingFields(),
        ];
    }

    /**
     * Spacing and container width only (templates without a heading).
     *
     * @return list<Field>
     */
    public static function spacingFields(): array
    {
        return [
            Field::select('spacing', ['compact', 'normal', 'relaxed'])->default('normal'),
            Field::select('container', ['boxed', 'full'])->default('boxed'),
        ];
    }

    /**
     * Fields every section has regardless of template; stored in page_sections columns, not in `settings`.
     *
     * @return list<Field>
     */
    public static function commonFields(): array
    {
        return [
            Field::textI18n('name', 150)->label('admin.page_builder.fields.admin_label'),
            Field::color('background_color'),
            Field::imageUrls('background_image', ['en' => 'background_image_url_en', 'ar' => 'background_image_url_ar']),
            Field::select('background_image_type', ['section', 'header'])->default('section'),
            Field::select('device_target', self::DEVICE_TARGETS)->default('all')->help('admin.page_builder.fields.help.device_target'),
            Field::datetime('visible_from'),
            Field::datetime('visible_until')->rules(['after_or_equal:visible_from']),
        ];
    }

    /**
     * Stored settings merged over the defaults.
     *
     * @param  array<string, mixed>|null  $stored
     * @return array<string, mixed>
     */
    public static function normalize(?array $stored): array
    {
        return array_merge(self::DEFAULTS, array_intersect_key($stored ?? [], self::DEFAULTS));
    }

    /**
     * Storefront shape of the settings.
     *
     * @param  array<string, mixed>|null  $stored
     * @return array<string, mixed>
     */
    public static function present(?array $stored): array
    {
        $s = self::normalize($stored);
        $text = fn (string $key): ?string => isset($s[$key]) && trim((string) $s[$key]) !== '' ? (string) $s[$key] : null;

        return [
            'title' => ['en' => $text('title_en'), 'ar' => $text('title_ar')],
            'subtitle' => ['en' => $text('subtitle_en'), 'ar' => $text('subtitle_ar')],
            'cta' => [
                'label' => ['en' => $text('cta_label_en'), 'ar' => $text('cta_label_ar')],
                'url' => $text('cta_url'),
            ],
            'heading_style' => $s['heading_style'] ?: 'plain',
            'accent_color' => $text('accent_color'),
            'spacing' => $s['spacing'] ?: 'normal',
            'container' => $s['container'] ?: 'boxed',
        ];
    }
}
