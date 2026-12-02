<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class FeaturedMarketersKind extends BlockKind
{
    public function code(): string
    {
        return 'featured_marketers';
    }

    public function role(): string
    {
        return 'avatars';
    }

    public function icon(): string
    {
        return 'user-group';
    }

    public function fields(): array
    {
        return [
            Field::textI18n('title'),
            Field::number('max_items', 1, 20)->default(12),
        ];
    }
}
