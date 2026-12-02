<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Brand panel with countdown, sale title and product rail; hidden when no sale is live.
 */
class FlashSaleTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'flash_sale';
    }

    public function category(): string
    {
        return 'products';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('sale', 'flash_sale'),
        ];
    }

    public function layout(): array
    {
        return [
            'desktop' => Layout::single('sale', 'products', 4, ['cols' => 6, 'rows' => 1]),
            'tablet' => Layout::single('sale', 'products', 4, ['cols' => 4, 'rows' => 1]),
            'mobile' => Layout::single('sale', 'products', 4, ['cols' => 2, 'rows' => 1]),
        ];
    }

    public function defaults(): array
    {
        return ['slots' => ['sale' => ['config' => ['max_items_shown' => 12, 'items_per_row' => 6, 'show_countdown' => true, 'show_stock_bar' => true]]]];
    }
}
