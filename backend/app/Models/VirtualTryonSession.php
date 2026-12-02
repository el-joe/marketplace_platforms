<?php

namespace App\Models;

use App\Enums\VirtualTryonSessionStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VirtualTryonSession extends Model
{
    use HasUuids;

    protected $fillable = [
        'customer_id',
        'guest_token_hash',
        'vendor_listing_id',
        'admin_listing_id',
        'country_id',
        'tryon_type',
        'provider_model',
        'consent_at',
        'consent_version',
        'expires_at',
        'purged_at',
        'ai_usage_event_id',
        'rating',
        'customer_photo_path',
        'result_image_path',
        'status',
        'provider',
        'error_message',
    ];

    protected $casts = [
        'status' => VirtualTryonSessionStatus::class,
        'consent_at' => 'datetime',
        'expires_at' => 'datetime',
        'purged_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vendorListing(): BelongsTo
    {
        return $this->belongsTo(VendorListing::class);
    }

    public function adminListing(): BelongsTo
    {
        return $this->belongsTo(AdminListing::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === VirtualTryonSessionStatus::Completed;
    }

    public function isFailed(): bool
    {
        return $this->status === VirtualTryonSessionStatus::Failed;
    }
}
