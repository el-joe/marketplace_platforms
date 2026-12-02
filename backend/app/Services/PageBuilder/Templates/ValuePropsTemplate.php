<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Trust strip: four icon + title + text tiles (2×2 on mobile).
 */
class ValuePropsTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'value_props';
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
            SlotDefinition::make('props', 'value_props')->fixed(4),
        ];
    }

    public function settingsSchema(): array
    {
        return SectionSettings::spacingFields();
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::itemGrid('props', 4, 4, 'text'),
            'tablet' => Layout::itemGrid('props', 4, 4, 'text'),
            'mobile' => Layout::itemGrid('props', 4, 2, 'text'),
        ];
    }

    public function defaults(): array
    {
        return ['slots' => ['props' => ['items' => [
            ['icon' => 'truck', 'title_en' => 'Fast delivery', 'title_ar' => 'توصيل سريع', 'text_en' => 'Same-day and next-day options', 'text_ar' => 'خيارات توصيل في نفس اليوم أو اليوم التالي'],
            ['icon' => 'arrow-path', 'title_en' => 'Easy returns', 'title_ar' => 'إرجاع سهل', 'text_en' => 'Free returns within 15 days', 'text_ar' => 'إرجاع مجاني خلال 15 يوماً'],
            ['icon' => 'shield-check', 'title_en' => 'Secure payment', 'title_ar' => 'دفع آمن', 'text_en' => 'Cards, wallets and cash on delivery', 'text_ar' => 'بطاقات ومحافظ والدفع عند الاستلام'],
            ['icon' => 'headset', 'title_en' => '24/7 support', 'title_ar' => 'دعم على مدار الساعة', 'text_en' => 'We are here whenever you need us', 'text_ar' => 'نحن هنا متى احتجت إلينا'],
        ]]]];
    }
}
