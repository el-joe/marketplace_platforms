<?php

namespace App\Models;

use App\Casts\DecimalMoney;
use App\Services\SavingsBenefitsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CartCardOffer extends Model
{
    use HasUuids;
    use SoftDeletes; // M2-25: deleted card offers go to the admin trash bin (image removed only at purge)

    protected $fillable = [
        'country_id', 'card_name_en', 'card_name_ar',
        'bank_name_en', 'bank_name_ar', 'card_image_path',
        'cashback_type', 'cashback_pct', 'cashback_fixed_amount',
        'label_template_en', 'label_template_ar',
        'apply_url', 'apply_label_en', 'apply_label_ar',
        'min_order_amount', 'max_cashback_amount',
        'valid_from', 'valid_until', 'is_active', 'sort_order',
        'created_by_admin_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'cashback_pct' => 'decimal:2',
        'cashback_fixed_amount' => DecimalMoney::class,
        'min_order_amount' => DecimalMoney::class,
        'max_cashback_amount' => DecimalMoney::class,
        'sort_order' => 'integer',
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => SavingsBenefitsService::flushCache());
        static::deleted(fn () => SavingsBenefitsService::flushCache());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('valid_from')->orWhere('valid_from', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()));
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }
}
