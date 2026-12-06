<?php

namespace App\Services\PageBuilder\Presets;

use App\Models\Admin;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\File;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PageSection;
use App\Models\Product;
use App\Services\Ads\AdSlotBlockGuard;
use App\Services\PageBuilder\AdBookingConfirmationRequired;
use App\Services\PageBuilder\Kinds\BlockKind;
use App\Services\PageBuilder\Kinds\BlockKindRegistry;
use App\Services\PageBuilder\PageSnapshotService;
use App\Services\PageBuilder\SectionInstanceService;
use App\Services\PageBuilder\Templates\Field;
use App\Services\PageBuilder\Templates\SectionTemplateRegistry;
use App\Services\Shared\PageCacheService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Builds a home page from HomePagePreset (SPEC §6).
 */
class HomePresetInstaller
{
    /**
     * Placement the preset's side banner is filed under in the Banners module: the page-builder-only
     * one, so the demo art never shows through a storefront placement (`placement_banners`).
     */
    public const SIDE_BANNER_PLACEMENT = Banner::PAGE_BUILDER_PLACEMENT;

    public function __construct(
        private readonly HomePagePreset $preset,
        private readonly DefaultImageLibrary $images,
        private readonly SectionInstanceService $sections,
        private readonly SectionTemplateRegistry $templates,
        private readonly BlockKindRegistry $kinds,
        private readonly PageSnapshotService $snapshots,
        private readonly AdSlotBlockGuard $adSlotGuard,
        private readonly PageCacheService $pageCache,
    ) {}

    /**
     * Reset a home page to the default: snapshot what is there (children included, so
     * "Version history → restore" brings everything back), remove it, then build the preset.
     * Active paid-ad bookings on the page block the reset until confirmed.
     *
     * @throws ValidationException|AdBookingConfirmationRequired
     */
    public function apply(Page $page, Admin $by, bool $confirmed = false): void
    {
        if ($page->page_type !== 'home') {
            throw ValidationException::withMessages(['page' => [__('admin.page_builder.v2.errors.not_home_page')]]);
        }

        $bookings = $this->adSlotGuard->activeBookingsOnPage($page);

        if ($bookings->isNotEmpty() && ! $confirmed) {
            throw new AdBookingConfirmationRequired(
                $bookings,
                __('admin.page_builder.v2.messages.page_has_bookings', ['count' => $bookings->count()]),
                __('admin.ad_slots.prorated_refund_hint'),
            );
        }

        $blocks = PageBlock::where('page_id', $page->id)->get();
        $withSlots = $blocks->filter(fn (PageBlock $block) => $this->adSlotGuard->slotsOnBlock($block)->isNotEmpty());

        DB::transaction(function () use ($page, $by, $blocks) {
            if ($blocks->isNotEmpty() || PageSection::where('page_id', $page->id)->exists()) {
                $this->snapshots->record($page, $by->id, 'Before reset to default');
            }

            $blocks->each->delete();
            PageSection::where('page_id', $page->id)->delete();

            $this->install($page, $by);
        });

        $withSlots->each(fn (PageBlock $block) => $this->adSlotGuard->onBlockDeleted($block, $by->id));

        $this->pageCache->bustPage($page);
    }

    /**
     * A home page nobody curated: no sections at all, or only the sections the v2 conversion made out of
     * loose blocks (which the storefront never rendered next to real sections). These get the preset
     * automatically (`--only-empty`).
     */
    public function isUncurated(Page $page): bool
    {
        if ($page->page_type !== 'home') {
            return false;
        }

        return PageSection::where('page_id', $page->id)
            ->get(['id', 'legacy_source'])
            ->every(fn (PageSection $section) => ($section->legacy_source['origin'] ?? null) === 'loose_block');
    }

    /**
     * Append the preset sections to a page (used for brand-new home pages and by apply()).
     */
    public function install(Page $page, Admin $by): void
    {
        foreach ($this->preset->sections() as $definition) {
            $template = $this->templates->get($definition['template']);
            $slots = [];

            foreach ($definition['slots'] ?? [] as $slotKey => $slotDefinition) {
                $slot = $template->slot($slotKey);
                if ($slot !== null) {
                    $slots[$slotKey] = $this->resolveSlot($this->kinds->get($slot->kind), $slotDefinition, $page, $by);
                }
            }

            $this->sections->create($page, $definition['template'], null, $by, array_filter([
                'name_en' => $definition['name']['en'] ?? null,
                'name_ar' => $definition['name']['ar'] ?? null,
                'settings' => $definition['settings'] ?? null,
                'background_color' => $definition['background_color'] ?? null,
                'slots' => $slots,
            ], fn ($value) => $value !== null), true);
        }
    }

