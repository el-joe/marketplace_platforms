<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Nawy AI (assistant_messages). See migration 2026_12_02_300100_create_ai_platform_tables. */
class AssistantMessage extends Model
{
    use HasUuids;

    protected $table = 'assistant_messages';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['items' => 'array', 'meta' => 'array', 'created_at' => 'datetime'];
    }
}
