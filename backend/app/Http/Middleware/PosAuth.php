<?php

namespace App\Http\Middleware;

use App\Models\Store;
use App\Support\GuestRedirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * M1-02: the in-store cashier panel (pos. subdomain). Requires a signed-in active store_staff member and, except on
 * the store picker, a chosen store the member is assigned to (kept in the session). Shares $posStore with views.
 */
class PosAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = auth()->guard('store_staff');
        if (! $guard->check()) {
            if ($request->expectsJson() || GuestRedirect::isApiRequest($request)) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('pos.login');
        }

        $staff = $guard->user();
        if (! $staff->isActive()) {
            $guard->logout();

            return redirect()->route('pos.login')->withErrors(['phone' => __('pos.auth.suspended')]);
        }

        if ($staff->locale && ! $request->session()->has('locale_override')) {
            app()->setLocale($staff->locale);
        }

        $store = null;
        if ($storeId = $request->session()->get('pos_store_id')) {
            $store = $staff->stores()->where('stores.id', $storeId)->where('is_active', true)->with('country')->first();
        }

        if (! $store && ! $request->routeIs('pos.stores.*', 'pos.logout')) {
            $request->session()->forget('pos_store_id');

            return $request->expectsJson()
                ? response()->json(['message' => __('pos.errors.choose_store')], 409)
                : redirect()->route('pos.stores.select');
        }

        $request->attributes->set('pos_store', $store);
        view()->share('posStore', $store);
        view()->share('posStaff', $staff);

        return $next($request);
    }

    public static function store(Request $request): Store
    {
        return $request->attributes->get('pos_store');
    }
}
