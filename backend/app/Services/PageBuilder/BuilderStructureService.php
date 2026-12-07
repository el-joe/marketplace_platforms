<?php

namespace App\Services\PageBuilder;

use App\Enums\VendorListingStatus;
use App\Models\AdImageItem;
use App\Models\AdminListing;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\File;
use App\Models\FlashSale;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PageSection;
use App\Models\SliderSlide;
use App\Models\VendorListing;
use App\Services\BannerService;
use App\Services\PageBuilder\Kinds\BlockKind;
use App\Services\PageBuilder\Kinds\BlockKindRegistry;
use App\Services\PageBuilder\Templates\Field;
use App\Services\PageBuilder\Templates\Layout;
use App\Services\PageBuilder\Templates\SectionSettings;
use App\Services\PageBuilder\Templates\SectionTemplate;
use App\Services\PageBuilder\Templates\SectionTemplateRegistry;
use App\Services\PageBuilder\Templates\SlotDefinition;
use App\Services\Shared\PageBuilderService as PageResolver;
use App\Support\Bilingual;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Read models of the v2 admin builder (SPEC §8): the template library and the full structure of a page —
 * everything a schema-driven UI needs (layouts, slot/field schemas with labels in the admin locale,
 * current values, image URLs, status chips and storefront preview data per block).
 */
class BuilderStructureService
{
    /** @var Collection<int|string, File> */
    private Collection $files;

    /** @var Collection<string, Banner> */
    private Collection $banners;

    /** Currency tokens (symbols, codes, names) per currency code, used to spot amounts of another country's currency. */
    private const CURRENCY_TOKENS = [
        'AED' => ['د.إ', 'AED', 'درهم', 'Dh'],
        'SAR' => ['ر.س', 'SAR', 'ريال سعودي'],
        'OMR' => ['ر.ع', 'OMR', 'ريال عماني'],
        'KWD' => ['د.ك', 'KWD', 'دينار كويتي'],
        'QAR' => ['ر.ق', 'QAR', 'ريال قطري'],
        'BHD' => ['د.ب', 'BHD', 'دينار بحريني'],
        'EGP' => ['ج.م', 'EGP', 'جنيه'],
        'JOD' => ['د.أ', 'JOD', 'دينار أردني'],
    ];

    /** Base currency of the page's country (null = unknown, no currency check). */
    private ?string $currencyCode = null;

    /** @var array<string, array<string, mixed>> hydrated storefront block per block id */
    private array $hydrated = [];

    /** Country of the page being read (manual product rows are checked against its active listings). */
    private ?string $countryId = null;

    public function __construct(
        private readonly SectionTemplateRegistry $templates,
        private readonly BlockKindRegistry $kinds,
        private readonly PageResolver $resolver,
    ) {
        $this->files = collect();
        $this->banners = collect();
    }

    /**
     * `GET templates`: the section library.
     *
     * @return array<string, mixed>
     */
    public function library(?string $pageType = null): array
    {
        $templates = [];
        $counts = [];

        foreach ($this->templates->all() as $template) {
            if ($pageType !== null && ! $template->allowsPageType($pageType)) {
                continue;
            }
            $templates[] = $this->templatePayload($template);
            $counts[$template->category()] = ($counts[$template->category()] ?? 0) + 1;
        }

        return [
            'categories' => array_values(array_map(fn (string $category) => [
                'key' => $category,
                'label' => __("admin.page_builder.v2.categories.{$category}"),
                'count' => $counts[$category] ?? 0,
                'in_library' => $category !== 'legacy',
            ], SectionTemplate::CATEGORIES)),
            'templates' => $templates,
            'kinds' => array_map(fn (BlockKind $kind) => $kind->toArray(), $this->kinds->all()),
            'section_fields' => array_map(fn (Field $field) => $field->toArray(), SectionSettings::commonFields()),
            'devices' => ['desktop', 'tablet', 'mobile'],
            'roles' => Layout::ROLES,
        ];
    }

    /**
     * `GET pages/{page}/structure`.
     *
     * @return array<string, mixed>
     */
    public function structure(Page $page): array
    {
        $page->loadMissing('country:id,site_code,name_en,name_ar,currency_code');

        $sections = PageSection::where('page_id', $page->id)->orderBy('position')->orderBy('created_at')->get();
        $blocks = $this->loadBlocks(PageBlock::where('page_id', $page->id));
        $this->loadPreview($page);

        $bySection = $blocks->groupBy('section_id');

        return [
            'page' => [
                'id' => $page->id,
                'name' => $page->name,
                'slug' => $page->slug,
                'page_type' => $page->page_type,
                'status' => $page->status?->value,
                'is_published' => $page->isPublished(),
                'version' => (int) $page->version,
                'country_id' => $page->country_id,
                'country_code' => $page->country?->site_code,
                'country_name' => $page->country ? localized($page->country, 'name') : null,
                'published_at' => admin_input_value($page->published_at) ?: null,
                'updated_at' => admin_input_value($page->updated_at) ?: null,
                'can_reset_default' => $page->page_type === 'home',
                'notices' => $this->pageNotices($page, $blocks),
                'new_sections_hidden' => $page->isPublished(),
            ],
            'sections' => $sections
                ->values()
                ->map(fn (PageSection $section) => $this->sectionPayload($section, $bySection->get($section->id, collect())))
                ->all(),
            // Only present on pages that were not converted to v2 yet.
            'loose_blocks' => $blocks
                ->whereNull('section_id')
                ->values()
                ->map(fn (PageBlock $block, int $index) => $this->slotPayload($block, null, 'block_'.($index + 1)))
                ->all(),
            'needs_conversion' => $sections->contains(fn (PageSection $section) => ! $section->isTemplateManaged())
                || $blocks->whereNull('section_id')->isNotEmpty(),
        ];
    }

