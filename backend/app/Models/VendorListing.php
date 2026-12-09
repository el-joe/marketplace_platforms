<?php

namespace App\Models;

use App\Casts\DecimalMoney;
use App\Enums\FulfillmentModel;
use App\Enums\GlobalSystemType;
use App\Enums\VendorListingStatus;
use App\Enums\WarehouseType;
use App\Models\Concerns\GuardsCampaignLock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class VendorListing extends Model
{
    use GuardsCampaignLock, SoftDeletes;

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'status' => VendorListingStatus::class,
            'preparation_days' => 'integer',
            'global_system_type' => GlobalSystemType::class,
            'fulfillment_model' => FulfillmentModel::class,
            'vendor_covers_delivery' => 'boolean',
            // M2-07: priced below the FBN minimum and the vendor accepted to pay delivery.
            'fbn_below_min' => 'boolean',
            'fbn_min_price_snapshot' => DecimalMoney::class,
            'fbn_below_min_accepted_at' => 'datetime',
            'influencer_commission_percentage' => 'decimal:2',
            'affiliate_commission_percentage' => 'decimal:2',
            // enhancement.md P-03 task 4: price/compare_at_price/cost_price were
            // DECIMAL(12,2), the only money columns in the schema that weren't
            // BIGINT base-currency units — silently truncated when cast to int
            // elsewhere. Migrated to BIGINT; money here is a whole base-currency
            // amount like every other price column, never *100/100.
            'price' => DecimalMoney::class,
            'compare_at_price' => DecimalMoney::class,
            'cost_price' => DecimalMoney::class,
            // Section 6 ("first price" snapshot): read-only after creation,
            // never mass-assignable — intentionally left out of $fillable.
            'first_price' => DecimalMoney::class,
            'first_price_locked_at' => 'datetime',
            'disposable_by_admin' => 'boolean',
            'declared_weight_grams' => 'integer',
            'declared_length_cm' => 'decimal:2',
            'declared_width_cm' => 'decimal:2',
            'declared_height_cm' => 'decimal:2',
            'campaign_enabled' => 'boolean',
            'is_ad_boosted' => 'boolean',
            'ad_boost_expires_at' => 'datetime',
        ];
    }

    protected $fillable = [
        'preparation_days',
        'influencer_commission_percentage',
        'affiliate_commission_percentage',
        'influencer_sample_quota',
        'affiliate_sample_quota',
        'id',
        'vendor_id',
        'product_variant_id',
        'country_id',
        'warehouse_id',
        'price',
        'compare_at_price',
        'cost_price',
        'currency',
        'condition',
        'condition_notes',
        'fulfillment_model',
        'fbm_payment_gateway_id',
        'vendor_sku',
        'vendor_notes',
        'status',
        'rejection_reason',
        'max_order_quantity',
        'low_stock_threshold',
        'buy_box_eligible',
        'buy_box_won_at',
        'total_sold',
        'rating_avg',
        'rating_count',
        'approved_by_admin_id',
        'approved_at',
        'global_system_type',
        'primary_shipping_method_id',
        'score',
        'price_score',
        'fulfillment_score',
        'rating_score',
        'availability_score',
        'calculated_at',
        'next_recalculate_at',
        'vendor_covers_delivery',
        'weight_class',
        'handling_class',
        'declared_weight_grams',
        'declared_length_cm',
        'declared_width_cm',
        'is_ad_boosted',
        'ad_boost_expires_at',
        'declared_height_cm',
        'campaign_enabled',
        'size_guide_id',
        'fbn_below_min',
        'fbn_min_price_snapshot',
        'fbn_min_rule_id',
        'fbn_below_min_accepted_at',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function sizeGuide(): BelongsTo
    {
        return $this->belongsTo(SizeGuide::class);
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function approvedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'approved_by_admin_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function warehouseInventories(): HasMany
    {
        return $this->hasMany(WarehouseInventory::class);
    }

    /** Section 6: full price history log, newest first. */
    public function priceHistory(): HasMany
    {
        return $this->hasMany(ProductPriceHistory::class)->latest('recorded_at');
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function flashSaleSubmissions(): HasMany
    {
        return $this->hasMany(FlashSaleSubmission::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function marketplaceShippingRule(): HasOne
    {
        return $this->hasOne(MarketplaceShippingRule::class);
    }

    public function primaryShippingMethod(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class, 'primary_shipping_method_id');
    }

    /**
     * Restricts the query to the single best listing per (product_variant_id, country_id)
     * using the platform-wide "best listing" ordering: active status, score, rating, price.
     */
    public function scopeBestPerVariant(Builder $query, string $countryId): Builder
    {
        return $query->whereRaw('id = (
            SELECT id FROM vendor_listings vl2
            WHERE vl2.product_variant_id = vendor_listings.product_variant_id
              AND vl2.country_id = ?
              AND vl2.status IN (\'active\', \'out_of_stock\')
              AND vl2.deleted_at IS NULL
            ORDER BY
                CASE WHEN vl2.status = \'active\' THEN 0 ELSE 1 END ASC,
                vl2.score IS NULL, vl2.score DESC,
                vl2.rating_avg IS NULL, vl2.rating_avg DESC,
                vl2.rating_count DESC,
                vl2.price ASC
            LIMIT 1
        )', [$countryId]);
    }

    /** Partner-managed rotating promo badges for this listing (all, incl. inactive). */
    /**
     * Client note 11 (2026-12-09): FBN stock is counted by Nawy's warehouse
     * (inbound receiving / orders), so the vendor cannot set or adjust it.
     */
    public function vendorControlsStock(?Warehouse $warehouse = null): bool
    {
        return $this->fulfillment_model !== FulfillmentModel::Fbn
            && $warehouse?->type !== WarehouseType::PlatformFbn;
    }

    public function promoBadges(): HasMany
    {
        return $this->hasMany(ProductPromoBadge::class)->orderBy('sort_order');
    }
}
