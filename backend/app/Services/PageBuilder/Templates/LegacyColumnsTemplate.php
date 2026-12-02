<?php

namespace App\Services\PageBuilder\Templates;

/**
 * A converted columns section whose shape matches no template; keeps its columns_config and column indexes.
 */
class LegacyColumnsTemplate extends SectionTemplate
{
    public function key(): string
    {
        return 'legacy_columns';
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
        return ['layout' => 'columns'];
    }
}
