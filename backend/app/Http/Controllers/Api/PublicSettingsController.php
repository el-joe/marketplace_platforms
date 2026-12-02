<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class PublicSettingsController extends Controller
{
    public function index(): JsonResponse
    {
        // Cache a plain array: a cached Collection comes back as
        // __PHP_Incomplete_Class when the cache store does not allow object
        // unserialisation, which broke this endpoint for every client.
        $settings = Cache::remember('settings:public:v2', 300, function () {
            return Setting::where('is_public', true)->pluck('value', 'key')->all();
        });

        // The Google Maps key (Admin → Settings → Integrations → Maps & media) is a browser/mobile key the web
        // storefront already embeds in its pages; apps need it at runtime for their maps. Nothing else secret.
        $settings['google_maps_api_key'] = config('services.google.maps_key') ?: null;

        return response()->json(['success' => true, 'data' => $settings]);
    }
}
