<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltyTier extends Model
{
    use HasUuids;

    protected $fillable = [
        'country_id', 'code', 'name_en', 'name_ar', 'min_qualifying_points', 'earn_multiplier',
        'benefits_en', 'benefits_ar', 'sort_order', 'badge_color',
    ];

    protected function casts(): array
    {
        return [
            'min_qualifying_points' => 'decimal:2',
            'earn_multiplier' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function localizedName(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'ar' ? $this->name_ar : $this->name_en;
    }
}
