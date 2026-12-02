<?php

namespace App\Services\PageBuilder\Templates;

/**
 * A developer-defined section template (SPEC §1 layer A, §3): layout, slots and defaults live in code;
 * a page_sections row only stores `template_key` + content.
 */
abstract class SectionTemplate
{
    public const CATEGORIES = ['hero', 'banners', 'products', 'discovery', 'engagement', 'marketplace', 'legacy'];

    public const ORIGINS = ['noon', 'amazon', 'custom', 'existing'];

    abstract public function key(): string;

    /** One of {@see CATEGORIES}. */
    abstract public function category(): string;

    /**
     * @return list<SlotDefinition>
     */
    abstract public function slots(): array;

    /**
     * Wireframe grids keyed desktop / tablet / mobile (see {@see Layout}).
     *
     * @return array<string, array{cols: int, rows: int, cells: list<array<string, mixed>>}>
     */
    abstract public function layout(): array;

    public function version(): int
    {
        return 1;
    }

    /** Lang key of the template name. */
    public function name(): string
    {
        return "admin.page_builder.templates.{$this->key()}.name";
    }

    /** Lang key of the one-line description. */
    public function description(): string
    {
        return "admin.page_builder.templates.{$this->key()}.description";
    }

    /** One of {@see ORIGINS}: which reference design the template follows. */
    public function origin(): string
    {
        return 'noon';
    }

    /**
     * Section-level settings fields (heading, style). Stored in page_sections.settings.
     *
     * @return list<Field>
     */
    public function settingsSchema(): array
    {
        return SectionSettings::headingFields();
    }

    /**
     * How the section is exposed to pre-v2 clients (Flutter app, old renderer).
     * `columns` lists the slot keys of each column, in order, for a `columns` layout.
     *
     * @return array{layout: 'stack'|'columns', widths?: string, columns?: list<list<string>>}
     */
    public function legacyProjection(): array
    {
        return ['layout' => 'stack'];
    }

    /**
     * Content a new instance starts with.
     *
     * @return array{settings?: array<string, mixed>, slots?: array<string, array{config?: array<string, mixed>, items?: list<array<string, mixed>>}>}
     */
    public function defaults(): array
    {
        return [];
    }

    /**
     * Page types the template may be added to; empty = every type.
     *
     * @return list<string>
     */
    public function allowedPageTypes(): array
    {
        return [];
    }

    public function isLegacy(): bool
    {
        return false;
    }

    public function allowsPageType(string $pageType): bool
    {
        return $this->allowedPageTypes() === [] || in_array($pageType, $this->allowedPageTypes(), true);
    }

    public function slot(string $key): ?SlotDefinition
    {
        foreach ($this->slots() as $slot) {
            if ($slot->key === $key) {
                return $slot;
            }
        }

        return null;
    }

    /**
     * Column index of a slot in the legacy projection (0 for stack layouts).
     */
    public function legacyColumnOf(string $slotKey): int
    {
        foreach ($this->legacyProjection()['columns'] ?? [] as $index => $slotKeys) {
            if (in_array($slotKey, $slotKeys, true)) {
                return $index;
            }
        }

        return 0;
    }

    /**
     * `columns_config` value stored on the section row for the legacy projection.
     *
     * @return array{columns: int, widths: string}|null
     */
    public function legacyColumnsConfig(): ?array
    {
        $projection = $this->legacyProjection();

        if (($projection['layout'] ?? 'stack') !== 'columns') {
            return null;
        }

        return [
            'columns' => count($projection['columns'] ?? []),
            'widths' => (string) ($projection['widths'] ?? ''),
        ];
    }
}
