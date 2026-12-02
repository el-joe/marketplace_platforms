<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

/**
 * M1-01: one admin-picked Nawy Options listing in a country's cart upsell strip.
 */
class CartUpsellItem extends Model
{
    use HasUuids;

    protected $fillable = [
        'country_id',
        'admin_listing_id',
        'sort_order',
        'is_active',
        'starts_at',
        'ends_at',
        'badge_en',
        'badge_ar',
        'created_by_admin_id',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(fn (self $item) => self::flushCache($item->country_id));
        static::deleted(fn (self $item) => self::flushCache($item->country_id));
    }

    public static function cacheKey(string $countryId): string
    {
        return "cart_recs:nawy_options:{$countryId}";
    }

    public static function flushCache(string $countryId): void
    {
        Cache::forget(self::cacheKey($countryId));
    }

    /**
     * Active and inside its optional date window.
     */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function adminListing(): BelongsTo
    {
        return $this->belongsTo(AdminListing::class)->withTrashed();
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
}
