<?php

namespace App\Services\Trash;

use App\Models\Admin;
use App\Models\AdminListing;
use App\Models\AdSupportArticle;
use App\Models\AdSupportCollection;
use App\Models\Banner;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Brand;
use App\Models\CartCardOffer;
use App\Models\Category;
use App\Models\City;
use App\Models\ClassifiedListing;
use App\Models\Coupon;
use App\Models\CustomPage;
use App\Models\DeliveryZone;
use App\Models\Faq;
use App\Models\FbnInboundRequest;
use App\Models\FlashSale;
use App\Models\GiftCard;
use App\Models\GiftCardBatch;
use App\Models\HelpCenterArticle;
use App\Models\HelpCenterCategory;
use App\Models\LiveStream;
use App\Models\MarketerCampaign;
use App\Models\MarketerListing;
use App\Models\OrderItem;
use App\Models\Page;
use App\Models\PaidAdSlot;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Models\StaticPage;
use App\Models\TravelInclusion;
use App\Models\VendorListing;
use App\Models\VendorProductCertification;
use App\Models\Voucher;
use App\Models\Warehouse;
use App\Models\WarehouseInventory;
use App\Services\Admin\CartCardOfferService;
use App\Services\BannerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * M2-25: the whitelist of restorable admin entities (the "registry").
 *
 * Only these models reach the trash bin. Financial records — orders, payments, wallets, ledger, payouts, gift cards —
 * and platform configuration (vendors, countries, languages, customer addresses) are deliberately NOT registered: they
 * are never listed as restorable.
 *
 * risk:
 *  - safe: content and catalog. Restored as they were; purged after the retention period only when nothing references
 *    them (purge is skipped with a reason otherwise).
 *  - caution: money or third parties. Restoring needs trash.restore_sensitive + typed confirmation, restores
 *    inactive / paused (restore_as), and is never purged automatically.
 *
 * Per type: route (where it reappears), unique (columns that may now conflict), restore_as (attributes applied on
 * restore when the column exists), references (true = keep, never purge), on_purge (files to delete only at purge),
 * after_restore (cache flushes), not_restored (lang key listing what stays as is).
 */
class TrashRegistry
{
    /** @var array<class-string<Model>, array<string, mixed>>|null */
    private ?array $types = null;

