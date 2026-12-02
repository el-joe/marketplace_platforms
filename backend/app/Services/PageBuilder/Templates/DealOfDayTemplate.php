<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Large deal-of-the-day card (1/2) beside two stacked tiles (1/2); stacked on mobile.
 */
class DealOfDayTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'deal_of_day';
    }

    public function category(): string
    {
        return 'products';
    }

    public function origin(): string
    {
        return 'amazon';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('deal', 'deal_of_day'),
            SlotDefinition::make('tiles', 'ad_images_2col')->fixed(2),
        ];
    }

    public function settingsSchema(): array
    {
        return SectionSettings::spacingFields();
    }

    public function layout(): array
    {
        $wide = Layout::grid(12, 4, [
            Layout::cell('deal', 0, 0, 6, 4, 'products', null, ['cols' => 1, 'rows' => 1]),
            Layout::cell('tiles', 6, 0, 6, 2, 'image', 0),
            Layout::cell('tiles', 6, 2, 6, 2, 'image', 1),
        ]);

        return [
            'desktop' => $wide,
            'tablet' => $wide,
            'mobile' => Layout::grid(12, 8, [
                Layout::cell('deal', 0, 0, 12, 4, 'products', null, ['cols' => 1, 'rows' => 1]),
                Layout::cell('tiles', 0, 4, 12, 2, 'image', 0),
                Layout::cell('tiles', 0, 6, 12, 2, 'image', 1),
            ]),
        ];
    }

    public function legacyProjection(): array
    {
        return ['layout' => 'columns', 'widths' => '1/2 1/2', 'columns' => [['deal'], ['tiles']]];
    }

    public function defaults(): array
    {
        return ['slots' => [
            'deal' => ['config' => ['source' => 'best_sellers', 'max_products' => 1]],
            'tiles' => ['config' => ['aspect_ratio' => '2:1']],
        ]];
    }
}
