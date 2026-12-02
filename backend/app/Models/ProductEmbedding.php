<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Nawy AI (product_embeddings). See migration 2026_12_02_300100_create_ai_platform_tables. */
class ProductEmbedding extends Model
{
    use HasUuids;

    protected $table = 'product_embeddings';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['caption_json' => 'array', 'indexed_at' => 'datetime'];
    }
}
