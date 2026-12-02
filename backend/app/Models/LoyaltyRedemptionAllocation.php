<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** M1-02: which earn lot a redemption consumed, so a reversal restores exactly those points with their expiry. */
class LoyaltyRedemptionAllocation extends Model
{
    use HasUuids;

    protected $fillable = ['redeem_transaction_id', 'earn_transaction_id', 'points', 'restored_points'];

    protected function casts(): array
    {
        return ['points' => 'decimal:2', 'restored_points' => 'decimal:2'];
    }

    public function earnTransaction(): BelongsTo
    {
        return $this->belongsTo(LoyaltyTransaction::class, 'earn_transaction_id');
    }
}
