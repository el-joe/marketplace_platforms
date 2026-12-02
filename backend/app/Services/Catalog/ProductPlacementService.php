<?php

namespace App\Services\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCategoryPlacement;
use App\Support\ListingCacheVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * M1-11: extra storefront placements of a product ("Also show in" General / Global / Nawy
 * Options). The category must carry the placement's scope flag and differ from the primary
 * category. Navigation only: commission, attributes and contracts keep the primary category.
 */
class ProductPlacementService
{
    public const MAX_PLACEMENTS = 10;

    /**
     * Replaces the product's placements with $rows.
     *
     * @param  list<array{category_id: string, scope: string}>  $rows
     * @return list<ProductCategoryPlacement>
     */
    public function sync(Product $product, array $rows, ?string $adminId = null): array
    {
        $rows = collect($rows)->unique('category_id')->values();

        if ($rows->count() > self::MAX_PLACEMENTS) {
            throw ValidationException::withMessages(['placements' => __('admin.products.placements.too_many', ['max' => self::MAX_PLACEMENTS])]);
        }

        $categories = Category::whereIn('id', $rows->pluck('category_id'))->get()->keyBy('id');

        foreach ($rows as $index => $row) {
            $category = $categories->get($row['category_id']);
            $column = Category::SCOPE_COLUMNS[$row['scope']] ?? null;

            if (! $category || ! $column) {
                throw ValidationException::withMessages(["placements.{$index}.category_id" => __('admin.products.placements.invalid')]);
            }
            if ($category->id === $product->category_id) {
                throw ValidationException::withMessages(["placements.{$index}.category_id" => __('admin.products.placements.is_primary')]);
            }
            if (! $category->{$column}) {
                throw ValidationException::withMessages(["placements.{$index}.category_id" => __('admin.products.placements.wrong_scope', [
                    'category' => localized($category),
                    'scope' => __('admin.categories.scopes.'.$row['scope']),
                ])]);
            }
        }

        $saved = DB::transaction(function () use ($product, $rows, $adminId) {
            ProductCategoryPlacement::where('product_id', $product->id)
                ->whereNotIn('category_id', $rows->pluck('category_id'))
                ->delete();

            return $rows->map(fn (array $row, int $index) => ProductCategoryPlacement::updateOrCreate(
                ['product_id' => $product->id, 'category_id' => $row['category_id']],
                ['scope' => $row['scope'], 'sort_order' => $index, 'created_by_admin_id' => $adminId],
            ))->all();
        });

        Category::flushNavCaches();
        ListingCacheVersion::bump();

        return $saved;
    }
}
