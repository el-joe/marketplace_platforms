<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Three equal panels: 2×2 promo tiles, mega deals with countdown, two stacked promo tiles.
 */
class DealsClusterTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'deals_cluster';
    }

    public function category(): string
    {
        return 'products';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('left', 'promo_tiles')->fixed(4),
            SlotDefinition::make('center', 'mega_deals'),
            SlotDefinition::make('right', 'promo_tiles')->fixed(2),
        ];
    }

    public function settingsSchema(): array
    {
        return SectionSettings::spacingFields();
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::grid(12, 4, [
                ...Layout::itemCells('left', 4, 2, 'image', 0, 0, 4, 2),
                Layout::cell('center', 4, 0, 4, 4, 'products', null, ['cols' => 2, 'rows' => 2]),
                ...Layout::itemCells('right', 2, 1, 'image', 8, 0, 4, 2),
            ]),
            // Deals first at full width, then the two tile panels side by side.
            'tablet' => Layout::grid(12, 7, [
                Layout::cell('center', 0, 0, 12, 3, 'products', null, ['cols' => 4, 'rows' => 1]),
                ...Layout::itemCells('left', 4, 2, 'image', 0, 3, 6, 2),
                ...Layout::itemCells('right', 2, 1, 'image', 6, 3, 6, 2),
            ]),
            'mobile' => Layout::grid(12, 11, [
                ...Layout::itemCells('left', 4, 2, 'image', 0, 0, 12, 2),
                Layout::cell('center', 0, 4, 12, 3, 'products', null, ['cols' => 2, 'rows' => 1]),
                ...Layout::itemCells('right', 2, 1, 'image', 0, 7, 12, 2),
            ]),
        ];
    }

    public function legacyProjection(): array
    {
        return ['layout' => 'columns', 'widths' => '1/3 1/3 1/3', 'columns' => [['left'], ['center'], ['right']]];
    }

    public function defaults(): array
    {
        return ['slots' => [
            'left' => ['config' => ['grid_cols' => 2, 'grid_rows' => 2]],
            'center' => ['config' => ['columns' => 2, 'show_countdown' => true, 'show_view_all' => true]],
            'right' => ['config' => ['grid_cols' => 1, 'grid_rows' => 2]],
        ]];
    }
}