    /**
     * One section in the same shape as `structure().sections[]` (returned by the write endpoints).
     *
     * @return array<string, mixed>
     */
    public function section(PageSection $section): array
    {
        $page = $section->page()->firstOrFail();
        $blocks = $this->loadBlocks(PageBlock::where('section_id', $section->id));
        $this->loadPreview($page);

        return $this->sectionPayload($section, $blocks);
    }

    /**
     * One block in the same shape as `structure().sections[].slots[]`.
     *
     * @return array<string, mixed>
     */
    public function block(PageBlock $block): array
    {
        $page = $block->page()->firstOrFail();
        $blocks = $this->loadBlocks(PageBlock::whereKey($block->id));
        $this->loadPreview($page);

        $loaded = $blocks->first();
        $slot = $loaded->section?->template()?->slot((string) $loaded->slot_key);

        return $this->slotPayload($loaded, $slot, $loaded->slot_key ?: 'block_1');
    }

    /**
     * @return array<string, mixed>
     */
    private function templatePayload(SectionTemplate $template): array
    {
        $slots = array_map(function (SlotDefinition $slot) {
            $kind = $this->kinds->get($slot->kind);

            return [
                'key' => $slot->key,
                'label' => $slot->resolvedLabel(),
                'kind' => $slot->kind,
                'fixed_items' => $slot->fixedItems,
                'min_items' => $slot->minItems,
                'max_items' => $slot->fixedItems === null && $kind->hasItems() ? ($slot->maxItems ?? $kind->maxItems()) : $slot->maxItems,
                'required' => $slot->required,
                'hidden_fields' => array_keys(array_filter($slot->fieldOverrides, fn ($override) => ! empty($override['hidden']))),
                ...array_diff_key($kind->toArray($slot), ['code' => true, 'label' => true]),
                'kind_label' => __($kind->labelKey()),
            ];
        }, $template->slots());

        return [
            'key' => $template->key(),
            'version' => $template->version(),
            'category' => $template->category(),
            'category_label' => __("admin.page_builder.v2.categories.{$template->category()}"),
            'name' => __($template->name()),
            'description' => __($template->description()),
            'origin' => $template->origin(),
            'origin_label' => __("admin.page_builder.v2.origins.{$template->origin()}"),
            'is_legacy' => $template->isLegacy(),
            'allowed_page_types' => $template->allowedPageTypes(),
            'block_count' => array_sum(array_map(fn (SlotDefinition $slot) => $slot->fixedItems ?? 1, $template->slots())),
            'layout' => $template->layout(),
            'legacy_projection' => $template->legacyProjection(),
            'slots' => $slots,
            'settings_schema' => array_map(fn (Field $field) => $field->toArray(), $template->settingsSchema()),
            'defaults' => (object) $template->defaults(),
        ];
    }

