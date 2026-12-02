<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreShift extends Model
{
    use HasUuids;

    protected $fillable = [
        'store_id', 'store_staff_id', 'register_label', 'opened_at', 'closed_at', 'opening_cash', 'counted_cash',
        'expected_cash', 'variance', 'currency', 'status', 'closed_by', 'close_note',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_cash' => 'decimal:4',
            'counted_cash' => 'decimal:4',
            'expected_cash' => 'decimal:4',
            'variance' => 'decimal:4',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(StoreStaff::class, 'store_staff_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(StoreSale::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
}
