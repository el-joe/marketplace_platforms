<?php

namespace App\Models;

use App\Casts\DecimalMoney;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * M1-04: one FBN inbound processing fee charged when an inbound request is received (or a negative credit row
 * giving back a fee that was reversed after a payout already deducted it). Deducted on the vendor's next payout.
 */
class FbnInboundFee extends Model
{
    use HasUuids;

    public const STATUS_PENDING = 'pending';

    public const STATUS_INVOICED = 'invoiced';

    public const STATUS_PAID = 'paid';

    public const STATUS_REVERSED = 'reversed';

    public const WAIVE_FREE_WINDOW = 'free_window';

    public const WAIVE_FREE_PERIOD = 'free_period';

    public const WAIVE_ZERO_RATE = 'zero_rate';

    public const WAIVE_FREE_QUANTITY = 'free_quantity';

    protected $fillable = [
        'charge_key',
        'fbn_inbound_request_id',
        'credit_for_fee_id',
        'vendor_id',
        'warehouse_id',
        'country_id',
        'fee_basis',
        'quantity_basis',
        'rate',
        'amount',
        'currency',
        'waived',
        'waive_reason',
        'status',
        'payout_id',
        'invoiced_at',
        'reversed_at',
        'reversed_by_admin_id',
        'reversal_reason',
        'settings_snapshot',
        'charged_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity_basis' => 'float',
            'rate' => DecimalMoney::class,
            'amount' => DecimalMoney::class,
            'waived' => 'boolean',
            'invoiced_at' => 'datetime',
            'reversed_at' => 'datetime',
            'charged_at' => 'datetime',
            'settings_snapshot' => 'array',
        ];
    }

    public function inboundRequest(): BelongsTo
    {
        return $this->belongsTo(FbnInboundRequest::class, 'fbn_inbound_request_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }

    public function creditFor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'credit_for_fee_id');
    }

    public function reversedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reversed_by_admin_id');
    }

    /** Rows the next payout settles: pending charges and pending credits with a non-zero amount. */
    public function scopeUnsettled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING)->where('amount', '!=', 0);
    }

    public function isCredit(): bool
    {
        return $this->credit_for_fee_id !== null;
    }

    public function canBeReversed(): bool
    {
        return ! $this->isCredit()
            && $this->status !== self::STATUS_REVERSED
            && $this->reversed_at === null
            && (float) $this->amount > 0;
    }

    public function statusColor(): string
    {
        if ($this->waived) {
            return 'info';
        }

        return match ($this->status) {
            self::STATUS_PENDING => 'warning',
            self::STATUS_INVOICED => 'primary',
            self::STATUS_PAID => 'success',
            default => 'secondary',
        };
    }

    public function statusLabel(): string
    {
        if ($this->waived && $this->waive_reason === self::WAIVE_FREE_PERIOD) {
            return __('admin.fbn_inbound_fees.status_free_period');
        }
        if ($this->waived && $this->waive_reason === self::WAIVE_FREE_QUANTITY) {
            return __('admin.fbn_inbound_fees.status_free_quantity');
        }
        if ($this->waived && $this->waive_reason === self::WAIVE_FREE_WINDOW) {
            return __('admin.fbn_inbound_fees.status_free_window');
        }
        if ($this->reversed_at !== null && $this->status !== self::STATUS_REVERSED) {
            return __('admin.fbn_inbound_fees.status_reversed_credited');
        }

        return __('admin.fbn_inbound_fees.status_'.$this->status);
    }
}
