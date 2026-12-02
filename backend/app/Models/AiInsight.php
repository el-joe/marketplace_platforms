<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Nawy AI (ai_insights). See migration 2026_12_02_300100_create_ai_platform_tables. */
class AiInsight extends Model
{
    use HasUuids;

    protected $table = 'ai_insights';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['metrics' => 'array', 'insights' => 'array', 'period_start' => 'date', 'period_end' => 'date', 'read_at' => 'datetime'];
    }
}
