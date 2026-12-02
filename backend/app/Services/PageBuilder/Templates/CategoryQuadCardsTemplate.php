<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Four white cards, each with a title, 2×2 images and a "See more" link.
 */
class CategoryQuadCardsTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'category_quad_cards';
    }

    public function category(): string
    {
        return 'discovery';
    }

    public function origin(): string
    {
        return 'amazon';
    }

    public function slots(): array
    {
        return [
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
            'desktop' => Layout::grid(12, 3, $cards([[0, 0, 3, 3], [3, 0, 3, 3], [6, 0, 3, 3], [9, 0, 3, 3]])),
            'tablet' => Layout::grid(12, 6, $cards([[0, 0, 6, 3], [6, 0, 6, 3], [0, 3, 6, 3], [6, 3, 6, 3]])),
            'mobile' => Layout::grid(12, 3, $cards([[0, 0, 8, 3], [8, 0, 8, 3], [16, 0, 8, 3], [24, 0, 8, 3]]), true),
        ];
    }

    public function legacyProjection(): array
    {
        return ['layout' => 'columns', 'widths' => '1/4 1/4 1/4 1/4', 'columns' => [['card_1'], ['card_2'], ['card_3'], ['card_4']]];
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
