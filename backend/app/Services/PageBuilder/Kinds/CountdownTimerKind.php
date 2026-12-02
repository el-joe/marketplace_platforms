<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class CountdownTimerKind extends BlockKind
{
    public function code(): string
    {
        return 'countdown_timer';
    }

    public function role(): string
    {
        return 'countdown';
    }

    public function icon(): string
    {
        return 'clock';
    }

    public function fields(): array
    {
        return [
            Field::textI18n('title'),
            Field::textI18n('subtitle'),
            Field::datetime('ends_at'),
            Field::textI18n('cta_label', 80),
            Field::link('cta_url'),
            Field::color('background_color'),
            Field::color('text_color'),
        ];
    }
}
