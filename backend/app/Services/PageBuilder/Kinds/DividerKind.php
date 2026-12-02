<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class DividerKind extends BlockKind
{
    public function code(): string
    {
        return 'divider';
    }

    public function role(): string
    {
        return 'text';
    }

    public function icon(): string
    {
        return 'minus';
    }

    public function fields(): array
    {
        return [
            Field::select('style', ['solid', 'dashed', 'dotted', 'space'], 'divider_style')->default('solid'),
            Field::color('color')->default('#e5e7eb'),
            Field::number('margin_top', 0, 200)->default(16),
            Field::number('margin_bottom', 0, 200)->default(16),
        ];
    }
}
