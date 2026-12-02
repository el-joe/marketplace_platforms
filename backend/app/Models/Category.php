<?php

namespace App\Models;

use App\Models\Concerns\HasContractRequirement;
use App\Models\Concerns\HasLocalizedName;
use App\Services\Customer\CategoryService;
use App\Services\Customer\UnifiedCategoryService;
use App\Services\FooterService;
use App\Support\Bilingual;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Kalnoy\Nestedset\NodeTrait;

class Category extends Model
{
    use HasContractRequirement, HasFactory, HasLocalizedName, NodeTrait, SoftDeletes;

    // Override kalnoy/nestedset defaults (_lft/_rgt) to match actual DB columns
    public function getLftName(): string
    {
        return 'lft';
    }

    public function getRgtName(): string
    {
        return 'rgt';
    }

    public function getDepthName(): string
    {
        return 'depth';
    }

    protected static function booted(): void
    {
        static::saved(function (self $category) {
            static::flushNavCaches();
        });
        static::deleted(function (self $category) {
            static::flushNavCaches();
        });
    }

    public static function flushNavCaches(): void
    {
        CategoryService::flushCache();
        UnifiedCategoryService::flushCache();
        FooterService::flushCache();
    }

    /** M1-11 category scopes (one flag column each: in_general / in_global / in_nawy_options). */
    public const SCOPE_GENERAL = 'general';

    public const SCOPE_GLOBAL = 'global';

    public const SCOPE_NAWY_OPTIONS = 'nawy_options';

