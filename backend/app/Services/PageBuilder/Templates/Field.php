<?php

namespace App\Services\PageBuilder\Templates;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * One editable field of a block kind, a block item or a section's settings (SPEC §3).
 *
 * `name` is the logical name; the concrete request/storage keys come from {@see inputKeys()}
 * (bilingual types expand to `{name}_en` / `{name}_ar`, images to explicit per-language keys).
 */
final class Field
{
    public const TYPES = [
        'text_i18n', 'textarea_i18n', 'richtext_i18n', 'image_i18n', 'link', 'color', 'select', 'toggle',
        'number', 'datetime', 'flash_sale', 'banner', 'category', 'brand', 'categories', 'brands', 'products',
        'product_source', 'text', 'textarea',
    ];

    /** Types stored in a child table of the block instead of its config. */
    public const CHILD_LIST_TYPES = ['categories', 'brands', 'products'];

    private ?string $label = null;

    private ?string $help = null;

    /** @var list<mixed> */
    private array $rules = [];

    private mixed $default = null;

    /** @var array<string, string> value => lang key */
    private array $options = [];

    /** @var array<string, mixed>|null */
    private ?array $showWhen = null;

    /** @var array<string, string> role (en|ar|mobile_en|mobile_ar) => concrete key, image_i18n only */
    private array $keys = [];

    /** `file` (File ids) or `url` (plain URLs), image_i18n only */
    private string $storage = 'url';

    private int $max = 255;

    private bool $required = false;

    /** @var array{0: int, 1: int}|null recommended image size in px (width, height), image_i18n only */
    private ?array $recommended = null;

    private function __construct(
        public readonly string $name,
        public readonly string $type,
    ) {}

