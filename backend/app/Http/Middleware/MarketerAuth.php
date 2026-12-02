<?php

namespace App\Http\Middleware;

use App\Support\ApiLocale;
use App\Support\GuestRedirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MarketerAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->guard('marketer')->check()) {
            if ($request->expectsJson() || GuestRedirect::isApiRequest($request)) {
                return response()->json(['success' => false, 'message' => ApiLocale::trans('api.unauthenticated')], 401);
            }

            return redirect()->route('marketer.login');
        }

        $marketerAdmin = auth()->guard('marketer')->user();

        if (! $marketerAdmin->is_active) {
            auth()->guard('marketer')->logout();

            return redirect()->route('marketer.login')
                ->withErrors(['email' => 'حسابك غير مفعّل. تواصل مع الدعم.']);
        }

        $marketer = $marketerAdmin->marketer;

        if (in_array($marketer->global_status?->value, ['suspended', 'blacklisted'], true)) {
            auth()->guard('marketer')->logout();

            return redirect()->route('marketer.login')
                ->withErrors(['email' => 'تم تعليق حسابك. تواصل مع الدعم.']);
        }

        if ($marketer->global_status?->value === 'pending') {
            // Allow access to a pending page only, or show a banner — do not hard-logout
            $request->attributes->set('marketer_pending', true);
        }

        if ($marketer->needsOnboarding()
            && ! $request->routeIs('marketer.onboarding.*', 'marketer.logout')) {
            if ($request->expectsJson() || GuestRedirect::isApiRequest($request)) {
                return response()->json(['success' => false, 'message' => ApiLocale::trans('api.onboarding_required')], 403);
            }

            return redirect()->route('marketer.onboarding.index');
        }

        return $next($request);
    }
}
