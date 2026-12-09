<?php

namespace App\Models;

use App\Casts\DecimalMoney;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * M1-04: per-country FBN inbound processing fee rule (Admin → FBN → Inbound processing fee).
 *
 * @property bool $is_enabled
 * @property string $fee_basis per_shipment | per_unit | per_kg
 * @property float $fee_amount
 * @property float|null $min_fee
 * @property float|null $max_fee
 * @property string $currency
 * @property int|null $free_day_from
 * @property int|null $free_day_to
 * @property string $free_window_date received_at | submitted_at
 * @property bool $free_period_enabled
 * @property CarbonInterface|null $free_period_from
 * @property CarbonInterface|null $free_period_to
 */
class FbnInboundFeeSetting extends Model
{
    use HasUuids;

    public const BASIS_PER_SHIPMENT = 'per_shipment';

    public const BASIS_PER_UNIT = 'per_unit';

    public const BASIS_PER_KG = 'per_kg';

    public const BASES = [self::BASIS_PER_SHIPMENT, self::BASIS_PER_UNIT, self::BASIS_PER_KG];

    public const WINDOW_RECEIVED_AT = 'received_at';

    public const WINDOW_SUBMITTED_AT = 'submitted_at';

    protected $fillable = [
        'country_id',
        'is_enabled',
        'fee_basis',
        'fee_amount',
        'min_fee',
        'max_fee',
        'free_units_per_shipment',
        'currency',
        'free_day_from',
        'free_day_to',
        'free_window_date',
        'free_period_enabled',
        'free_period_from',
        'free_period_to',
        'updated_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'fee_amount' => DecimalMoney::class,
            'min_fee' => DecimalMoney::class,
            'max_fee' => DecimalMoney::class,
            'free_units_per_shipment' => 'integer',
            'free_day_from' => 'integer',
            'free_day_to' => 'integer',
            'free_period_enabled' => 'boolean',
            'free_period_from' => 'date',
            'free_period_to' => 'date',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function updatedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by_admin_id');
    }

    public function hasFreePeriod(): bool
    {
        return $this->free_period_enabled && $this->free_period_from !== null && $this->free_period_to !== null;
    }

    public function hasFreeWindow(): bool
    {
        return $this->free_day_from !== null && $this->free_day_to !== null;
    }
}
