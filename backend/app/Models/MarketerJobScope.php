<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * M2-29: section scope mode of a marketer job for one category type (see App\Support\Scope\ScopeMatcher modes).
 */
class MarketerJobScope extends Model
{
    use HasUuids;

    public const CATEGORY_TYPES = ['product', 'classified', 'travel'];

    protected $fillable = [
        'marketer_job_id',
        'category_type',
        'mode',
    ];

    public function marketerJob(): BelongsTo
    {
        return $this->belongsTo(MarketerJob::class);
    }
}
