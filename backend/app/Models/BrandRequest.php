<?php

namespace App\Models;

use App\Enums\BrandRequestStatus;
use Database\Factories\BrandRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * A vendor's request to add a brand. See App\Services\Catalog\BrandRequestService.
 *
 * @property string $id
 * @property ?string $vendor_id
 * @property string $name_en
 * @property string $name_ar
 * @property ?string $logo_path
 * @property ?string $website
 * @property ?string $notes
 * @property BrandRequestStatus $status
 * @property ?string $rejection_reason
 * @property ?string $reviewed_by_admin_id
 * @property ?Carbon $reviewed_at
 * @property ?string $brand_id
 */
class BrandRequest extends Model
{
    /** @use HasFactory<BrandRequestFactory> */
    use HasFactory, HasUuids;

    /** Public disk folder holding each request's logo: brand-requests/{id}/ */
    public const LOGO_DIRECTORY = 'brand-requests';

    protected $fillable = [
        'vendor_id',
        'name_en',
        'name_ar',
        'logo_path',
        'website',
        'notes',
        'status',
        'rejection_reason',
        'reviewed_by_admin_id',
        'reviewed_at',
        'brand_id',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'status' => BrandRequestStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by_admin_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', BrandRequestStatus::Pending->value);
    }

    public function isPending(): bool
    {
        return $this->status === BrandRequestStatus::Pending;
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    /**
     * The website only when it is a plain http(s) URL and therefore safe to use as an href.
     */
    public function linkableWebsite(): ?string
    {
        return preg_match('~^https?://~i', (string) $this->website) === 1 ? $this->website : null;
    }

    public function displayName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === 'ar'
            ? ($this->name_ar ?: $this->name_en)
            : ($this->name_en ?: $this->name_ar);
    }
}
