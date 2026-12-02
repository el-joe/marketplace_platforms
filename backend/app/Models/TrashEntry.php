<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * M2-25: one soft-deleted item in the admin trash bin (see App\Services\Trash\TrashRegistry for the whitelist).
 */
class TrashEntry extends Model
{
    use HasUuids;

    public const RISK_SAFE = 'safe';

    public const RISK_CAUTION = 'caution';

    protected $fillable = [
        'trashable_type',
        'trashable_id',
        'type_key',
        'label',
        'country_id',
        'risk_class',
        'deleted_by_type',
        'deleted_by_id',
        'deleted_by_name',
        'deleted_at',
        'purge_after',
        'restored_at',
        'restored_by_id',
        'purged_at',
        'purge_skipped_reason',
        'snapshot',
    ];

    protected function casts(): array
    {
        return [
            'deleted_at' => 'datetime',
            'purge_after' => 'datetime',
            'restored_at' => 'datetime',
            'purged_at' => 'datetime',
            'snapshot' => 'array',
        ];
    }

    /** Still in the trash: neither restored nor purged. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('restored_at')->whereNull('purged_at');
    }

    public function isOpen(): bool
    {
        return $this->restored_at === null && $this->purged_at === null;
    }

    public function isCaution(): bool
    {
        return $this->risk_class === self::RISK_CAUTION;
    }

    /** Whole days left before the purge (null = kept forever / never purged). */
    public function daysLeft(): ?int
    {
        if ($this->purge_after === null || $this->isCaution()) {
            return null;
        }

        return max(0, (int) ceil(now()->diffInHours($this->purge_after, false) / 24));
    }

    /** The trashed model itself (soft-deleted, so read with trashed rows). */
    public function trashable(): ?Model
    {
        $class = $this->trashable_type;
        if (! class_exists($class)) {
            return null;
        }

        return $class::withTrashed()->find($this->trashable_id);
    }
}
