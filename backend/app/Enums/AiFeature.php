<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/**
 * Nawy AI features. Each one has an Admin → Settings switch (`ai_feature_{value}`, config `ai.features.{value}`)
 * and is metered separately in ai_usage_events.feature.
 */
enum AiFeature: string
{
    use EnumHelpers;

    case Writing = 'writing';
    case Translate = 'translate';
    case ImageSearch = 'image_search';
    case Assistant = 'assistant';
    case Categorise = 'categorise';
    case Pricing = 'pricing';
    case Insights = 'insights';
    case Tryon = 'tryon';

    public function isEnabled(): bool
    {
        return (bool) config('ai.enabled', true) && (bool) config('ai.features.'.$this->value, true);
    }

    /** Whether visitors who are not signed in may use it (storefront features only). */
    public function allowsGuests(): bool
    {
        return (bool) config('ai.guests.'.$this->value, false);
    }

    public function label(): string
    {
        return __('ai.features.'.$this->value);
    }
}
