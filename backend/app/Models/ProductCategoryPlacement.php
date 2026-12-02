<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * M1-11: an extra storefront placement of a product in a category other than its primary
 * one (products.category_id). Navigation only — money (commission, contracts) never reads it.
 */
class ProductCategoryPlacement extends Model
{
    use HasUuids;

    public const SCOPES = [Category::SCOPE_GENERAL, Category::SCOPE_GLOBAL, Category::SCOPE_NAWY_OPTIONS];

    protected $fillable = [
        'product_id',
        'category_id',
        'scope',
        'sort_order',
        'created_by_admin_id',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