    /**
     * @return array<class-string<Model>, array{key: string, risk: string, route: string, unique: array<int, string|array<int, string>>, restore_as: array<string, mixed>, references: ?\Closure, on_purge: ?\Closure, after_restore: ?\Closure, not_restored: ?string}>
     */
    public function types(): array
    {
        return $this->types ??= array_map(fn (array $t) => $t + [
            'unique' => [], 'restore_as' => [], 'references' => null, 'on_purge' => null, 'after_restore' => null, 'not_restored' => null, 'can_delete' => null,
        ], [
            // ── Safe: content & catalog ──────────────────────────────────────────────────────────────────────────
            Category::class => [
                'key' => 'category', 'risk' => 'safe', 'route' => 'admin.categories.index', 'unique' => ['slug'],
                'references' => fn (Category $m) => Product::withTrashed()->where('category_id', $m->id)->exists()
                    || Category::withTrashed()->where('parent_id', $m->id)->exists(),
                'after_restore' => fn () => Category::flushNavCaches(),
                'not_restored' => 'admin.trash.not_restored_category',
            ],
            Brand::class => [
                'key' => 'brand', 'risk' => 'safe', 'route' => 'admin.brands.index', 'unique' => ['slug'],
                'references' => fn (Brand $m) => Product::withTrashed()->where('brand_id', $m->id)->exists(),
                'not_restored' => 'admin.trash.not_restored_brand',
            ],
            Product::class => [
                'key' => 'product', 'risk' => 'safe', 'route' => 'admin.products.index', 'unique' => ['slug'],
                'references' => function (Product $m) {
                    $variantIds = ProductVariant::withTrashed()->where('product_id', $m->id)->pluck('id');

                    return OrderItem::whereIn('product_variant_id', $variantIds)->exists()
                        || VendorListing::withTrashed()->whereIn('product_variant_id', $variantIds)->exists();
                },
                'not_restored' => 'admin.trash.not_restored_product',
            ],
            AdminListing::class => [
                'key' => 'admin_listing', 'risk' => 'safe', 'route' => 'admin.admin-listings.index',
                'restore_as' => ['status' => 'paused'],
                'references' => fn (AdminListing $m) => OrderItem::where('admin_listing_id', $m->id)->exists(),
                'not_restored' => 'admin.trash.not_restored_listing',
            ],
            Page::class => ['key' => 'page', 'risk' => 'safe', 'route' => 'admin.page-builder.index', 'unique' => [['country_id', 'slug']]],
            CustomPage::class => ['key' => 'custom_page', 'risk' => 'safe', 'route' => 'admin.custom-pages.index'],
            StaticPage::class => ['key' => 'static_page', 'risk' => 'safe', 'route' => 'admin.static-pages.index', 'unique' => [['slug', 'country_id']]],
            BlogPost::class => ['key' => 'blog_post', 'risk' => 'safe', 'route' => 'admin.blog.posts.index', 'unique' => ['slug']],
            BlogCategory::class => [
                'key' => 'blog_category', 'risk' => 'safe', 'route' => 'admin.blog.categories.index', 'unique' => ['slug'],
                'references' => fn (BlogCategory $m) => BlogPost::withTrashed()->where('blog_category_id', $m->id)->exists(),
            ],
            Faq::class => ['key' => 'faq', 'risk' => 'safe', 'route' => 'admin.faqs.index'],
            HelpCenterArticle::class => ['key' => 'help_center_article', 'risk' => 'safe', 'route' => 'admin.helpcenter.articles.index', 'unique' => ['slug']],
            HelpCenterCategory::class => ['key' => 'help_center_category', 'risk' => 'safe', 'route' => 'admin.helpcenter.categories.index', 'unique' => ['slug']],
            AdSupportArticle::class => ['key' => 'ad_support_article', 'risk' => 'safe', 'route' => 'admin.adsupport.articles.index', 'unique' => ['slug']],
            AdSupportCollection::class => ['key' => 'ad_support_collection', 'risk' => 'safe', 'route' => 'admin.adsupport.collections.index', 'unique' => ['slug']],
            TravelInclusion::class => ['key' => 'travel_inclusion', 'risk' => 'safe', 'route' => 'admin.travel.inclusions.index', 'unique' => ['slug']],
            LiveStream::class => ['key' => 'live_stream', 'risk' => 'safe', 'route' => 'admin.live-streams.index', 'unique' => ['stream_key']],
            City::class => ['key' => 'city', 'risk' => 'safe', 'route' => 'admin.cities.index'],
            DeliveryZone::class => ['key' => 'delivery_zone', 'risk' => 'safe', 'route' => 'admin.delivery.zones.index', 'unique' => ['code']],
            Banner::class => [
                'key' => 'banner', 'risk' => 'safe', 'route' => 'admin.banners.index',
                'on_purge' => fn (Banner $m) => app(BannerService::class)->deleteAllImages($m),
            ],

            // ── Caution: money or third parties — restored inactive / paused, never auto-purged ──────────────────
            VendorListing::class => ['key' => 'vendor_listing', 'risk' => 'caution', 'route' => 'admin.vendor-listings.index', 'restore_as' => ['status' => 'paused'], 'not_restored' => 'admin.trash.not_restored_listing'],
            MarketerListing::class => ['key' => 'marketer_listing', 'risk' => 'caution', 'route' => 'admin.marketer-listings.index', 'restore_as' => ['status' => 'paused'], 'unique' => ['referral_code']],
            ClassifiedListing::class => ['key' => 'classified_listing', 'risk' => 'caution', 'route' => 'admin.classifieds.listings.index', 'restore_as' => ['status' => 'paused'], 'unique' => ['slug', 'listing_number']],
            MarketerCampaign::class => ['key' => 'marketer_campaign', 'risk' => 'caution', 'route' => 'admin.marketer-campaigns.index', 'restore_as' => ['status' => 'paused'], 'not_restored' => 'admin.trash.not_restored_campaign'],
            PaidAdSlot::class => ['key' => 'paid_ad_slot', 'risk' => 'caution', 'route' => 'admin.ad-slots.index', 'unique' => ['slot_code']],
            Voucher::class => ['key' => 'voucher', 'risk' => 'caution', 'route' => 'admin.vouchers.index', 'restore_as' => ['is_active' => false], 'unique' => ['code'], 'not_restored' => 'admin.trash.not_restored_voucher'],
            Review::class => ['key' => 'review', 'risk' => 'caution', 'route' => 'admin.reviews.index', 'restore_as' => ['status' => 'pending']],
            ShippingZone::class => ['key' => 'shipping_zone', 'risk' => 'caution', 'route' => 'admin.shipping-zones.index', 'restore_as' => ['is_active' => false]],
            VendorProductCertification::class => ['key' => 'vendor_product_certification', 'risk' => 'caution', 'route' => 'admin.vendor-product-certifications.index', 'restore_as' => ['status' => 'pending']],
            CartCardOffer::class => [
                'key' => 'cart_card_offer', 'risk' => 'caution', 'route' => 'admin.cart-card-offers.index', 'restore_as' => ['is_active' => false],
                'on_purge' => function (CartCardOffer $m) {
                    if ($m->card_image_path) {
                        Storage::disk('public')->delete($m->card_image_path);
                    }
                },
                'after_restore' => fn (CartCardOffer $m) => app(CartCardOfferService::class)->bustCache($m->country_id),
            ],

            // ── Phase 2 follow-up: previously hard-deleted / not deletable entities (all caution) ─────────────────
            Coupon::class => ['key' => 'coupon', 'risk' => 'caution', 'route' => 'admin.coupons.index', 'restore_as' => ['is_active' => false], 'unique' => ['code'], 'not_restored' => 'admin.trash.not_restored_voucher'],
            FlashSale::class => [
                'key' => 'flash_sale', 'risk' => 'caution', 'route' => 'admin.flash-sales.index',
                'can_delete' => fn (FlashSale $m) => in_array($m->status?->value ?? $m->status, ['draft', 'ended'], true) ? null : __('admin.trash.guard_flash_sale'),
            ],
            GiftCardBatch::class => [
                'key' => 'gift_card_batch', 'risk' => 'caution', 'route' => 'admin.gift-cards.index',
                'can_delete' => fn (GiftCardBatch $m) => GiftCard::where('gift_card_batch_id', $m->id)->exists() ? __('admin.trash.guard_gift_card_batch') : null,
            ],
            ShippingMethod::class => ['key' => 'shipping_method', 'risk' => 'caution', 'route' => 'admin.shipping-methods.index', 'restore_as' => ['is_active' => false], 'unique' => ['code']],
            Warehouse::class => [
                'key' => 'warehouse', 'risk' => 'caution', 'route' => 'admin.warehouses.index', 'restore_as' => ['is_active' => false], 'unique' => ['code'],
                'can_delete' => function (Warehouse $m) {
                    $hasStock = WarehouseInventory::where('warehouse_id', $m->id)
                        ->where(fn ($q) => $q->where('quantity_on_hand', '>', 0)->orWhere('quantity_reserved', '>', 0)->orWhere('quantity_inbound', '>', 0))
                        ->exists();
                    $openInbound = FbnInboundRequest::where('warehouse_id', $m->id)->whereIn('status', ['draft', 'submitted', 'approved', 'shipped'])->exists();
                    $activeListings = VendorListing::where('warehouse_id', $m->id)->where('status', 'active')->exists()
                        || MarketerListing::where('warehouse_id', $m->id)->where('status', 'active')->exists();

                    return ($hasStock || $openInbound || $activeListings) ? __('admin.trash.guard_warehouse') : null;
                },
            ],
            Admin::class => ['key' => 'admin', 'risk' => 'caution', 'route' => 'admin.admins.index', 'restore_as' => ['status' => 'inactive'], 'unique' => ['email'], 'not_restored' => 'admin.trash.not_restored_admin'],
        ]);
    }

