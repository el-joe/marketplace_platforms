<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Dashboard campaign popup analytics per seller (client note M2-17). */
class FlashSalePopupView extends Model
{
    use HasUuids;

    protected $fillable = ['flash_sale_id', 'viewer_type', 'viewer_id', 'views_count', 'last_viewed_at', 'clicked_at'];

    protected function casts(): array
    {
        return ['last_viewed_at' => 'datetime', 'clicked_at' => 'datetime'];
    }

    public function flashSale(): BelongsTo
    {
        return $this->belongsTo(FlashSale::class);
    }
}
