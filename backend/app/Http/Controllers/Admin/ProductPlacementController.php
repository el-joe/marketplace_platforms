<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCategoryPlacement;
use App\Services\Catalog\ProductPlacementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * M1-11: "Also show in" — extra General / Global / Nawy Options placements of a product,
 * edited from the admin product page.
 */
class ProductPlacementController extends Controller
{
    public function show(string $product): JsonResponse
    {
        $productModel = Product::whereNull('deleted_at')->with('category:id,name_en,name_ar,in_general,in_global,in_nawy_options')->findOrFail($product);

        $categories = Category::query()->orderBy('lft')->get(['id', 'parent_id', 'name_en', 'name_ar', 'in_general', 'in_global', 'in_nawy_options']);
        $names = $categories->keyBy('id');

        return response()->json([
            'primary' => $productModel->category ? [
                'id' => $productModel->category->id,
                'name' => localized($productModel->category),
                'scopes' => $productModel->category->storefrontScopes(),
            ] : null,
            'placements' => ProductCategoryPlacement::where('product_id', $productModel->id)->orderBy('sort_order')
                ->get(['category_id', 'scope'])->values(),
            'categories' => $categories->map(fn (Category $category) => [
                'id' => $category->id,
                'label' => ($category->parent_id && $names->has($category->parent_id) ? localized($names[$category->parent_id]).' › ' : '').localized($category),
                'scopes' => $category->storefrontScopes(),
            ])->values(),
        ]);
    }

    public function update(Request $request, string $product, ProductPlacementService $placements): JsonResponse
    {
        $productModel = Product::whereNull('deleted_at')->findOrFail($product);

        $validated = $request->validate([
            'placements' => ['present', 'array', 'max:'.ProductPlacementService::MAX_PLACEMENTS],
            'placements.*.scope' => ['required', Rule::in(array_keys(Category::SCOPE_COLUMNS))],
            'placements.*.category_id' => ['required', 'string', Rule::exists('categories', 'id')->whereNull('deleted_at')],
        ]);

        $placements->sync($productModel, $validated['placements'], auth('admin')->id());

        return response()->json(['success' => true, 'message' => __('admin.products.placements.saved')]);
    }
}
