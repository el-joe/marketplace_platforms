<?php

namespace App\Models;

use App\Casts\DecimalMoney;
use App\Enums\CommissionVertical;
use App\Enums\MarketingFeeType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingFeeCountrySetting extends Model
{
    use HasUuids;

    protected $fillable = ['country_id', 'fixed_amount', 'fixed_percentage', 'applies_to_mode', 'applies_to_types', 'applies_to_verticals', 'updated_by_admin_id'];

    protected $casts = [
        'fixed_amount' => DecimalMoney::class,
        'fixed_percentage' => 'decimal:4',
        'applies_to_types' => 'array',
        'applies_to_verticals' => 'array',
    ];

    /**
     * M2-06: whether the fixed fee applies to a product campaign of this billing type
     * (all / selected / all except over FBM, FBN, FBP).
     */
    public function appliesToType(MarketingFeeType $type): bool
    {
        $types = (array) ($this->applies_to_types ?? []);

        return match ($this->applies_to_mode ?: 'all') {
            'selected' => in_array($type->value, $types, true),
            'all_except' => ! in_array($type->value, $types, true),
            default => true,
        };
    }

    /** M2-06: whether the fixed fee applies to a classified / travel campaign (null = every vertical). */
    public function appliesToVertical(CommissionVertical $vertical): bool
    {
        return $this->applies_to_verticals === null || in_array($vertical->value, (array) $this->applies_to_verticals, true);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by_admin_id');
    }
}
