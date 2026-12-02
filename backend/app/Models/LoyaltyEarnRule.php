<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * M1-02: a bonus rule, e.g. "double points on Electronics this week" or "+50 points in the Dubai Mall store".
 * The best matching active rule (highest priority) applies on top of the base rate and the tier multiplier.
 */
class LoyaltyEarnRule extends Model
{
    use HasUuids;

    public const CHANNELS = ['both', 'online', 'in_store'];

    public const TARGETS = ['all', 'category', 'product', 'store', 'brand'];

    protected $fillable = [
        'country_id', 'name', 'channel', 'target_type', 'target_id', 'multiplier', 'bonus_points', 'min_spend',
        'starts_at', 'ends_at', 'is_active', 'priority',
    ];

    protected function casts(): array
    {
        return [
            'multiplier' => 'decimal:2',
            'bonus_points' => 'decimal:2',
            'min_spend' => 'decimal:4',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'priority' => 'integer',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }
}