    /**
     * @param  Collection<int, PageBlock>  $blocks
     * @return array<string, mixed>
     */
    private function sectionPayload(PageSection $section, Collection $blocks): array
    {
        $template = $this->templates->find($section->template_key);
        $blocks = $blocks->sortBy([['column_index', 'asc'], ['position', 'asc']])->values();
        $issues = [];
        $slots = [];

        if ($section->template_key && $template === null) {
            $issues[] = $this->issue('unknown_template', 'error');
        }

        if ($template !== null && ! $template->isLegacy()) {
            $bySlot = $blocks->keyBy(fn (PageBlock $block) => (string) $block->slot_key);

            foreach ($template->slots() as $slot) {
                $block = $bySlot->get($slot->key);

                if ($block === null) {
                    if ($slot->required) {
                        $issues[] = $this->issue('slot_missing', 'error', ['slot' => $slot->resolvedLabel()]);
                    }

                    continue;
                }

                $slots[] = $this->slotPayload($block, $slot, $slot->key);
            }
        } else {
            foreach ($blocks as $index => $block) {
                $slots[] = $this->slotPayload($block, null, $block->slot_key ?: 'block_'.($index + 1));
            }
        }

        foreach ($slots as $slot) {
            array_push($issues, ...$slot['issues']);
        }

        $now = now();
        $scheduled = $section->visible_from !== null && $section->visible_from > $now;
        $expired = $section->visible_until !== null && $section->visible_until <= $now;
        $device = $section->device_target ?: 'all';
        $incomplete = collect($issues)->contains(fn (array $issue) => $issue['blocking']);
        $isLegacy = $template === null || $template->isLegacy();

        $chips = [];
        if (! $section->is_visible) {
            $chips[] = ['key' => 'hidden', 'label' => __('admin.page_builder.v2.chips.hidden')];
        }
        if ($scheduled) {
            $chips[] = ['key' => 'scheduled', 'label' => __('admin.page_builder.v2.chips.scheduled')];
        }
        if ($expired) {
            $chips[] = ['key' => 'expired', 'label' => __('admin.page_builder.v2.chips.expired')];
        }
        if ($device !== 'all') {
            $chips[] = ['key' => 'device', 'label' => __("admin.page_builder.v2.chips.device.{$device}")];
        }
        if ($incomplete) {
            $chips[] = ['key' => 'incomplete', 'label' => __('admin.page_builder.v2.chips.incomplete')];
        }
        if ($isLegacy) {
            $chips[] = ['key' => 'legacy', 'label' => __('admin.page_builder.v2.chips.legacy')];
        }

        return [
            'id' => $section->id,
            'position' => (int) $section->position,
            'template' => $section->template_key,
            'template_version' => (int) ($section->template_version ?? 1),
            'template_name' => $template ? __($template->name()) : null,
            'is_legacy' => $isLegacy,
            'label' => localized($section, 'name') ?: $section->name,
            'name_en' => $section->name_en ?: $section->name,
            'name_ar' => $section->name_ar,
            'is_visible' => (bool) $section->is_visible,
            'device_target' => $device,
            'visible_from' => admin_input_value($section->visible_from) ?: null,
            'visible_until' => admin_input_value($section->visible_until) ?: null,
            'background_color' => $section->background_color,
            'background_image_url_en' => $section->background_image_url_en,
            'background_image_url_ar' => $section->background_image_url_ar,
            'background_image_type' => $section->background_image_type ?? 'section',
            'settings' => SectionSettings::normalize($section->settings),
            'settings_schema' => array_map(fn (Field $field) => $field->toArray(), $template?->settingsSchema() ?? SectionSettings::spacingFields()),
            'layout' => $isLegacy ? $this->legacyLayout($section, $slots) : $template->layout(),
            'can_duplicate' => ! $isLegacy,
            'status' => [
                'hidden' => ! $section->is_visible,
                'scheduled' => $scheduled,
                'expired' => $expired,
                'device' => $device,
                'incomplete' => $incomplete,
                'legacy' => $isLegacy,
                'live' => $section->is_visible && ! $scheduled && ! $expired,
            ],
            'chips' => $chips,
            'issues' => $issues,
            'slots' => $slots,
        ];
    }

    /**
     * Wireframe for a legacy section: its real columns (or a plain stack), one cell per block.
     *
     * @param  list<array<string, mixed>>  $slots
     * @return array<string, array<string, mixed>>
     */
    private function legacyLayout(PageSection $section, array $slots): array
    {
        if ($slots === []) {
            return Layout::same(Layout::grid(12, 1, []));
        }

        $stack = [];
        foreach ($slots as $index => $slot) {
            $stack[] = Layout::cell($slot['key'], 0, $index * 2, 12, 2, $slot['role']);
        }
        $stacked = Layout::grid(12, count($slots) * 2, $stack);

        if ($section->layout !== 'columns') {
            return Layout::same($stacked);
        }

        $columns = collect($slots)->groupBy('column_index')->sortKeys()->values();
        $width = intdiv(12, max(1, $columns->count()));
        $cells = [];
        $rows = 2;

        foreach ($columns as $columnIndex => $columnSlots) {
            foreach ($columnSlots->values() as $rowIndex => $slot) {
                $cells[] = Layout::cell($slot['key'], $columnIndex * $width, $rowIndex * 2, $width, 2, $slot['role']);
                $rows = max($rows, ($rowIndex + 1) * 2);
            }
        }

        $wide = Layout::grid(12, $rows, $cells);

        return ['desktop' => $wide, 'tablet' => $wide, 'mobile' => $stacked];
    }

    /**
     * @return array<string, mixed>
     */
    private function slotPayload(PageBlock $block, ?SlotDefinition $slot, string $key): array
    {
        $kind = $this->kinds->get($block->block_type);
        $config = $block->config ?? [];
        $label = $slot?->resolvedLabel() ?? __($kind->labelKey());
        // A numbered slot ("Card 2") is named by its own title once the editor has typed one.
        if ($slot !== null && preg_match('/_\d+$/', $slot->key) && ($title = $this->titleOf($config)) !== null) {
            $label = $title;
        }
        $hydrated = $this->hydrated[$block->id] ?? null;
        $issues = [];

        if (! $block->is_visible) {
            $issues[] = $this->issue('block_hidden', 'warning', ['slot' => $label]);
        }

        $items = $this->itemsPayload($block, $kind, $slot, $label, $issues);
        $payload = [
            'key' => $key,
            'label' => $label,
            'block_id' => $block->id,
            'kind' => $block->block_type,
            'kind_label' => __($kind->labelKey()),
            'role' => $kind->role(),
            'icon' => $kind->icon(),
            'column_index' => (int) $block->column_index,
            'is_visible' => (bool) $block->is_visible,
            'fixed_items' => $slot?->fixedItems,
            'min_items' => $slot?->minItems,
            'max_items' => $kind->hasItems() && $slot?->fixedItems === null ? ($slot?->maxItems ?? $kind->maxItems()) : null,
            'item_store' => $kind->itemStore(),
            'child_lists' => $kind->childLists(),
            'hidden_fields' => $slot ? array_keys(array_filter($slot->fieldOverrides, fn ($override) => ! empty($override['hidden']))) : [],
            'fields' => $kind->toArray($slot)['fields'],
            'item_fields' => $kind->toArray($slot)['item_fields'],
            'config' => (object) $this->configValues($kind, $config),
            'config_images' => (object) $this->configImages($kind, $config),
            'config_labels' => (object) $this->configLabels($kind, $config),
            'items' => $items,
            'extra_items' => $slot?->fixedItems !== null ? max(0, count($items) - $slot->fixedItems) : 0,
        ];

        $this->checkCurrency($config, $items, $label, $issues);
        $payload += $this->childListsPayload($block, $kind, $hydrated, $label, $issues);
        $payload['banner'] = $block->block_type === 'full_banner' ? $this->bannerPayload($config, $label, $issues) : null;
        $payload['preview'] = $this->previewPayload($block, $config, $hydrated, $label, $issues);
        $payload['issues'] = $issues;

        return $payload;
    }