    /**
     * Turn the preset's special keys (`@image`, `images`, `banner`, `auto`) into real config, items and lists.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    private function resolveSlot(BlockKind $kind, array $definition, Page $page, Admin $by): array
    {
        $config = $definition['config'] ?? [];

        if (isset($config['ends_in_days'])) {
            $config['ends_at'] = now()->addDays((int) $config['ends_in_days'])->format('Y-m-d H:i:s');
            unset($config['ends_in_days']);
        }

        foreach ($definition['images'] ?? [] as $fieldName => $imageKey) {
            foreach ($kind->fields() as $field) {
                if ($field->name === $fieldName && $field->type === 'image_i18n') {
                    $config = array_merge($config, $this->imageValues($field, $imageKey));
                }
            }
        }

        if (isset($definition['banner'])) {
            $config['banner_id'] = $this->createBanner($definition['banner'], $page, $by)?->id;
        }

        $resolved = ['config' => $config];

        if (isset($definition['items'])) {
            $resolved['items'] = array_map(fn (array $item) => $this->resolveItem($kind, $item), $definition['items']);
        }

        if (($definition['auto'] ?? null) === 'brands') {
            $resolved['brands'] = Brand::query()
                ->where('is_active', true)
                ->orderBy('name_en')
                ->limit((int) ($config['max_items'] ?? 12))
                ->pluck('id')
                ->all();
        }

        if (($definition['auto'] ?? null) === 'products') {
            $resolved['products'] = Product::query()
                ->where('status', 'active')
                ->orderByDesc('total_sold')
                ->limit(8)
                ->with('variants:id,product_id')
                ->get()
                ->map(fn (Product $product) => $product->variants->first()?->id)
                ->filter()
                ->values()
                ->all();
        }

        return $resolved;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function resolveItem(BlockKind $kind, array $item): array
    {
        foreach ($item as $field => $value) {
            if (is_array($value) && isset($value['@category'])) {
                $item[$field] = $this->categoryPath($value['@category']);
            }
        }

        $imageKey = $item['@image'] ?? null;
        unset($item['@image']);

        if ($imageKey === null) {
            return $item;
        }

        foreach ($kind->itemFields() as $field) {
            if ($field->type === 'image_i18n') {
                $item = array_merge($item, $this->imageValues($field, $imageKey));
                break;
            }
        }

        if (in_array('alt_text_en', $kind->itemKeys(), true)) {
            $alt = $this->images->alt($imageKey);
            $item['alt_text_en'] ??= $alt['en'];
            $item['alt_text_ar'] ??= $alt['ar'];
        }

        return $item;
    }

    /**
     * Storefront path of the first active category matching a slug or English name; empty when none exists,
     * so the editor picks one and the section reads "incomplete" until then.
     *
     * @param  list<string>  $needles
     */
    private function categoryPath(array $needles): string
    {
        $needles = array_map('strtolower', $needles);
        $category = Category::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereIn(DB::raw('LOWER(slug)'), $needles)->orWhereIn(DB::raw('LOWER(name_en)'), $needles))
            ->orderBy('sort_order')
            ->first(['slug']);

        return $category?->slug ? '/'.ltrim((string) $category->slug, '/') : '';
    }

    /**
     * Values of an image field (File ids or URLs, per the field's storage) for a default image.
     *
     * @return array<string, int|string|null>
     */
    private function imageValues(Field $field, string $imageKey): array
    {
        $values = [];

        foreach ($field->keyMap() as $role => $key) {
            $locale = str_ends_with((string) $role, 'ar') ? 'ar' : 'en';
            $variant = str_starts_with((string) $role, 'mobile') ? 'mobile' : 'desktop';

            $values[$key] = $field->imageStorage() === 'file'
                ? $this->images->fileId($imageKey, $locale, $variant)
                : $this->images->url($imageKey, $locale, $variant);
        }

        return $values;
    }

    /**
     * A `full_banner` slot shows a banner of the Banners module, so the preset creates one
     * (per page) with the default image. Returns null when the image is not available.
     *
     * @param  array<string, mixed>  $definition
     */
    private function createBanner(array $definition, Page $page, Admin $by): ?Banner
    {
        $imageKey = (string) ($definition['@image'] ?? '');
        $sources = [];

        foreach (['desktop_en' => ['en', 'desktop'], 'desktop_ar' => ['ar', 'desktop'], 'mobile_en' => ['en', 'mobile'], 'mobile_ar' => ['ar', 'mobile']] as $slot => [$locale, $variant]) {
            if ($file = $this->images->file($imageKey, $locale, $variant)) {
                $sources[$slot] = $file;
            }
        }

        if ($sources === []) {
            return null;
        }

        $name = (string) ($definition['name'] ?? 'Home banner (default)');

        // One default banner per country: a second reset (or a second home page) reuses it.
        $existing = Banner::query()
            ->where('country_id', $page->country_id)
            ->where('placement_code', self::SIDE_BANNER_PLACEMENT)
            ->where('name', $name)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $banner = Banner::create([
            'country_id' => $page->country_id,
            'name' => $name,
            'placement_code' => self::SIDE_BANNER_PLACEMENT,
            'title_en' => $definition['title_en'] ?? null,
            'title_ar' => $definition['title_ar'] ?? null,
            'subtitle_en' => $definition['subtitle_en'] ?? null,
            'subtitle_ar' => $definition['subtitle_ar'] ?? null,
            'cta_label_en' => $definition['cta_label_en'] ?? null,
            'cta_label_ar' => $definition['cta_label_ar'] ?? null,
            'cta_url' => $definition['cta_url'] ?? null,
            'starts_at' => now(),
            'ends_at' => now()->addYears(5),
            'status' => 'active',
            'device_target' => 'all',
            'audience' => 'all',
            'priority' => 0,
            'created_by_admin_id' => $by->id,
        ]);

        // Each banner owns its image files (deleting a banner removes them), so copy instead of sharing.
        $disk = Storage::disk(DefaultImageLibrary::DISK);
        foreach ($sources as $slot => $source) {
            $path = "banners/{$banner->id}/{$slot}_default.{$source->extension}";
            $disk->copy($source->path, $path);

            File::create([
                'key' => $path,
                'path' => $path,
                'storage_type' => DefaultImageLibrary::DISK,
                'file_type' => 'banner_'.$slot,
                'mime_type' => $source->mime_type,
                'extension' => $source->extension,
                'size' => $source->size,
                'model_type' => Banner::class,
                'model_id' => $banner->id,
            ]);
        }

        return $banner;
    }
}
