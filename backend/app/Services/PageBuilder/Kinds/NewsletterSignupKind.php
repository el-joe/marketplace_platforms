<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class NewsletterSignupKind extends BlockKind
{
    public function code(): string
    {
        return 'newsletter_signup';
    }

    public function role(): string
    {
        return 'form';
    }

    public function icon(): string
    {
        return 'envelope';
    }

    public function fields(): array
    {
        return [
            Field::textI18n('title'),
            Field::textI18n('subtitle'),
            Field::color('background_color'),
        ];
    }
}
