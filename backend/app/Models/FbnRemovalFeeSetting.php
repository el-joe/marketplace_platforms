<?php

namespace App\Models;

use App\Casts\DecimalMoney;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-country FBN removal fee (vendor withdraws stock from a Nawy warehouse). Admin → FBN → Withdrawals → Fee settings.
 *
 * @property bool $is_enabled
 * @property string $fee_basis per_unit | per_request
 * @property float $fee_amount
 * @property float|null $min_fee
 * @property string $currency
 */
class FbnRemovalFeeSetting extends Model
{
    use HasUuids;

    public const BASIS_PER_UNIT = 'per_unit';

    public const BASIS_PER_REQUEST = 'per_request';

    public const BASES = [self::BASIS_PER_UNIT, self::BASIS_PER_REQUEST];

    protected $fillable = ['country_id', 'is_enabled', 'fee_basis', 'fee_amount', 'min_fee', 'currency', 'updated_by_admin_id'];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'fee_amount' => DecimalMoney::class,
            'min_fee' => DecimalMoney::class,
        ];
    }

    public function updatedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by_admin_id');
    }
}
