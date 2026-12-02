<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Nawy AI (ai_model_prices). See migration 2026_12_02_300100_create_ai_platform_tables. */
class AiModelPrice extends Model
{
    use HasUuids;

    protected $table = 'ai_model_prices';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['input_per_m' => 'float', 'cached_input_per_m' => 'float', 'output_per_m' => 'float', 'image_input_per_m' => 'float', 'image_output_per_m' => 'float'];
    }

    /**
     * Dropdown options for an `ai_model_*` setting (Settings → Integrations → AI): the models in this price
     * list that fit the setting's job — embeddings, image edit/generation, moderation, or text/vision for the rest.
     * The model id is both value and label; a value saved earlier stays selectable via the field partial.
     *
     * @return array<string, string>
     */
    public static function optionsForSetting(string $settingKey): array
    {
        $kind = match ($settingKey) {
            'ai_model_embedding' => 'embedding',
            'ai_model_image_edit' => 'image',
            'ai_model_moderation' => 'moderation',
            default => 'text',
        };

        return static::query()->orderBy('model')->pluck('model')
            ->filter(fn (string $model) => match ($kind) {
                'embedding' => str_contains($model, 'embedding'),
                'image' => str_starts_with($model, 'gpt-image'),
                'moderation' => str_contains($model, 'moderation'),
                default => ! str_contains($model, 'embedding') && ! str_starts_with($model, 'gpt-image') && ! str_contains($model, 'moderation'),
            })
            ->mapWithKeys(fn (string $model) => [$model => $model])
            ->all();
    }
}
