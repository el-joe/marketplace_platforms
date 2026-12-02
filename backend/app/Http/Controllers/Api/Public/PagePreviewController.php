<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Page;
use App\Services\Customer\HomeService;
use App\Services\PageBuilder\PagePreviewLink;
use App\Services\Shared\PageBuilderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/public/v1/page-preview/{page}?expires=&signature=[&hidden=1][&device=desktop|mobile]
 *
 * Signed preview of ANY page (draft included) for the storefront route /[locale]/page-preview/[pageId].
 * Same payload shape as GET {country}/home; never cached; `hidden=1` (part of the signature) also returns
 * disabled / scheduled sections, each flagged `is_hidden`. The link is created by the admin endpoint
 * `page-builder/pages/{page}/preview-url` and expires after 30 minutes.
 */
class PagePreviewController extends Controller
{
    public function show(Request $request, Page $page, PagePreviewLink $links, PageBuilderService $pageBuilder, HomeService $home): JsonResponse
    {
        if (! $links->isValid($request)) {
            return ApiResponse::error(__('admin.page_builder.v2.errors.preview_expired'), [], 403);
        }

        $page->loadMissing('country');
        $country = $page->country;

        if ($country === null) {
            return ApiResponse::error(__('admin.page_builder.v2.errors.preview_expired'), [], 404);
        }

        $device = match ($request->query('device')) {
            'mobile' => 'mobile',
            'desktop', 'tablet' => 'desktop',
            default => $pageBuilder->detectDevice($request),
        };
        $includeHidden = $request->boolean('hidden');

        $skeleton = $pageBuilder->previewForStorefront($page, $device, 'guest', [
            'hidden_sections' => $includeHidden,
            'app' => $pageBuilder->isAppRequest($request),
        ]);

        return ApiResponse::success([
            'page_builder' => $skeleton,
            'has_page_builder' => ! empty($skeleton['sections']) || ! empty($skeleton['blocks']),
            'placement_banners' => $page->page_type === 'home' ? $home->placementBanners($country) : (object) [],
            'meta' => [
                'country_code' => strtolower((string) $country->iso_code_2),
                'site_code' => $country->site_code,
                'currency' => $country->currency_code,
                'locale' => $country->default_locale ?? app()->getLocale(),
            ],
            'preview' => [
                'page_id' => $page->id,
                'page_name' => $page->name,
                'page_type' => $page->page_type,
                'status' => $page->status?->value,
                'device' => $device,
                'hidden' => $includeHidden,
                'expires_at' => $request->query('expires') ? date(DATE_ATOM, (int) $request->query('expires')) : null,
            ],
        ])->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
