<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets an API client choose the language of server-side strings (messages,
 * validation errors, single-locale labels such as country names).
 *
 * The client opts in with an explicit `X-Locale: ar|en` header (the customer
 * mobile app sends it). Without that header nothing changes: the application
 * default locale is kept, exactly as before. `Accept-Language` is deliberately
 * NOT used here, because browsers add it to every request on their own and the
 * web storefront relies on the current default-locale behaviour.
 */
class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = strtolower(trim((string) $request->header('X-Locale', '')));

        if ($locale !== '' && in_array($locale, config('app.available_locales', ['ar', 'en']), true)) {
            App::setLocale($locale);
            Carbon::setLocale($locale);
        }

        return $next($request);
    }
}
