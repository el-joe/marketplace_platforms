<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreRefundItem extends Model
{
    use HasUuids;

    protected $fillable = ['store_refund_id', 'store_sale_item_id', 'qty', 'amount'];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'amount' => 'decimal:4'];
    }

    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(StoreSaleItem::class, 'store_sale_item_id');
    }
}
