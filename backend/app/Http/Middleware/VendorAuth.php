<?php

namespace App\Http\Middleware;

use App\Support\ApiLocale;
use App\Support\GuestRedirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VendorAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::guard('vendor')->check()) {
            if ($request->expectsJson() || GuestRedirect::isApiRequest($request)) {
                return response()->json(['success' => false, 'message' => ApiLocale::trans('api.unauthenticated')], 401);
            }

            return redirect()->route('partner.login');
        }

        return $next($request);
    }
}
