<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Nawy AI (ai_usage_events). See migration 2026_12_02_300100_create_ai_platform_tables. */
class AiUsageEvent extends Model
{
    use HasUuids;

    protected $table = 'ai_usage_events';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
