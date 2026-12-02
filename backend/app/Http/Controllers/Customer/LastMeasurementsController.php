<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\ProductCustomAttribute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * M2-34: "Use my last measurements" on the product page. For the signed-in customer, the
 * latest value entered for each of this product's measurement fields — from an earlier order
 * of the same product, else from any earlier order with a field of the same label.
 */
class LastMeasurementsController extends Controller
{
    public function show(Request $request, $country, string $product): JsonResponse
    {
        $customerId = auth('customer')->id();
        $attributes = ProductCustomAttribute::where('product_id', $product)->get(['id', 'label']);

        if ($attributes->isEmpty()) {
            return ApiResponse::success(['values' => (object) []]);
        }

        $history = DB::table('order_item_custom_attribute_values as v')
            ->join('order_items as oi', 'oi.id', '=', 'v.order_item_id')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('o.customer_id', $customerId)
            ->orderByDesc('v.created_at')
            ->limit(200)
            ->get(['v.product_custom_attribute_id', 'v.label', 'v.value']);

        $values = [];
        foreach ($attributes as $attribute) {
            $match = $history->firstWhere('product_custom_attribute_id', $attribute->id)
                ?? $history->first(fn ($row) => mb_strtolower(trim((string) $row->label)) === mb_strtolower(trim((string) $attribute->label)));
            if ($match !== null && $match->value !== null && $match->value !== '') {
                $values[$attribute->id] = (string) $match->value;
            }
        }

        return ApiResponse::success(['values' => (object) $values]);
    }
}
