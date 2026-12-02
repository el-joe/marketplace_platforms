<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * The seller routes of the partner API (/api/partner/v1, the block in
 * routes/api_partner.php that came from the former /api/vendor API) use
 * controllers and helpers (QrCodeController, AiAssistController, vendor
 * timezone helpers, the vendor.auth/active/onboarded middleware) that read the
 * "vendor" guard by name. That guard is session-based because it also drives
 * the web partner panel, so token requests would otherwise fail with
 * "SessionGuard::setTTL does not exist".
 *
 * For those routes only, this rebinds the "vendor" guard to the same JWT
 * driver/provider as "vendor_api" (the partner-app guard). The web partner
 * panel and the partner-app routes never pass through this middleware, so the
 * session login and vendor_api auth (JWT or static `vnd_` tokens) are
 * unchanged. One JWT works on both sets of routes because both guards resolve
 * VendorAdmin through the vendor_admins provider.
 */
class UseVendorJwtGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        config(['auth.guards.vendor' => config('auth.guards.vendor_api')]);
        Auth::forgetGuards();
        Auth::shouldUse('vendor');

        return $next($request);
    }
}
