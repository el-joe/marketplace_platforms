<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * M2-02: a marketer shown in the storefront "Featured marketers" block of a country (challenge reward or manual).
 */
class HomepageFeaturedMarketer extends Model
{
    use HasUuids;

    protected $fillable = ['country_id', 'marketer_id', 'starts_at', 'ends_at', 'source_type', 'source_id', 'is_active'];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function marketer(): BelongsTo
    {
        return $this->belongsTo(Marketer::class);
    }

    public function scopeLive(Builder $query, ?string $countryId = null): Builder
    {
        return $query->where('is_active', true)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())
            ->when($countryId, fn ($q) => $q->where('country_id', $countryId));
    }
}
