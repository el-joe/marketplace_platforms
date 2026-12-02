<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Id list behind a campaign's "selected" / "all except" scope (client notes M2-16, M2-17).
 * purpose: vendor_scope (who may join), popup_vendor / popup_marketer (who sees the dashboard popup).
 */
class FlashSaleTarget extends Model
{
    use HasUuids;

    public const PURPOSE_VENDOR_SCOPE = 'vendor_scope';

    public const PURPOSE_POPUP_VENDOR = 'popup_vendor';

    public const PURPOSE_POPUP_MARKETER = 'popup_marketer';

    protected $fillable = ['flash_sale_id', 'purpose', 'target_type', 'target_id'];

    public function flashSale(): BelongsTo
    {
        return $this->belongsTo(FlashSale::class);
    }
}
