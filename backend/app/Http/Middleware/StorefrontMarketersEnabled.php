<?php

namespace App\Http\Middleware;

use App\Models\Marketer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** 404s customer-facing marketer (celebrity) routes while Admin → Settings → General hides them. */
class StorefrontMarketersEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Marketer::storefrontEnabled(), 404);

        return $next($request);
    }
}
