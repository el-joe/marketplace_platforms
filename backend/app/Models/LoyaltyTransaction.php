<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * M1-02: one row of the append-only points ledger. `points` is signed. Positive "lot" rows (earn, bonuses,
 * positive adjustments, the opening balance) carry `remaining_points`, consumed FIFO by expiry. Only
 * App\Services\Loyalty\LoyaltyLedgerService writes here.
 */
class LoyaltyTransaction extends Model
{
    use HasUuids;

    public const TYPE_EARN = 'earn';

    public const TYPE_REDEEM = 'redeem';

    public const TYPE_EXPIRE = 'expire';

    public const TYPE_REVERSE_EARN = 'reverse_earn';

    public const TYPE_REVERSE_REDEEM = 'reverse_redeem';

    public const TYPE_ADJUST = 'adjust';

    public const TYPE_SIGNUP_BONUS = 'signup_bonus';

    public const TYPE_REFERRAL_BONUS = 'referral_bonus';

    public const TYPE_OPENING = 'migration_opening';

    public const TYPES = [
        self::TYPE_EARN, self::TYPE_REDEEM, self::TYPE_EXPIRE, self::TYPE_REVERSE_EARN, self::TYPE_REVERSE_REDEEM,
        self::TYPE_ADJUST, self::TYPE_SIGNUP_BONUS, self::TYPE_REFERRAL_BONUS, self::TYPE_OPENING,
    ];

    public const STATUS_PENDING = 'pending';

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_VOID = 'void';

    public const CHANNEL_ONLINE = 'online';

    public const CHANNEL_IN_STORE = 'in_store';

    public const CHANNEL_SYSTEM = 'system';

    public const CHANNEL_ADMIN = 'admin';

    protected $fillable = [
        'customer_id', 'country_id', 'type', 'status', 'points', 'remaining_points', 'balance_after', 'base_amount',
        'currency', 'source_type', 'source_id', 'related_transaction_id', 'available_at', 'expires_at', 'channel',
        'store_id', 'created_by_type', 'created_by_id', 'note', 'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'decimal:2',
            'remaining_points' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'base_amount' => 'decimal:4',
            'available_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(LoyaltyRedemptionAllocation::class, 'redeem_transaction_id');
    }

    public function isLot(): bool
    {
        return (float) $this->points > 0 && in_array($this->type, [self::TYPE_EARN, self::TYPE_ADJUST, self::TYPE_SIGNUP_BONUS, self::TYPE_REFERRAL_BONUS, self::TYPE_OPENING], true);
    }

    /** Localized label of the movement for history screens. */
    public function label(?string $locale = null): string
    {
        return __('loyalty.types.'.$this->type, [], $locale);
    }
}
