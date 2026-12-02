<?php

namespace App\Models;

use App\Casts\DecimalMoney;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CartItem extends Model
{
    use HasUuids;

    protected $fillable = [
        'cart_id',
        'vendor_listing_id',
        'admin_listing_id',
        'marketer_listing_id',
        'flash_sale_submission_id',
        'quantity_offer_id',
        'campaign_flash_sale_id',
        'pre_offer_unit_price',
        'quantity_offer_discount',
        'selected_shipping_method_id',
        'quantity',
        'unit_price',
        'added_at',
        'warranty_plan_id',
    ];

    protected $casts = [
        'unit_price' => DecimalMoney::class,
        'pre_offer_unit_price' => DecimalMoney::class,
        'quantity_offer_discount' => DecimalMoney::class,
    ];

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function warrantyPlan(): BelongsTo
    {
        return $this->belongsTo(WarrantyPlan::class);
    }

    public function vendorListing(): BelongsTo
    {
        return $this->belongsTo(VendorListing::class);
    }

    public function adminListing(): BelongsTo
    {
        return $this->belongsTo(AdminListing::class, 'admin_listing_id');
    }

    public function marketerListing(): BelongsTo
    {
        return $this->belongsTo(MarketerListing::class, 'marketer_listing_id');
    }

    public function selectedShippingMethod(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class, 'selected_shipping_method_id');
    }

    public function customAttributeValues(): HasMany
    {
        return $this->hasMany(CartItemCustomAttributeValue::class);
    }
}
