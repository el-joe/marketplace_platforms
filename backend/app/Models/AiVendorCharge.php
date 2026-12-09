<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Item 20: one paid AI use charged to a vendor after the free monthly credits (see AiVendorCostShareService). */
class AiVendorCharge extends Model
{
    use HasUuids;

    public const STATUS_PENDING = 'pending';

    public const STATUS_INVOICED = 'invoiced';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:4',
            'amount' => 'decimal:4',
            'cost_usd_micros' => 'integer',
            'charge_usd_micros' => 'integer',
            'invoiced_at' => 'datetime',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
