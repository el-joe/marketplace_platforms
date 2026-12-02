<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

/**
 * Pre-v2 kind without a template of its own; kept so existing blocks stay editable in legacy sections.
 */
class SponsoredGridKind extends BlockKind
{
    public function code(): string
    {
        return 'sponsored_grid';
    }

    public function role(): string
    {
        return 'products';
    }

    public function fields(): array
    {
        return [
            Field::textI18n('title'),
            Field::number('columns', 1, 8)->default(5),
            Field::number('max_products', 1, 50)->default(20),
            Field::toggle('show_sponsored_badge')->default(true),
        ];
    }
}
