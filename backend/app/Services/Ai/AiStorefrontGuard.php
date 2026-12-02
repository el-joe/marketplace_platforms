<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;
use App\Models\Country;
use App\Services\Ai\Data\AiActor;
use App\Services\Ai\Exceptions\AiUnavailableException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Storefront access rules for AI features: feature switch + budget, guest access setting, and a per-day limit per
 * customer (or per guest device / IP). Limits are counted only for successful uses (see hit()).
 */
class AiStorefrontGuard
{
    public function __construct(private readonly AiGateway $gateway) {}

    public function actor(Request $request, Country $country, AiFeature $feature): AiActor
    {
        $this->gateway->ensureAvailable($feature);

        $customer = auth('customer')->user();
        if (! $customer && ! $feature->allowsGuests()) {
            throw new AiUnavailableException(AiUnavailableException::LOGIN_REQUIRED);
        }

        $actor = AiActor::storefront($customer, $customer ? null : $this->guestKey($request), $country->id);

        $limit = $this->dailyLimit($feature);
        if ($limit > 0 && (int) Cache::get($this->counterKey($feature, $actor), 0) >= $limit) {
            throw new AiUnavailableException(AiUnavailableException::LIMIT);
        }

        return $actor;
    }

    /** Counts one successful use toward today's limit. */
    public function hit(AiFeature $feature, AiActor $actor): void
    {
        $key = $this->counterKey($feature, $actor);
        Cache::add($key, 0, now()->endOfDay());
        Cache::increment($key);
    }

    /** Stable guest identity: the storefront device id header, else the guest cart token, else the IP. */
    public function guestKey(Request $request): string
    {
        $device = (string) ($request->header('X-Device-Id') ?: $request->header('X-Cart-Token') ?: '');

        return $device !== '' ? 'device:'.substr($device, 0, 100) : 'ip:'.$request->ip();
    }

    private function dailyLimit(AiFeature $feature): int
    {
        return (int) match ($feature) {
            AiFeature::ImageSearch => config('ai.limits.image_search_daily_per_actor', 30),
            AiFeature::Assistant => config('ai.limits.assistant_daily_per_actor', 50),
            // Try-on is limited by TryOnService from the session table (failed try-ons do not count).
            default => 0,
        };
    }

    private function counterKey(AiFeature $feature, AiActor $actor): string
    {
        return 'ai:daily:'.$feature->value.':'.now()->toDateString().':'.hash('sha256', $actor->key());
    }
}
