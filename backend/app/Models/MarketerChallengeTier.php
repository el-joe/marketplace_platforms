<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * M2-02: one tier of a challenge for a category (NULL = default for categories without their own tiers).
 * Units from_units..to_units (to NULL = open) earn commission_rate_pct (uplift over the rate already applied) and/or
 * per_unit_bonus_amount; reaching the tier pays fixed_bonus_amount and homepage_feature_days.
 */
class MarketerChallengeTier extends Model
{
    use HasUuids;

    protected $fillable = [
        'marketer_challenge_id', 'category_id', 'from_units', 'to_units', 'commission_rate_pct', 'per_unit_bonus_amount',
        'fixed_bonus_amount', 'homepage_feature_days', 'sort_order',
    ];

    protected $casts = [
        'from_units' => 'integer',
        'to_units' => 'integer',
        'commission_rate_pct' => 'decimal:2',
        'per_unit_bonus_amount' => 'decimal:2',
        'fixed_bonus_amount' => 'decimal:2',
        'homepage_feature_days' => 'integer',
    ];

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(MarketerChallenge::class, 'marketer_challenge_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function covers(int $unitNumber): bool
    {
        return $unitNumber >= $this->from_units && ($this->to_units === null || $unitNumber <= $this->to_units);
    }
}
