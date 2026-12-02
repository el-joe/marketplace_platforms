<?php

namespace App\Http\Controllers\Api;

use App\Enums\ClassifiedListingStatus;
use App\Http\Controllers\Controller;
use App\Models\PlatformPromoLink;
use App\Services\ProductLink\ClassifiedShareLinkService;
use App\Services\ProductLink\PlatformPromoAttributionService;
use App\Services\ProductLink\PlatformPromoLinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Opened by the storefront pages /c/{token} (M2-22 classified barcode) and /n/{token} (M2-20 Nawy promotion link):
 * records the scan / click for the visitor's session, then redirects (or returns the destination as JSON).
 */
class ShareLinkTrackingController extends Controller
{
    public function classified(string $token, Request $request, ClassifiedShareLinkService $links): RedirectResponse|JsonResponse
    {
        $listing = $links->resolve(strtolower($token));
        if (! $listing) {
            return $this->respond($request, $this->home(), false);
        }

        $links->recordScan($listing, $this->sessionId($request), (string) $request->query('c', 'link'));

        $live = $listing->status === ClassifiedListingStatus::Active && ! $listing->isExpired();

        return $this->respond($request, $live ? $links->destinationFor($listing) : $this->home().'/classified', true);
    }

    public function platform(string $token, Request $request, PlatformPromoLinkService $links, PlatformPromoAttributionService $attribution): RedirectResponse|JsonResponse
    {
        $link = PlatformPromoLink::query()->with(['listing.productVariant.product', 'vendor'])->where('token', strtolower($token))->first();
        if (! $link) {
            return $this->respond($request, $this->home(), false);
        }

        $sessionId = $this->sessionId($request);
        if ($sessionId) {
            $attribution->recordClick($link, $sessionId, (string) $request->query('c', 'link'));
        }

        return $this->respond($request, $links->destinationFor($link), $link->isLive());
    }

    private function sessionId(Request $request): ?string
    {
        $id = $request->header('X-Session-Id') ?? $request->query('session_id') ?? $request->cookie('session_id');

        return is_string($id) && $id !== '' ? substr($id, 0, 100) : null;
    }

    private function home(): string
    {
        return rtrim((string) config('app.frontend_url', config('app.url')), '/');
    }

    private function respond(Request $request, string $destination, bool $tracked): RedirectResponse|JsonResponse
    {
        return $request->wantsJson()
            ? response()->json(['destination' => $destination, 'tracked' => $tracked])
            : redirect($destination);
    }
}
