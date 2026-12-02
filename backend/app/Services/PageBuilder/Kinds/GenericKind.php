<?php

namespace App\Services\PageBuilder\Kinds;

/**
 * Fallback for block types without a declared schema (unknown legacy rows): shown read-only in the builder.
 */
class GenericKind extends BlockKind
{
    public function __construct(private readonly string $code) {}

    public function code(): string
    {
        return $this->code;
    }

    public function role(): string
    {
        return 'text';
    }

    public function labelKey(): string
    {
        return 'admin.page_builder.kinds.generic.name';
    }

    public function needsKey(): string
    {
        return 'admin.page_builder.kinds.generic.needs';
    }
}