    /** @return array<string, mixed>|null */
    public function definitionFor(Model|string $model): ?array
    {
        $class = is_string($model) ? $model : $model::class;

        return $this->types()[$class] ?? null;
    }

    /** @return array<string, class-string<Model>> type key => class */
    public function keys(): array
    {
        return collect($this->types())->mapWithKeys(fn (array $t, string $class) => [$t['key'] => $class])->all();
    }

    /**
     * Hook the whitelisted models: a soft delete opens a trash entry (with the actor), a restore or force delete
     * closes it. Registered once from AppServiceProvider::boot().
     */
    public function registerListeners(): void
    {
        foreach (array_keys($this->types()) as $class) {
            if (! class_exists($class) || ! method_exists($class, 'bootSoftDeletes')) {
                continue;
            }

            // Guard: some items may only go to the trash in a safe state (e.g. a flash sale only when draft / ended).
            $class::deleting(function (Model $model) {
                if (method_exists($model, 'isForceDeleting') && $model->isForceDeleting()) {
                    return;
                }
                $guard = $this->definitionFor($model)['can_delete'] ?? null;
                $reason = $guard ? $guard($model) : null;
                if ($reason !== null) {
                    throw ValidationException::withMessages(['delete' => $reason]);
                }
            });
            $class::deleted(function (Model $model) {
                if (method_exists($model, 'isForceDeleting') && $model->isForceDeleting()) {
                    return;
                }
                app(TrashService::class)->recordDeleted($model);
            });
            $class::restored(fn (Model $model) => app(TrashService::class)->recordRestored($model));
            $class::forceDeleted(fn (Model $model) => app(TrashService::class)->recordPurged($model));
        }

        // "Moved to trash, restorable for N days" on every whitelisted delete answered as JSON (redirect-based deletes
        // get the same text as a flash message from TrashService::recordDeleted()).
        Event::listen(RequestHandled::class, function ($event) {
            app(TrashService::class)->decorateJsonResponse($event->response);
        });
    }
}
