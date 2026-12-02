<?php

namespace App\Services\PageBuilder\Templates;

/**
 * A converted stack section whose block combination matches no template. Slots are named block_1..n after the blocks it holds.
 */
class LegacyStackTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'legacy_stack';
    }

    public function category(): string
    {
        return 'legacy';
    }

    public function origin(): string
    {
        return 'existing';
    }

    public function isLegacy(): bool
    {
        return true;
    }

    /**
     * Slots are dynamic: one per block already in the section (`block_1..n`).
     */
    public function slots(): array
    {
        return [];
    }

    public function settingsSchema(): array
    {
        return SectionSettings::spacingFields();
    }

    public function layout(): array
    {
        return Layout::same(Layout::grid(12, 1, []));
    }

    public function legacyProjection(): array
    {
        return ['layout' => 'stack'];
    }
}
