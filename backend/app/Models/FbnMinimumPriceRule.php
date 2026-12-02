<?php

namespace App\Models;

use App\Casts\DecimalMoney;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * M2-07: minimum selling price for FBN listings, per country and optionally per category (inherited by sub-categories).
 *
 * @property float $min_price
 * @property string $policy reject | vendor_pays_delivery
 */
class FbnMinimumPriceRule extends Model
{
    use HasUuids;

    public const POLICY_REJECT = 'reject';

    public const POLICY_VENDOR_PAYS_DELIVERY = 'vendor_pays_delivery';

    public const POLICIES = [self::POLICY_REJECT, self::POLICY_VENDOR_PAYS_DELIVERY];

    protected $fillable = [
        'country_id',
        'category_id',
        'min_price',
        'currency',
        'policy',
        'is_active',
        'updated_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'min_price' => DecimalMoney::class,
            'is_active' => 'boolean',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withTrashed();
    }

    public function updatedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by_admin_id');
    }
}
