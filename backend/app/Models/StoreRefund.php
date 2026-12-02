<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreRefund extends Model
{
    use HasUuids;

    protected $fillable = [
        'store_sale_id', 'store_shift_id', 'refund_number', 'store_staff_id', 'supervisor_id', 'amount',
        'points_reversed', 'points_returned', 'method', 'reason',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:4', 'points_reversed' => 'decimal:2', 'points_returned' => 'decimal:2'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(StoreSale::class, 'store_sale_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(StoreStaff::class, 'store_staff_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StoreRefundItem::class);
    }
}
