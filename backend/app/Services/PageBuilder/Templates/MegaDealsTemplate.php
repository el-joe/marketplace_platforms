<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Countdown header and a grid of deal cards (4 per row desktop, 2 on mobile).
 */
class MegaDealsTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'mega_deals';
    }

    public function category(): string
    {
        return 'products';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('deals', 'mega_deals'),
        ];
    }

    public function settingsSchema(): array
    {
        return SectionSettings::spacingFields();
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::single('deals', 'products', 4, ['cols' => 4, 'rows' => 1]),
            'tablet' => Layout::single('deals', 'products', 4, ['cols' => 4, 'rows' => 1]),
            'mobile' => Layout::single('deals', 'products', 6, ['cols' => 2, 'rows' => 2]),
        ];
    }

    public function defaults(): array
    {
        return ['slots' => ['deals' => ['config' => ['columns' => 4, 'show_countdown' => true, 'show_view_all' => true]]]];
    }
}