    private ?bool $featuredCategories = null;

    private function hasFeaturedCategories(): bool
    {
        return $this->featuredCategories ??= Category::query()->where('is_featured', true)->exists();
    }

    /**
     * Page-wide notices, e.g. the warning Admin → Categories shows for this home page: featured categories
     * exist but no visible "Category circles" block without hand-picked categories will show them.
     *
     * @param  Collection<int, PageBlock>  $blocks
     * @return list<string>
     */
    private function pageNotices(Page $page, Collection $blocks): array
    {
        $showsFeatured = $blocks->contains(fn (PageBlock $block) => $block->block_type === 'category_pills' && $block->is_visible && $block->blockCategories->isEmpty());

        return $page->page_type === 'home' && $page->app_context_key === null && ! $showsFeatured && $this->hasFeaturedCategories()
            ? [__('admin.page_builder.v2.notices.featured_categories_hidden')]
            : [];
    }

    /**
     * An untitled item of a typed kind (a standard quick entry) is named by its type, as the canvas shows it.
     *
     * @param  array<string, mixed>  $values
     */
    private function keyOptionLabel(BlockKind $kind, array $values): ?string
    {
        $field = collect($kind->itemFields())->first(fn (Field $field) => $field->name === 'key');
        $option = $field ? collect($field->toArray()['options'])->firstWhere('value', $values['key'] ?? null) : null;

        return ($values['key'] ?? null) !== 'custom' ? ($option['label'] ?? null) : null;
    }

