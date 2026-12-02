<?php

namespace App\Services\Ai;

use App\Models\AiModelPrice;
use App\Services\Ai\Data\AiResult;
use Illuminate\Support\Facades\Cache;

/** USD cost (in micros, 1 USD = 1,000,000) of one provider call from the editable ai_model_prices list. */
class AiCostCalculator
{
    public function microsFor(AiResult $result): int
    {
        $price = $this->priceFor($result->model);

        $uncached = max(0, $result->inputTokens - $result->cachedTokens);
        $usd = ($uncached * $price['input']
            + $result->cachedTokens * $price['cached']
            + $result->outputTokens * $price['output']
            + $result->imageInputTokens * $price['image_input']
            + $result->imageOutputTokens * $price['image_output']) / 1_000_000;

        return (int) round($usd * 1_000_000);
    }

    /** @return array{input: float, cached: float, output: float, image_input: float, image_output: float} */
    public function priceFor(string $model): array
    {
        $rows = Cache::remember('ai:model_prices', 600, fn () => AiModelPrice::all()->keyBy('model')->map(fn (AiModelPrice $p) => [
            'input' => $p->input_per_m,
            'cached' => $p->cached_input_per_m,
            'output' => $p->output_per_m,
            'image_input' => $p->image_input_per_m,
            'image_output' => $p->image_output_per_m,
        ])->all());

        // Dated snapshots (e.g. gpt-6-luna-2026-10-01) fall back to their base model price.
        $base = preg_replace('/-\d{4}-\d{2}-\d{2}$/', '', $model);
        $price = $rows[$model] ?? $rows[$base] ?? config('ai.prices.'.$model) ?? config('ai.prices.'.$base) ?? [];

        return [
            'input' => (float) ($price['input'] ?? 0),
            'cached' => (float) ($price['cached'] ?? ($price['input'] ?? 0)),
            'output' => (float) ($price['output'] ?? 0),
            'image_input' => (float) ($price['image_input'] ?? 0),
            'image_output' => (float) ($price['image_output'] ?? 0),
        ];
    }
}
