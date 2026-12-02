<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\Setting;
use App\Services\SettingsService;
use App\Support\ServiceSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Lets a module page (Payment Gateways, Shipping Settings, …) show and save one App\Support\ServiceSettings
 * group in place of Settings → Integrations. The values stay the same `integrations` settings rows, validated
 * and saved by SettingsService exactly as before (secrets encrypted, blank secret = keep current value).
 */
trait ManagesServiceSettingsGroup
{
    /** @return Collection<int, Setting> the group's settings rows, in definition order */
    protected function serviceSettingsGroup(string $group): Collection
    {
        $keys = ServiceSettings::keys($group);

        return Setting::whereIn('key', $keys)->get()
            ->sortBy(fn (Setting $setting) => array_search($setting->key, $keys, true))
            ->values();
    }

    protected function saveServiceSettingsGroup(Request $request, SettingsService $settingsService, string $group): JsonResponse
    {
        $data = array_intersect_key(
            (array) $request->input('settings', []),
            array_flip(ServiceSettings::keys($group))
        );

        $errors = $settingsService->validateGroup('integrations', $data);
        if ($errors !== []) {
            return response()->json(['message' => __('admin.service_credentials.invalid'), 'errors' => $errors], 422);
        }

        $settingsService->saveGroup('integrations', $data, auth('admin')->user());

        return response()->json(['message' => __('admin.service_credentials.saved')]);
    }
}
