<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * M2-02: what a marketer earned from one challenge category bucket at settlement (calculation = unit breakdown).
 */
class MarketerChallengeAward extends Model
{
    use HasUuids;

    protected $fillable = [
        'marketer_challenge_id', 'marketer_id', 'category_id', 'units_counted', 'tier_id', 'rate_uplift_amount',
        'per_unit_bonus_amount', 'fixed_bonus_amount', 'total_amount', 'clawed_back_amount', 'currency', 'status',
        'wallet_tx_id', 'calculation',
    ];

    protected $casts = [
        'units_counted' => 'integer',
        'rate_uplift_amount' => 'decimal:2',
        'per_unit_bonus_amount' => 'decimal:2',
        'fixed_bonus_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'clawed_back_amount' => 'decimal:2',
        'calculation' => 'array',
    ];

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(MarketerChallenge::class, 'marketer_challenge_id');
    }

    public function marketer(): BelongsTo
    {
        return $this->belongsTo(Marketer::class);
    }

    public function tier(): BelongsTo
    {
        return $this->belongsTo(MarketerChallengeTier::class, 'tier_id');
    }
}
