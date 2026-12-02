<?php

namespace App\Services\Customer;

use App\Enums\ClassifiedPlacement;
use App\Http\Resources\Customer\CategoryTreeResource;
use App\Http\Resources\Customer\ClassifiedCategoryTreeResource;
use App\Http\Resources\Customer\TravelCategoryTreeResource;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ClassifiedCategory;
use App\Models\Country;
use App\Models\CustomPage;
use App\Models\File;
use App\Models\Page;
use App\Models\Slug;
use App\Models\TravelCategory;
use App\Services\Catalog\CategoryMergeService;
use App\Services\CategoryCountryAvailabilityService;
use App\Services\PageBuilderService;
use App\Support\Bilingual;
use App\Support\SafeCache;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CategoryService
{
    public const CACHE_VERSION_KEY = 'category_tree_cache_version';

    public function __construct(
        private readonly PageBuilderService $pageBuilder,
    ) {}

    /**
     * Full nested category tree for nav/menu use, merging product categories
     * with classified and travel categories into a single array. Every node
     * carries a 'type' of 'product', 'classified', or 'travel'.
     * Cached 10 min per country, versioned so Category/ClassifiedCategory/
     * TravelCategory saves invalidate it.
     */
    public function getTree(Country $country): array
    {
        $version = Cache::get(self::CACHE_VERSION_KEY, 1);

        return SafeCache::remember("category_tree_v{$version}_{$country->id}", 600, function () use ($country) {
            // toTree() builds the hierarchy in PHP from a single lft/rgt-ordered query.
            $productNodes = Category::where('is_active', true)
                ->where('is_visible', true)
                ->orderBy('sort_order')
                ->get()
                ->toTree();

            $classifiedNodes = $this->classifiedNavNodes($country);

            $travelNodes = TravelCategory::whereNull('parent_id')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
                ->get();

            return array_merge(
                CategoryTreeResource::collection($productNodes)->resolve(),
                ClassifiedCategoryTreeResource::collection($classifiedNodes)->resolve(),
                TravelCategoryTreeResource::collection($travelNodes)->resolve(),
            );
        });
    }

    /**
     * Visible classified sections for this country that the admin placed in the navigation or on the
     * classified landing page (each node carries its `placements`, so every surface filters for itself).
     *
     * @return Collection<int, ClassifiedCategory>
     */
    private function classifiedNavNodes(Country $country)
    {
        return app(ClassifiedSectionService::class)->tree($country)
            ->filter(fn (ClassifiedCategory $root) => $root->appearsOn(ClassifiedPlacement::Nav) || $root->appearsOn(ClassifiedPlacement::Landing))
            ->values();
    }

    public static function flushCache(): void
    {
        $version = Cache::get(self::CACHE_VERSION_KEY, 1);
        Cache::put(self::CACHE_VERSION_KEY, $version + 1);
    }

    /**
     * enhancement.md P-21 task 1/2/3/4/6: lightweight nav tree for the
     * storefront header (frontend/src/layout/noon/header). Merges product +
     * classified + travel categories the same way getTree() does, but for
     * the product side it:
     *   - loads every active/visible category for the country in ONE query
     *     (joined against country_categories) and builds the tree in PHP
     *     from parent_id, instead of one nested-set query per node;
     *   - resolves images with one bulk `files` query keyed by category id;
     *   - resolves per-category brand + product counts from ONE grouped
     *     query over the P-19 `product_country_buybox` read model, rolled
     *     up to ancestors in PHP — no per-category `brands where exists (...)`
     *     query and no `category_attributes` pivot load (the header does not
     *     use attributes at all).
     * Cached per (country, locale) under the shared 'categories' tag.
     */
    public function getNavTree(Country $country, ?string $scope = null, ?string $sort = null): array
    {
        $locale = app()->getLocale();
        $version = Cache::get(self::CACHE_VERSION_KEY, 1);
        [$scope, $sort] = $this->normalizeScopeAndSort($scope, $sort);

        // M1-11: a scoped request (General / Global / Nawy Options) is product categories only.
        if ($scope !== null) {
            return SafeCache::tags(['categories'])->remember(
                "category_nav_v{$version}_{$country->id}_{$locale}_{$scope}_".($sort ?? 'default'),
                600,
                fn () => $this->buildProductTree($country, withAttributes: false, brandsLimit: 5, scope: $scope, sort: $sort)
            );
        }

        return SafeCache::tags(['categories'])->remember(
            "category_nav_v{$version}_{$country->id}_{$locale}".($sort ? "_{$sort}" : ''),
            600,
            function () use ($country, $sort) {
                $productNodes = $this->buildProductTree($country, withAttributes: false, brandsLimit: 5, sort: $sort);

                $classifiedNodes = $this->classifiedNavNodes($country);

                $travelNodes = TravelCategory::whereNull('parent_id')
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
                    ->get();

                return array_merge(
                    $productNodes,
                    ClassifiedCategoryTreeResource::collection($classifiedNodes)->resolve(),
                    TravelCategoryTreeResource::collection($travelNodes)->resolve(),
                );
            }
        );
    }

    /**
     * enhancement.md P-21 task 6: the heavy browse payload — full product
     * category detail (brand list + counts + filterable attributes) for
     * category browse pages. Same bulk-query strategy as getNavTree(), plus
     * one extra bulk `category_attributes` + `attribute_values` pair of
     * queries. Deliberately a *separate* cache entry from the nav tree so
     * the cheap header call never pays for attributes.
     */
    public function getBrowseTree(Country $country, ?string $scope = null, ?string $sort = null): array
    {
        $locale = app()->getLocale();
        $version = Cache::get(self::CACHE_VERSION_KEY, 1);
        [$scope, $sort] = $this->normalizeScopeAndSort($scope, $sort);

        return SafeCache::tags(['categories'])->remember(
            "category_browse_v{$version}_{$country->id}_{$locale}".($scope ? "_{$scope}" : '').($sort ? "_{$sort}" : ''),
            600,
            fn () => $this->buildProductTree($country, withAttributes: true, brandsLimit: null, scope: $scope, sort: $sort)
        );
    }

    /**
     * M1-11 query values: scope all|general|global|nawy_options (all = null) and
     * sort default|name|newest|oldest (default = null, the admin's manual order).
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function normalizeScopeAndSort(?string $scope, ?string $sort): array
    {
        return [
            array_key_exists((string) $scope, Category::SCOPE_COLUMNS) ? $scope : null,
            in_array($sort, ['name', 'newest', 'oldest'], true) ? $sort : null,
        ];
    }

    /**
     * Shared builder for both trees: one query for the categories
     * themselves (joined against country_categories), one for images, one
     * grouped query for brand/product counts over product_country_buybox,
     * one for brand names, and — only when $withAttributes — two more for
     * filterable attributes + values. Descendant roll-up of counts happens
     * in PHP via a single post-order pass over the parent_id tree.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildProductTree(Country $country, bool $withAttributes, ?int $brandsLimit, ?string $scope = null, ?string $sort = null): array
    {
        // Query 1: every active/visible category available in this country.
        // A missing country_categories row means "available everywhere" by
        // default; an explicit row only excludes it when is_available = 0.
        $categories = Category::query()
            ->select('categories.*')
            ->leftJoin('country_categories', function ($join) use ($country) {
                $join->on('country_categories.category_id', '=', 'categories.id')
                    ->where('country_categories.country_id', $country->id);
            })
            ->whereNull('categories.deleted_at')
            ->where('categories.is_active', true)
            ->where('categories.is_visible', true)
            ->where(function ($q) {
                $q->whereNull('country_categories.id')->orWhere('country_categories.is_available', true);
            })
            ->orderBy('categories.sort_order')
            ->get();

        if ($categories->isEmpty()) {
            return [];
        }

        $ids = $categories->pluck('id')->all();

        // Query 2: bulk image lookup, one row per category (primary file first).
        $imagesById = File::query()
            ->where('model_type', Category::class)
            ->whereIn('model_id', $ids)
            ->orderByDesc('is_primary')
            ->orderBy('position')
            ->get()
            ->groupBy('model_id')
            ->map(fn ($files) => $files->first()->full_path);

        // Query 3: grouped (category_id, brand_id) product counts, this
        // country only, straight off the P-19 buy-box read model — no
        // per-category `brands where exists (...)` query.
        $buyboxRows = DB::table('product_country_buybox')
            ->where('country_id', $country->id)
            ->whereIn('category_id', $ids)
            ->select('category_id', 'brand_id', DB::raw('COUNT(*) as product_count'))
            ->groupBy('category_id', 'brand_id')
            ->get();

        $brandIds = $buyboxRows->pluck('brand_id')->filter()->unique()->values()->all();

        // Query 4: brand names/logos for the brand ids actually referenced.
        $brandsById = empty($brandIds)
            ? collect()
            : Brand::whereIn('id', $brandIds)->where('is_active', true)->get()->keyBy('id');

        // Own-category counts, before descendant roll-up.
        $ownCounts = []; // categoryId => ['product_count' => int, 'brands' => [brandId => count]]
        foreach ($buyboxRows as $row) {
            $ownCounts[$row->category_id]['product_count'] = ($ownCounts[$row->category_id]['product_count'] ?? 0) + $row->product_count;
            if ($row->brand_id) {
                $ownCounts[$row->category_id]['brands'][$row->brand_id] = ($ownCounts[$row->category_id]['brands'][$row->brand_id] ?? 0) + $row->product_count;
            }
        }

        // M1-11: products placed in a category in addition to their primary one count there too.
        $placedCounts = DB::table('product_category_placements as pcp')
            ->join('product_country_buybox as b', function ($join) use ($country) {
                $join->on('b.product_id', '=', 'pcp.product_id')->where('b.country_id', $country->id);
            })
            ->whereIn('pcp.category_id', $ids)
            ->whereColumn('b.category_id', '!=', 'pcp.category_id')
            ->select('pcp.category_id', DB::raw('COUNT(DISTINCT pcp.product_id) as product_count'))
            ->groupBy('pcp.category_id')
            ->pluck('product_count', 'category_id');
        foreach ($placedCounts as $categoryId => $count) {
            $ownCounts[$categoryId]['product_count'] = ($ownCounts[$categoryId]['product_count'] ?? 0) + (int) $count;
        }

        // M1-11 sort: A–Z by the request locale's name, newest or oldest first; default = manual order.
        $nameColumn = app()->getLocale() === 'ar' ? 'name_ar' : 'name_en';
        $categories = match ($sort) {
            'name' => $categories->sortBy(fn (Category $category) => mb_strtolower((string) ($category->{$nameColumn} ?: $category->name_en)), SORT_NATURAL)->values(),
            'newest' => $categories->sortByDesc('created_at')->values(),
            'oldest' => $categories->sortBy('created_at')->values(),
            default => $categories,
        };

        $byParent = $categories->groupBy('parent_id');

        $attributesByCategory = $withAttributes ? $this->loadAttributesForCategories($ids) : [];

        // Post-order roll-up: for every category, aggregate its own counts
        // with everything already computed for its children.
        $rolledUp = []; // categoryId => ['product_count' => int, 'brands' => [brandId => count]]

        $rollUp = function (Category $category) use (&$rollUp, $byParent, $ownCounts, &$rolledUp) {
            $agg = [
                'product_count' => $ownCounts[$category->id]['product_count'] ?? 0,
                'brands' => $ownCounts[$category->id]['brands'] ?? [],
            ];

            foreach ($byParent->get($category->id, collect()) as $child) {
                $childAgg = $rollUp($child);
                $agg['product_count'] += $childAgg['product_count'];
                foreach ($childAgg['brands'] as $brandId => $count) {
                    $agg['brands'][$brandId] = ($agg['brands'][$brandId] ?? 0) + $count;
                }
            }

            $rolledUp[$category->id] = $agg;

            return $agg;
        };

        foreach ($byParent->get(null, collect()) as $root) {
            $rollUp($root);
        }

        // M1-11 scope: keep a node flagged for the scope, or one with a flagged descendant
        // (so the path to it stays); a flagged node keeps only its in-scope children.
        $scopeColumn = $scope ? Category::SCOPE_COLUMNS[$scope] : null;
        $inScope = [];
        $markScope = function (Category $category) use (&$markScope, $byParent, $scopeColumn, &$inScope): bool {
            $keep = (bool) $category->{$scopeColumn};
            foreach ($byParent->get($category->id, collect()) as $child) {
                $keep = $markScope($child) || $keep;
            }

            return $inScope[$category->id] = $keep;
        };
        if ($scopeColumn) {
            foreach ($byParent->get(null, collect()) as $root) {
                $markScope($root);
            }
        }

        $build = function (?string $parentId) use (
            &$build, $byParent, $imagesById, $rolledUp, $brandsById, $brandsLimit, $attributesByCategory, $withAttributes, $scopeColumn, $inScope
        ) {
            return $byParent->get($parentId, collect())
                ->filter(fn (Category $category) => ! $scopeColumn || ($inScope[$category->id] ?? false))
                ->map(function (Category $category) use (&$build, $imagesById, $rolledUp, $brandsById, $brandsLimit, $attributesByCategory, $withAttributes) {
                    $agg = $rolledUp[$category->id] ?? ['product_count' => 0, 'brands' => []];

                    $brandIds = array_keys($agg['brands']);
                    if ($brandsLimit !== null) {
                        // Highest product_count first, capped.
                        arsort($agg['brands']);
                        $brandIds = array_slice(array_keys($agg['brands']), 0, $brandsLimit);
                    }

                    $node = [
                        'id' => $category->id,
                        'type' => 'product',
                        'name' => Bilingual::pair($category, 'name'),
                        'slug' => $category->slug,
                        'parent_id' => $category->parent_id,
                        'image_url' => $imagesById[$category->id] ?? null,
                        'product_count' => (int) $agg['product_count'],
                        'brands' => collect($brandIds)
                            ->filter(fn ($id) => $brandsById->has($id))
                            ->map(fn ($id) => [
                                'id' => $brandsById[$id]->id,
                                'name' => Bilingual::pair($brandsById[$id], 'name'),
                                'slug' => $brandsById[$id]->slug,
                                'logo_url' => $brandsById[$id]->logo_url,
                            ])->values()->all(),
                        'scopes' => $category->storefrontScopes(),
                        'created_at' => $category->created_at?->toIso8601String(),
                        'children' => $build($category->id),
                    ];

                    if ($withAttributes) {
                        $node['attributes'] = $attributesByCategory[$category->id] ?? [];
                    }

                    return $node;
                })
                ->values()
                ->all();
        };

        return $build(null);
    }

    /**
     * Bulk-load filterable attributes + values for every category id, two
     * queries total instead of one `->attributes()->with('values')->get()`
     * call per category node.
     *
     * @param  list<string>  $categoryIds
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function loadAttributesForCategories(array $categoryIds): array
    {
        $pivots = DB::table('category_attributes')
            ->join('attributes', 'attributes.id', '=', 'category_attributes.attribute_id')
            ->whereIn('category_attributes.category_id', $categoryIds)
            ->where('attributes.is_filterable', true)
            ->orderBy('category_attributes.sort_order')
            ->select(
                'category_attributes.category_id',
                'category_attributes.is_required',
                'attributes.id as attribute_id',
                'attributes.code',
                'attributes.name_ar',
                'attributes.name_en',
                'attributes.type',
                'attributes.unit'
            )
            ->get();

        if ($pivots->isEmpty()) {
            return [];
        }

        $attributeIds = $pivots->pluck('attribute_id')->unique()->values()->all();

        $valuesByAttribute = DB::table('attribute_values')
            ->whereIn('attribute_id', $attributeIds)
            ->orderBy('sort_order')
            ->get()
            ->groupBy('attribute_id');

        $byCategory = [];
        foreach ($pivots as $pivot) {
            $byCategory[$pivot->category_id][] = [
                'id' => $pivot->attribute_id,
                'code' => $pivot->code,
                'name' => Bilingual::pairFromKeys($pivot, 'name_ar', 'name_en'),
                'type' => is_string($pivot->type) ? $pivot->type : $pivot->type->value,
                'unit' => $pivot->unit,
                'is_required' => (bool) $pivot->is_required,
                'values' => ($valuesByAttribute[$pivot->attribute_id] ?? collect())
                    ->map(fn ($value) => [
                        'id' => $value->id,
                        'value' => Bilingual::pairFromKeys($value, 'value_ar', 'value_en'),
                        'color_hex' => $value->code_hex,
                        'swatch_image_url' => $value->swatch_image_path
                            ? (new AttributeValue(['swatch_image_path' => $value->swatch_image_path]))->swatch_image_url
                            : null,
                    ])->values()->all(),
            ];
        }

        return $byCategory;
    }

    /**
     * IDs of $category plus its reachable descendants — one nested-set query, then a
     * walk down parent_id so an inactive (or, with $country, country-excluded) node
     * takes its whole subtree with it: a product in an active grandchild of an
     * inactive child is not listed under the root.
     *
     * @return list<string>
     */
    public function getDescendantIds(Category $category, ?Country $country = null): array
    {
        $descendants = $category->descendants()
            ->when($country, fn ($query) => $query->leftJoin('country_categories', function ($join) use ($country) {
                $join->on('country_categories.category_id', '=', 'categories.id')
                    ->where('country_categories.country_id', $country->id);
            }))
            ->get($country
                ? ['categories.id', 'categories.parent_id', 'categories.is_active', 'country_categories.is_available']
                : ['categories.id', 'categories.parent_id', 'categories.is_active']);

        $byParent = $descendants->groupBy('parent_id');
        $excluded = $descendants
            ->filter(fn ($node) => $node->is_available !== null && ! $node->is_available)
            ->keyBy('id')
            ->all();

        $ids = [$category->id];
        $queue = [$category->id];

        while ($queue !== []) {
            $parentId = array_shift($queue);

            foreach ($byParent->get($parentId, []) as $child) {
                if (! $child->is_active || isset($excluded[$child->id])) {
                    continue;
                }

                $ids[] = $child->id;
                $queue[] = $child->id;
            }
        }

        return $ids;
    }

    /**
     * Resolve a storefront slug (or raw category id, for back-compat with
     * existing id-based callers) to the entity it points at — a Category
     * page or a CustomPage (an aggregate landing page spanning several
     * categories, e.g. a noon-deals-style page). Looks up the polymorphic
     * `slugs` table first, then falls back to a direct category id lookup.
     *
     * @return array{type: 'category'|'custom_page', model: Category|CustomPage}|null
     */
    public function resolveSlug(string $idOrSlug): ?array
    {
        $slug = Slug::where('slug_url', $idOrSlug)->first();

        if ($slug) {
            $model = $slug->sluggable;

            // X-04: a category merged into another (soft-deleted, merged_into_id set) keeps its
            // old slug; it resolves to the live target, and the storefront redirects to its slug.
            if (! $model && $slug->sluggable_type === Category::class) {
                $merged = Category::withTrashed()->find($slug->sluggable_id);
                $model = $merged?->merged_into_id ? app(CategoryMergeService::class)->resolveMerged($merged) : null;
            }

            return match (true) {
                $model instanceof Category => ['type' => 'category', 'model' => $model],
                $model instanceof CustomPage => ['type' => 'custom_page', 'model' => $model],
                default => null,
            };
        }

        $category = Category::where('id', $idOrSlug)->first();

        return $category ? ['type' => 'category', 'model' => $category] : null;
    }

    /**
     * The effective set of category IDs a product-listing filter value
     * (category slug, custom-page slug, or raw category id) should scope
     * results to — a category's own subtree, or the union of subtrees for
     * every category linked to a custom page.
     *
     * NOTE: an all_categories custom page yields [] here (legacy array-typed
     * contract); callers that must support it use getCategoryScopeForFilter()
     * (null = unrestricted). A page with no categories also yields [] and
     * callers must return an empty result rather than whereIn([]).
     *
     * @return list<string>
     */
    public function getCategoryIdsForFilter(string $idOrSlug): array
    {
        $resolved = $this->resolveSlug($idOrSlug);

        if (! $resolved) {
            return [$idOrSlug];
        }

        if ($resolved['type'] === 'category') {
            return $this->getDescendantIds($resolved['model']);
        }

        return $this->resolveCustomPageScope($resolved['model'])['category_ids'] ?? [];
    }

    /**
     * Effective scope of a custom page.
     * category_ids: null = NO category restriction (all_categories); [] = page
     * has no usable categories (callers MUST short-circuit to an empty result,
     * never whereIn([])); otherwise linked categories + active descendants.
     *
     * @return array{category_ids: ?list<string>, listing_types: list<string>}
     */
    public function resolveCustomPageScope(CustomPage $page): array
    {
        $ids = null;
        if (! $page->all_categories) {
            $ids = [];
            foreach ($page->categories()->get() as $category) {
                $ids = array_merge($ids, $this->getDescendantIds($category));
            }
            $ids = array_values(array_unique($ids));
        }

        return ['category_ids' => $ids, 'listing_types' => $page->allowedListingTypes()];
    }

    /**
     * Like getCategoryIdsForFilter but null-aware: null = no category
     * restriction (all-categories custom page). [] = empty result.
     *
     * @return list<string>|null
     */
    public function getCategoryScopeForFilter(string $idOrSlug): ?array
    {
        $resolved = $this->resolveSlug($idOrSlug);

        if ($resolved && $resolved['type'] === 'custom_page') {
            return $this->resolveCustomPageScope($resolved['model'])['category_ids'];
        }

        return $this->getCategoryIdsForFilter($idOrSlug);
    }

    /**
     * Categories for a homepage "category pills" block. Admin-picked categories
     * win (in their order); otherwise the categories flagged "Featured (homepage)"
     * are used, and only when none are featured do the top-level visible ones fill
     * in. Every result must be reachable in this country (active, its parents
     * active, not excluded); featured/fallback picks must also be visible.
     *
     * @param  Collection<int, Category>  $manual
     * @return Collection<int, Category>
     */
    public function homepageCategories(Country $country, Collection $manual, int $limit): Collection
    {
        $reachable = app(CategoryCountryAvailabilityService::class)->reachabilityCheck($country);
        $accessible = fn (?Category $category) => $category !== null && $reachable($category->id);

        if ($manual->filter()->isNotEmpty()) {
            $picked = $manual->filter($accessible)->take($limit)->values();
        } else {
            $base = fn () => Category::query()
                ->where('is_active', true)
                ->where('is_visible', true)
                ->orderBy('sort_order')
                ->orderBy('name_en');

            $picked = $base()->where('is_featured', true)->get()->filter($accessible)->take($limit)->values();

            if ($picked->isEmpty()) {
                $picked = $base()->whereNull('parent_id')->get()->filter($accessible)->take($limit)->values();
            }
        }

        // One query for every picked category's images (primary first), handed to
        // the relations the image_url accessor reads, so it never queries per item.
        $filesByCategory = File::query()
            ->where('model_type', Category::class)
            ->whereIn('model_id', $picked->pluck('id'))
            ->orderByDesc('is_primary')
            ->orderBy('position')
            ->get()
            ->groupBy('model_id');

        return $picked->each(function (Category $category) use ($filesByCategory): void {
            $files = $filesByCategory->get($category->id, collect());
            $category->setRelation('primaryImage', $files->first());
            $category->setRelation('files', $files);
        });
    }

    /**
     * Cached product count for a category + its descendants.
     * Uses the product_count column maintained by RecalculateCategoryStatsJob.
     */
    public function productCount(Category $category, Country $country): int
    {
        return SafeCache::tags(['categories'])
            ->remember("category_product_count:{$country->id}:{$category->id}", 600, function () use ($category) {
                return (int) $category->product_count;
            });
    }

    /**
     * Resolve the page builder data (blocks + sections) for a category page,
     * walking up the ancestor chain until a published default page is found
     * for this country.
     * Cached 5 min per (category, country), flushed by PageBuilderService::flushPageCache
     * via the shared 'pages' cache tag.
     *
     * @return array{blocks: list<array<string,mixed>>, sections: list<array<string,mixed>>, has_sections: bool}
     */
    public function resolvePageBuilder(Category $category, Country $country): array
    {
        // Build ancestor chain: [this category, parent, grandparent, ...]
        $chain = collect([$category])
            ->merge(
                $category->ancestors()->orderByDesc('depth')->get()
            );

        foreach ($chain as $node) {
            $cacheKey = "category_page_blocks:{$country->id}:{$node->id}";

            // Wrap result in an array so Cache::remember can safely store a "not found" state
            // without ambiguity around null values.
            $cached = SafeCache::tags(['pages'])
                ->remember($cacheKey, 300, function () use ($node, $country) {
                    $page = Page::where('page_type', 'category')
                        ->where('reference_id', $node->id)
                        ->where('country_id', $country->id)
                        ->where('status', 'published')
                        ->where('is_default', true)
                        ->first();

                    if (! $page) {
                        return ['found' => false, 'blocks' => [], 'sections' => []];
                    }

                    $pageData = $this->pageBuilder->getPageWithBlocks($page->id);

                    return [
                        'found' => true,
                        'blocks' => $pageData['blocks'],
                        'sections' => $pageData['sections'],
                    ];
                });

            if ($cached['found']) {
                return [
                    'blocks' => $cached['blocks'],
                    'sections' => $cached['sections'],
                    'has_sections' => count($cached['sections']) > 0,
                ];
            }
        }

        return ['blocks' => [], 'sections' => [], 'has_sections' => false];
    }
}
