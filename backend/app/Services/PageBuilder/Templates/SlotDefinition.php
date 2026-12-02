<?php

namespace App\Services\PageBuilder\Templates;

/**
 * A named position inside a section template, backed by exactly one page_blocks row of a fixed kind.
 */
final class SlotDefinition
{
    /**
     * @param  int|null  $fixedItems  number of tiles the template fixes for this slot (null = not a fixed-item slot)
     * @param  int|null  $minItems  slider-style slots: minimum number of items
     * @param  int|null  $maxItems  slider-style slots: maximum number of items
     * @param  array<string, mixed>  $fieldOverrides  field name => ['hidden' => true] | ['default' => ...]
     */
    public function __construct(
        public readonly string $key,
        public readonly string $kind,
        public readonly ?string $label = null,
        public readonly ?int $fixedItems = null,
        public readonly ?int $minItems = null,
        public readonly ?int $maxItems = null,
        public readonly bool $required = true,
        public readonly array $fieldOverrides = [],
    ) {}

    public static function make(string $key, string $kind): self
    {
        return new self($key, $kind);
    }

    public function fixed(int $items): self
    {
        return new self($this->key, $this->kind, $this->label, $items, null, null, $this->required, $this->fieldOverrides);
    }

    public function items(int $min, int $max): self
    {
        return new self($this->key, $this->kind, $this->label, null, $min, $max, $this->required, $this->fieldOverrides);
    }

    public function optional(): self
    {
        return new self($this->key, $this->kind, $this->label, $this->fixedItems, $this->minItems, $this->maxItems, false, $this->fieldOverrides);
    }

    public function labelled(string $langKey): self
    {
        return new self($this->key, $this->kind, $langKey, $this->fixedItems, $this->minItems, $this->maxItems, $this->required, $this->fieldOverrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public function overrides(array $overrides): self
    {
        return new self($this->key, $this->kind, $this->label, $this->fixedItems, $this->minItems, $this->maxItems, $this->required, $overrides);
    }

    public function labelKey(): string
    {
        return $this->label ?? 'admin.page_builder.slots.'.preg_replace('/_\d+$/', '', $this->key);
    }

    public function hasFixedItems(): bool
    {
        return $this->fixedItems !== null;
    }

    public function isHidden(string $fieldName): bool
    {
        return (bool) ($this->fieldOverrides[$fieldName]['hidden'] ?? false);
    }

    /**
     * Label in the current locale; numbered slots (`card_2`) get their number appended.
     */
    public function resolvedLabel(): string
    {
        $label = __($this->labelKey());

        return preg_match('/_(\d+)$/', $this->key, $m) ? "{$label} {$m[1]}" : $label;
    }
}
