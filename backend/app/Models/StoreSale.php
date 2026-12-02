<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreSale extends Model
{
    use HasUuids;

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_VOIDED = 'voided';

    public const STATUS_PARTIALLY_REFUNDED = 'partially_refunded';

    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'sale_number', 'store_id', 'store_shift_id', 'store_staff_id', 'customer_id', 'country_id', 'currency',
        'subtotal', 'discount_total', 'tax_total', 'total', 'points_earned', 'points_redeemed', 'points_discount',
        'customer_identified_via', 'status', 'voided_by', 'voided_at', 'void_reason', 'approved_by_supervisor_id',
        'external_receipt_no', 'receipt_sent_to', 'idempotency_key', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:4',
            'discount_total' => 'decimal:4',
            'tax_total' => 'decimal:4',
            'total' => 'decimal:4',
            'points_earned' => 'decimal:2',
            'points_redeemed' => 'decimal:2',
            'points_discount' => 'decimal:4',
            'voided_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(StoreShift::class, 'store_shift_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(StoreStaff::class, 'store_staff_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(StoreSaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(StoreSalePayment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(StoreRefund::class);
    }

    /** Amount paid with money (cash + card), i.e. the total minus the points-paid share. */
    public function moneyPaid(): float
    {
        return round((float) $this->total - (float) $this->points_discount, 4);
    }
}
