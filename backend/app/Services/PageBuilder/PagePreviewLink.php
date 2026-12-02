<?php

namespace App\Services\PageBuilder;

use App\Models\Page;
use App\Support\StorefrontUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Signed storefront preview links (SPEC §7): valid for 30 minutes, page-specific, no login.
 * The signature is relative (path + query), so it survives the storefront calling the API through
 * another host name. `device` and `lang` are free parameters; everything else is signed.
 */
class PagePreviewLink
{
    public const ROUTE = 'public.page-preview';

    public const TTL_MINUTES = 30;

    /** Query parameters the storefront may change without invalidating the signature. */
    public const UNSIGNED = ['device', 'lang'];

    /**
     * @return array{api_url: string, api_path: string, storefront_url: string, query: array<string, string>, expires_at: string, hidden: bool, device: string, lang: string}
     */
    public function make(Page $page, bool $includeHidden = true, string $device = 'desktop', string $lang = 'en'): array
    {
        $expiresAt = now()->addMinutes(self::TTL_MINUTES);
        $parameters = ['page' => $page->id] + ($includeHidden ? ['hidden' => 1] : []);

        $path = URL::temporarySignedRoute(self::ROUTE, $expiresAt, $parameters, absolute: false);
        parse_str((string) parse_url($path, PHP_URL_QUERY), $query);

        $page->loadMissing('country');

        return [
            'api_url' => url($path),
            'api_path' => $path,
            // The storefront page forwards `query` unchanged to the API.
            'storefront_url' => StorefrontUrl::to($page->country, 'page-preview/'.$page->id, $lang)
                .'?'.http_build_query($query + ['device' => $device]),
            'query' => array_map('strval', $query),
            'expires_at' => $expiresAt->toIso8601String(),
            'hidden' => $includeHidden,
            'device' => $device,
            'lang' => $lang,
        ];
    }

    public function isValid(Request $request): bool
    {
        return $request->hasValidSignatureWhileIgnoring(self::UNSIGNED, absolute: false);
    }
}
