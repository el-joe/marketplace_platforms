<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * M2-02: a marketer challenge (tiered rewards) for one country and period. See MarketerChallengeService.
 */
class MarketerChallenge extends Model
{
    use HasUuids;

    public const STATUSES = ['draft', 'active', 'settled', 'cancelled'];

    protected $fillable = [
        'country_id', 'currency', 'name_ar', 'name_en', 'description_ar', 'description_en', 'starts_at', 'ends_at',
        'marketer_types', 'category_scope_mode', 'category_ids', 'status', 'settle_after_at', 'settled_at',
        'max_award_per_marketer', 'created_by_admin_id',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'settle_after_at' => 'datetime',
        'settled_at' => 'datetime',
        'marketer_types' => 'array',
        'category_ids' => 'array',
        'max_award_per_marketer' => 'decimal:2',
    ];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function tiers(): HasMany
    {
        return $this->hasMany(MarketerChallengeTier::class)->orderBy('category_id')->orderBy('from_units');
    }

    public function awards(): HasMany
    {
        return $this->hasMany(MarketerChallengeAward::class);
    }

    /** draft | scheduled | running | evaluating (ended, waiting for settlement) | settled | cancelled */
    public function phase(): string
    {
        return match (true) {
            in_array($this->status, ['draft', 'settled', 'cancelled'], true) => $this->status,
            $this->starts_at->isFuture() => 'scheduled',
            $this->ends_at->isFuture() => 'running',
            default => 'evaluating',
        };
    }

    public function isDueForSettlement(): bool
    {
        return $this->status === 'active' && $this->settle_after_at !== null && $this->settle_after_at->isPast();
    }
}
