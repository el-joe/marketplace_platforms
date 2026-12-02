<?php

namespace App\Services\Pos;

use App\Models\AdminListing;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\WarehouseInventory;
use Illuminate\Support\Collection;

/**
 * M1-02: a barcode / SKU scan or a name search → the Nawy (admin) listing of the store's country, with its price
 * and stock. The price always comes from the listing on the server; the till never sends prices for catalogue lines.
 */
class PosCatalogService
{
    /** @return array<string, mixed>|null */
    public function scan(Store $store, string $code): ?array
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        $variantIds = ProductVariant::where('barcode', $code)->orWhere('sku', $code)->pluck('id');
        $listing = $this->listings($store)->whereIn('product_variant_id', $variantIds)->first();

        return $listing ? $this->line($store, $listing) : null;
    }

    /** @return Collection<int, array<string, mixed>> */
    public function search(Store $store, string $term): Collection
    {
        $term = trim($term);
        if (mb_strlen($term) < 2) {
            return collect();
        }

        return $this->listings($store)
            ->whereHas('productVariant', fn ($q) => $q->where('sku', 'like', "%{$term}%")
                ->orWhere('barcode', $term)
                ->orWhereHas('product', fn ($p) => $p->where('name_en', 'like', "%{$term}%")->orWhere('name_ar', 'like', "%{$term}%")))
            ->limit(12)
            ->get()
            ->map(fn (AdminListing $listing) => $this->line($store, $listing));
    }

    public function find(Store $store, string $listingId): ?AdminListing
    {
        return $this->listings($store)->whereKey($listingId)->first();
    }

    /** @return array<string, mixed> */
    public function line(Store $store, AdminListing $listing): array
    {
        $variant = $listing->productVariant;
        $product = $variant?->product;
        $locale = app()->getLocale();
        $name = $product ? ($locale === 'ar' ? ($product->name_ar ?: $product->name_en) : ($product->name_en ?: $product->name_ar)) : $variant?->sku;
        $variantName = $variant ? ($locale === 'ar' ? ($variant->variant_name_ar ?: $variant->variant_name) : $variant->variant_name) : null;

        return [
            'listing_id' => $listing->id,
            'variant_id' => $variant?->id,
            'product_id' => $product?->id,
            'category_id' => $product?->category_id,
            'brand_id' => $product?->brand_id,
            'sku' => $variant?->sku,
            'barcode' => $variant?->barcode,
            'description' => trim($name.($variantName && $variantName !== $name ? ' — '.$variantName : '')),
            'unit_price' => (float) $listing->price,
            'currency' => $listing->currency,
            'stock_in_store' => $store->warehouse_id ? (int) WarehouseInventory::where('admin_listing_id', $listing->id)->where('warehouse_id', $store->warehouse_id)->sum('quantity_available') : null,
            'stock_total' => (int) $listing->warehouseInventories()->sum('quantity_available'),
        ];
    }

    private function listings(Store $store)
    {
        return AdminListing::with('productVariant.product')
            ->where('country_id', $store->country_id)
            ->whereIn('status', ['active', 'out_of_stock']);
    }
}
