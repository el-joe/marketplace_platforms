<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * M2-20: a tracked link / QR code Nawy (an admin) uses to promote a vendor's store or one of its listings.
 * Sales it brings pay the platform promotion fee (PlatformPromotionFeeRule) out of the vendor's payout.
 */
class PlatformPromoLink extends Model
{
    use HasUuids;

    public const SUBJECT_VENDOR = 'vendor';

    public const SUBJECT_LISTING = 'vendor_listing';

    public const CHANNELS = ['social', 'print', 'ads', 'other'];

    protected $fillable = [
        'country_id', 'subject_type', 'subject_id', 'vendor_id', 'label', 'channel', 'token', 'qr_code_path',
        'created_by_admin_id', 'starts_at', 'ends_at', 'is_active',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(VendorListing::class, 'subject_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(ShareLinkClick::class, 'platform_promo_link_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'platform_promo_link_id');
    }

    /** Active and inside its dates: clicks count for attribution. */
    public function isLive(): bool
    {
        return $this->is_active
            && (! $this->starts_at || $this->starts_at->isPast())
            && (! $this->ends_at || $this->ends_at->isFuture());
    }

    public function subjectTitle(): string
    {
        if ($this->subject_type === self::SUBJECT_LISTING) {
            $product = $this->listing?->productVariant?->product;

            return (string) ($product ? localized($product, 'name') : $this->subject_id);
        }

        return (string) ($this->vendor?->store_name ?? $this->vendor?->name ?? $this->subject_id);
    }
}