    public const SCOPE_COLUMNS = [
        self::SCOPE_GENERAL => 'in_general',
        self::SCOPE_GLOBAL => 'in_global',
        self::SCOPE_NAWY_OPTIONS => 'in_nawy_options',
    ];

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'parent_id',
        'name_ar',
        'name_en',
        'slug',
        'description_ar',
        'description_en',
        'commission_rate',
        'commission_fbp_pct',
        'commission_fbp_fixed',
        'commission_fbm_pct',
        'commission_fbm_fixed',
        'commission_fbn_pct',
        'commission_fbn_fixed',
        'sort_order',
        'product_count',
        'is_active',
        'contract_template_id',
        'is_visible',
        'is_featured',
        'show_in_footer',
        'has_filters',
        'supports_virtual_tryon',
        'tryon_type',
        'influencer_sample_qty',
        'affiliate_sample_qty',
        'platform_sample_qty',
        'min_stock_for_campaign',
        'return_window_days',
        'is_returnable',
        'seo_title_ar',
        'seo_title_en',
        'seo_description_ar',
        'seo_description_en',
        'in_general',
        'in_global',
        'in_nawy_options',
    ];

    /** @var int Base currency unit (BIGINT) for money fields renamed in this model */
    protected $casts = [
        'commission_rate' => 'decimal:2',
        'commission_fbp_pct' => 'decimal:2',
        'commission_fbp_fixed' => 'decimal:4',
        'commission_fbm_pct' => 'decimal:2',
        'commission_fbm_fixed' => 'decimal:4',
        'commission_fbn_pct' => 'decimal:2',
        'commission_fbn_fixed' => 'decimal:4',
        'sort_order' => 'integer',
        'product_count' => 'integer',
        'is_active' => 'boolean',
        'is_visible' => 'boolean',
        'is_featured' => 'boolean',
        'show_in_footer' => 'boolean',
        'has_filters' => 'boolean',
        'supports_virtual_tryon' => 'boolean',
        'is_returnable' => 'boolean',
        'influencer_sample_qty' => 'integer',
        'affiliate_sample_qty' => 'integer',
        'platform_sample_qty' => 'integer',
        'min_stock_for_campaign' => 'integer',
        'in_general' => 'boolean',
        'in_global' => 'boolean',
        'in_nawy_options' => 'boolean',
        'merged_at' => 'datetime',
    ];

    // ── Accessors ────────────────────────────────────────────────────────────

    public function getNameAttribute(): string
    {
        return Bilingual::localized($this, 'name');
    }

    /**
     * Categories have no image column; the image is the primary (or first) File
     * attached via the polymorphic files() relation.
     */
    public function getImageUrlAttribute(): ?string
    {
        $file = $this->relationLoaded('primaryImage')
            ? $this->primaryImage
            : $this->primaryImage()->first();

        $file ??= $this->relationLoaded('files')
            ? $this->files->sortBy('position')->first()
            : $this->files()->orderBy('position')->first();

        return $file?->full_path;
    }

    // ── Relations ────────────────────────────────────────────────────────────

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function contractAssignmentColumn(): string
    {
        return 'product_category_id';
    }

    public function commissionTiers(): HasMany
    {
        return $this->hasMany(CategoryCommissionTier::class)->orderBy('price_from');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->with('children')->orderBy('sort_order');
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function attributes(): BelongsToMany
    {
        return $this->belongsToMany(Attribute::class, 'category_attributes')
            ->withPivot(['is_required', 'sort_order'])
            ->orderByPivot('sort_order');
    }

    public function categoryAttributes(): HasMany
    {
        return $this->hasMany(CategoryAttribute::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Vendor listings for this category, reached through
     * products -> variants -> vendor_listings (no direct FK, so a plain
     * hasMany/hasManyThrough won't reach three hops — a scoped builder does).
     */
    public function vendorListings(): Builder
    {
        return VendorListing::whereHas('productVariant.product', function ($query) {
            $query->where('category_id', $this->id);
        });
    }

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'model');
    }

    public function primaryImage(): MorphOne
    {
        return $this->morphOne(File::class, 'model')
            ->where('is_primary', true)
            ->orderBy('position');
    }

    /**
     * The canonical slugs-table record for this category (source of truth for
     * cross-type slug uniqueness against custom pages).
     */
    public function slugRecord(): MorphOne
    {
        return $this->morphOne(Slug::class, 'sluggable');
    }

    /**
     * Brands with active products in this category (indirect, via products.brand_id).
     */
    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class, 'products', 'category_id', 'brand_id')
            ->where('products.status', 'active')
            ->where('brands.is_active', true)
            ->distinct();
    }

    /**
     * Brands with active products in this category or any of its descendants,
     * via the nested-set lft/rgt range.
     */
    /**
     * IDs of this category's descendants, recursively, via nested-set lft/rgt range.
     *
     * @return list<string>
     */
    public function descendantIds(): array
    {
        return $this->descendants()->pluck('id')->all();
    }

    public function brandsInSubtree()
    {
        return Brand::query()
            ->whereHas('categories', fn ($q) => $q->where('categories.is_active', true)->whereIn('categories.id', array_merge([$this->id], $this->descendantIds())));
    }

    public function shippingMethods(): BelongsToMany
    {
        return $this->belongsToMany(ShippingMethod::class, 'category_shipping_methods')
            ->withPivot(['is_default', 'is_available_for_express_fbn', 'is_available_for_merchant_fbp']);
    }

    public function defaultShippingMethod(): BelongsToMany
    {
        return $this->belongsToMany(ShippingMethod::class, 'category_shipping_methods')
            ->withPivot(['is_default'])
            ->wherePivot('is_default', true);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(ProductCategoryPlacement::class);
    }

    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'merged_into_id')->withTrashed();
    }

    // ── Scopes (M1-11) ───────────────────────────────────────────────────────

    /**
     * Categories flagged for a storefront scope (general | global | nawy_options).
     */
    public function scopeInScope(Builder $query, string $scope): Builder
    {
        $column = self::SCOPE_COLUMNS[$scope] ?? null;

        return $column ? $query->where($query->qualifyColumn($column), true) : $query;
    }

    /**
     * Nawy-Options-only: not offered to vendors (M1-11 vendor guard).
     */
    public function scopeVendorSelectable(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where($q->qualifyColumn('in_general'), true)
            ->orWhere($q->qualifyColumn('in_global'), true)
            ->orWhere($q->qualifyColumn('in_nawy_options'), false));
    }

    /**
     * The scopes whose flag is set, e.g. ['general', 'global'].
     *
     * @return list<string>
     */
    public function storefrontScopes(): array
    {
        return array_keys(array_filter(self::SCOPE_COLUMNS, fn (string $column) => (bool) $this->{$column}));
    }

    public function isNawyOptionsOnly(): bool
    {
        return (bool) $this->in_nawy_options && ! $this->in_general && ! $this->in_global;
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    public function breadcrumbPath(): array
    {
        $path = [];
        foreach ($this->ancestors()->defaultOrder()->get() as $ancestor) {
            $path[] = ['id' => $ancestor->id, 'name' => $ancestor->name_en];
        }
        $path[] = ['id' => $this->id, 'name' => $this->name_en];

        return $path;
    }
}
