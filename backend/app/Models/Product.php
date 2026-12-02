<?php

namespace App\Models;

use App\Enums\AdminListingStatus;
use App\Enums\ProductStatus;
use App\Enums\VendorListingStatus;
use App\Models\Concerns\HasLocalizedName;
use App\Services\Customer\CategoryService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Product extends Model
{
    use HasFactory, HasLocalizedName, HasUuids, SoftDeletes;

    protected $fillable = [
        'category_id',
        'brand_id',
        'name_en',
        'name_ar',
        'slug',
        'model_number',
        'gtin',
        'description_en',
        'description_ar',
        'short_desc_en',
        'short_desc_ar',
        'status',
        'is_hidden',
        'is_featured',
        'requires_brand_auth',
        'is_age_restricted',
        'min_age',
        'is_hazardous',
        'is_cod_only',
        'contract_requirement',
        'contract_template_id',
        'has_variants',
        'has_custom_attributes',
        'size_guide_image',
        'qr_code_path',
        'ai_quality_score',
        'seller_count',
        'total_sold',
        'view_count',
        'seo_title_en',
        'seo_title_ar',
        'seo_description_en',
        'seo_description_ar',
        'published_at',
        'created_by_admin_id',
    ];

    protected $casts = [
        'is_hidden' => 'boolean',
        'is_featured' => 'boolean',
        'requires_brand_auth' => 'boolean',
        'is_age_restricted' => 'boolean',
        'is_hazardous' => 'boolean',
        'is_cod_only' => 'boolean',
        'has_variants' => 'boolean',
        'has_custom_attributes' => 'boolean',
        'min_age' => 'integer',
        'seller_count' => 'integer',
        'total_sold' => 'integer',
        'view_count' => 'integer',
        'ai_quality_score' => 'integer',
        'published_at' => 'datetime',
        'status' => ProductStatus::class,
    ];

    public const CONTRACT_INHERIT = 'inherit';

    public const CONTRACT_REQUIRED = 'required';

    public const CONTRACT_EXEMPT = 'exempt';

    /**
     * @return list<string>
     */
    public static function contractRequirements(): array
    {
        return [self::CONTRACT_INHERIT, self::CONTRACT_REQUIRED, self::CONTRACT_EXEMPT];
    }

    /**
     * inherit (also NULL) follows the category switch, required always needs an individual contract,
     * exempt is covered by the global agreement even when its category requires one.
     */
    public function contractRequirementValue(): string
    {
        return in_array($this->contract_requirement, [self::CONTRACT_REQUIRED, self::CONTRACT_EXEMPT], true)
            ? $this->contract_requirement
            : self::CONTRACT_INHERIT;
    }

    public function contractTemplate(): BelongsTo
    {
        return $this->belongsTo(ClassifiedContractTemplate::class, 'contract_template_id');
    }

    public function contractAssignments(): HasMany
    {
        return $this->hasMany(ContractCountryAssignment::class, 'product_id');
    }

    protected static function booted(): void
    {
        // enhancement.md P-21 task 5: a product moving categories (or being
        // created/deleted) changes the per-category product/brand counts
        // rolled up from product_country_buybox, so the nav/browse category
        // caches must be invalidated.
        static::saved(function (self $product) {
            if ($product->wasRecentlyCreated || $product->isDirty('category_id') || $product->isDirty('brand_id')) {
                CategoryService::flushCache();
            }
        });
        static::deleted(fn () => CategoryService::flushCache());
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** M1-09 search vector (one per embedding model; see ProductEmbeddingService). */
    public function aiEmbedding(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ProductEmbedding::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('position');
    }

    public function customAttributes(): HasMany
    {
        return $this->hasMany(ProductCustomAttribute::class)->orderBy('sort_order');
    }

    /**
     * Storefront list of custom attribute definitions, empty when the feature
     * is switched off or the relation was not eager-loaded (never lazy-loads).
     *
     * @return array<int, array<string, mixed>>
     */
    public function customerCustomAttributes(): array
    {
        if (! $this->has_custom_attributes || ! $this->relationLoaded('customAttributes')) {
            return [];
        }

        return $this->customAttributes
            ->map(fn (ProductCustomAttribute $attribute) => $attribute->toCustomerArray())
            ->values()
            ->all();
    }

    /**
     * Product-level (variant-agnostic) images only. Rows that carry a
     * product_variant_id belong to a specific variant, not "the product" —
     * see ListingImageResolver, the single place that applies the
     * variant-first/product-fallback rule for anything customer-facing.
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->whereNull('product_variant_id')->orderBy('position');
    }

    /**
     * Unscoped: every image row for this product, including variant-specific
     * ones. Only for the admin editor (managing the full image set), never
     * for anything that decides what a listing/variant shows to a customer.
     */
    public function allImages(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)
            ->whereNull('product_variant_id')
            ->ofMany([
                'is_primary' => 'max',
                'position' => 'min',
            ], function ($query) {
                $query->whereNull('product_variant_id');
            });
    }

    public function countrySettings(): HasMany
    {
        return $this->hasMany(ProductCountrySetting::class);
    }

    public function highlights(): HasMany
    {
        return $this->hasMany(ProductHighlight::class)->orderBy('position');
    }

    public function specifications(): HasMany
    {
        return $this->hasMany(ProductSpecification::class)->orderBy('position');
    }

    /**
     * Active rotating promo badge messages (PDP/listing-card AnimatedBadge),
     * ordered for display. Inactive rows are excluded — the frontend should
     * never see them.
     */
    public function promoBadges(): HasMany
    {
        return $this->hasMany(ProductPromoBadge::class)
            ->productLevel()
            ->where('is_active', true)
            ->orderBy('sort_order');
    }

    /** All promo badges (active and inactive) for the admin editor. */
    public function allPromoBadges(): HasMany
    {
        return $this->hasMany(ProductPromoBadge::class)->productLevel()->orderBy('sort_order');
    }

    public function coupons(): BelongsToMany
    {
        return $this->belongsToMany(Coupon::class, 'coupon_products');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Products that are neither soft-deleted, discontinued/restricted, nor hidden.
     * Use for anything customer-facing.
     */
    public function scopeVisible($query)
    {
        return $query->where('is_hidden', false);
    }

    public function frequentlyBoughtTogether(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'frequently_bought_together_items',
            'product_id',
            'related_product_id'
        )->withPivot('position')->orderBy('frequently_bought_together_items.position');
    }

    /**
     * Order products by their vendor listings' rating, since rating is no longer
     * stored on products. Used by list/carousel queries that sort products directly
     * (not listing-first queries, which already sort on vendor_listings.rating_avg).
     */
    public function scopeOrderByRating($query, string $direction = 'desc')
    {
        return $query->orderByRaw(
            "(SELECT COALESCE(SUM(vl.rating_avg * vl.rating_count) / NULLIF(SUM(vl.rating_count), 0), 0)
              FROM vendor_listings vl
              JOIN product_variants pv ON pv.id = vl.product_variant_id
              WHERE pv.product_id = products.id AND vl.status = '".VendorListingStatus::Active->value."' AND vl.deleted_at IS NULL
             ) ".$direction
        );
    }

    /**
     * Rating is tracked per listing (vendor_listings / admin_listings), not on
     * products. This aggregates across this product's active listings on read, weighted
     * by each listing's own rating_count.
     */
    public function ratingSummary(): array
    {
        $vendorAgg = DB::table('vendor_listings as vl')
            ->join('product_variants as pv', 'pv.id', '=', 'vl.product_variant_id')
            ->where('pv.product_id', $this->id)
            ->where('vl.status', VendorListingStatus::Active->value)
            ->whereNull('vl.deleted_at')
            ->selectRaw('COALESCE(SUM(vl.rating_avg * vl.rating_count), 0) as weighted, COALESCE(SUM(vl.rating_count), 0) as count')
            ->first();

        $adminAgg = DB::table('admin_listings as apl')
            ->join('product_variants as pv', 'pv.id', '=', 'apl.product_variant_id')
            ->where('pv.product_id', $this->id)
            ->where('apl.status', AdminListingStatus::Active->value)
            ->selectRaw('COALESCE(SUM(apl.rating_avg * apl.rating_count), 0) as weighted, COALESCE(SUM(apl.rating_count), 0) as count')
            ->first();

        $count = (int) $vendorAgg->count + (int) $adminAgg->count;
        $weighted = (float) $vendorAgg->weighted + (float) $adminAgg->weighted;

        return [
            'rating_avg' => $count > 0 ? round($weighted / $count, 2) : 0.0,
            'rating_count' => $count,
        ];
    }
}
