<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreSaleItem extends Model
{
    use HasUuids;

    protected $fillable = [
        'store_sale_id', 'product_variant_id', 'admin_listing_id', 'warehouse_inventory_id', 'stock_allocations', 'sku', 'barcode',
        'description', 'category_id', 'qty', 'unit_price', 'line_discount', 'tax', 'line_total', 'is_manual',
        'refunded_qty',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'stock_allocations' => 'array',
            'refunded_qty' => 'integer',
            'unit_price' => 'decimal:4',
            'line_discount' => 'decimal:4',
            'tax' => 'decimal:4',
            'line_total' => 'decimal:4',
            'is_manual' => 'boolean',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(StoreSale::class, 'store_sale_id');
    }

    public function adminListing(): BelongsTo
    {
        return $this->belongsTo(AdminListing::class);
    }

    public function refundableQty(): int
    {
        return max(0, $this->qty - $this->refunded_qty);
    }
}
