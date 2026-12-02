<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;

/**
 * M1-11: "products in these categories" = primary category in the list, OR an extra
 * placement (product_category_placements) in the list. Every storefront browse query
 * filters through here so a Nawy product placed in a General/Global category shows there.
 * Placements are navigation only; money still reads products.category_id.
 */
final class CategoryPlacementFilter
{
    /**
     * @param  list<string>  $categoryIds
     */
    public static function whereInCategories(Builder $builder, array $categoryIds, string $categoryColumn = 'p.category_id', string $productIdColumn = 'p.id'): Builder
    {
        return $builder->where(fn ($query) => $query
            ->whereIn($categoryColumn, $categoryIds)
            ->orWhereExists(fn ($placements) => $placements
                ->selectRaw('1')
                ->from('product_category_placements as pcp')
                ->join('categories as pcp_c', 'pcp_c.id', '=', 'pcp.category_id')
                ->whereNull('pcp_c.deleted_at')
                ->whereColumn('pcp.product_id', $productIdColumn)
                ->whereIn('pcp.category_id', $categoryIds)));
    }
}
