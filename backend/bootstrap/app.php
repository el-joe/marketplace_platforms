<?php

use App\Http\Middleware\AdminAuth;
use App\Http\Middleware\CarrierApiActive;
use App\Http\Middleware\CarrierApiAuth;
use App\Http\Middleware\CarrierPermission;
use App\Http\Middleware\CheckAdminPermission;
use App\Http\Middleware\ConvertAdminDateTimeInputs;
use App\Http\Middleware\DeliveryApiActive;
use App\Http\Middleware\DeliveryApiAuth;
use App\Http\Middleware\DeliveryAuth;
use App\Http\Middleware\DetectCountry;
use App\Http\Middleware\EnforceSellerAgreement;
use App\Http\Middleware\EnforceVendorCategoryContracts;
use App\Http\Middleware\GuestCartToken;
use App\Http\Middleware\MarketerApiActive;
use App\Http\Middleware\MarketerApiAuth;
use App\Http\Middleware\MarketerAuth;
use App\Http\Middleware\OptionalCustomerAuth;
use App\Http\Middleware\PosAuth;
use App\Http\Middleware\ResolveAppContext;
use App\Http\Middleware\ScopeAdminToAssignedVendor;
use App\Http\Middleware\SetApiLocale;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SetVendorLocale;
use App\Http\Middleware\ShippingCompanySupervisorAuth;
use App\Http\Middleware\SubdomainDetect;
use App\Http\Middleware\TravelAgencyAuth;
use App\Http\Middleware\TravelAgencyPermissionMiddleware;
use App\Http\Middleware\VendorActive;
use App\Http\Middleware\VendorApiActive;
use App\Http\Middleware\VendorApiAuth;
use App\Http\Middleware\VendorAuth;
use App\Http\Middleware\VendorDualAuth;
use App\Http\Middleware\VendorOnboarded;
use App\Http\Middleware\VendorPermissionMiddleware;
use App\Http\Middleware\VendorTokenAuth;
use App\Http\Middleware\VendorTypeMiddleware;
use App\Support\ApiLocale;
use App\Support\GuestRedirect;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        channels: __DIR__.'/../routes/channels.php',
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware(['api', SetApiLocale::class])
                ->prefix('api/customer')
                ->group(base_path('routes/api_customer.php'));

            // Public storefront routes (no auth) — deliberately outside /marketer/ prefix
            Route::middleware(['api', SetApiLocale::class])
                ->prefix('api/public')
                ->group(base_path('routes/api_public.php'));

            // Delivery Agent mobile API. SetApiLocale: opt-in `X-Locale: ar|en`.
            Route::middleware(['api', SetApiLocale::class])
                ->prefix('api/delivery')
                ->group(base_path('routes/api_delivery.php'));

            // Carrier (shipping company supervisor) API. SetApiLocale: opt-in `X-Locale: ar|en`.
            Route::middleware(['api', SetApiLocale::class])
                ->prefix('api/carrier')
                ->group(base_path('routes/api_carrier.php'));

            // Travel Agency API — authenticated travel agency actions. SetApiLocale: opt-in `X-Locale: ar|en`.
            Route::middleware(['api', SetApiLocale::class])
                ->prefix('api/travel-agency')
                ->group(base_path('routes/api_travel_agency.php'));

            // Partner / seller API — the only vendor-facing API (former /api/vendor merged in; the seller
            // routes apply UseVendorJwtGuard themselves). SetApiLocale: opt-in `X-Locale: ar|en`.
            Route::middleware(['api', SetApiLocale::class])
                ->prefix('api/partner')
                ->group(base_path('routes/api_partner.php'));

            // Marketer Flutter app API (marketer_api JWT guard)
            Route::middleware('api')
                ->prefix('api/marketer')
                ->group(base_path('routes/api_marketer.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // WebRTC SDP must keep its trailing CRLF, otherwise browsers reject it ("Invalid SDP line").
        $middleware->trimStrings(except: [
            fn ($request) => str_contains($request->path(), '/signal'),
        ]);

        $middleware->api(prepend: [
            HandleCors::class,
            ResolveAppContext::class,
        ]);

        $middleware->web(append: [
            SetLocale::class,
            SubdomainDetect::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'webhooks/payment/*',
        ]);

        // R4 (retest 2026-11-24): the framework default sends guests to route('login'), which does not
        // exist here, so a browser opening an API link (e.g. an old email button) got a 500 with a stack
        // trace. API requests never redirect (JSON 401, see withExceptions); panels go to their own login.
        $middleware->redirectGuestsTo(fn (Request $request): ?string => GuestRedirect::loginUrlFor($request));

        $middleware->alias([
            'auth.admin' => AdminAuth::class,
            'auth.optional' => OptionalCustomerAuth::class,
            'admin.permission' => CheckAdminPermission::class,
            'admin.timezone' => ConvertAdminDateTimeInputs::class,
            'admin.vendor.scope' => ScopeAdminToAssignedVendor::class,
            'vendor.auth' => VendorAuth::class,
            'vendor.active' => VendorActive::class,
            'vendor.onboarded' => VendorOnboarded::class,
            'vendor.locale' => SetVendorLocale::class,
            'vendor.can' => VendorPermissionMiddleware::class,
            'vendor.type' => VendorTypeMiddleware::class,
            'vendor.contracts.enforce' => EnforceVendorCategoryContracts::class,
            'vendor.agreement.enforce' => EnforceSellerAgreement::class,
            'auth.delivery' => DeliveryAuth::class,
            'delivery.api.auth' => DeliveryApiAuth::class,
            'delivery.api.active' => DeliveryApiActive::class,
            'auth.travel_agency' => TravelAgencyAuth::class,
            'travel_agency.can' => TravelAgencyPermissionMiddleware::class,
            'auth.carrier' => ShippingCompanySupervisorAuth::class,
            'carrier.api.auth' => CarrierApiAuth::class,
            'carrier.api.active' => CarrierApiActive::class,
            'carrier.permission' => CarrierPermission::class,
            'vendor.api.auth' => VendorApiAuth::class,
            'vendor.api.active' => VendorApiActive::class,
            'vendor.token.auth' => VendorTokenAuth::class,
            'vendor.dual.auth' => VendorDualAuth::class,
            'detect.country' => DetectCountry::class,
            'guest.cart.token' => GuestCartToken::class,
            'auth.marketer' => MarketerAuth::class,
            'marketer.api.auth' => MarketerApiAuth::class,
            'marketer.api.active' => MarketerApiActive::class,
            'auth.pos' => PosAuth::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // R4: anything under /api (or on the api.* host) always answers JSON, whatever the Accept header.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e): bool => GuestRedirect::isApiRequest($request) || $request->expectsJson()
        );

        // R4 safety net: a guest with nowhere to be redirected gets a JSON 401, never route('login') → 500.
        // (JSON requests keep the framework's own {"message":"Unauthenticated."} 401.)
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (GuestRedirect::isApiRequest($request) || $request->expectsJson() || $e->redirectTo($request) !== null) {
                return null;
            }

            return response()->json(['message' => $e->getMessage()], 401);
        });

        // Mobile apps that send `X-Locale` get the framework's JSON 401 in their language (same shape/status).
        // Without the header the framework's own English {"message":"Unauthenticated."} is left untouched.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (! ApiLocale::requested() || $e->getMessage() !== 'Unauthenticated.'
                || ! (GuestRedirect::isApiRequest($request) || $request->expectsJson())) {
                return null;
            }

            return response()->json(['message' => ApiLocale::trans('api.unauthenticated')], 401);
        });

        // Tampered / expired WhatsApp accept-reject links: friendly page instead of a bare 403.
        $exceptions->render(function (InvalidSignatureException $e, Request $request) {
            if (str_starts_with((string) $request->route()?->getName(), 'marketer.invitations.whatsapp.')) {
                return response()->view('marketer.invitations.whatsapp', ['expiredLink' => true], 403);
            }
        });

        // A short reference for every reported error: shown on the generic error page and written to the
        // log (Context is appended to every log entry), so a user can quote it and support can find the trace.
        $exceptions->report(function (Throwable $e): void {
            Context::add('error_ref', strtoupper(Str::random(8)));
        });

        // Database errors carry the SQL, bound values (e.g. password hashes) and schema names. JSON/AJAX
        // callers (admin, portal, partner, marketer, APIs) get a generic localized message instead; the
        // exception is still reported to the log by the default reporter. Only a local debug box sees details.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->expectsJson() || (config('app.debug') && app()->isLocal())) {
                return null;
            }

            for ($cause = $e; $cause !== null; $cause = $cause->getPrevious()) {
                if ($cause instanceof QueryException || $cause instanceof PDOException) {
                    return response()->json([
                        'success' => false,
                        'message' => __('common.exceptions.server_error'),
                    ], 500);
                }
            }

            return null;
        });
    })->create();
