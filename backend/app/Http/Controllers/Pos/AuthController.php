<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Models\StoreStaff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** M1-02: cashier sign-in (phone + password) and store selection on the pos. subdomain. */
class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 900;

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('store_staff')->check()) {
            return redirect()->route('pos.home');
        }

        return view('pos.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string'],
        ]);

        $digits = preg_replace('/\D/', '', (string) $request->input('phone'));
        $phone = '+'.(str_starts_with($digits, '00') ? substr($digits, 2) : $digits);
        $throttleKey = 'pos-login:'.Str::lower($phone).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages(['phone' => __('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)])]);
        }

        if (! Auth::guard('store_staff')->attempt(['phone' => $phone, 'password' => $request->input('password'), 'status' => 'active'], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            throw ValidationException::withMessages(['phone' => __('pos.auth.invalid')]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        /** @var StoreStaff $staff */
        $staff = Auth::guard('store_staff')->user();
        $staff->forceFill(['last_login_at' => now()])->save();

        $stores = $staff->stores()->where('is_active', true)->pluck('stores.id');
        if ($stores->count() === 1) {
            $request->session()->put('pos_store_id', $stores->first());

            return redirect()->route('pos.home');
        }

        return redirect()->route('pos.stores.select');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('store_staff')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('pos.login');
    }

    public function selectStore(Request $request): View
    {
        /** @var StoreStaff $staff */
        $staff = Auth::guard('store_staff')->user();

        return view('pos.auth.stores', ['stores' => $staff->stores()->where('is_active', true)->with('country')->orderBy('name_en')->get()]);
    }

    public function chooseStore(Request $request): RedirectResponse
    {
        /** @var StoreStaff $staff */
        $staff = Auth::guard('store_staff')->user();
        $store = $staff->stores()->where('is_active', true)->where('stores.id', (string) $request->input('store_id'))->firstOrFail();
        $request->session()->put('pos_store_id', $store->id);
        $request->session()->forget('pos_customer');

        return redirect()->route('pos.home');
    }
}
