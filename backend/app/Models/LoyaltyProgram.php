<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * M1-02: the loyalty program of one country. Rates are per unit of that country's currency, so 1 EGP and 1 KWD
 * no longer earn the same points.
 */
class LoyaltyProgram extends Model
{
    use HasUuids;

    public const ROUNDING = ['floor', 'round'];

    protected $fillable = [
        'country_id', 'is_enabled', 'earn_points_per_unit', 'instore_earn_points_per_unit', 'point_value',
        'min_redeem_points', 'max_redeem_pct', 'pending_days_online', 'pending_days_instore', 'expiry_months',
        'rounding', 'signup_bonus', 'referral_bonus', 'referee_bonus', 'daily_earn_cap_points',
        'instore_otp_above_amount', 'allow_vendor_stores', 'charge_commission_instore', 'updated_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'earn_points_per_unit' => 'decimal:4',
            'instore_earn_points_per_unit' => 'decimal:4',
            'point_value' => 'decimal:4',
            'min_redeem_points' => 'integer',
            'max_redeem_pct' => 'integer',
            'pending_days_online' => 'integer',
            'pending_days_instore' => 'integer',
            'expiry_months' => 'integer',
            'signup_bonus' => 'decimal:2',
            'referral_bonus' => 'decimal:2',
            'referee_bonus' => 'decimal:2',
            'daily_earn_cap_points' => 'decimal:2',
            'instore_otp_above_amount' => 'decimal:4',
            'allow_vendor_stores' => 'boolean',
            'charge_commission_instore' => 'boolean',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function tiers(): HasMany
    {
        return $this->hasMany(LoyaltyTier::class, 'country_id', 'country_id')->orderBy('min_qualifying_points');
    }

    public function earnRatePerUnit(string $channel): float
    {
        return (float) ($channel === LoyaltyTransaction::CHANNEL_IN_STORE ? $this->instore_earn_points_per_unit : $this->earn_points_per_unit);
    }

    /** Currency value of a number of points (never rounded up). */
    public function valueOf(float $points): float
    {
        return floor($points * (float) $this->point_value * 100 + 1e-9) / 100;
    }

    /** Points needed to pay a currency amount (rounded up to whole points). */
    public function pointsFor(float $amount): float
    {
        $value = (float) $this->point_value;

        return $value > 0 ? ceil($amount / $value - 1e-9) : 0.0;
    }

    public function roundPoints(float $points): float
    {
        return $this->rounding === 'round' ? round($points) : floor($points + 1e-9);
    }
}
