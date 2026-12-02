<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Nawy AI (assistant_conversations). See migration 2026_12_02_300100_create_ai_platform_tables. */
class AssistantConversation extends Model
{
    use HasUuids;

    protected $table = 'assistant_conversations';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['had_zero_results' => 'boolean', 'last_message_at' => 'datetime'];
    }
}
