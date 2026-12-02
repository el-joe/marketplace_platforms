<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\HomepageFeaturedMarketer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * M2-02: GET /featured-marketers — the marketers featured on the storefront homepage of the request country (challenge
 * reward or admin pick), newest first. Public, read-only.
 */
class FeaturedMarketerController extends Controller
{
    public function index(Request $request, $country): JsonResponse
    {
        $countryId = $request->attributes->get('country')?->id;

        $rows = HomepageFeaturedMarketer::query()
            ->live($countryId)
            ->whereHas('marketer', fn ($q) => $q->where('global_status', 'active'))
            ->with(['marketer:id,name', 'marketer.marketerProfile.avatarFile'])
            ->latest('starts_at')
            ->limit(20)
            ->get()
            ->unique('marketer_id')
            ->values();

        return ApiResponse::success($rows->map(fn (HomepageFeaturedMarketer $row) => [
            'name' => $row->marketer?->name,
            'slug' => $row->marketer?->marketerProfile?->profile_slug,
            'avatar_url' => $row->marketer?->marketerProfile?->avatarFile?->url,
            'source' => $row->source_type,
            'until' => $row->ends_at?->toIso8601String(),
        ])->all());
    }
}
