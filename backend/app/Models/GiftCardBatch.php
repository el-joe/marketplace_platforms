<?php

namespace App\Models;

use App\Casts\DecimalMoney;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class GiftCardBatch extends Model
{
    use HasFactory, HasUuids;
    use SoftDeletes; // M2-25: deletes go to the admin trash bin

    protected $table = 'gift_card_batches';

    protected $fillable = [
        'name',
        'description',
        'amount',
        'currency_code',
        'quantity',
        'expires_at',
        'created_by_admin_id',
        'is_purchasable',
        'title_ar',
        'title_en',
        'image_url',
        'image_path',
        'min_quantity',
        'max_quantity',
        'sort_order',
    ];

    protected $casts = [
        'amount' => DecimalMoney::class,
        'quantity' => 'integer',
        'expires_at' => 'datetime',
        'is_purchasable' => 'boolean',
        'min_quantity' => 'integer',
        'max_quantity' => 'integer',
        'sort_order' => 'integer',
    ];

    /**
     * M2-19: the image to show for this batch — the admin-uploaded promo
     * image when present, otherwise the legacy external image_url.
     */
    public function getDisplayImageUrlAttribute(): ?string
    {
        return $this->image_path
            ? Storage::disk('public')->url($this->image_path)
            : $this->image_url;
    }

    public function giftCards(): HasMany
    {
        return $this->hasMany(GiftCard::class);
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function getRedeemedCountAttribute(): int
    {
        return $this->giftCards()->where('status', 'redeemed')->count();
    }

    public function getActiveCountAttribute(): int
    {
        return $this->giftCards()->where('status', 'active')->count();
    }

    public function scopePurchasable($q)
    {
        return $q->where('is_purchasable', true)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function getAvailableCountAttribute(): int
    {
        return $this->giftCards()
            ->where('status', 'active')
            ->whereNull('purchased_by_customer_id')
            ->count();
    }
}
