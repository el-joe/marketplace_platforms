<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class SearchTrendsKind extends BlockKind
{
    public function code(): string
    {
        return 'search_trends';
    }

    public function role(): string
    {
        return 'chips';
    }

    public function icon(): string
    {
        return 'magnifying-glass';
    }

    public function fields(): array
    {
        return [
            Field::textI18n('title'),
            Field::select('source', ['auto', 'manual'], 'trend_source')->default('auto'),
            Field::make('manual_keywords', 'textarea')->max(2000)->showWhen(['source' => 'manual'])->help('admin.page_builder.fields.help.manual_keywords'),
            Field::number('max_terms', 1, 30)->default(8),
            Field::toggle('show_icons')->default(true),
            Field::toggle('show_category_filter')->default(false),
        ];
    }
}