    public static function make(string $name, string $type): self
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException("Unknown page-builder field type [{$type}].");
        }

        return new self($name, $type);
    }

    public static function textI18n(string $name, int $max = 255): self
    {
        return self::make($name, 'text_i18n')->max($max);
    }

    public static function textareaI18n(string $name, int $max = 500): self
    {
        return self::make($name, 'textarea_i18n')->max($max);
    }

    public static function richtextI18n(string $name): self
    {
        return self::make($name, 'richtext_i18n')->max(60000);
    }

    /**
     * Image stored as File ids (slides, ad images). `$keys` maps en/ar (and optionally mobile_en/mobile_ar)
     * to the item's columns.
     *
     * @param  array<string, string>  $keys
     */
    public static function imageFiles(string $name, array $keys): self
    {
        return self::make($name, 'image_i18n')->keys($keys)->storage('file');
    }

    /**
     * Image stored as URLs inside the block config.
     *
     * @param  array<string, string>|null  $keys
     */
    public static function imageUrls(string $name, ?array $keys = null): self
    {
        return self::make($name, 'image_i18n')
            ->keys($keys ?? ['en' => "{$name}_url_en", 'ar' => "{$name}_url_ar"])
            ->storage('url');
    }

    public static function link(string $name = 'link_url'): self
    {
        return self::make($name, 'link')->max(500);
    }

    public static function color(string $name): self
    {
        return self::make($name, 'color');
    }

    /**
     * @param  list<string>  $values  option values; labels resolve from `admin.page_builder.fields.options.{group}.{value}`
     */
    public static function select(string $name, array $values, ?string $optionGroup = null): self
    {
        $group = $optionGroup ?? $name;
        $options = [];
        foreach ($values as $value) {
            $options[(string) $value] = "admin.page_builder.fields.options.{$group}.{$value}";
        }

        return self::make($name, 'select')->options($options);
    }

    public static function toggle(string $name): self
    {
        return self::make($name, 'toggle');
    }

    public static function number(string $name, int $min = 0, int $max = 1000): self
    {
        return self::make($name, 'number')->rules(['integer', "min:{$min}", "max:{$max}"]);
    }

    public static function datetime(string $name): self
    {
        return self::make($name, 'datetime');
    }

    public function label(string $langKey): self
    {
        $this->label = $langKey;

        return $this;
    }

    public function help(string $langKey): self
    {
        $this->help = $langKey;

        return $this;
    }

    /**
     * @param  list<mixed>  $rules
     */
    public function rules(array $rules): self
    {
        $this->rules = $rules;

        return $this;
    }

    public function default(mixed $default): self
    {
        $this->default = $default;

        return $this;
    }

    /**
     * @param  array<string, string>  $options
     */
    public function options(array $options): self
    {
        $this->options = $options;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $conditions  other field key => value (or list of values) that makes this field visible
     */
    public function showWhen(array $conditions): self
    {
        $this->showWhen = $conditions;

        return $this;
    }

    /**
     * @param  array<string, string>  $keys
     */
    public function keys(array $keys): self
    {
        $this->keys = $keys;

        return $this;
    }

    public function storage(string $storage): self
    {
        $this->storage = $storage;

        return $this;
    }

    public function max(int $max): self
    {
        $this->max = $max;

        return $this;
    }

    public function recommend(int $width, int $height): self
    {
        $this->recommended = [$width, $height];

        return $this;
    }

    public function required(bool $required = true): self
    {
        $this->required = $required;

        return $this;
    }

    public function labelKey(): string
    {
        return $this->label ?? "admin.page_builder.fields.{$this->name}";
    }

    public function helpKey(): ?string
    {
        return $this->help;
    }

    /**
     * @return array<string, string>
     */
    public function optionKeys(): array
    {
        return $this->options;
    }

    public function defaultValue(): mixed
    {
        return $this->default;
    }

    /**
     * image_i18n only: role (en | ar | mobile_en | mobile_ar) => concrete key.
     *
     * @return array<string, string>
     */
    public function keyMap(): array
    {
        return $this->keys;
    }

    public function isChildList(): bool
    {
        return in_array($this->type, self::CHILD_LIST_TYPES, true);
    }

    public function imageStorage(): ?string
    {
        return $this->type === 'image_i18n' ? $this->storage : null;
    }

    /**
     * Concrete request/storage keys of this field, in display order.
     *
     * @return list<string>
     */
    public function inputKeys(): array
    {
        return match ($this->type) {
            'text_i18n', 'textarea_i18n', 'richtext_i18n' => ["{$this->name}_en", "{$this->name}_ar"],
            'image_i18n' => array_values($this->keys),
            default => [$this->name],
        };
    }

    /**
     * Laravel validation rules per concrete key, prefixed (e.g. `config.` or `items.*.`).
     *
     * @return array<string, list<mixed>>
     */
    public function validationRules(string $prefix): array
    {
        if ($this->isChildList()) {
            return [];
        }

        $presence = $this->required ? 'required' : 'nullable';

        $base = match ($this->type) {
            'text_i18n', 'textarea_i18n', 'richtext_i18n', 'text', 'textarea' => ['string', "max:{$this->max}"],
            // A storefront path (/deals) or a full https:// address; the shared message lives in SaveBlockContentRequest.
            'link' => ['string', "max:{$this->max}", 'regex:#^(/(?!/)|https://)#'],
            'image_i18n' => $this->storage === 'file'
                ? ['integer', Rule::exists('files', 'id')]
                : ['string', 'max:500'],
            'color' => ['string', 'regex:/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/'],
            'select', 'product_source' => ['string', Rule::in(array_keys($this->options))],
            'toggle' => ['boolean'],
            'number' => [],
            'datetime' => ['date'],
            'flash_sale' => ['uuid', Rule::exists('flash_sales', 'id')],
            'banner' => ['uuid', Rule::exists('banners', 'id')],
            'category' => ['uuid', Rule::exists('categories', 'id')],
            'brand' => ['uuid', Rule::exists('brands', 'id')],
            default => [],
        };

        $rules = [];
        foreach ($this->inputKeys() as $key) {
            $rules[$prefix.$key] = [$presence, ...$base, ...$this->rules];
        }

        return $rules;
    }

    /**
     * A full URL on the storefront's own domain (FRONTEND_URL host, http or https, with or without www)
     * is saved as its path, so it works on every environment and the storefront opens it internally.
     *
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    public static function normalizeLinks(array $input, array $rules): array
    {
        $ownHost = self::bareHost((string) config('app.frontend_url'));
        if ($ownHost === null) {
            return $input;
        }

        $linkKeys = array_keys(array_filter($rules, fn ($keyRules) => collect((array) $keyRules)
            ->contains(fn ($rule) => is_string($rule) && str_starts_with($rule, 'regex:#^(/'))));

        foreach (Arr::dot($input) as $key => $value) {
            if (! is_string($value) || ! Str::is($linkKeys, (string) $key) || self::bareHost($value) !== $ownHost) {
                continue;
            }

            $parts = parse_url(trim($value));
            $path = ($parts['path'] ?? '') === '' ? '/' : $parts['path'];
            Arr::set($input, (string) $key, $path.(isset($parts['query']) ? '?'.$parts['query'] : '').(isset($parts['fragment']) ? '#'.$parts['fragment'] : ''));
        }

        return $input;
    }

    private static function bareHost(string $url): ?string
    {
        if (! preg_match('#^https?://#i', trim($url))) {
            return null;
        }
        $host = parse_url(trim($url), PHP_URL_HOST);

        return is_string($host) && $host !== '' ? preg_replace('/^www\./i', '', strtolower($host)) : null;
    }

    /**
     * One clear message for every link rule (`url` or the path/https regex) of a rules array.
     *
     * @param  array<string, mixed>  $rules
     * @return array<string, string>
     */
    public static function linkMessages(array $rules): array
    {
        $messages = [];
        foreach ($rules as $key => $keyRules) {
            foreach ((array) $keyRules as $rule) {
                if ($rule === 'url') {
                    $messages["{$key}.url"] = __('admin.page_builder.invalid_link');
                } elseif (is_string($rule) && str_starts_with($rule, 'regex:#^(/')) {
                    $messages["{$key}.regex"] = __('admin.page_builder.invalid_link');
                }
            }
        }

        return $messages;
    }

    /**
     * Schema for the admin UI, labels resolved in the current locale.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $options = [];
        foreach ($this->options as $value => $langKey) {
            $options[] = ['value' => $value, 'label' => __($langKey)];
        }

        return [
            'name' => $this->name,
            'type' => $this->type,
            'label' => __($this->labelKey()),
            'help' => $this->help ? __($this->help) : null,
            'keys' => $this->type === 'image_i18n' ? $this->keys : $this->inputKeys(),
            'storage' => $this->imageStorage(),
            'recommended' => $this->recommended,
            'required' => $this->required,
            'max_length' => in_array($this->type, ['text_i18n', 'textarea_i18n', 'richtext_i18n', 'text', 'textarea', 'link'], true) ? $this->max : null,
            'rules' => array_values(array_filter(array_map(
                fn ($rule) => is_string($rule) ? $rule : null,
                [$this->required ? 'required' : 'nullable', ...$this->rules],
            ))),
            'default' => $this->default,
            'options' => $options,
            'show_when' => $this->showWhen,
            'child_list' => $this->isChildList(),
        ];
    }
}
