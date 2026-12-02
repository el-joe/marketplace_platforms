<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;
use App\Support\HtmlSanitizer;

class TextBlockKind extends BlockKind
{
    public function code(): string
    {
        return 'text_block';
    }

    public function role(): string
    {
        return 'text';
    }

    public function icon(): string
    {
        return 'document-text';
    }

    public function fields(): array
    {
        return [
            Field::richtextI18n('content_html'),
            Field::select('text_align', ['left', 'center', 'right'], 'text_align')->default('center'),
            Field::make('max_width', 'text')->max(20)->default('800px'),
        ];
    }

    public function sanitizeConfig(array $config): array
    {
        foreach (['content_html_en', 'content_html_ar'] as $key) {
            if (isset($config[$key]) && is_string($config[$key]) && trim($config[$key]) !== '') {
                $config[$key] = HtmlSanitizer::clean($config[$key]) ?? '';
            }
        }

        return $config;
    }
}
