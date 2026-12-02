<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class CategoryPillsKind extends BlockKind
{
    public function code(): string
    {
        return 'category_pills';
    }

    public function role(): string
    {
        return 'categories';
    }

    public function icon(): string
    {
        return 'tag';
    }

    public function fields(): array
    {
        return [
            Field::textI18n('title'),
            Field::make('categories', 'categories')->help('admin.page_builder.fields.help.categories'),
            Field::number('max_items', 1, 40)->default(12),
            Field::toggle('show_product_count')->default(false),
        ];
    }
}
