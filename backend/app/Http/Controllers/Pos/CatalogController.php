<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Middleware\PosAuth;
use App\Services\Pos\PosCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** M1-02: barcode / SKU scan (keyboard-wedge scanner or camera) and product search for the till. */
class CatalogController extends Controller
{
    public function __construct(private readonly PosCatalogService $catalog) {}

    public function scan(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:100']]);
        $line = $this->catalog->scan(PosAuth::store($request), $data['code']);

        return $line
            ? response()->json(['found' => true, 'item' => $line])
            : response()->json(['found' => false, 'message' => __('pos.catalog.not_found', ['code' => $data['code']])], 404);
    }

    public function search(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'max:100']]);

        return response()->json(['items' => $this->catalog->search(PosAuth::store($request), $data['q'])->values()]);
    }
}
