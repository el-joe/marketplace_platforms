<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Nawy AI (image_search_queries). See migration 2026_12_02_300100_create_ai_platform_tables. */
class ImageSearchQuery extends Model
{
    use HasUuids;

    protected $table = 'image_search_queries';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [];
    }
}
