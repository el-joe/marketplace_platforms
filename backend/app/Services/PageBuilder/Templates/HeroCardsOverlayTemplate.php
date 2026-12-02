<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Tall hero with a gradient fade and four white cards (2×2 tiles each) overlapping its bottom edge.
 */
class HeroCardsOverlayTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'hero_cards_overlay';
    }

    public function category(): string
    {
        return 'hero';
    }

    public function origin(): string
    {
        return 'amazon';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('slider', 'hero_slider')->items(1, 8),
            SlotDefinition::make('card_1', 'promo_tiles')->fixed(4),
            SlotDefinition::make('card_2', 'promo_tiles')->fixed(4),
            SlotDefinition::make('card_3', 'promo_tiles')->fixed(4),
            SlotDefinition::make('card_4', 'promo_tiles')->fixed(4),
        ];
    }

    public function settingsSchema(): array
    {
        return SectionSettings::spacingFields();
    }

    public function layout(): array
    {
        $cards = fn (array $boxes): array => array_map(
            fn (int $i): array => Layout::cell('card_'.($i + 1), $boxes[$i][0], $boxes[$i][1], $boxes[$i][2], $boxes[$i][3], 'image', null, ['cols' => 2, 'rows' => 2]),
            [0, 1, 2, 3],
        );

        return [
            // Cards overlap the bottom edge of the hero (rows 3-5 against a 4-row hero).
            'desktop' => Layout::grid(12, 6, [
                Layout::cell('slider', 0, 0, 12, 4, 'slider'),
                ...$cards([[0, 3, 3, 3], [3, 3, 3, 3], [6, 3, 3, 3], [9, 3, 3, 3]]),
            ]),
            'tablet' => Layout::grid(12, 9, [
                Layout::cell('slider', 0, 0, 12, 3, 'slider'),
                ...$cards([[0, 3, 6, 3], [6, 3, 6, 3], [0, 6, 6, 3], [6, 6, 6, 3]]),
            ]),
            'mobile' => Layout::grid(12, 6, [
                Layout::cell('slider', 0, 0, 12, 3, 'slider'),
                ...$cards([[0, 3, 8, 3], [8, 3, 8, 3], [16, 3, 8, 3], [24, 3, 8, 3]]),
            ], true),
        ];
    }

    public function defaults(): array
    {
        return ['slots' => [
            'card_1' => ['config' => ['grid_cols' => 2, 'grid_rows' => 2]],
            'card_2' => ['config' => ['grid_cols' => 2, 'grid_rows' => 2]],
            'card_3' => ['config' => ['grid_cols' => 2, 'grid_rows' => 2]],
            'card_4' => ['config' => ['grid_cols' => 2, 'grid_rows' => 2]],
        ]];
    }
}
