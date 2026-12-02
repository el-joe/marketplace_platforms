<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreSalePayment extends Model
{
    use HasUuids;

    public const METHODS = ['cash', 'card', 'points'];

    protected $fillable = ['store_sale_id', 'method', 'amount', 'tendered', 'reference'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:4', 'tendered' => 'decimal:4'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(StoreSale::class, 'store_sale_id');
    }
}
