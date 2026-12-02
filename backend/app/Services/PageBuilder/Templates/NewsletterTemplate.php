<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Band with a title, subtitle and an email field.
 */
class NewsletterTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'newsletter';
    }

    public function category(): string
    {
        return 'engagement';
    }

    public function origin(): string
    {
        return 'existing';
    }

    public function slots(): array
    {
        return [
            SlotDefinition::make('form', 'newsletter_signup'),
        ];
    }

    public function settingsSchema(): array
    {
        return SectionSettings::spacingFields();
    }

    public function layout(): array
    {
        return Layout::same(Layout::single('form', 'form', 2));
    }
}
