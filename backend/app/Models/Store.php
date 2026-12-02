<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * M1-02: a physical store (a Nawy branch today; vendor_id is reserved for vendor shops later). When warehouse_id is
 * set, in-store sales take stock from that warehouse first (the same inventory the website sells).
 */
class Store extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'country_id', 'code', 'name_en', 'name_ar', 'city_id', 'address_text', 'latitude', 'longitude', 'phone',
        'warehouse_id', 'vendor_id', 'timezone', 'receipt_header_en', 'receipt_header_ar', 'receipt_footer_en',
        'receipt_footer_ar', 'tax_registration_no', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'sale_sequence' => 'integer',
            'refund_sequence' => 'integer',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(StoreStaff::class, 'store_staff_store');
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(StoreShift::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(StoreSale::class);
    }

    public function localizedName(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'ar' ? $this->name_ar : $this->name_en;
    }

    public function receiptText(string $part, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        return $this->{"receipt_{$part}_{$locale}"} ?: $this->{"receipt_{$part}_en"};
    }
}
