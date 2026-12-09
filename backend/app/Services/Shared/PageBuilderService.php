<?php

namespace App\Services\Shared;

use App\Enums\ClassifiedPlacement;
use App\Enums\MarketerType;
use App\Enums\VendorGlobalStatus;
use App\Enums\VendorListingStatus;
use App\Models\AdImageItem;
use App\Models\AdminListing;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Country;
use App\Models\File;
use App\Models\FlashSale;
use App\Models\FlashSaleSubmission;
use App\Models\HomepageFeaturedMarketer;
use App\Models\Marketer;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PageBlockBrand;
use App\Models\PageBlockProduct;
use App\Models\PageSection;
use App\Models\Product;
use App\Models\ProductCountrySetting;
use App\Models\Setting;
use App\Models\VendorListing;
use App\Services\Ads\PaidAdInjector;
use App\Services\Ads\PlacementAdService;
use App\Services\BannerService;
use App\Services\Customer\CategoryService;
use App\Services\Customer\ClassifiedSectionService;
use App\Services\Customer\ListingQueryService;
use App\Services\Customer\PromoBadgeResolver;
use App\Services\Customer\UnifiedListingQueryService;
use App\Services\Media\ListingImageResolver;
use App\Services\PageBuilder\Kinds\PlacementBannerKind;
use App\Services\PageBuilder\QuickEntriesBlock;
use App\Services\PageBuilder\Templates\SectionSettings;
use App\Services\PageBuilder\Templates\SectionTemplateRegistry;
use App\Support\Bilingual;
use App\Support\HtmlSanitizer;
use App\Support\SafeCache;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PageBuilderService
{
    private const BUY_BOX_ORDER = [
        'express_fbn' => 0,
        'merchant_fbp' => 1,
        'marketplace' => 2,
    ];

    /**
     * Pass-1 bulk-loaded maps, populated once per buildSkeleton() call and
     * consumed by hydrateBlock() below instead of querying per block.
     */
    private Collection $bannersById;

    private Collection $brandStripRowsByBlock;

    private Collection $adminListingsByVariant;

    private Collection $vendorListingsByVariant;

    /** Categories referenced by product blocks (`config.category_id`), loaded once per render. */
    private Collection $categoriesById;

    /** @var array<string, ?FlashSale> flash sales resolved during this render, keyed by id ('' = the live one) */
    private array $flashSales = [];

    /** @var list<array<string, mixed>>|null featured marketers of the country, resolved once per render */
    private ?array $featuredMarketers = null;

    public function __construct(
        private readonly ListingQueryService $listingQuery,
        private readonly UnifiedListingQueryService $unifiedQuery,
        private readonly PaidAdInjector $adInjector,
        private readonly PlacementAdService $placementAds,
        private readonly SectionTemplateRegistry $templates,
    ) {}

    /**
     * Resolve the active published page for the given type + reference,
     * filtered by device_target, audience, A/B variant, and country_override.
     * Returns null if no matching published page exists — callers degrade gracefully.
     */
    public function resolve(
        Country $country,
        string $pageType,
        ?string $referenceId,
        string $deviceTarget = 'all',
        string $audience = 'guest',
    ): ?array {
        $page = Page::where('country_id', $country->id)
            ->where('page_type', $pageType)
            ->when(
                $referenceId !== null,
                fn ($q) => $q->where('reference_id', $referenceId),
                fn ($q) => $q->whereNull('reference_id'),
            )
            ->where('status', 'published')
            ->where(fn ($q) => $q->whereNull('publish_at')->orWhere('publish_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('unpublish_at')->orWhere('unpublish_at', '>', now()))
            ->orderByDesc('is_default')
            ->orderByDesc('published_at')
            ->first();

        if (! $page) {
            return null;
        }

        $sessionId = request()?->header('X-Session-Id') ?? request()?->cookie('session_id');
        $isApp = $this->isAppRequest(request());

        // enhancement.md P-20 task 3: cache the whole rendered skeleton (every
        // block EXCEPT personalised/dynamic fragments — ads and wishlist state
        // are injected below, after the cache read/write) keyed by
        // (page_id, version, country, device_target, audience). The page's
        // `version` column is bumped on every publish, so a publish
        // invalidates this key for free; PageCacheService::bustPage()/
        // bustBlock() additionally forget the current-version keys so a
        // draft-only block edit (which does not change `version`) also busts
        // it, per task 3's explicit invalidation requirement.
        $cacheTtl = $this->skeletonCacheTtl($page);
        $cacheKey = self::skeletonCacheKey($page, $country->id, $deviceTarget, $audience, $isApp);

        $skeleton = SafeCache::tags(["page:{$page->id}"])->remember(
            $cacheKey,
            $cacheTtl,
            fn () => $this->buildSkeleton($page, $country, $deviceTarget, $audience, ['app' => $isApp]),
        );

        return $this->injectDynamicFragments($skeleton, $country, $sessionId);
    }

    /**
     * R5: admin preview of any page (draft, scheduled or published) with the same
     * block filtering and hydration the storefront gets. Not cached, no paid-ad injection.
     *
     * @param  array{app?: bool, hidden_sections?: bool, all_blocks?: bool}  $options
     *                                                                                 `hidden_sections` also returns disabled / out-of-schedule / other-device sections (each flagged `is_hidden`);
     *                                                                                 `all_blocks` additionally ignores block visibility, schedule, device and audience (admin canvas).
     */
    public function previewSkeleton(Page $page, string $deviceTarget = 'desktop', string $audience = 'guest', array $options = []): array
    {
        return $this->finalizeSkeleton(
            $this->buildSkeleton($page, $page->country, $deviceTarget, $audience, $options),
        );
    }

    /**
     * Signed storefront preview (SPEC §7): same payload as resolve(), never cached, with the
     * per-visitor fragments (paid ads, placement banners) injected like a real visit.
     *
     * @param  array{app?: bool, hidden_sections?: bool}  $options
     */
    public function previewForStorefront(Page $page, string $deviceTarget = 'desktop', string $audience = 'guest', array $options = []): array
    {
        $sessionId = request()?->header('X-Session-Id') ?? request()?->cookie('session_id');

        return $this->injectDynamicFragments(
            $this->buildSkeleton($page, $page->country, $deviceTarget, $audience, $options),
            $page->country,
            $sessionId,
        );
    }

    /**
     * (page_id, version, country, device_target, audience, client) -> cache key.
     * Locale isn't part of the key: every bilingual field is returned as an
     * {ar, en} pair already, so the payload is identical across locales.
     * The mobile app gets its own entry because `device_target = app` sections/blocks are app-only.
     */
    public static function skeletonCacheKey(Page $page, string $countryId, string $deviceTarget, string $audience, bool $app = false): string
    {
        return "home_render:{$page->id}:{$page->version}:{$countryId}:{$deviceTarget}:{$audience}".($app ? ':app' : '');
    }

    /**
     * The Flutter app identifies itself as `NawyApp/<version> (Mobile; Android|iOS)`.
     */
    public function isAppRequest(?Request $request): bool
    {
        return $request !== null && str_starts_with((string) $request->header('User-Agent', ''), 'NawyApp/');
    }

    /**
     * Respect page_blocks.cache_ttl_seconds: use the shortest TTL configured
     * on any of the page's blocks, so a block explicitly configured for
     * near-real-time data (e.g. a flash sale counting down) doesn't get held
     * stale by a longer page-level default. Falls back to 120s, and product
     * blocks are effectively capped at 60s per the doc's guidance.
     */
    private function skeletonCacheTtl(Page $page): int
    {
        $minTtl = $page->blocks()
            ->where('is_visible', true)
            ->whereNotNull('cache_ttl_seconds')
            ->min('cache_ttl_seconds');

        if ($minTtl !== null) {
            return max(1, (int) $minTtl);
        }

        $hasProductBlock = $page->blocks()
            ->where('is_visible', true)
            ->whereIn('block_type', ['product_row', 'flash_sale', 'deal_of_day', 'mega_deals', 'sponsored_grid'])
            ->exists();

        return $hasProductBlock ? 60 : 120;
    }

    /**
     * Builds every section/block EXCEPT ad injection — the part that is safe
     * to cache and share across every visitor with the same
     * (country, device_target, audience).
     */
    private function buildSkeleton(Page $page, Country $country, string $deviceTarget, string $audience, array $options = []): array
    {
        $now = now();
        $allBlocks = (bool) ($options['all_blocks'] ?? false);
        $includeHiddenSections = $allBlocks || (bool) ($options['hidden_sections'] ?? false);
        // `web` = every website device, `app` = the mobile app only; the app also counts as `mobile`; a tablet follows the desktop.
        $devices = ($options['app'] ?? false)
            ? ['all', 'mobile', 'app']
            : ['all', $deviceTarget === 'tablet' ? 'desktop' : $deviceTarget, 'web'];

        $this->flashSales = [];
        $this->featuredMarketers = null;

        $blocks = $page->blocks()
            ->when(! $allBlocks, fn ($q) => $q
                ->where('is_visible', true)
                ->where(fn ($q) => $q->whereNull('visible_from')->orWhere('visible_from', '<=', $now))
                ->where(fn ($q) => $q->whereNull('visible_until')->orWhere('visible_until', '>', $now))
                ->whereIn('device_target', $devices)
                // R6: callers pass 'authenticated' for signed-in customers, while blocks store 'logged_in'.
                ->whereIn('audience', ['all', $audience === 'authenticated' ? 'logged_in' : $audience])
                ->where(fn ($q) => $q->whereNull('country_override')->orWhere('country_override', $country->id)))
            ->orderBy('position')
            ->with([
                'slides' => fn ($q) => $q->where('is_active', true)
                    ->where(fn ($q2) => $q2->whereNull('visible_from')->orWhere('visible_from', '<=', $now))
                    ->where(fn ($q2) => $q2->whereNull('visible_until')->orWhere('visible_until', '>', $now))
                    ->orderBy('position'),
                'adImageItems' => fn ($q) => $q->where('is_active', true)->orderBy('position'),
                'blockProducts' => fn ($q) => $q->orderBy('position'),
                'blockProducts.productVariant.product.images',
                'blockProducts.productVariant.product.category',
                'blockProducts.productVariant.product.brand',
                'blockSellers' => fn ($q) => $q->orderBy('position'),
                'blockSellers.seller',
                'blockCategories' => fn ($q) => $q->orderBy('position'),
                'blockCategories.category',
                // brand_strip brands are bulk-loaded once in buildSkeleton()
                // via $this->brandStripRowsByBlock — no 'blockBrands' eager
                // load needed here.
            ])
            ->get();

        $allSections = PageSection::where('page_id', $page->id)->orderBy('position')->get();

        // Section-level visibility, schedule and device targeting (SPEC §7).
        $isLive = fn (PageSection $section): bool => $section->is_visible
            && ($section->visible_from === null || $section->visible_from <= $now)
            && ($section->visible_until === null || $section->visible_until > $now)
            && in_array($section->device_target ?: 'all', $devices, true);

        $sections = $includeHiddenSections ? $allSections : $allSections->filter($isLive)->values();

        $this->attachItemFiles($blocks);

        $categoryIds = $blocks
            ->map(fn (PageBlock $b) => $b->config['category_id'] ?? null)
            ->filter()
            ->unique()
            ->values();

        $this->categoriesById = $categoryIds->isEmpty()
            ? collect()
            : Category::whereIn('id', $categoryIds)->get()->keyBy('id');

        // ── Pass 1: collect every ID needed by ALL visible blocks up front ──
        // (enhancement.md P-20 task 1) so pass 2 below can bulk-load each
        // type ONCE instead of once per block.
        $bannerIds = $blocks
            ->where('block_type', 'full_banner')
            ->map(fn (PageBlock $b) => $b->config['banner_id'] ?? null)
            ->filter()
            ->unique()
            ->values();

        $this->bannersById = $bannerIds->isEmpty()
            ? collect()
            : Banner::with('files')->whereIn('id', $bannerIds)->get()->keyBy('id');

        $brandStripBlockIds = $blocks->where('block_type', 'brand_strip')->pluck('id');

        $this->brandStripRowsByBlock = $brandStripBlockIds->isEmpty()
            ? collect()
            : PageBlockBrand::whereIn('page_block_id', $brandStripBlockIds)
                ->orderBy('position')
                ->with('brand')
                ->get()
                ->groupBy('page_block_id');

        // Manual product_row blocks resolve each product's buy-box — batch
        // that across EVERY block's blockProducts pivot rows in one pair of
        // whereIn() queries instead of ListingQueryService::getForVariant()
        // per product (was 1-2 queries per product, per block).
        $manualVariantIds = $blocks
            ->flatMap(fn (PageBlock $b) => $b->blockProducts->pluck('product_variant_id'))
            ->filter()
            ->unique()
            ->values();

        if ($manualVariantIds->isEmpty()) {
            $this->adminListingsByVariant = collect();
            $this->vendorListingsByVariant = collect();
        } else {
            // Pre-warm ListingImageResolver (P-17) so buildImagesSlider() calls
            // inside toCardShape() below don't re-query per product.
            app(ListingImageResolver::class)->forVariants($manualVariantIds->all());

            $this->adminListingsByVariant = AdminListing::query()
                ->whereIn('product_variant_id', $manualVariantIds)
                ->where('country_id', $country->id)
                ->where('status', 'active')
                ->whereNull('deleted_at')
                ->with([
                    'primaryShippingMethod:id,name,badge_label_en,badge_label_ar,badge_color_hex,badge_text_color_hex,badge_icon_color_hex,badge_image_path,min_delivery_days,max_delivery_days,is_express_type,badge_show_delivery_time,badge_delivery_text_en,badge_delivery_text_ar,badge_icon',
                    'productVariant:id,sku',
                ])
                ->orderBy('price')
                ->get()
                ->map(function ($al) {
                    $al->setAttribute('listing_type', 'admin');
                    $al->setAttribute('vendor', null);

                    return $al;
                })
                ->groupBy('product_variant_id');

            $this->vendorListingsByVariant = VendorListing::query()
                ->whereIn('product_variant_id', $manualVariantIds)
                ->where('country_id', $country->id)
                ->where('status', VendorListingStatus::Active->value)
                ->whereHas('vendor', fn ($q) => $q->where('global_status', VendorGlobalStatus::Active->value))
                ->with([
                    'vendor:id,store_name,store_rating_avg,store_rating_count',
                    'primaryShippingMethod:id,name,badge_label_en,badge_label_ar,badge_color_hex,badge_text_color_hex,badge_icon_color_hex,badge_image_path,min_delivery_days,max_delivery_days,is_express_type,badge_show_delivery_time,badge_delivery_text_en,badge_delivery_text_ar,badge_icon',
                    'productVariant:id,sku',
                ])
                ->orderByRaw('score IS NULL, score DESC')
                ->orderByRaw('rating_avg IS NULL, rating_avg DESC')
                ->orderByDesc('rating_count')
                ->orderBy('price')
                ->get()
                ->map(function ($vl) {
                    $vl->setAttribute('listing_type', 'vendor');

                    return $vl;
                })
                ->groupBy('product_variant_id');
        }

        $blocksBySection = $blocks->groupBy('section_id');

        $sectionsData = $sections
            ->map(fn (PageSection $section) => $this->buildSection(
                $section,
                $blocksBySection->get($section->id, collect()),
                $country,
                ! $isLive($section),
            ))
            ->filter()
            ->values()
            ->all();

        return [
            'page_id' => $page->id,
            'page_type' => $page->page_type,
            'version' => $page->version,
            'seo' => [
                'title' => $page->seo_title,
                'description' => $page->seo_description,
                'og_image_url' => $page->og_image_url,
            ],
            'sections' => $sectionsData,
            'blocks' => $blocks
                ->filter(fn (PageBlock $b) => is_null($b->section_id))
                ->map(fn (PageBlock $b) => $this->hydrateBlock($b, $country))
                ->values()
                ->all(),
            'has_sections' => count($sectionsData) > 0,
            'total_block_count' => $blocks->count(),
        ];
    }

    /**
     * One section of the payload: v2 fields (`template`, `settings`, `slots`) plus the pre-v2 projection
     * (`layout`, `columns_config`, `columns`, `blocks`). The projection is stored as slot keys
     * (`_columns` / `_blocks`) and materialised by finalizeSkeleton(), so a block is hydrated — and cached — once.
     *
     * Returns null when no slot is renderable (every block hidden, out of schedule or for another device).
     *
     * @param  Collection<int, PageBlock>  $sectionBlocks
     * @return array<string, mixed>|null
     */
    private function buildSection(PageSection $section, Collection $sectionBlocks, Country $country, bool $isHidden): ?array
    {
        if ($sectionBlocks->isEmpty()) {
            return null;
        }

        $template = $this->templates->find($section->template_key);
        $settings = SectionSettings::normalize($section->settings);

        $slots = [];
        $columnOf = [];
        foreach ($sectionBlocks->values() as $index => $block) {
            $key = $block->slot_key ?: 'block_'.($index + 1);
            if (isset($slots[$key])) {
                $key .= '_'.$block->id;
            }

            $hydrated = $this->hydrateBlock($block, $country);
            $slot = $template?->slot((string) $block->slot_key);

            if ($slot !== null && $slot->isHidden('title')) {
                // The section heading replaces the block's own title; mirror it for pre-v2 clients.
                $hydrated['title'] = ['ar' => $settings['title_ar'] ?: null, 'en' => $settings['title_en'] ?: null];
                $hydrated['config'] = array_merge((array) ($hydrated['config'] ?? []), [
                    'title_en' => $settings['title_en'] ?: null,
                    'title_ar' => $settings['title_ar'] ?: null,
                ]);
            }
            if ($slot !== null && ! empty($settings['cta_url']) && array_key_exists('view_all_url', $hydrated)) {
                $hydrated['view_all_url'] = $settings['cta_url'];
                $hydrated['config'] = array_merge((array) ($hydrated['config'] ?? []), [
                    'show_view_all' => true,
                    'view_all_url' => $settings['cta_url'],
                ]);
            }

            $slots[$key] = $hydrated;
            $columnOf[$key] = (int) $block->column_index;
        }

        $templated = $template !== null && ! $template->isLegacy();

        if ($templated) {
            // Slots in template order (anything unexpected goes last).
            $ordered = [];
            foreach ($template->slots() as $slot) {
                if (isset($slots[$slot->key])) {
                    $ordered[$slot->key] = $slots[$slot->key];
                }
            }
            $slots = $ordered + $slots;
        }

        $projection = $templated ? $template->legacyProjection() : ['layout' => $section->layout === 'columns' ? 'columns' : 'stack'];
        $columnsConfig = $section->columnsConfigArray();
        $columns = [];
        $stack = [];

        if (($projection['layout'] ?? 'stack') === 'columns') {
            if ($templated) {
                $known = array_merge(...array_values($projection['columns'] ?? [[]]));
                $groups = $projection['columns'] ?? [];
                $groups[] = array_values(array_diff(array_keys($slots), $known));
                foreach ($groups as $slotKeys) {
                    $present = array_values(array_filter($slotKeys, fn (string $key) => isset($slots[$key])));
                    if ($present !== []) {
                        $columns[] = $present;
                    }
                }
                if ($section->layout !== 'columns' || $columnsConfig === null) {
                    $columnsConfig = $template->legacyColumnsConfig();
                }
            } else {
                $byColumn = [];
                foreach ($columnOf as $key => $columnIndex) {
                    $byColumn[$columnIndex][] = $key;
                }
                ksort($byColumn);
                $columns = array_values($byColumn);
            }
        } else {
            $stack = array_keys($slots);
        }

        return [
            'id' => $section->id,
            'name' => $section->name,
            'name_i18n' => Bilingual::pair($section, 'name'),
            'position' => $section->position,
            'template' => $section->template_key,
            'template_version' => (int) ($section->template_version ?? 1),
            'device_target' => $section->device_target ?: 'all',
            'settings' => SectionSettings::present($section->settings),
            'slots' => $slots,
            'layout' => ($projection['layout'] ?? 'stack') === 'columns' ? 'columns' : 'stack',
            'columns_config' => $columnsConfig,
            'background_color' => $section->background_color,
            'background_image_url' => Bilingual::pair($section, 'background_image_url'),
            'background_image_type' => $section->background_image_type ?? 'section',
            '_columns' => $columns,
            '_blocks' => $stack,
            ...($isHidden ? ['is_hidden' => true] : []),
        ];
    }

    /**
     * Bulk-load the image files of every slide and ad image of the page in ONE query and hand them to the
     * relations the URL accessors read, so image URLs never query per item.
     *
     * @param  Collection<int, PageBlock>  $blocks
     */
    private function attachItemFiles(Collection $blocks): void
    {
        $slideRelations = [
            'desktopFileEn' => 'desktop_file_id_en', 'desktopFileAr' => 'desktop_file_id_ar',
            'mobileFileEn' => 'mobile_file_id_en', 'mobileFileAr' => 'mobile_file_id_ar',
        ];
        $itemRelations = [
            'fileEn' => 'file_id_en', 'fileAr' => 'file_id_ar',
            'mobileFileEn' => 'mobile_file_id_en', 'mobileFileAr' => 'mobile_file_id_ar',
        ];

        $ids = [];
        foreach ($blocks as $block) {
            foreach ($block->slides as $slide) {
                foreach ($slideRelations as $column) {
                    $ids[] = $slide->{$column};
                }
            }
            foreach ($block->adImageItems as $item) {
                foreach ($itemRelations as $column) {
                    $ids[] = $item->{$column};
                }
            }
        }

        $ids = array_values(array_unique(array_filter($ids)));
        $files = $ids === [] ? collect() : File::whereIn('id', $ids)->get()->keyBy('id');

        foreach ($blocks as $block) {
            foreach ($block->slides as $slide) {
                foreach ($slideRelations as $relation => $column) {
                    $slide->setRelation($relation, $files->get($slide->{$column}));
                }
            }
            foreach ($block->adImageItems as $item) {
                foreach ($itemRelations as $relation => $column) {
                    $item->setRelation($relation, $files->get($item->{$column}));
                }
            }
        }
    }

    /**
     * Walk the (possibly cached) skeleton and inject personalised/dynamic
     * fragments — sponsored ads (PaidAdInjector), placement banners and, in the
     * future, wishlist state — AFTER the cached payload is read. This is what keeps
     * per-visitor state out of the shared cache entry (task 3).
     */
    private function injectDynamicFragments(array $skeleton, Country $country, ?string $sessionId): array
    {
        $placementAudience = auth('customer')->check() ? 'logged_in' : 'guest';

        return $this->finalizeSkeleton($skeleton, function (array $block) use ($country, $sessionId, $placementAudience): array {
            if (($block['block_type'] ?? null) === 'placement_banner') {
                $banner = $this->placementAds->resolve((string) $block['placement'], $country, $placementAudience, $sessionId);
                $block['banners'] = $banner ? [$banner] : [];

                return $block;
            }

            return $this->adInjector->injectFlat($block, $country->id, $sessionId);
        });
    }

    /**
     * Turn the internal skeleton into the response shape: apply `$transform` once per block, then
     * materialise each section's pre-v2 projection (`columns` / `blocks`) from its slots.
     *
     * @param  (\Closure(array<string, mixed>): array<string, mixed>)|null  $transform
     */
    private function finalizeSkeleton(array $skeleton, ?\Closure $transform = null): array
    {
        foreach ($skeleton['sections'] as &$section) {
            if ($transform !== null) {
                $section['slots'] = array_map($transform, $section['slots']);
            }

            $pick = fn (array $keys): array => array_values(array_map(fn (string $key) => $section['slots'][$key], $keys));

            $section['columns'] = array_map($pick, $section['_columns'] ?? []);
            $section['blocks'] = $pick($section['_blocks'] ?? []);
            unset($section['_columns'], $section['_blocks']);
        }
        unset($section);

        if ($transform !== null) {
            $skeleton['blocks'] = array_values(array_map($transform, $skeleton['blocks']));
        }

        return $skeleton;
    }

    /**
     * Attach whichever block-specific relations have data (slides, ad images,
     * products, sellers, categories) alongside the base block fields.
     */
    private function hydrateBlock(PageBlock $b, Country $country): array
    {
        $data = [
            'id' => $b->id,
            'block_type' => $b->block_type,
            'position' => $b->position,
            'device_target' => $b->device_target,
            'background_color' => ($b->config['background_color'] ?? null),
            'config' => $b->block_type === 'text_block' ? $this->sanitizeTextBlockConfig($b->config ?? []) : $b->config,
        ];

        if ($b->block_type === 'full_banner' && ! empty($b->config['banner_id'])) {
            $banner = $this->bannersById[$b->config['banner_id']] ?? null;

            if ($banner) {
                // Same resolution as placement banners: locale x device fallbacks plus the
                // banner's device targeting ("all" → both, "mobile" → mobile only, ...). A banner
                // with only a mobile (or only a desktop) upload still shows on every device it
                // targets; a device it does not target gets null so the storefront hides it there.
                $urls = app(BannerService::class)->resolvedImageUrls($banner);
                $override = fn (string $key): ?string => trim((string) ($b->config[$key] ?? '')) !== '' ? (string) $b->config[$key] : null;

                if (array_filter($urls)) {
                    $data['banner'] = [
                        'image_url' => [
                            'en' => $urls['desktop_image_url'],
                            'ar' => $urls['desktop_image_url_ar'],
                        ],
                        'mobile_image_url' => [
                            'en' => $urls['mobile_image_url'],
                            'ar' => $urls['mobile_image_url_ar'],
                        ],
                        'device_target' => $banner->device_target?->value,
                        'link_url' => $banner->cta_url,
                        'link_type' => $banner->link_type?->value,
                        'link_reference_id' => $banner->link_reference_id,
                        // The block may override the banner's own copy and add an eyebrow chip (v2).
                        'title' => ['ar' => $override('title_ar') ?? $banner->title_ar, 'en' => $override('title_en') ?? $banner->title_en],
                        'subtitle' => ['ar' => $override('subtitle_ar') ?? $banner->subtitle_ar, 'en' => $override('subtitle_en') ?? $banner->subtitle_en],
                        'cta_label' => ['ar' => $override('cta_label_ar') ?? $banner->cta_label_ar, 'en' => $override('cta_label_en') ?? $banner->cta_label_en],
                        'badge' => ['ar' => $override('badge_label_ar'), 'en' => $override('badge_label_en')],
                        'text_color' => $override('text_color'),
                        'text_position' => $override('text_position'),
                        // Alt text falls back to the admin's internal banner name.
                        'alt_text' => [
                            'ar' => $banner->title_ar ?: $banner->title_en ?: $banner->name,
                            'en' => $banner->title_en ?: $banner->title_ar ?: $banner->name,
                        ],
                        'aspect_ratio' => $b->config['aspect_ratio'] ?? '4:1',
                        'mobile_aspect_ratio' => $b->config['mobile_aspect_ratio'] ?? '2:1',
                    ];
                }
            }
        }

        if ($b->block_type === 'search_trends') {
            $cfg = $b->config ?? [];
            $maxTerms = (int) ($cfg['max_terms'] ?? 10);
            $source = $cfg['source'] ?? 'auto';

            if ($source === 'manual' && ! empty($cfg['manual_keywords'])) {
                $terms = collect(explode("\n", $cfg['manual_keywords']))
                    ->map(fn ($t) => trim($t))
                    ->filter(fn ($t) => strlen($t) > 0)
                    ->take($maxTerms)
                    ->values()
                    ->all();
            } else {
                $terms = DB::table('search_logs')
                    ->where('country_id', $country->id)
                    ->where('created_at', '>=', now()->subDays(7))
                    ->whereNotNull('query_normalized')
                    ->whereRaw('LENGTH(query_normalized) > 2')
                    ->selectRaw('query_normalized, COUNT(*) as cnt')
                    ->groupBy('query_normalized')
                    ->orderByDesc('cnt')
                    ->limit($maxTerms)
                    ->pluck('query_normalized')
                    ->all();
            }

            $data['terms'] = $terms;
            $data['title'] = [
                'ar' => $cfg['title_ar'] ?? null,
                'en' => $cfg['title_en'] ?? null,
            ];
            $data['show_icons'] = (bool) ($cfg['show_icons'] ?? true);
            $data['show_category_filter'] = (bool) ($cfg['show_category_filter'] ?? false);
        }

        if ($b->slides->isNotEmpty()) {
            $data['slides'] = $b->slides->map(fn ($s) => [
                'id' => $s->id,
                'position' => $s->position,
                'desktop_url' => Bilingual::pair($s, 'desktop_url'),
                'mobile_url' => Bilingual::pair($s, 'mobile_url'),
                'title' => Bilingual::pair($s, 'title'),
                'subtitle' => Bilingual::pair($s, 'subtitle'),
                'badge' => ['ar' => $s->badge_label_ar, 'en' => $s->badge_label_en],
                'cta_label' => Bilingual::pair($s, 'cta_label'),
                'cta_url' => $s->cta_url,
                'cta_open_new_tab' => $s->cta_open_new_tab,
                'text_color' => $s->text_color,
                'text_position' => $s->text_position,
                'overlay_opacity' => (float) $s->overlay_opacity,
                'link_type' => $s->link_type,
                'link_reference_id' => $s->link_reference_id,
                'is_paid' => (bool) $s->is_paid,
            ])->values()->all();
        }

        if ($b->adImageItems->isNotEmpty()) {
            $data['items'] = $b->adImageItems->map(fn ($i) => [
                'id' => $i->id,
                'position' => $i->position,
                'url' => Bilingual::pair($i, 'file_url'),
                'title' => Bilingual::pair($i, 'title'),
                'link_url' => $i->link_url,
                'link_open_new_tab' => $i->link_open_new_tab,
                'alt_text' => Bilingual::pair($i, 'alt_text'),
                'show_title_overlay' => $i->show_title_overlay,
                'aspect_ratio' => $i->aspect_ratio,
                'is_paid' => (bool) $i->is_paid,
                ...$this->adImageExtras($i),
            ])->values()->all();
        }

        if ($b->blockProducts->isNotEmpty()) {
            $primeTuples = [];
            foreach ($b->blockProducts as $bp) {
                $l = $this->adminListingsByVariant[$bp->productVariant?->id][0] ?? $this->vendorListingsByVariant[$bp->productVariant?->id][0] ?? null;
                if ($l) {
                    $primeTuples[] = [PromoBadgeResolver::typeOf($l), $l->id, $bp->productVariant->product_id];
                }
            }
            PromoBadgeResolver::instance()->prime($primeTuples);
            $data['products'] = $b->blockProducts
                ->filter(fn ($bp) => $bp->productVariant?->product !== null)
                ->map(function ($bp) use ($country) {
                    $variantId = $bp->productVariant->id;
                    $product = $bp->productVariant->product;

                    // Admin listing wins over vendor listing — resolved from the
                    // pass-1 bulk-loaded maps built once per buildSkeleton() call
                    // (was ListingQueryService::getForVariant() per product).
                    $listing = $this->adminListingsByVariant[$variantId][0]
                        ?? $this->vendorListingsByVariant[$variantId][0]
                        ?? null;

                    if (! $listing) {
                        return null; // No active listing in this country — skip
                    }

                    return $this->listingQuery->toMixedCardShape($listing, $product, $country);
                })
                ->filter()  // remove null (no listing) entries
                ->values()
                ->all();
        }

        if ($b->blockSellers->isNotEmpty()) {
            $data['sellers'] = $b->blockSellers
                ->filter(fn ($bs) => $bs->seller !== null)
                ->map(fn ($bs) => [
                    'id' => $bs->seller->id,
                    'store_name' => $bs->seller->store_name,
                    'store_slug' => $bs->seller->store_slug,
                    'avatar' => $bs->seller->avatar,
                    'rating_avg' => (float) $bs->seller->store_rating_avg,
                    'rating_count' => (int) $bs->seller->store_rating_count,
                ])
                ->values()
                ->all();
        }

        if ($b->block_type === 'category_pills') {
            $cfg = $b->config ?? [];
            $data['title'] = Bilingual::pairFromKeys($cfg, 'title_ar', 'title_en');
            $data['categories'] = app(CategoryService::class)
                ->homepageCategories(
                    $country,
                    $b->blockCategories->pluck('category'),
                    max(1, min(40, (int) ($cfg['max_items'] ?? 12))),
                )
                ->map(fn (Category $category) => [
                    'id' => $category->id,
                    'name' => Bilingual::pair($category, 'name'),
                    'slug' => $category->slug,
                    'image_url' => $category->image_url,
                ])
                ->all();
        } elseif ($b->blockCategories->isNotEmpty()) {
            $data['categories'] = $b->blockCategories
                ->filter(fn ($bc) => $bc->category !== null)
                ->map(fn ($bc) => [
                    'id' => $bc->category->id,
                    'name' => Bilingual::pair($bc->category, 'name'),
                    'slug' => $bc->category->slug,
                ])
                ->values()
                ->all();
        }

        if ($b->block_type === 'brand_strip') {
            $maxItems = (int) ($b->config['max_items'] ?? 10);
            $brands = ($this->brandStripRowsByBlock[$b->id] ?? collect())->take($maxItems);

            $data['brands'] = $brands
                ->filter(fn ($bb) => $bb->brand?->is_active)
                ->map(fn ($bb) => [
                    'id' => $bb->brand->id,
                    'name' => ['ar' => $bb->brand->name_ar, 'en' => $bb->brand->name_en],
                    'slug' => $bb->brand->slug,
                    'logo_url' => $bb->brand->logo_url,
                    'browse_url' => "/browse/brand/{$bb->brand->id}",
                    // The storefront has no brand page: a brand opens its search results.
                    'storefront_url' => '/search?q='.rawurlencode((string) ($bb->brand->name_en ?: $bb->brand->name_ar)),
                ])
                ->values()
                ->all();
        }

        // ── newsletter_signup ─────────────────────────────────────────────────────
        if ($b->block_type === 'newsletter_signup') {
            $cfg = $b->config ?? [];
            $data['title'] = ['ar' => $cfg['title_ar'] ?? null, 'en' => $cfg['title_en'] ?? null];
            $data['subtitle'] = ['ar' => $cfg['subtitle_ar'] ?? null, 'en' => $cfg['subtitle_en'] ?? null];
            $data['subscribe_url'] = '/api/customer/v1/{country}/newsletter/subscribe';
            $data['placeholder_email'] = ['ar' => 'بريدك الإلكتروني', 'en' => 'Your email address'];
            $data['button_label'] = ['ar' => 'اشترك الآن', 'en' => 'Subscribe Now'];
        }

        // Products come from the per-variant manual list above: one card per picked product, in order.
        if ($b->block_type === 'mega_deals') {
            $cfg = $b->config ?? [];

            $endsAt = isset($cfg['ends_at']) ? Carbon::parse($cfg['ends_at']) : null;
            $data['title'] = ['ar' => $cfg['title_ar'] ?? null, 'en' => $cfg['title_en'] ?? null];
            $data['show_countdown'] = (bool) ($cfg['show_countdown'] ?? true);
            $data['seconds_remaining'] = $endsAt ? max(0, now()->diffInSeconds($endsAt, false)) : null;
            $data['ends_at'] = $endsAt?->toIso8601String();
            $data['columns'] = (int) ($cfg['columns'] ?? 2);
            $data['show_view_all'] = (bool) ($cfg['show_view_all'] ?? true);
            $data['view_all_url'] = $cfg['view_all_url'] ?? null;
            $data['products'] ??= [];
        }

        if ($b->block_type === 'image_slider') {
            $cfg = $b->config ?? [];
            $items = $b->adImageItems
                ->map(fn ($img) => [
                    'image_url' => Bilingual::pair($img, 'file_url'),
                    'link_url' => $img->link_url,
                    'title' => ['ar' => $img->title_ar, 'en' => $img->title_en],
                    ...$this->adImageExtras($img),
                ])->all();

            $data['title'] = ['ar' => $cfg['title_ar'] ?? null, 'en' => $cfg['title_en'] ?? null];
            $data['columns'] = (int) ($cfg['columns'] ?? 5);
            $data['rows'] = (int) ($cfg['rows'] ?? 1);
            $data['scrollable'] = (bool) ($cfg['scrollable'] ?? true);
            $data['show_label'] = (bool) ($cfg['show_label'] ?? true);
            $data['show_badge'] = (bool) ($cfg['show_badge'] ?? false);
            $data['image_shape'] = $cfg['image_shape'] ?? 'rounded';
            $data['size_preset'] = $cfg['size_preset'] ?? 'medium';
            $data['aspect_ratio'] = $cfg['aspect_ratio'] ?? '';
            $data['items'] = $items;
        }

        if ($b->block_type === QuickEntriesBlock::CODE) {
            $data = array_merge($data, app(QuickEntriesBlock::class)->resolve($b->config ?? [], $country));
        }

        if ($b->block_type === 'promo_tiles') {
            $cfg = $b->config ?? [];
            $data['title'] = ['ar' => $cfg['title_ar'] ?? null, 'en' => $cfg['title_en'] ?? null];
            $data['columns'] = (int) ($cfg['grid_cols'] ?? $cfg['columns'] ?? 2);
            $data['rows'] = (int) ($cfg['grid_rows'] ?? 1);
            $data['tiles'] = collect($cfg['tiles'] ?? [])->map(fn ($tile) => [
                'label' => ['ar' => $tile['label_ar'] ?? null,      'en' => $tile['label_en'] ?? null],
                'badge' => ['ar' => $tile['badge_label_ar'] ?? null, 'en' => $tile['badge_label_en'] ?? null],
                'cta_label' => ['ar' => $tile['cta_label_ar'] ?? null, 'en' => $tile['cta_label_en'] ?? null],
                'image_url' => [
                    'en' => $tile['image_url_en'] ?? $tile['image_url'] ?? null,
                    'ar' => $tile['image_url_ar'] ?? ($tile['image_url_en'] ?? $tile['image_url'] ?? null),
                ],
                'link_url' => $tile['link_url'] ?? null,
                'is_paid' => (bool) ($tile['is_paid'] ?? false),
            ])->all();
        }

        if ($b->block_type === 'ad_images_3col') {
            $cfg = $b->config ?? [];
            $data['title'] = ['ar' => $cfg['title_ar'] ?? null, 'en' => $cfg['title_en'] ?? null];
            $data['columns'] = 3;
            $data['aspect_ratio'] = $cfg['aspect_ratio'] ?? '4:3';
            $data['images'] = $b->adImageItems->take(3)->map(fn ($img) => [
                'image_url' => Bilingual::pair($img, 'file_url'),
                'link_url' => $img->link_url,
                'title' => ['ar' => $img->title_ar, 'en' => $img->title_en],
                'is_paid' => (bool) $img->is_paid,
                ...$this->adImageExtras($img),
            ])->all();
        }

        if ($b->block_type === 'sponsored_grid') {
            $cfg = $b->config ?? [];
            $maxProd = (int) ($cfg['max_products'] ?? 20);
            $products = $this->resolveDynamicProducts($b, $country) ?? [];
            $data['title'] = ['ar' => $cfg['title_ar'] ?? null, 'en' => $cfg['title_en'] ?? null];
            $data['columns'] = (int) ($cfg['columns'] ?? 5);
            $data['show_sponsored_badge'] = (bool) ($cfg['show_sponsored_badge'] ?? true);
            $data['products'] = array_slice($products, 0, $maxProd);
        }

        if ($b->block_type === 'app_download_banner') {
            $cfg = $b->config ?? [];
            $data['title'] = ['ar' => $cfg['title_ar'] ?? null, 'en' => $cfg['title_en'] ?? null];
            $data['subtitle'] = ['ar' => $cfg['subtitle_ar'] ?? null, 'en' => $cfg['subtitle_en'] ?? null];
            $data['background_color'] = $cfg['background_color'] ?? '#FEE200';
            $data['badge'] = ['ar' => $cfg['badge_label_ar'] ?? null, 'en' => $cfg['badge_label_en'] ?? null];
            // The block's own links win; otherwise Admin → Settings → Business. No link = no badge on the storefront.
            $data['app_store_url'] = $this->storeUrl($cfg['app_store_url'] ?? null, 'app_store_url');
            $data['play_store_url'] = $this->storeUrl($cfg['play_store_url'] ?? null, 'play_store_url');
            $data['phone_mockup_url'] = $cfg['phone_mockup_url'] ?? null;
        }

        if ($b->block_type === 'value_props') {
            $data['items'] = collect($b->config['items'] ?? [])
                ->filter(fn ($item) => is_array($item))
                ->map(fn (array $item) => [
                    'icon' => $item['icon'] ?? null,
                    'title' => ['en' => $item['title_en'] ?? null, 'ar' => $item['title_ar'] ?? null],
                    'text' => ['en' => $item['text_en'] ?? null, 'ar' => $item['text_ar'] ?? null],
                ])
                ->values()
                ->all();
        }

        if ($b->block_type === 'featured_marketers') {
            $cfg = $b->config ?? [];
            $data['title'] = ['ar' => $cfg['title_ar'] ?? null, 'en' => $cfg['title_en'] ?? null];
            $data['marketers'] = array_slice(
                $this->featuredMarketers($country),
                0,
                max(1, min(20, (int) ($cfg['max_items'] ?? 12))),
            );
        }

        if ($b->block_type === 'classified_showcase') {
            $cfg = $b->config ?? [];
            $data['title'] = ['ar' => $cfg['title_ar'] ?? null, 'en' => $cfg['title_en'] ?? null];
            $data['sections'] = app(ClassifiedSectionService::class)->sections(
                $country,
                ClassifiedPlacement::Home,
                max(1, min(12, (int) ($cfg['max_sections'] ?? 6))),
                max(1, min(24, (int) ($cfg['per_section'] ?? 8))),
                $this->listingQuery,
            );
        }

        if ($b->block_type === 'placement_banner') {
            // Placement banners depend on the visitor (audience, paid-ad rotation), so the cached
            // skeleton only names the placement; injectDynamicFragments() fills `banners`.
            $data['placement'] = PlacementBannerKind::placementCode($b->config['placement'] ?? null);
            $data['banners'] = [];
        }

        if ($b->block_type === 'flash_sale') {
            $sale = $this->flashSaleFor($b->config['flash_sale_id'] ?? null, $country);
            $data['sale'] = $sale ? [
                'id' => $sale->id,
                'title' => ['en' => $sale->name_en, 'ar' => $sale->name_ar],
                'ends_at' => $sale->sale_ends_at?->toIso8601String(),
                'seconds_remaining' => $sale->sale_ends_at ? max(0, (int) now()->diffInSeconds($sale->sale_ends_at, false)) : null,
            ] : null;
        }

        if (empty($data['products']) && in_array($b->block_type, ['product_row', 'flash_sale', 'deal_of_day'], true)) {
            $dynamicProducts = $this->resolveDynamicProducts($b, $country);
            if ($dynamicProducts !== null) {
                $data['products'] = $dynamicProducts;
            }
        }

        if ($b->block_type === 'product_row') {
            $data['view_all_url'] = $this->productRowViewAllUrl($b->config ?? []);
        }

        // `config.ends_at` is stored as an app-timezone "Y-m-d H:i:s"; clients need an unambiguous instant.
        if (in_array($b->block_type, ['countdown_timer', 'countdown_deal', 'deal_of_day', 'mega_deals'], true)) {
            $data['ends_at_iso'] = $this->isoDate($b->config['ends_at'] ?? null);
        }

        return $data;
    }

    /**
     * An app-store link: the block's own, else the Settings row; null when neither is a usable URL.
     */
    private function storeUrl(mixed $blockUrl, string $settingKey): ?string
    {
        // Setting::get() is cached per key and invalidated when an admin saves the setting.
        foreach ([$blockUrl, Setting::get($settingKey)] as $candidate) {
            $url = is_string($candidate) ? trim($candidate) : '';
            if (preg_match('#^https?://#i', $url)) {
                return $url;
            }
        }

        return null;
    }

    /**
     * ISO-8601 (with offset) form of a config date-time such as `ends_at`; null when empty or unparsable.
     */
    private function isoDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->toIso8601String();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * v2 fields every ad image item exposes (SPEC §7), on top of the pre-v2 keys.
     *
     * @return array<string, mixed>
     */
    private function adImageExtras(AdImageItem $item): array
    {
        return [
            'subtitle' => ['ar' => $item->subtitle_ar, 'en' => $item->subtitle_en],
            'badge' => ['ar' => $item->badge_label_ar, 'en' => $item->badge_label_en],
            'cta_label' => ['ar' => $item->cta_label_ar, 'en' => $item->cta_label_en],
            'mobile_url' => ['ar' => $item->mobile_url_ar, 'en' => $item->mobile_url_en],
            'text_color' => $item->text_color,
            'text_position' => $item->text_position,
        ];
    }

    /**
     * "Celebrity stores": marketers featured for the country (challenge winners, ...) first, then active
     * influencers who sell in the country, each linked to their public profile (their store). Also serves
     * the public `GET featured-marketers` endpoint, so web and app show the same list.
     *
     * @return list<array<string, mixed>>
     */
    public function featuredMarketers(Country $country): array
    {
        if (! Marketer::storefrontEnabled()) {
            return [];
        }
        if ($this->featuredMarketers !== null) {
            return $this->featuredMarketers;
        }

        $featured = HomepageFeaturedMarketer::query()
            ->live($country->id)
            ->whereHas('marketer', fn ($q) => $q->where('global_status', 'active'))
            ->with(['marketer:id,name', 'marketer.marketerProfile.avatarFile'])
            ->latest('starts_at')
            ->limit(20)
            ->get()
            ->unique('marketer_id')
            ->values();

        $influencers = Marketer::query()
            ->where('global_status', 'active')
            ->whereNotIn('id', $featured->pluck('marketer_id'))
            ->whereHas('marketerJobs', fn ($q) => $q->where('key', MarketerType::Influencer->value))
            ->whereHas('marketerProfile', fn ($q) => $q->whereNotNull('profile_slug'))
            ->whereHas('listings', fn ($q) => $q->active()->forCountry($country->id))
            ->withCount(['listings' => fn ($q) => $q->active()->forCountry($country->id)])
            ->with('marketerProfile.avatarFile')
            ->orderByDesc('listings_count')
            ->limit(20 - $featured->count())
            ->get(['id', 'name']);

        $item = fn (Marketer $marketer, string $source, ?string $until) => [
            'name' => $marketer->name,
            'slug' => $marketer->marketerProfile?->profile_slug,
            'avatar_url' => $marketer->marketerProfile?->avatarFile?->url,
            'source' => $source,
            'until' => $until,
        ];

        return $this->featuredMarketers = [
            ...$featured->filter(fn (HomepageFeaturedMarketer $row) => $row->marketer !== null)
                ->map(fn (HomepageFeaturedMarketer $row) => $item($row->marketer, (string) $row->source_type, $row->ends_at?->toIso8601String()))
                ->values()->all(),
            ...$influencers->map(fn (Marketer $marketer) => $item($marketer, MarketerType::Influencer->value, null))->all(),
        ];
    }

    /**
     * Where "View all" of a product row leads: the admin's own link, else the row's category,
     * brand or the deals page. Storefront paths (the storefront adds the /{country}-{locale} prefix).
     *
     * @param  array<string, mixed>  $config
     */
    private function productRowViewAllUrl(array $config): ?string
    {
        if (! empty($config['view_all_url'])) {
            return (string) $config['view_all_url'];
        }

        if (! empty($config['category_id']) && ($category = $this->categoriesById->get($config['category_id']))) {
            return '/'.ltrim((string) $category->slug, '/');
        }

        if (! empty($config['brand_id'])) {
            return "/browse/brand/{$config['brand_id']}";
        }

        return ($config['source'] ?? null) === 'flash_sale' ? '/deals' : null;
    }

    /**
     * Resolve config['source'] (best_sellers/new_arrivals/top_rated/trending/category/
     * flash_sale/personalized) into an actual, buy-box-ordered product list. Returns
     * null when the block has no dynamic source to resolve (e.g. source=manual, which
     * is already covered by the eager-loaded blockProducts pivot above).
     *
     * Listings are resolved via ListingQueryService::getBuyBoxForProducts(), which
     * considers every vendor type (express_fbn/merchant_fbp/marketplace) and only
     * prioritizes admin (express_fbn) listings — it never excludes vendor listings.
     */
    private function resolveDynamicProducts(PageBlock $b, Country $country): ?array
    {
        $config = $b->config ?? [];

        if ($b->block_type === 'flash_sale') {
            return $this->productsFromFlashSale(
                $config['flash_sale_id'] ?? null,
                $country,
                max(1, (int) ($config['max_items_shown'] ?? 8)),
            );
        }

        $source = $config['source'] ?? 'best_sellers';

        if ($source === 'manual') {
            return null;
        }

        $maxProducts = max(1, min(50, (int) ($config['max_products'] ?? $config['max_items_shown'] ?? ($b->block_type === 'deal_of_day' ? 8 : 12))));

        if ($source === 'flash_sale') {
            return $this->productsFromFlashSale($config['flash_sale_id'] ?? null, $country, $maxProducts);
        }

        $query = Product::query()
            ->where('status', 'active')
            ->whereNotIn('id', ProductCountrySetting::where('country_id', $country->id)
                ->where('is_available', false)
                ->pluck('product_id'))
            ->with(['variants', 'images']);

        if (! empty($config['category_id'])) {
            $rootCat = $this->categoriesById->get($config['category_id']);
            $categoryIds = $rootCat
                ? app(CategoryService::class)->getDescendantIds($rootCat)
                : [$config['category_id']];
            $query->whereIn('category_id', $categoryIds);
        }

        if (! empty($config['brand_id'])) {
            $query->where('brand_id', $config['brand_id']);
        }

        match ($source) {
            'new_arrivals' => $query->orderByDesc('published_at')->orderByDesc('created_at'),
            'top_rated' => $query->orderByRating(),
            'trending' => $query->orderByDesc('view_count')->orderByDesc('total_sold'),
            'category', 'brand' => $query->orderByDesc('total_sold'),
            // No personalization engine yet; fall back to a rating/sales blend.
            'personalized' => $query->orderByRating()->orderByDesc('total_sold'),
            default => $query->orderByDesc('total_sold'), // best_sellers
        };

        $products = $query->limit($maxProducts)->get();

        return $this->productsToCards($products, $country);
    }

    private function productsToCards(Collection $products, Country $country): array
    {
        $buyBox = $this->unifiedQuery->getBuyBoxForProducts($products, $country);
        PromoBadgeResolver::instance()->prime(
            $products->map(fn (Product $p) => isset($buyBox[$p->id]) ? [PromoBadgeResolver::typeOf($buyBox[$p->id]), $buyBox[$p->id]->id, $p->id] : null)->filter()->values()
        );

        return $products
            ->map(fn (Product $p) => [$p, $buyBox[$p->id] ?? null])
            ->filter(fn (array $pair) => $pair[1] !== null)
            ->map(fn (array $pair) => $this->listingQuery->toMixedCardShape(
                $pair[1],
                $pair[0],
                $country,
            ))
            ->values()
            ->all();
    }

    private function productsFromFlashSale(?string $flashSaleId, Country $country, int $maxProducts): array
    {
        $sale = $this->flashSaleFor($flashSaleId, $country);

        if (! $sale) {
            return [];
        }

        $submissions = $sale->submissions()
            ->whereIn('status', ['live', 'approved'])
            ->with([
                'vendorListing.vendor',
                'vendorListing.primaryShippingMethod',
                'vendorListing.productVariant.product.images',
            ])
            ->get()
            ->filter(fn ($s) => $s->vendorListing && $s->vendorListing->productVariant?->product);

        PromoBadgeResolver::instance()->prime(PromoBadgeResolver::tuplesForListings($submissions->pluck('vendorListing')));

        return $submissions
            ->sortBy(fn ($s) => self::BUY_BOX_ORDER[$s->vendorListing->global_system_type->value] ?? 3)
            ->take($maxProducts)
            ->map(fn ($s) => [
                ...$this->listingQuery->toMixedCardShape(
                    $s->vendorListing,
                    $s->vendorListing->productVariant->product,
                    $country,
                ),
                'deal_progress' => $this->dealProgress($s),
            ])
            ->values()
            ->all();
    }

    /**
     * How much of a flash-sale allocation is sold ("62% claimed"). Only when the submission has a
     * real cap; null otherwise (the storefront then shows no progress bar).
     *
     * @return array{sold: int, total: int, claimed_percent: int}|null
     */
    private function dealProgress(FlashSaleSubmission $submission): ?array
    {
        $total = (int) $submission->max_quantity_total;

        if ($total <= 0) {
            return null;
        }

        $sold = max(0, min($total, (int) $submission->quantity_sold));

        return ['sold' => $sold, 'total' => $total, 'claimed_percent' => (int) round($sold / $total * 100)];
    }

    /**
     * The flash sale a block shows: the chosen one, or (no id) the sale that is live for the country.
     * Resolved once per render per id.
     */
    private function flashSaleFor(?string $flashSaleId, Country $country): ?FlashSale
    {
        $key = (string) $flashSaleId;

        if (array_key_exists($key, $this->flashSales)) {
            return $this->flashSales[$key];
        }

        $countryCheck = function ($q) use ($country) {
            return $q->where('country_id', $country->id)->orWhereNull('country_id');
        };

        return $this->flashSales[$key] = $flashSaleId
            ? FlashSale::where('id', $flashSaleId)->where($countryCheck)->first()
            : FlashSale::where($countryCheck)
                ->where('status', 'live')
                ->where('sale_starts_at', '<=', now())
                ->where('sale_ends_at', '>', now())
                ->orderBy('sale_ends_at')
                ->first();
    }

    /**
     * Batched check: which of the given product ids currently belong to an
     * active, visible `mega_deals` page block for this country.
     *
     * "Active" mirrors buildSkeleton()'s block-visibility filter above
     * exactly (is_visible, visible_from/visible_until, country_override) —
     * intentionally NOT re-implemented, so this stays in lockstep with
     * whatever a customer would actually see rendered on the page. See
     * docs/plans/mega-deal-page-builder-correction.md Task F: this replaces
     * the removed flat `products.is_mega_deal` column, which was never
     * written to by the real (Page Builder) admin flow.
     *
     * One query for the candidate blocks + one join query for the matching
     * products — never per-product — same batching shape as
     * ProductQueryService::promoBadgesForProducts().
     *
     * @param  Collection<int,string>|array<int,string>  $productIds
     * @return Collection<int,string> subset of $productIds currently in an active mega_deals block
     */
    public function activeMegaDealProductIds($productIds, Country $country): Collection
    {
        $productIds = collect($productIds)->filter()->unique()->values();

        if ($productIds->isEmpty()) {
            return collect();
        }

        $now = now();

        $blockIds = PageBlock::where('block_type', 'mega_deals')
            ->where('is_visible', true)
            ->where(fn ($q) => $q->whereNull('visible_from')->orWhere('visible_from', '<=', $now))
            ->where(fn ($q) => $q->whereNull('visible_until')->orWhere('visible_until', '>', $now))
            ->where(fn ($q) => $q->whereNull('country_override')->orWhere('country_override', $country->id))
            ->pluck('id');

        if ($blockIds->isEmpty()) {
            return collect();
        }

        return PageBlockProduct::query()
            ->whereIn('page_block_id', $blockIds)
            ->join('product_variants', 'product_variants.id', '=', 'page_block_products.product_variant_id')
            ->whereIn('product_variants.product_id', $productIds)
            ->distinct()
            ->pluck('product_variants.product_id');
    }

    /**
     * Single-product convenience wrapper around activeMegaDealProductIds() —
     * used by the PDP detail resource path, which only ever needs one
     * product's worth of the same check.
     */
    public function isProductInActiveMegaDeal(string $productId, Country $country): bool
    {
        return $this->activeMegaDealProductIds([$productId], $country)->isNotEmpty();
    }

    /**
     * R1: text_block HTML is rendered as raw HTML by the storefront, so clean it
     * with the allow-list sanitizer before it leaves the API (covers rows saved
     * before on-save sanitising existed and revision restores).
     */
    private function sanitizeTextBlockConfig(array $config): array
    {
        foreach (['content_html_en', 'content_html_ar'] as $key) {
            if (isset($config[$key]) && is_string($config[$key]) && trim($config[$key]) !== '') {
                $config[$key] = HtmlSanitizer::clean($config[$key]) ?? '';
            }
        }

        return $config;
    }

    /**
     * Detect mobile vs desktop from User-Agent header.
     */
    public function detectDevice(Request $request): string
    {
        $ua = strtolower($request->header('User-Agent', ''));

        if (str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone')) {
            return 'mobile';
        }

        return 'desktop';
    }
}
