<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class ClassifiedShowcaseKind extends BlockKind
{
    public function code(): string
    {
        return 'classified_showcase';
    }

    public function role(): string
    {
        return 'products';
    }

    public function icon(): string
    {
        return 'megaphone';
    }

    public function fields(): array
    {
        return [
            Field::textI18n('title'),
            Field::number('max_sections', 1, 12)->default(6),
            Field::number('per_section', 1, 24)->default(8),
        ];
    }
}
