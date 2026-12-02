<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Nawy AI (category_embeddings). See migration 2026_12_02_300100_create_ai_platform_tables. */
class CategoryEmbedding extends Model
{
    use HasUuids;

    protected $table = 'category_embeddings';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [];
    }
}
