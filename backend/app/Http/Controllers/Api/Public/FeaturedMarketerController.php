<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Shared\PageBuilderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeaturedMarketerController extends Controller
{
    /** Same list as the storefront "celebrity stores" section (featured marketers, then influencers selling in the country). */
    public function index(Request $request, $country, PageBuilderService $pages): JsonResponse
    {
        $country = $request->attributes->get('country');

        return ApiResponse::success($country ? $pages->featuredMarketers($country) : []);
    }
}
