<?php

namespace App\Services\Promotions;

use App\Models\AdminListing;
use App\Models\MarketerListing;
use App\Models\VendorListing;
use Illuminate\Database\Eloquent\Model;

/**
 * Small helpers that let promotion code treat vendor, admin (Nawy) and marketer listings alike.
 * listing_type values used across the promotions tables: vendor | admin | marketer.
 */
final class ListingRef
{
    public const VENDOR = 'vendor';

    public const ADMIN = 'admin';

    public const MARKETER = 'marketer';

    public static function typeOf(Model $listing): string
    {
        return match (true) {
            $listing instanceof AdminListing => self::ADMIN,
            $listing instanceof MarketerListing => self::MARKETER,
            default => self::VENDOR,
        };
    }

    /** @return class-string<Model> */
    public static function modelFor(string $type): string
    {
        return match ($type) {
            self::ADMIN => AdminListing::class,
            self::MARKETER => MarketerListing::class,
            default => VendorListing::class,
        };
    }

    public static function find(string $type, string $id): ?Model
    {
        return self::modelFor($type)::query()->find($id);
    }

    /** The listing's regular (non-campaign) unit price. */
    public static function regularPrice(Model $listing): float
    {
        return (float) ($listing instanceof AdminListing ? $listing->getRawOriginal('price') : $listing->price);
    }

    public static function fulfillmentModel(Model $listing): string
    {
        if ($listing instanceof AdminListing) {
            return (string) ($listing->fulfillment_model?->value ?? $listing->fulfillment_model ?? 'fbn');
        }

        $model = $listing->fulfillment_model;

        return (string) (is_object($model) ? $model->value : ($model ?? 'fbm'));
    }

    public static function categoryId(Model $listing): ?string
    {
        return $listing->productVariant?->product?->category_id;
    }

    public static function productName(Model $listing): string
    {
        $product = $listing->productVariant?->product;

        return $product ? (string) localized($product) : '—';
    }
}
