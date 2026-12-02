<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * A seller's opt-in to Nawy promotions on one listing (client note M2-12): "Nawy may discount this listing by up
 * to X% / X amount during a campaign". listing_type: vendor | marketer | admin.
 */
class ListingPromoConsent extends Model
{
    use HasUuids;

    protected $fillable = [
        'listing_type', 'listing_id', 'opted_in', 'max_discount_type', 'max_discount_value', 'currency',
        'updated_by_type', 'updated_by_id',
    ];

    protected function casts(): array
    {
        return [
            'opted_in' => 'boolean',
            'max_discount_value' => 'decimal:2',
        ];
    }

    /** Largest per-unit discount the seller allows on $regularPrice. */
    public function maxDiscountAmountFor(float $regularPrice): float
    {
        if (! $this->opted_in) {
            return 0.0;
        }

        return $this->max_discount_type === 'amount'
            ? min($regularPrice, (float) $this->max_discount_value)
            : round($regularPrice * (float) $this->max_discount_value / 100, 2);
    }
}
