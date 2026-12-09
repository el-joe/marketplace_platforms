<?php

use App\Http\Controllers\Api\Public\AdPopupController;
use App\Http\Controllers\Api\Public\FooterController;
use App\Http\Controllers\Api\Public\LinkResolveController;
use App\Http\Controllers\Api\Public\MarketerProfileController;
use App\Http\Controllers\Api\Public\PagePreviewController;
use App\Http\Controllers\Api\Public\SellerController;
use App\Http\Controllers\Api\PublicSettingsController;
use App\Http\Controllers\Customer\LiveStreamController as PublicLiveStreamController;
use App\Http\Middleware\StorefrontMarketersEnabled;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public API Routes — /api/public/v1/...
| No auth guard — these endpoints are fully public / unauthenticated.
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function (): void {

    // ── Live Streams (public — no auth) ──────────────────────────────────────
    Route::prefix('streams')->name('public.streams.')->group(function () {
        Route::get('/', [PublicLiveStreamController::class, 'index'])->name('index');
        Route::get('/{stream}', [PublicLiveStreamController::class, 'show'])->name('show');

        // Mutation endpoints — throttled to prevent abuse
        Route::middleware('throttle:30,1')->group(function () {
            Route::post('/{stream}/comments', [PublicLiveStreamController::class, 'comment'])->name('comment');
            Route::post('/{stream}/like', [PublicLiveStreamController::class, 'like'])->name('like');
        });

        // Signal — high frequency during WebRTC negotiation; generous limit
        Route::middleware('throttle:240,1')->group(function () {
            Route::post('/{stream}/signal', [PublicLiveStreamController::class, 'signal'])->name('signal');
        });
    });

    // ── Public settings (consumed by Flutter apps) ──────────────────────────────
    Route::get('settings', [PublicSettingsController::class, 'index'])
        ->name('public.settings')
        ->middleware('throttle:60,1');

    // ── Page Builder v2: signed storefront preview of any page (draft included). The link is
    //    created by admin `page-builder/pages/{page}/preview-url`, expires after 30 minutes and is
    //    never cached. `hidden=1` (signed) also returns disabled sections. ─────────────────────
    Route::get('page-preview/{page}', [PagePreviewController::class, 'show'])
        ->name('public.page-preview')
        ->middleware('throttle:public-content');

    // ── Public footer (categories + footer settings, cached) ────────────────────
    Route::get('footer', [FooterController::class, 'index'])
        ->name('public.footer')
        ->middleware('throttle:public-content');

    // ── Marketer public profile (country-scoped — controller reads the
    //    resolved country from `detect.country` to filter/localize results) ──
    Route::prefix('{country}')->middleware('detect.country')->group(function (): void {
        // Footer with the resolved country's static pages (About, Terms, Contact, ...)
        Route::get('footer', [FooterController::class, 'index'])
            ->name('public.country.footer')
            ->middleware('throttle:public-content');

        // Nawi Ads popup — only bookings made for the resolved country
        Route::get('active-popup', [AdPopupController::class, 'show'])
            ->name('public.active-popup')
            ->middleware('throttle:public-content');

        Route::get('marketers', [MarketerProfileController::class, 'index'])
            ->name('public.marketers.index')
            ->middleware(['throttle:60,1', StorefrontMarketersEnabled::class]);

        Route::get('marketers/{slug}', [MarketerProfileController::class, 'show'])
            ->name('public.marketers.show')
            ->middleware(['throttle:60,1', StorefrontMarketersEnabled::class]);
    });

    // ── App short-link resolver (/r, /s, /n, /c): records the visit through the same
    //    tracking actions as api/r|s|n|cl, returns the in-app target as JSON ──────
    Route::get('links/resolve', [LinkResolveController::class, 'resolve'])
        ->name('public.links.resolve')
        ->middleware('throttle:60,1');

    // ── Public seller profile (ratings & reviews) ────────────────────────────
    Route::get('sellers/{sellerId}', [SellerController::class, 'show'])
        ->name('public.sellers.show')
        ->middleware('throttle:60,1');
});
