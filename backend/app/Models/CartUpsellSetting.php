<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * M1-01: per-country settings of the cart "Nawy Options" upsell strip.
 */
class CartUpsellSetting extends Model
{
    use HasUuids;

    protected $fillable = [
        'country_id',
        'is_enabled',
        'title_en',
        'title_ar',
        'subtitle_en',
        'subtitle_ar',
        'max_items',
        'updated_by_admin_id',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'max_items' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(fn (self $setting) => CartUpsellItem::flushCache($setting->country_id));
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
}
