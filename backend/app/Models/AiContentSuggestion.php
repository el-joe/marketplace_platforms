<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Nawy AI (ai_content_suggestions). See migration 2026_12_02_300100_create_ai_platform_tables. */
class AiContentSuggestion extends Model
{
    use HasUuids;

    protected $table = 'ai_content_suggestions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [];
    }
}