    /**
     * The `title_*` (else `label_*`) of a config or item in the admin language (other language as fallback), null when empty.
     *
     * @param  array<string, mixed>  $values
     */
    private function titleOf(array $values): ?string
    {
        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';
        $other = $locale === 'ar' ? 'en' : 'ar';
        // Tiles without a title (quick entries, category tiles) are named by their label.
        foreach (['title', 'label'] as $field) {
            $title = trim((string) ($values["{$field}_{$locale}"] ?? '')) ?: trim((string) ($values["{$field}_{$other}"] ?? ''));
            if ($title !== '') {
                return $title;
            }
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $issues
     * @return list<array<string, mixed>>
     */
    private function itemsPayload(PageBlock $block, BlockKind $kind, ?SlotDefinition $slot, string $slotLabel, array &$issues): array
    {
        if (! $kind->hasItems()) {
            return [];
        }

        $isSlider = $kind->itemStore() === BlockKind::STORE_SLIDES;
        $labelKey = $isSlider ? 'admin.page_builder.v2.slide_label' : 'admin.page_builder.v2.item_label';

        $rows = match ($kind->itemStore()) {
            BlockKind::STORE_SLIDES => $block->slides->all(),
            BlockKind::STORE_AD_IMAGES => $block->adImageItems->all(),
            default => array_values(array_filter((array) ($block->config[$kind->configItemsKey()] ?? []), 'is_array')),
        };

        $items = [];
        foreach (array_values($rows) as $index => $row) {
            $values = [];
            $images = [];

            foreach ($kind->itemFields() as $field) {
                foreach ($field->inputKeys() as $key) {
                    $value = $row instanceof Model ? $row->getAttribute($key) : ($row[$key] ?? null);

                    if ($field->type === 'datetime') {
                        $value = admin_input_value($value) ?: null;
                    }

                    $values[$key] = $value;

                    if ($field->type === 'image_i18n') {
                        $images[$key] = $field->imageStorage() === 'file' ? $this->fileUrl($value) : ($value ?: null);
                    }
                }
            }

            $isExtra = $slot?->fixedItems !== null && $index >= $slot->fixedItems;
            $items[] = [
                'id' => $row instanceof Model ? $row->getKey() : null,
                'index' => $index,
                'label' => $this->titleOf($values) ?? $this->keyOptionLabel($kind, $values) ?? __($labelKey, ['number' => $index + 1]),
                'values' => (object) $values,
                'images' => (object) $images,
                'thumbnail' => collect($images)->filter()->first(),
                'is_paid' => (bool) ($row instanceof Model ? $row->getAttribute('is_paid') : ($row['is_paid'] ?? false)),
                'is_active' => (bool) ($row instanceof Model ? ($row->getAttribute('is_active') ?? true) : ($row['is_visible'] ?? true)),
                'is_extra' => $isExtra,
            ];

            // A switched-off config tile (quick entries) is not rendered, so it cannot be incomplete.
            if ($isExtra || ($kind->itemStore() === BlockKind::STORE_CONFIG_ITEMS && ! $items[$index]['is_active'])) {
                continue;
            }

            foreach ($kind->requiredItemFields() as $required) {
                foreach ($kind->itemFields() as $field) {
                    if ($field->name !== $required) {
                        continue;
                    }

                    // One language is enough: the storefront falls back to the other.
                    $filled = collect($field->inputKeys())->contains(fn (string $key) => ! empty($values[$key]));
                    if (! $filled) {
                        $issues[] = $this->issue('item_missing', 'error', ['slot' => $slotLabel, 'number' => $index + 1, 'field' => __($field->labelKey())]);
                    }
                }
            }
        }

        $minimum = $slot?->fixedItems ?? $slot?->minItems;
        if ($minimum !== null && count($items) < $minimum) {
            $issues[] = $this->issue('no_items', 'error', ['slot' => $slotLabel, 'min' => $minimum]);
        }

        $extra = $slot?->fixedItems !== null ? count($items) - $slot->fixedItems : 0;
        if ($extra > 0) {
            $issues[] = $this->issue('extra_items', 'warning', ['slot' => $slotLabel, 'count' => $extra]);
        }

        return $items;
    }

    /**
     * Picked lists (manual rows) plus what the storefront resolves for them (count + thumbnails).
     *
     * @param  array<string, mixed>|null  $hydrated
     * @param  list<array<string, mixed>>  $issues
     * @return array<string, mixed>
     */
    /** How many of the chosen products the storefront really renders (null = all). */
    private function visibleProductsMax(PageBlock $block, string $source): ?int
    {
        return match (true) {
            $block->block_type === 'product_row' && $source !== 'flash_sale' => (int) ($block->config['max_products'] ?? 12),
            $block->block_type === 'mega_deals' && $block->section?->template_key === 'deals_cluster' => 4, // deals-cluster.tsx slices to 4
            default => null,
        };
    }

    private function childListsPayload(PageBlock $block, BlockKind $kind, ?array $hydrated, string $slotLabel, array &$issues): array
    {
        $payload = ['products' => null, 'categories' => null, 'brands' => null];
        $lists = $kind->childLists();
        $isProductKind = in_array($kind->role(), ['products'], true) && $block->block_type !== 'classified_showcase';

        if (in_array('products', $lists, true) || $isProductKind) {
            $resolved = (array) ($hydrated['products'] ?? []);
            $source = $block->block_type === 'mega_deals' ? 'manual' : ($block->config['source'] ?? ($block->block_type === 'flash_sale' ? 'flash_sale' : 'best_sellers'));
            $available = $this->sellableVariantIds($block->blockProducts->pluck('product_variant_id')->filter()->all());

            $payload['products'] = [
                'source' => $source,
                'count' => count($resolved),
                'saved' => $block->blockProducts->count(),
                'visible_max' => $this->visibleProductsMax($block, $source),
                'thumbnails' => collect($resolved)->map(fn ($card) => $card['thumbnail'] ?? ($card['image']['url'] ?? null))->filter()->take(6)->values()->all(),
                'manual' => $block->blockProducts->map(fn ($row) => [
                    'id' => $row->id,
                    'product_variant_id' => $row->product_variant_id,
                    'name' => Bilingual::skuLabel($row->productVariant?->product, $row->productVariant?->sku),
                    'position' => (int) $row->position,
                    'available' => isset($available[$row->product_variant_id]),
                ])->values()->all(),
            ];

            if ($hydrated !== null && $resolved === [] && $block->block_type !== 'flash_sale') {
                $issues[] = match (true) {
                    $source === 'manual' && $block->blockProducts->isNotEmpty() => $this->issue('products_manual_unavailable', 'error', ['slot' => $slotLabel, 'count' => $block->blockProducts->count()]),
                    $source === 'manual' => $this->issue('products_manual_empty', 'error', ['slot' => $slotLabel]),
                    default => $this->issue('products_empty', 'warning', ['slot' => $slotLabel]),
                };
            } elseif ($hydrated !== null && $source === 'manual' && $block->blockProducts->count() > count($resolved) && $resolved !== []) {
                $issues[] = $this->issue('products_manual_partial', 'warning', ['slot' => $slotLabel, 'count' => $block->blockProducts->count() - count($resolved)]);
            }
        }

        if (in_array('categories', $lists, true)) {
            $resolved = (array) ($hydrated['categories'] ?? []);
            // Same rule as Admin → Categories: featured categories only show in a circles block without picks.
            if ($block->block_type === 'category_pills' && $block->blockCategories->isNotEmpty() && $this->hasFeaturedCategories()) {
                $issues[] = $this->issue('featured_hidden_by_picks', 'info', ['slot' => $slotLabel]);
            }
            $payload['categories'] = [
                'automatic' => $block->blockCategories->isEmpty(),
                'count' => count($resolved),
                'items' => collect($resolved)->take(14)->map(fn ($category) => [
                    'id' => $category['id'] ?? null,
                    'name' => $category['name'][app()->getLocale()] ?? ($category['name']['en'] ?? null),
                    'image_url' => $category['image_url'] ?? null,
                ])->values()->all(),
                'manual' => $block->blockCategories->map(fn ($row) => [
                    'id' => $row->id,
                    'category_id' => $row->category_id,
                    'name' => localized($row->category),
                    'position' => (int) $row->position,
                ])->values()->all(),
            ];

            if ($hydrated !== null && $resolved === []) {
                $issues[] = $this->issue('categories_empty', 'warning', ['slot' => $slotLabel]);
            }
        }

        if (in_array('brands', $lists, true)) {
            $payload['brands'] = [
                'count' => $block->blockBrands->count(),
                'manual' => $block->blockBrands->map(fn ($row) => [
                    'id' => $row->id,
                    'brand_id' => $row->brand_id,
                    'name' => Bilingual::pickerLabel($row->brand),
                    'logo_url' => $row->brand?->logo_url,
                    'position' => (int) $row->position,
                ])->values()->all(),
            ];

            if ($block->blockBrands->isEmpty()) {
                $issues[] = $this->issue('brands_empty', 'error', ['slot' => $slotLabel]);
            }
        }

        return $payload;
    }

    /**
     * The next not-yet-started flash sale the block would show (the chosen one, else the page country's next),
     * with `products_count` = approved / live products.
     */
    private function nextFlashSale(?string $flashSaleId): ?FlashSale
    {
        return FlashSale::query()
            ->when($flashSaleId, fn ($q) => $q->whereKey($flashSaleId), fn ($q) => $q->where(fn ($c) => $c->where('country_id', $this->countryId)->orWhereNull('country_id')))
            ->whereNotIn('status', ['draft', 'ended', 'cancelled'])
            ->where('sale_starts_at', '>', now())
            ->withCount(['submissions as products_count' => fn ($q) => $q->whereIn('status', ['approved', 'live'])])
            ->orderBy('sale_starts_at')
            ->first();
    }

    /**
     * Variant ids (as keys) with an active admin or vendor listing in the page's country: the same rule the
     * storefront's manual product row uses, so the editor sees which picked products will not render.
     *
     * @param  list<string>  $variantIds
     * @return array<string, true>
     */
    private function sellableVariantIds(array $variantIds): array
    {
        if ($variantIds === [] || $this->countryId === null) {
            return [];
        }

        return AdminListing::whereIn('product_variant_id', $variantIds)->where('country_id', $this->countryId)->where('status', 'active')->pluck('product_variant_id')
            ->merge(VendorListing::whereIn('product_variant_id', $variantIds)->where('country_id', $this->countryId)->where('status', VendorListingStatus::Active->value)->pluck('product_variant_id'))
            ->mapWithKeys(fn ($id) => [$id => true])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  list<array<string, mixed>>  $issues
     * @return array<string, mixed>|null
     */
    private function bannerPayload(array $config, string $slotLabel, array &$issues): ?array
    {
        $bannerId = $config['banner_id'] ?? null;

        if (! $bannerId) {
            $issues[] = $this->issue('banner_missing', 'error', ['slot' => $slotLabel]);

            return null;
        }

        $banner = $this->banners->get($bannerId);
        $urls = $banner ? app(BannerService::class)->resolvedImageUrls($banner) : [];
        $isLive = $banner !== null
            && $banner->status?->value === 'active'
            && $banner->starts_at <= now()
            && $banner->ends_at >= now()
            && array_filter($urls) !== [];

        if (! $isLive) {
            $issues[] = $this->issue('banner_unavailable', $banner === null || array_filter($urls) === [] ? 'error' : 'warning', ['slot' => $slotLabel]);
        }

        return $banner ? [
            'id' => $banner->id,
            'name' => $banner->name,
            'status' => $banner->status?->value,
            'image_url' => $urls['desktop_image_url'] ?? null,
            'image_url_ar' => $urls['desktop_image_url_ar'] ?? null,
            'mobile_image_url' => $urls['mobile_image_url'] ?? null,
            'mobile_image_url_ar' => $urls['mobile_image_url_ar'] ?? null,
        ] : null;
    }

    /**
     * Kind-specific storefront data for the canvas (what the block will actually show).
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>|null  $hydrated
     * @param  list<array<string, mixed>>  $issues
     * @return array<string, mixed>
     */
    private function previewPayload(PageBlock $block, array $config, ?array $hydrated, string $slotLabel, array &$issues): array
    {
        $preview = [];
        $empty = fn (string ...$keys): bool => collect($keys)->every(fn (string $key) => trim((string) ($config[$key] ?? '')) === '');

        switch ($block->block_type) {
            case 'flash_sale':
                $preview['sale'] = $hydrated['sale'] ?? null;
                if ($hydrated !== null && ($hydrated['sale'] ?? null) === null) {
                    // Hidden until a sale runs is by design (info); a scheduled sale without products is a mistake.
                    $next = $this->nextFlashSale($config['flash_sale_id'] ?? null);
                    $preview['next_sale'] = $next ? ['name' => (string) localized($next), 'starts_at' => $next->sale_starts_at?->toIso8601String(), 'products' => (int) $next->products_count] : null;
                    $issues[] = match (true) {
                        $next === null => $this->issue('flash_sale_none', 'info', ['slot' => $slotLabel], false, true),
                        (int) $next->products_count === 0 => $this->issue('flash_sale_next_empty', 'warning', ['slot' => $slotLabel, 'sale' => localized($next), 'date' => admin_input_value($next->sale_starts_at)], true, true),
                        default => $this->issue('flash_sale_scheduled', 'info', ['slot' => $slotLabel, 'sale' => localized($next), 'date' => admin_input_value($next->sale_starts_at), 'count' => (int) $next->products_count], false, true),
                    };
                }
                break;
            case 'countdown_timer':
            case 'countdown_deal':
            case 'mega_deals':
                $endsAt = ! empty($config['ends_at']) ? rescue(fn () => Carbon::parse($config['ends_at']), null, false) : null;
                $preview['ends_at'] = $endsAt?->toIso8601String();
                if ($block->block_type !== 'mega_deals' && $endsAt === null) {
                    $issues[] = $this->issue('ends_at_missing', 'error', ['slot' => $slotLabel]);
                } elseif ($endsAt !== null && $endsAt->isPast()) {
                    $issues[] = $this->issue('ends_at_past', 'warning', ['slot' => $slotLabel]);
                }
                break;
            case 'text_block':
                if ($empty('content_html_en', 'content_html_ar')) {
                    $issues[] = $this->issue('content_missing', 'error', ['slot' => $slotLabel]);
                }
                break;
            case 'video_banner':
                if ($empty('video_url')) {
                    $issues[] = $this->issue('video_missing', 'error', ['slot' => $slotLabel]);
                }
                break;
            case 'app_download_banner':
                if ($empty('app_store_url', 'play_store_url')) {
                    $issues[] = $this->issue('store_links_missing', 'warning', ['slot' => $slotLabel], true, true);
                }
                break;
            case 'search_trends':
                $preview['terms'] = array_slice((array) ($hydrated['terms'] ?? []), 0, 12);
                break;
            case 'featured_marketers':
                $preview['count'] = count((array) ($hydrated['marketers'] ?? []));
                $preview['avatars'] = collect((array) ($hydrated['marketers'] ?? []))->pluck('avatar_url')->filter()->take(8)->values()->all();
                if ($hydrated !== null && $preview['count'] === 0) {
                    $issues[] = $this->issue('marketers_empty', 'warning', ['slot' => $slotLabel], true, true);
                }
                break;
            case 'classified_showcase':
                $preview['count'] = count((array) ($hydrated['sections'] ?? []));
                $preview['max'] = max(1, min(12, (int) ($config['max_sections'] ?? 6)));
                $preview['sections'] = collect((array) ($hydrated['sections'] ?? []))->map(fn ($section) => [
                    'name' => $section['name'][app()->getLocale()] ?? ($section['name']['en'] ?? null),
                    'total' => $section['total'] ?? 0,
                ])->all();
                $preview['ads'] = (int) array_sum(array_column($preview['sections'], 'total'));
                // Say why it is empty: no section offered on the home page of this country, or sections without ads here.
                if ($hydrated !== null && $preview['count'] === 0) {
                    $issues[] = $this->issue('classified_empty', 'warning', ['slot' => $slotLabel], true, true);
                } elseif ($hydrated !== null && $preview['ads'] === 0) {
                    $issues[] = $this->issue('classified_no_ads', 'warning', ['slot' => $slotLabel, 'count' => $preview['count']], true, true);
                }
                break;
            case 'quick_entries':
                $preview['entries'] = (array) ($hydrated['entries'] ?? []);
                break;
            case 'placement_banner':
                $preview['placement'] = $hydrated['placement'] ?? ($config['placement'] ?? null);
                break;
        }

        return $preview;
    }

    /**
     * Current values of the kind's config fields (dates in the admin timezone, ready for the inputs).
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function configValues(BlockKind $kind, array $config): array
    {
        $values = [];

        foreach ($kind->fields() as $field) {
            if ($field->isChildList()) {
                continue;
            }

            foreach ($field->inputKeys() as $key) {
                $value = $config[$key] ?? $field->defaultValue();
                $values[$key] = $field->type === 'datetime' && is_string($value) && $value !== ''
                    ? (rescue(fn () => admin_input_value($value), $value, false))
                    : $value;
            }
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, ?string>
     */
    private function configImages(BlockKind $kind, array $config): array
    {
        $images = [];

        foreach ($kind->fields() as $field) {
            if ($field->type === 'image_i18n') {
                foreach ($field->inputKeys() as $key) {
                    $images[$key] = ($config[$key] ?? null) ?: null;
                }
            }
        }

        return $images;
    }

    /**
     * Display names of the records picked in single-picker config fields (category, brand, flash sale),
     * keyed by config key, so the form can show the current choice without another request.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, string>
     */
    private function configLabels(BlockKind $kind, array $config): array
    {
        $labels = [];

        foreach ($kind->fields() as $field) {
            $model = match ($field->type) {
                'category' => Category::class,
                'brand' => Brand::class,
                'flash_sale' => FlashSale::class,
                default => null,
            };
            $id = $config[$field->name] ?? null;

            if ($model === null || ! is_string($id) || $id === '') {
                continue;
            }

            $record = $model::query()->find($id, ['id', 'name_en', 'name_ar']);
            if ($record !== null) {
                $labels[$field->name] = (string) localized($record);
            }
        }

        return $labels;
    }

    /**
     * Blocks with everything the payload reads, plus the File / Banner rows they reference (bulk-loaded).
     *
     * @param  Builder<PageBlock>  $query
     * @return Collection<int, PageBlock>
     */
    private function loadBlocks($query): Collection
    {
        $blocks = $query
            ->orderBy('position')
            ->with([
                'section',
                'slides',
                'adImageItems',
                'blockProducts.productVariant.product:id,name_en,name_ar',
                'blockCategories.category:id,name_en,name_ar',
                'blockBrands.brand',
            ])
            ->get();

        $fileIds = [];
        foreach ($blocks as $block) {
            foreach ($block->slides as $slide) {
                array_push($fileIds, $slide->desktop_file_id_en, $slide->desktop_file_id_ar, $slide->mobile_file_id_en, $slide->mobile_file_id_ar);
            }
            foreach ($block->adImageItems as $item) {
                array_push($fileIds, $item->file_id_en, $item->file_id_ar, $item->mobile_file_id_en, $item->mobile_file_id_ar);
            }
        }

        $fileIds = array_values(array_unique(array_filter($fileIds)));
        $this->files = $fileIds === [] ? collect() : File::whereIn('id', $fileIds)->get()->keyBy('id');

        $bannerIds = $blocks->where('block_type', 'full_banner')->map(fn (PageBlock $block) => $block->config['banner_id'] ?? null)->filter()->unique()->values();
        $this->banners = $bannerIds->isEmpty() ? collect() : Banner::with('files')->whereIn('id', $bannerIds)->get()->keyBy('id');

        // Keep the model accessors (desktop_url, file_url, ...) from lazy-loading per item.
        foreach ($blocks as $block) {
            $block->slides->each(fn (SliderSlide $slide) => $slide->setAppends([]));
            $block->adImageItems->each(fn (AdImageItem $item) => $item->setAppends([]));
        }

        return $blocks;
    }

    /**
     * What the storefront resolves for every block of the page (hidden ones included), keyed by block id.
     * A failure here must never break the builder: the canvas then simply has no preview data.
     */
    private function loadPreview(Page $page): void
    {
        $this->hydrated = [];
        $this->currencyCode = $page->loadMissing('country:id,site_code,currency_code')->country?->currency_code;
        $this->countryId = $page->country_id;

        try {
            $skeleton = $this->resolver->previewSkeleton($page, 'desktop', 'guest', ['all_blocks' => true]);
        } catch (Throwable $e) {
            report($e);

            return;
        }

        foreach ($skeleton['sections'] as $section) {
            foreach ($section['slots'] as $block) {
                $this->hydrated[$block['id']] = $block;
            }
        }
        foreach ($skeleton['blocks'] as $block) {
            $this->hydrated[$block['id']] = $block;
        }
    }

    private function fileUrl(mixed $fileId): ?string
    {
        $file = $fileId ? $this->files->get($fileId) : null;

        return $file ? Storage::disk($file->storage_type)->url($file->path) : null;
    }

    /**
     * Warn when a text of the block names a currency that is not the page country's (e.g. "100 د.إ" on an Omani page).
     *
     * @param  array<string, mixed>  $config
     * @param  list<array<string, mixed>>  $items
     * @param  list<array<string, mixed>>  $issues
     */
    private function checkCurrency(array $config, array $items, string $slotLabel, array &$issues): void
    {
        $expected = strtoupper((string) $this->currencyCode);
        if ($expected === '' || ! isset(self::CURRENCY_TOKENS[$expected])) {
            return;
        }

        $texts = collect([$config, ...array_map(fn (array $item) => (array) $item['values'], $items)])
            ->flatMap(fn (array $values) => array_filter($values, fn ($value, $key) => is_string($value) && preg_match('/(title|subtitle|label|badge|text|content)/', (string) $key), ARRAY_FILTER_USE_BOTH))
            ->implode(' ');

        foreach (self::CURRENCY_TOKENS as $code => $tokens) {
            if ($code === $expected) {
                continue;
            }
            foreach ($tokens as $token) {
                $pattern = preg_match('/^[A-Za-z]+$/', $token) ? '/\b'.preg_quote($token, '/').'\b/' : '/'.preg_quote($token, '/').'/u';
                if (preg_match($pattern, $texts)) {
                    $issues[] = $this->issue('currency_mismatch', 'warning', ['slot' => $slotLabel, 'currency' => $token, 'expected' => $expected]);

                    return;
                }
            }
        }
    }

    /**
     * `blocking` is the single definition of "the section would render nothing useful": every error is
     * blocking, and a warning can opt in (`$blocking`). `empty` additionally asks the canvas for an empty-state.
     *
     * @param  array<string, mixed>  $replace
     * @return array{code: string, level: string, message: string, blocking: bool, empty: bool}
     */
    private function issue(string $code, string $level, array $replace = [], bool $blocking = false, bool $empty = false): array
    {
        return [
            'code' => $code,
            'level' => $level,
            'message' => __("admin.page_builder.v2.issues.{$code}", $replace),
            'blocking' => $blocking || $level === 'error',
            'empty' => $empty,
        ];
    }
}
