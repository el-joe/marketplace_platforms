<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * One "buy more, save more" tier on a listing (client note M2-03):
 *  - percent_off: buy min_qty or more → value % off every unit;
 *  - amount_off_per_unit: buy min_qty or more → value off every unit;
 *  - free_units: buy min_qty, get free_units more free (repeats per full group).
 * availability: always, or campaigns_only (only while a live quantity campaign includes the listing).
 */
class ListingQuantityOffer extends Model
{
    use HasUuids;

    public const TYPE_PERCENT_OFF = 'percent_off';

    public const TYPE_AMOUNT_OFF = 'amount_off_per_unit';

    public const TYPE_FREE_UNITS = 'free_units';

    public const TYPES = [self::TYPE_PERCENT_OFF, self::TYPE_AMOUNT_OFF, self::TYPE_FREE_UNITS];

    protected $fillable = [
        'listing_type', 'listing_id', 'min_qty', 'offer_type', 'value', 'free_units', 'availability', 'is_active',
        'valid_from', 'valid_until', 'currency',
    ];

    protected function casts(): array
    {
        return [
            'min_qty' => 'integer',
            'free_units' => 'integer',
            'value' => 'decimal:2',
            'is_active' => 'boolean',
            'valid_from' => 'datetime',
            'valid_until' => 'datetime',
        ];
    }

    /** Units the customer must have in the cart for this tier to apply. */
    public function qualifyingQuantity(): int
    {
        return $this->offer_type === self::TYPE_FREE_UNITS
            ? (int) $this->min_qty + max(1, (int) $this->free_units)
            : (int) $this->min_qty;
    }

    /** Short customer label, e.g. "Buy 2, save 15%" / "Buy 3, get 1 free". */
    public function label(?string $locale = null, ?string $currency = null): string
    {
        $locale ??= app()->getLocale();
        $value = rtrim(rtrim(number_format((float) $this->value, 2, '.', ''), '0'), '.');

        return match ($this->offer_type) {
            self::TYPE_PERCENT_OFF => __('promotions.quantity_offer.label_percent', ['qty' => $this->min_qty, 'value' => $value], $locale),
            self::TYPE_AMOUNT_OFF => __('promotions.quantity_offer.label_amount', ['qty' => $this->min_qty, 'value' => $value, 'currency' => $currency ?? $this->currency], $locale),
            default => __('promotions.quantity_offer.label_free', ['qty' => $this->min_qty, 'free' => (int) $this->free_units], $locale),
        };
    }
}
