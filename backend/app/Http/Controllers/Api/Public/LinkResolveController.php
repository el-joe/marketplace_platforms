<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Api\ProductLinkTrackingController;
use App\Http\Controllers\Api\ReferralTrackingController;
use App\Http\Controllers\Api\ShareLinkTrackingController;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\ProductLink\ClassifiedShareLinkService;
use App\Services\ProductLink\PlatformPromoAttributionService;
use App\Services\ProductLink\PlatformPromoLinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * GET /api/public/v1/links/resolve?type=r|s|n|c&code=…&session_id=…&c=link|qr
 *
 * The mobile apps' version of the storefront short-link pages (/r/{code}, /s/{token}, /n/{token}, /c/{token}).
 * It runs the SAME tracking actions as the redirect routes (api/r, api/s, api/n, api/cl) in their JSON mode, so the
 * visit is recorded exactly once and in exactly the same way, then turns the destination URL into an in-app target.
 */
class LinkResolveController extends Controller
{
    public function resolve(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['r', 's', 'n', 'c'])],
            'code' => ['required', 'string', 'max:100'],
            'session_id' => ['nullable', 'string', 'max:100'],
            'c' => ['nullable', Rule::in(['link', 'qr'])],
        ]);

        $tracking = $this->trackingRequest($request, $data);
        $code = $data['code'];

        $response = match ($data['type']) {
            'r' => app(ReferralTrackingController::class)->track($code, $tracking),
            's' => app(ProductLinkTrackingController::class)->track($code, $tracking),
            'c' => app(ShareLinkTrackingController::class)->classified($code, $tracking, app(ClassifiedShareLinkService::class)),
            'n' => app(ShareLinkTrackingController::class)->platform($code, $tracking, app(PlatformPromoLinkService::class), app(PlatformPromoAttributionService::class)),
        };

        $payload = $response instanceof JsonResponse ? $response->getData(true) : [];
        $destination = (string) ($payload['destination'] ?? $this->frontendUrl());
        $tracked = (bool) ($payload['attributed'] ?? $payload['tracked'] ?? false);

        return ApiResponse::success([...$this->target($destination), 'tracked' => $tracked]);
    }

    /**
     * A JSON-mode copy of the request for the tracking actions: same session id (header or query), same channel.
     *
     * @param  array<string, mixed>  $data
     */
    private function trackingRequest(Request $request, array $data): Request
    {
        $query = array_filter([
            'session_id' => $data['session_id'] ?? null,
            'c' => $data['c'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        $tracking = Request::create('/', 'GET', $query);
        $tracking->headers->set('Accept', 'application/json');
        if ($request->hasHeader('X-Session-Id')) {
            $tracking->headers->set('X-Session-Id', (string) $request->header('X-Session-Id'));
        }

        return $tracking;
    }

    /**
     * Storefront destination URL → {type, id|slug, path, url, query}.
     *
     * @return array<string, mixed>
     */
    private function target(string $destination): array
    {
        $parts = parse_url($destination) ?: [];
        $path = '/'.trim((string) ($parts['path'] ?? ''), '/');
        parse_str((string) ($parts['query'] ?? ''), $query);
        $segments = array_values(array_filter(explode('/', $path), fn ($s) => $s !== ''));

        [$type, $key, $value] = match (true) {
            ($segments[0] ?? null) === 'products' && isset($segments[1]) => ['product', 'slug', $segments[1]],
            ($segments[0] ?? null) === 'classified' && ($segments[1] ?? null) === 'find' && isset($segments[2]) => ['classified', 'slug', $segments[2]],
            ($segments[0] ?? null) === 'classified' => ['classifieds', null, null],
            ($segments[0] ?? null) === 'flights' && ($segments[1] ?? null) === 'packages' && isset($segments[2]) => ['travel', 'slug', $segments[2]],
            ($segments[0] ?? null) === 'seller' && isset($segments[1]) => ['seller', 'id', $segments[1]],
            default => ['home', null, null],
        };

        return array_filter([
            'type' => $type,
            'id' => $key === 'id' ? $value : null,
            'slug' => $key === 'slug' ? $value : null,
            'path' => $path.(empty($query) ? '' : '?'.http_build_query($query)),
            'url' => $destination,
            'query' => (object) $query,
        ], fn ($v) => $v !== null);
    }

    private function frontendUrl(): string
    {
        return rtrim((string) config('app.frontend_url', config('app.url')), '/');
    }
}
