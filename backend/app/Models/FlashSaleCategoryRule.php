<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-category minimum discount of a campaign (client note M2-13): % of the listing price or an amount in the
 * campaign country's currency. Resolved for a listing by its category, then the nearest ancestor with a row.
 */
class FlashSaleCategoryRule extends Model
{
    use HasUuids;

    protected $fillable = ['flash_sale_id', 'category_id', 'min_discount_type', 'min_discount_value'];

    protected function casts(): array
    {
        return ['min_discount_value' => 'decimal:2'];
    }

    public function flashSale(): BelongsTo
    {
        return $this->belongsTo(FlashSale::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
