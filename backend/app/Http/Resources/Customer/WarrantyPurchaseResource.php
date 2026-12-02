<?php

namespace App\Http\Resources\Customer;

use App\Models\Product;
use App\Models\WarrantyClaim;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WarrantyPurchaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $snapshot = $this->plan_snapshot ?? [];
        $locale = app()->getLocale();

        $orderItem = $this->whenLoaded('orderItem');
        $productSnapshot = $orderItem && $orderItem !== null ? ($this->orderItem?->product_snapshot ?? []) : [];

        // FIX-6: prefer the live product (current name/image/slug/price) and
        // fall back to the order_item snapshot only if the live product was
        // deleted or isn't loaded.
        $liveProduct = $this->whenLoaded('product');
        $liveProduct = $liveProduct instanceof Product ? $liveProduct : null;

        $product = $liveProduct
            ? [
                'id' => $liveProduct->id,
                'name' => $locale === 'ar'
                    ? ($liveProduct->name_ar ?? $liveProduct->name_en)
                    : ($liveProduct->name_en ?? $liveProduct->name_ar),
                'slug' => $liveProduct->slug,
                'sku' => $this->orderItem?->sku,
                'image' => $liveProduct->images?->first()?->url ?? $liveProduct->images?->first()?->path ?? null,
            ]
            : [
                'id' => null,
                'name' => $productSnapshot['name'] ?? $productSnapshot['name_en'] ?? null,
                'slug' => $productSnapshot['slug'] ?? null,
                'sku' => $this->orderItem?->sku,
                'image' => $productSnapshot['image'] ?? null,
            ];

        $isActive = $this->status === 'active';
        $isPending = $this->status === 'pending';

        // M2-23: who stands behind the covered item — the vendor that sold
        // it (order_items.vendor_id) or the platform for admin listings.
        $vendor = $this->relationLoaded('orderItem') ? $this->orderItem?->vendor : null;

        // M2-23: time left on the extended coverage, computed from today.
        $today = today();
        $endsAt = $this->coverage_ends_at;
        $hasRemaining = $isActive && $endsAt !== null && $endsAt->greaterThanOrEqualTo($today);

        return [
            'id' => $this->id,
            'status' => $this->status,
            'coverage_starts_at' => $this->coverage_starts_at?->toDateString(),
            'coverage_ends_at' => $this->coverage_ends_at?->toDateString(),
            'price_paid' => $this->price_paid,
            'currency' => $this->currency,
            'plan' => [
                'name' => $locale === 'ar'
                    ? ($snapshot['name_ar'] ?? $snapshot['name_en'] ?? null)
                    : ($snapshot['name_en'] ?? $snapshot['name_ar'] ?? null),
                'duration_months' => $snapshot['duration_months'] ?? $this->plan?->duration_months,
                'duration_label' => $this->plan?->duration_label ?? match ($snapshot['duration_months'] ?? null) {
                    1 => '1 month',
                    6 => '6 months',
                    12 => '1 year',
                    24 => '2 years',
                    default => isset($snapshot['duration_months']) ? "{$snapshot['duration_months']} months" : null,
                },
                'features' => $locale === 'ar'
                    ? ($snapshot['features_ar'] ?? $snapshot['features_en'] ?? null)
                    : ($snapshot['features_en'] ?? $snapshot['features_ar'] ?? null),
            ],
            'product' => $product,
            'provider' => [
                'type' => $vendor ? 'vendor' : 'platform',
                'id' => $vendor?->id,
                'name' => $vendor?->store_name,
                'warranty_months' => $vendor?->warranty_months ? (int) $vendor->warranty_months : null,
            ],
            'coverage_started' => $isActive
                && $this->coverage_starts_at !== null
                && $this->coverage_starts_at->lessThanOrEqualTo($today),
            'remaining' => $hasRemaining
                ? [
                    'days' => (int) $today->diffInDays($endsAt),
                    'months' => (int) floor($today->diffInMonths($endsAt)),
                ]
                : null,
            'order_id' => $this->order_id,
            'order_item_id' => $this->order_item_id,
            'created_at' => $this->created_at?->toIso8601String(),
            // FIX-6: pending purchases (not yet delivered) are now returned
            // by purchases() instead of being hidden, so the frontend needs
            // an explicit signal to render them as "upcoming/not yet
            // active" rather than claimable.
            'is_upcoming' => $isPending,
            'is_claimable' => $isActive
                && $this->coverage_ends_at !== null
                && $this->coverage_ends_at->greaterThanOrEqualTo(today())
                && ! WarrantyClaim::where('order_item_id', $this->order_item_id)
                    ->whereNotIn('status', [
                        WarrantyClaim::STATUS_REJECTED,
                        WarrantyClaim::STATUS_RESOLVED,
                    ])
                    ->exists(),
        ];
    }
}
