<?php

namespace App\Services\Customer;

use App\Enums\AdminListingStatus;
use App\Enums\DistanceDeliveryStatus;
use App\Enums\MarketerListingStatus;
use App\Enums\VendorListingStatus;
use App\Models\Address;
use App\Models\AdminListing;
use App\Models\Cart;
use App\Models\CartInventoryLock;
use App\Models\CartItem;
use App\Models\CartUpsellItem;
use App\Models\Country;
use App\Models\CountryShippingSetting;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\FlashSale;
use App\Models\ListingQuantityOffer;
use App\Models\Marketer;
use App\Models\MarketerListing;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\VendorListing;
use App\Services\AppContextService;
use App\Services\Media\ListingImageResolver;
use App\Services\Promotions\CampaignLineResolver;
use App\Services\Promotions\ListingRef;
use App\Services\ShippingMethodResolverService;
use App\Support\Money;
use Carbon\Carbon;

class CartService
{
    private const MAX_ITEMS = 50;

    private static function itemEagerLoads(): array
    {
        return [
            'items.vendorListing.vendor',
            'items.vendorListing.productVariant.product.images',
            'items.vendorListing.productVariant.images',
            'items.vendorListing.primaryShippingMethod',
            'items.vendorListing.warehouseInventories',
            'items.adminListing.productVariant.product.images',
            'items.adminListing.productVariant.images',
            'items.marketerListing.productVariant.product.images',
            'items.marketerListing.productVariant.images',
            'items.selectedShippingMethod',
            'items.customAttributeValues.productCustomAttribute',
        ];
    }

    public function __construct(
        private readonly CheckoutCalculationService $calculationService,
        private readonly AppContextService $appContextService,
        private readonly ShippingMethodResolverService $shippingMethodResolver,
        private readonly ListingImageResolver $imageResolver,
    ) {}

    /**
     * Validates the requested shipping method against the listing's available
     * methods, or falls back to the listing's default method when none was
     * requested.
     */
    private function resolveShippingMethodId(string $listingId, string $listingType, string $countryId, ?string $shippingMethodId): ?string
    {
        if ($shippingMethodId) {
            $valid = $this->shippingMethodResolver->validateMethodForListing($shippingMethodId, $listingId, $listingType, $countryId);
            if (! $valid) {
                throw new \DomainException(__('common.exceptions.cart.invalid_shipping_method'));
            }

            return $shippingMethodId;
        }

        return $this->shippingMethodResolver->getDefaultForListing($listingId, $listingType, $countryId)?->id;
    }

    public function getOrCreateCart(Customer $customer, string $countryId, string $currency): Cart
    {
        $cart = Cart::firstOrCreate(
            ['user_id' => $customer->id, 'country_id' => $countryId],
            [
                'currency' => $currency,
                'subtotal' => 0,
                'discount' => 0,
                'estimated_shipping' => 0,
                'estimated_tax' => 0,
                'estimated_total' => 0,
            ]
        );

        $this->recalculateCart($cart);

        return $cart;
    }

    /**
     * Carts are scoped per (identity, country_id) — a customer/guest gets one
     * cart per country, mirroring getOrCreateCart()'s authed lookup. This
     * keeps country-scoping consistent between the two identity paths (a
     * guest switching country context gets/creates their own cart for that
     * country, same as an authed customer would), rather than the guest path
     * previously ignoring country_id and always returning whichever single
     * cart the session_token pointed at regardless of country.
     */
    public function getOrCreateGuestCart(string $sessionToken, string $countryId, string $currency): Cart
    {
        $cart = Cart::where('session_token', $sessionToken)
            ->whereNull('user_id')
            ->where('country_id', $countryId)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->with(['items.vendorListing', 'coupon'])
            ->first();

        if (! $cart) {
            $cart = Cart::create([
                'session_token' => $sessionToken,
                'user_id' => null,
                'country_id' => $countryId,
                'currency' => $currency,
                'subtotal' => 0,
                'discount' => 0,
                'estimated_shipping' => 0,
                'estimated_tax' => 0,
                'estimated_total' => 0,
                'expires_at' => now()->addDays(30),
            ]);
        }

        return $cart;
    }

    public function mergeGuestCart(string $sessionToken, Customer $customer, string $countryId, string $currency): Cart
    {
        $guestCart = Cart::where('session_token', $sessionToken)
            ->whereNull('user_id')
            ->with('items')
            ->first();

        $customerCart = $this->getOrCreateCart($customer, $countryId, $currency);

        if (! $guestCart || $guestCart->items->isEmpty()) {
            return $customerCart;
        }

        foreach ($guestCart->items as $guestItem) {
            $existing = $customerCart->items
                ->firstWhere('vendor_listing_id', $guestItem->vendor_listing_id);

            if ($existing) {
                $existing->update([
                    'quantity' => max($existing->quantity, $guestItem->quantity),
                ]);
            } else {
                $guestItem->update(['cart_id' => $customerCart->id]);
            }
        }

        CartInventoryLock::where('cart_id', $guestCart->id)->delete();
        $guestCart->items()->whereNot('cart_id', $customerCart->id)->delete();
        $guestCart->delete();

        $customerCart->load(['items.vendorListing', 'coupon']);
        $this->recalculateCart($customerCart);

        return $customerCart->fresh(array_merge(self::itemEagerLoads(), ['coupon']));
    }

    /**
     * Validates that every is_required=true ProductCustomAttribute on the
     * product has a corresponding value in $values, then persists each
     * incoming value as a CartItemCustomAttributeValue row for the given
     * (newly created) cart item. Never touches the `attribute_values` table
     * — that table is reserved for variant-defining pick-list attributes.
     *
     * @param  array<int, array{product_custom_attribute_id: string, value: string}>  $values
     */
    private function applyCustomAttributeValues(CartItem $item, Product $product, array $values): void
    {
        foreach ($this->normalizeCustomAttributeValues($product, $values) as $attrId => $val) {
            $item->customAttributeValues()->create([
                'product_custom_attribute_id' => $attrId,
                'value' => $val,
            ]);
        }
    }

    /**
     * Validates submitted values against the product's attribute definitions
     * (ownership, required, type, select options) and returns [attrId => value].
     *
     * @return array<string, string>
     */
    private function normalizeCustomAttributeValues(Product $product, array $values): array
    {
        // Switched off: definitions may still exist (kept so re-enabling restores
        // them) but the storefront no longer asks for them, so never enforce them.
        if (! $product->has_custom_attributes) {
            return [];
        }

        $defs = $product->customAttributes()->get()->keyBy('id');
        $out = [];
        foreach ($values as $value) {
            $id = $value['product_custom_attribute_id'] ?? null;
            $val = isset($value['value']) ? trim((string) $value['value']) : '';
            if (empty($id) || $val === '') {
                continue;
            }
            $def = $defs->get($id);
            if (! $def) {
                throw new \DomainException(__('common.exceptions.cart.custom_attribute_invalid'));
            }
            $type = $def->type ?: 'text';
            if ($type === 'number' && ! is_numeric($val)) {
                throw new \DomainException(__('common.exceptions.cart.custom_attribute_invalid'));
            }
            if ($type === 'select' && ! in_array($val, (array) $def->options, true)) {
                throw new \DomainException(__('common.exceptions.cart.custom_attribute_invalid'));
            }
            if ($type === 'checkbox') {
                if (! in_array(strtolower($val), ['1', '0', 'true', 'false'], true)) {
                    throw new \DomainException(__('common.exceptions.cart.custom_attribute_invalid'));
                }
                $val = in_array(strtolower($val), ['1', 'true'], true) ? '1' : '0';
            }
            $out[$id] = $val;
        }
        foreach ($defs as $id => $def) {
            if ($def->is_required && (! isset($out[$id]) || ($def->type === 'checkbox' && $out[$id] !== '1'))) {
                throw new \DomainException(__('common.exceptions.cart.custom_attribute_required'));
            }
        }

        return $out;
    }

    /**
     * Customer-entered values on a cart line, labelled from the live definition.
     *
     * @return list<array{id: string, label: string, unit: ?string, type: string, value: string}>
     */
    private function presentCartItemCustomValues(CartItem $item): array
    {
        return $item->customAttributeValues
            ->filter(fn ($value) => $value->productCustomAttribute !== null)
            ->sortBy(fn ($value) => $value->productCustomAttribute->sort_order)
            ->map(fn ($value) => [
                'id' => $value->product_custom_attribute_id,
                'label' => $value->productCustomAttribute->label,
                'unit' => $value->productCustomAttribute->unit,
                'type' => $value->productCustomAttribute->type ?: 'text',
                'value' => $value->value,
            ])
            ->values()
            ->all();
    }

    /** Finds an existing cart line whose custom values match exactly (keeps differing values on separate lines). */
    private function findMatchingLine(Cart $cart, string $column, string $listingId, Product $product, array $values): ?CartItem
    {
        $sig = $this->normalizeCustomAttributeValues($product, $values);
        ksort($sig);
        foreach ($cart->items()->where($column, $listingId)->with('customAttributeValues')->get() as $line) {
            $have = $line->customAttributeValues->pluck('value', 'product_custom_attribute_id')->all();
            ksort($have);
            if ($have === $sig) {
                return $line;
            }
        }

        return null;
    }

    public function addItem(Cart $cart, string $vendorListingId, int $quantity, ?string $shippingMethodId, string $countryId, array $customAttributeValues = []): CartItem
    {
        $listing = VendorListing::with(['warehouseInventories', 'productVariant.product'])->findOrFail($vendorListingId);

        $shippingMethodId = $this->resolveShippingMethodId($vendorListingId, 'vendor_listing', $countryId, $shippingMethodId);

        $available = $listing->warehouseInventories->sum('quantity_available');
        if ($available < $quantity) {
            throw new \DomainException(__('common.exceptions.cart.insufficient_stock', ['available' => $available]));
        }

        $currentCount = $cart->items()->count();

        $existingItem = $this->findMatchingLine($cart, 'vendor_listing_id', $vendorListingId, $listing->productVariant->product, $customAttributeValues);

        if ($existingItem) {
            $newQty = $existingItem->quantity + $quantity;
            if ($newQty > ($listing->max_order_quantity ?? PHP_INT_MAX)) {
                throw new \DomainException(__('common.exceptions.cart.exceeds_max_order_quantity'));
            }
            if ($available < $newQty) {
                throw new \DomainException(__('common.exceptions.cart.insufficient_stock', ['available' => $available]));
            }
            $updates = ['quantity' => $newQty];
            if ($shippingMethodId !== null) {
                $updates['selected_shipping_method_id'] = $shippingMethodId;
            }
            $existingItem->update($updates);
            $item = $existingItem;
        } else {
            if ($currentCount >= self::MAX_ITEMS) {
                throw new \DomainException(__('common.exceptions.cart.max_items', ['max' => self::MAX_ITEMS]));
            }
            $item = $cart->items()->create([
                'vendor_listing_id' => $vendorListingId,
                'quantity' => $quantity,
                ...$this->linePriceAttributes($listing, $quantity, $cart),
                'added_at' => now(),
                'selected_shipping_method_id' => $shippingMethodId,
            ]);

            $this->applyCustomAttributeValues($item, $listing->productVariant->product, $customAttributeValues);
        }

        $this->recalculateCart($cart);

        return $item->fresh();
    }

    /**
     * @param  array<int, array{vendor_listing_id?: string, admin_listing_id?: string, listing_type?: string, quantity: int, shipping_method_id?: ?string, custom_attribute_values?: array}>  $items
     * @return array<int, CartItem>
     */
    public function addItems(Cart $cart, array $items, string $countryId): array
    {
        $added = [];

        foreach ($items as $item) {
            $listingType = $item['listing_type'] ?? null;

            if ($listingType === 'admin') {
                $added[] = $this->addAdminItem($cart, $item['admin_listing_id'], $item['quantity'], $item['shipping_method_id'] ?? null, $countryId, $item['custom_attribute_values'] ?? []);
            } elseif ($listingType === 'marketer') {
                $added[] = $this->addMarketerItem($cart, $item['marketer_listing_id'], $item['quantity'], $countryId);
            } else {
                $added[] = $this->addItem($cart, $item['vendor_listing_id'], $item['quantity'], $item['shipping_method_id'] ?? null, $countryId, $item['custom_attribute_values'] ?? []);
            }
        }

        return $added;
    }

    /**
     * Adds a platform-owned admin listing to the cart. Only valid in the
     * nawy_now app context, and only for listings explicitly featured there.
     */
    public function addAdminItem(Cart $cart, string $adminListingId, int $quantity, ?string $shippingMethodId, string $countryId, array $customAttributeValues = []): CartItem
    {
        // M1-01: on the main storefront an admin (Nawy Options) listing may be added only when it is a live
        // cart-upsell item for the cart's country; every other admin listing stays nawy_now-only.
        $isLiveUpsell = CartUpsellItem::live()
            ->where('admin_listing_id', $adminListingId)
            ->where('country_id', $cart->country_id ?? $countryId)
            ->exists();

        if (! $this->appContextService->isNawyNow() && ! $isLiveUpsell) {
            throw new \DomainException(__('common.exceptions.cart.admin_listing_not_allowed'));
        }

        $listing = AdminListing::with(['warehouseInventories', 'productVariant.product'])->findOrFail($adminListingId);

        if ($listing->status !== AdminListingStatus::Active) {
            throw new \DomainException(__('common.exceptions.cart.admin_listing_not_allowed'));
        }

        $shippingMethodId = $this->resolveShippingMethodId($adminListingId, 'admin_listing', $countryId, $shippingMethodId);

        $available = $listing->warehouseInventories->sum('quantity_available');
        if ($available < $quantity) {
            throw new \DomainException(__('common.exceptions.cart.insufficient_stock', ['available' => $available]));
        }

        $currentCount = $cart->items()->count();

        $existingItem = $this->findMatchingLine($cart, 'admin_listing_id', $adminListingId, $listing->productVariant->product, $customAttributeValues);

        if ($existingItem) {
            $newQty = $existingItem->quantity + $quantity;
            if ($newQty > ($listing->max_order_quantity ?? PHP_INT_MAX)) {
                throw new \DomainException(__('common.exceptions.cart.exceeds_max_order_quantity'));
            }
            if ($available < $newQty) {
                throw new \DomainException(__('common.exceptions.cart.insufficient_stock', ['available' => $available]));
            }
            $updates = ['quantity' => $newQty];
            if ($shippingMethodId !== null) {
                $updates['selected_shipping_method_id'] = $shippingMethodId;
            }
            $existingItem->update($updates);
            $item = $existingItem;
        } else {
            if ($currentCount >= self::MAX_ITEMS) {
                throw new \DomainException(__('common.exceptions.cart.max_items', ['max' => self::MAX_ITEMS]));
            }
            $item = $cart->items()->create([
                'vendor_listing_id' => null,
                'admin_listing_id' => $adminListingId,
                'quantity' => $quantity,
                ...$this->linePriceAttributes($listing, $quantity, $cart),
                'added_at' => now(),
                'selected_shipping_method_id' => $shippingMethodId,
            ]);

            $this->applyCustomAttributeValues($item, $listing->productVariant->product, $customAttributeValues);
        }

        $this->recalculateCart($cart);

        return $item->fresh();
    }

    /**
     * Adds a marketer listing (a marketer's promoted product) to the cart.
     * Marketer listings have no independent shipping/inventory of their own —
     * they ride on the underlying vendor/admin listing's fulfillment via checkout.
     */
    public function addMarketerItem(Cart $cart, string $marketerListingId, int $quantity, string $countryId): CartItem
    {
        $listing = MarketerListing::with(['productVariant.product'])
            ->when(! Marketer::storefrontEnabled(), fn ($q) => $q->whereRaw('1 = 0'))
            ->where('id', $marketerListingId)
            ->where('country_id', $countryId)
            ->where('status', 'active')
            ->firstOrFail();

        $currentCount = $cart->items()->count();

        $existingItem = $cart->items()->where('marketer_listing_id', $marketerListingId)->first();

        if ($existingItem) {
            $newQty = $existingItem->quantity + $quantity;
            $existingItem->update(['quantity' => $newQty]);
            $item = $existingItem;
        } else {
            if ($currentCount >= self::MAX_ITEMS) {
                throw new \DomainException(__('common.exceptions.cart.max_items', ['max' => self::MAX_ITEMS]));
            }
            $item = $cart->items()->create([
                'marketer_listing_id' => $marketerListingId,
                'vendor_listing_id' => null,
                'admin_listing_id' => null,
                'quantity' => $quantity,
                ...$this->linePriceAttributes($listing, $quantity, $cart),
                'added_at' => now(),
            ]);
        }

        $this->recalculateCart($cart);

        return $item->fresh();
    }

    /**
     * $shippingMethodProvided distinguishes "client omitted shipping_method_id"
     * (leave the item's current selection untouched) from "client explicitly
     * sent it" (validate and apply, auto-assigning the default when null).
     */
    public function updateItem(Cart $cart, string $itemId, int $quantity, ?string $shippingMethodId, bool $shippingMethodProvided, string $countryId): CartItem
    {
        $item = $cart->items()->findOrFail($itemId);

        if ($item->marketer_listing_id !== null) {
            MarketerListing::where('id', $item->marketer_listing_id)
                ->where('status', 'active')
                ->firstOrFail();

            $item->update(['quantity' => $quantity]);
            $this->recalculateCart($cart);

            return $item->fresh();
        }

        $listingId = $item->vendor_listing_id ?? $item->admin_listing_id;
        $listingType = $item->vendor_listing_id ? 'vendor_listing' : 'admin_listing';
        $listing = $item->vendor_listing_id
            ? VendorListing::with(['warehouseInventories', 'productVariant.product'])->findOrFail($listingId)
            : AdminListing::with(['warehouseInventories', 'productVariant.product'])->findOrFail($listingId);

        $updates = ['quantity' => $quantity];
        if ($shippingMethodProvided) {
            $updates['selected_shipping_method_id'] = $this->resolveShippingMethodId($listingId, $listingType, $countryId, $shippingMethodId);
        }

        $available = $listing->warehouseInventories->sum('quantity_available');
        if ($available < $quantity) {
            throw new \DomainException(__('common.exceptions.cart.insufficient_stock', ['available' => $available]));
        }
        if ($quantity > ($listing->max_order_quantity ?? PHP_INT_MAX)) {
            throw new \DomainException(__('common.exceptions.cart.exceeds_max_order_quantity'));
        }

        $item->update($updates);
        $this->recalculateCart($cart);

        return $item->fresh();
    }

    public function removeItem(Cart $cart, string $itemId): void
    {
        $cart->items()->findOrFail($itemId)->delete();
        $this->recalculateCart($cart);
    }

    public function clearCart(Cart $cart): void
    {
        $cart->items()->delete();
        $cart->update(['coupon_id' => null, 'affiliate_promo_code_id' => null]);
        $this->recalculateCart($cart);
    }

    /**
     * $customer is null for guest carts (auth('customer')->user() is null
     * for guests). Eligibility (active/date range, country, currency,
     * min-order, customer_eligibility, usage limits, shipping-type
     * restriction) is fully delegated to
     * CheckoutCalculationService::applyCoupon() -> CheckoutPricingEngine so
     * this is the *same* validation recalculateCart() re-runs on every
     * subsequent cart load — a coupon that passes here cannot later fail
     * silently at recalculation for a reason this method didn't already
     * check (see recalculateCart()).
     */
    public function applyCoupon(Cart $cart, ?Customer $customer, string $code): Coupon
    {
        $coupon = Coupon::where('code', $code)
            ->where('is_active', true)
            ->where('valid_from', '<=', now())
            ->where('valid_until', '>=', now())
            ->firstOrFail();

        $subtotal = Money::number(round($cart->items()->get()->sum(fn (CartItem $item) => $item->unit_price * $item->quantity), 2));

        $result = $this->calculationService->applyCoupon(
            $coupon,
            $customer,
            $subtotal,
            $cart->currency,
            $cart->items()->get()->all(),
            $cart->country_id,
        );

        if ($result['error']) {
            throw new \DomainException($result['error']);
        }

        $cart->update(['coupon_id' => $coupon->id]);
        $this->recalculateCart($cart);

        return $coupon;
    }

    public function removeCoupon(Cart $cart): void
    {
        $cart->update(['coupon_id' => null]);
        $this->recalculateCart($cart);
    }

    /**
     * Recalculates cart totals from scratch using live vendor_listing prices.
     * Called after every cart mutation so totals can never go stale.
     *
     * Syncs unit_price to the listing's current price, drops items whose
     * listing is no longer active, recomputes discount via
     * CheckoutCalculationService (coupon scope/eligibility can change between
     * requests), and recomputes tax from the cart's country VAT rate.
     *
     * Annotates each surviving CartItem with a transient (non-persisted)
     * `price_changed` attribute so the API response can flag "price updated"
     * items to the client.
     */
    /**
     * Refresh the stored totals after a change made outside this service
     * (e.g. a warranty plan attached to or removed from a cart item).
     */
    public function refreshTotals(Cart $cart): void
    {
        $this->recalculateCart($cart);
    }

    /**
     * Re-price the cart only when a vendor/admin line's flash-sale price no longer matches
     * (a sale started, ended or sold out since the line was priced). Returns true when
     * prices were refreshed; the changed items carry the usual transient `price_changed`.
     */
    public function refreshFlashPricing(Cart $cart): bool
    {
        $cart->loadMissing(['items.vendorListing', 'items.adminListing']);

        $cart->loadMissing('items.marketerListing');
        app(CampaignLineResolver::class)->flush();

        $stale = $cart->items->contains(function (CartItem $item) use ($cart): bool {
            $listing = match (true) {
                $item->marketer_listing_id !== null => $item->marketerListing,
                $item->admin_listing_id !== null => $item->adminListing,
                default => $item->vendorListing,
            };

            if ($listing === null) {
                return false;
            }

            $live = $this->linePriceAttributes($listing, (int) $item->quantity, $cart);

            return $this->linePriceChanged($item, $live);
        });

        if ($stale) {
            $this->recalculateCart($cart);
        }

        return $stale;
    }

    /**
     * Price columns of a cart line (M2-16 flash price + M2-03 quantity offer, CampaignLineResolver): the charged
     * unit price, the flash-sale submission pricing it, the quantity offer applied and the campaign it belongs to.
     *
     * @return array{unit_price: int|float, flash_sale_submission_id: ?string, quantity_offer_id: ?string, campaign_flash_sale_id: ?string, pre_offer_unit_price: int|float|null, quantity_offer_discount: int|float}
     */
    private function linePriceAttributes(VendorListing|AdminListing|MarketerListing $listing, int $quantity, Cart $cart): array
    {
        $line = app(CampaignLineResolver::class)->resolve($listing, $quantity, $cart->user_id);

        return [
            'unit_price' => Money::number($line['unit_price']),
            'flash_sale_submission_id' => $line['flash_sale_submission_id'],
            'quantity_offer_id' => $line['quantity_offer_id'],
            'campaign_flash_sale_id' => $line['campaign_flash_sale_id'],
            'pre_offer_unit_price' => $line['quantity_offer_id'] !== null ? Money::number($line['pre_offer_unit_price']) : null,
            'quantity_offer_discount' => Money::number($line['quantity_offer_discount']),
        ];
    }

    /**
     * The per-unit price before any quantity offer moved (listing price edited, flash sale started / ended):
     * that is a "price changed" for the customer; reaching or leaving a quantity tier is not.
     *
     * @param  array<string, mixed>  $live  linePriceAttributes()
     */
    private function basePriceChanged(CartItem $item, array $live): bool
    {
        $before = (float) ($item->pre_offer_unit_price ?? $item->unit_price);
        $after = (float) ($live['pre_offer_unit_price'] ?? $live['unit_price']);

        return abs($before - $after) > 0.00005;
    }

    /**
     * Campaign labels of a cart line for the storefront (PROMO-ENGINE §9): campaign name, the campaign discount
     * (regular − flash price, whole line) and the quantity-offer saving with its tier label.
     *
     * @return array{campaign: array{id: string, name_en: string, name_ar: string, type: string, ends_at: ?string}|null, campaign_discount: int|float, quantity_offer: array{id: string, label: string, saving: int|float}|null, quantity_offer_discount: int|float}
     */
    public function campaignLinePresentation(CartItem $item, VendorListing|AdminListing|MarketerListing|null $listing): array
    {
        $campaign = $item->campaign_flash_sale_id ? FlashSale::find($item->campaign_flash_sale_id) : null;
        $regular = $listing ? ListingRef::regularPrice($listing) : 0;
        $preOffer = (float) ($item->pre_offer_unit_price ?? $item->unit_price);
        $offer = $item->quantity_offer_id ? ListingQuantityOffer::find($item->quantity_offer_id) : null;

        return [
            'campaign' => $campaign ? [
                'id' => $campaign->id,
                'name_en' => $campaign->name_en,
                'name_ar' => $campaign->name_ar,
                'type' => $campaign->campaign_type,
                'ends_at' => $campaign->sale_ends_at?->toIso8601String(),
            ] : null,
            'campaign_discount' => $item->flash_sale_submission_id !== null ? Money::number(round(max(0, $regular - $preOffer) * $item->quantity, 2)) : 0,
            'quantity_offer' => $offer ? [
                'id' => $offer->id,
                'label' => $offer->label(null, $listing?->currency),
                'saving' => Money::number($item->quantity_offer_discount),
            ] : null,
            'quantity_offer_discount' => Money::number($item->quantity_offer_discount ?? 0),
        ];
    }

    /** @param  array<string, mixed>  $live  linePriceAttributes() */
    private function linePriceChanged(CartItem $item, array $live): bool
    {
        return abs((float) $item->unit_price - (float) $live['unit_price']) > 0.00005
            || $item->flash_sale_submission_id !== $live['flash_sale_submission_id']
            || $item->quantity_offer_id !== $live['quantity_offer_id']
            || $item->campaign_flash_sale_id !== $live['campaign_flash_sale_id'];
    }

    private function recalculateCart(Cart $cart): void
    {
        $cart->load(array_merge(self::itemEagerLoads(), ['coupon', 'customer']));

        $priceChanges = [];

        foreach ($cart->items as $item) {
            if ($item->marketer_listing_id !== null) {
                $listing = $item->marketerListing;

                if (! $listing || $listing->status !== MarketerListingStatus::Active) {
                    $item->delete();

                    continue;
                }

                // M2-03 / M2-12: a marketer's own listing can carry quantity offers and Nawy campaign prices.
                $live = $this->linePriceAttributes($listing, (int) $item->quantity, $cart);

                if ($this->basePriceChanged($item, $live)) {
                    $priceChanges[$item->id] = true;
                }

                if ($this->linePriceChanged($item, $live)) {
                    $item->update($live);
                }

                continue;
            }

            if ($item->admin_listing_id !== null) {
                $listing = $item->adminListing;

                if (! $listing || $listing->status !== AdminListingStatus::Active) {
                    $item->delete();

                    continue;
                }

            } else {
                $listing = $item->vendorListing;

                if (! $listing || $listing->status !== VendorListingStatus::Active) {
                    $item->delete();

                    continue;
                }
            }

            // M2-16 / M2-03: a live flash sale prices the line at its flash price and a reached quantity
            // offer lowers it further; when the sale ends or sells out the line goes back (flagged below).
            $live = $this->linePriceAttributes($listing, (int) $item->quantity, $cart);

            if ($this->basePriceChanged($item, $live)) {
                $priceChanges[$item->id] = true;
            }

            if ($this->linePriceChanged($item, $live)) {
                $item->update($live);
            }
        }

        $cart->unsetRelation('items');
        $cart->load(self::itemEagerLoads());

        $subtotal = Money::number(round($cart->items->sum(fn (CartItem $item) => $item->unit_price * $item->quantity), 2));

        $discount = 0;
        $couponError = null;
        if ($cart->coupon) {
            // Same validation applyCoupon() ran when the coupon was first
            // attached (CheckoutCalculationService -> CheckoutPricingEngine
            // is the single source of truth used at both apply-time and
            // recalculation-time), so a coupon accepted here cannot silently
            // fail later for a reason apply-time didn't already check. It
            // can still legitimately stop being eligible between requests
            // (e.g. cart contents changed so min_order_amount is no longer
            // met, or the cart's country/currency changed) — in that case we
            // detach the coupon and surface why, instead of leaving
            // coupon_id set while quietly showing a 0 discount.
            $result = $this->calculationService->applyCoupon(
                $cart->coupon,
                $cart->customer,
                $subtotal,
                $cart->currency,
                $cart->items->all(),
                $cart->country_id,
            );

            if ($result['error']) {
                $couponError = $result['error'];
                $cart->update(['coupon_id' => null]);
                $cart->unsetRelation('coupon');
            } else {
                $discount = $result['discount'];
            }
        }

        $country = Country::find($cart->country_id);
        $taxable = max(0, $subtotal - $discount);
        // Checkout charges a selected extended warranty (plus its VAT) on top of
        // the products, so the cart total has to include it too.
        $warrantyTotal = $cart->warrantyTotal();
        $estimatedTax = $country
            ? Money::number(
                $this->calculationService->calculateTax($taxable, $country)
                + $this->calculationService->calculateTax($warrantyTotal, $country)
            )
            : 0;

        $cart->update([
            'subtotal' => $subtotal,
            'discount' => $discount,
            'estimated_shipping' => 0,
            'estimated_tax' => $estimatedTax,
            'estimated_total' => Money::number(max(0, $subtotal - $discount + $warrantyTotal + $estimatedTax)),
            'affiliate_promo_code_id' => $cart->affiliate_promo_code_id,
            'expires_at' => now()->addDays(30),
        ]);

        foreach ($cart->items as $item) {
            $item->setAttribute('price_changed', $priceChanges[$item->id] ?? false);
        }

        // Transient, non-persisted (there is no coupon_error column). Synced
        // as "original" immediately so it never gets swept into a later,
        // unrelated $cart->update()/save() call's dirty-attribute diff in
        // the same request (which would otherwise fail with "Unknown column
        // 'coupon_error'").
        $cart->setAttribute('coupon_error', $couponError);
        $cart->syncOriginalAttribute('coupon_error');
    }

    /**
     * Today's order cutoff for $method as an ISO-8601 instant, or null when none applies.
     */
    private function orderCutoffAt(ShippingMethod $method, string $timezone): ?string
    {
        if (! $method->order_cutoff_time) {
            return null;
        }

        $now = Carbon::now($timezone);
        $cutoff = Carbon::parse($now->toDateString().' '.$method->order_cutoff_time, $timezone);

        return $now->lessThan($cutoff) ? $cutoff->toIso8601String() : null;
    }

    /**
     * Groups cart items by their selected_shipping_method_id so the app can
     * render a Noon-style cart with items grouped under their delivery
     * method. Items with no selection yet fall into a shared "unassigned"
     * group (null method).
     *
     * With a delivery address, each group also carries `distance_pricing` (client item #19): the distance-based
     * delivery outcome for that address (null when the zone/method has no distance rule).
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildShippingGroups(Cart $cart, ?string $countryId, ?Address $address = null): array
    {
        $items = CartItem::where('cart_id', $cart->id)
            ->with([
                'vendorListing.vendor',
                'adminListing',
                'marketerListing',
                'selectedShippingMethod',
                'vendorListing.productVariant.product',
                'vendorListing.productVariant.images',
                'adminListing.productVariant.product',
                'adminListing.productVariant.images',
                'marketerListing.productVariant.product.images',
                'marketerListing.productVariant.images',
                'warrantyPlan',
            ])
            ->get();

        if ($items->isEmpty()) {
            return [];
        }

        $groups = $items->groupBy('selected_shipping_method_id');

        $variantIds = $items->map(function (CartItem $item) {
            $isMarketer = (bool) $item->marketer_listing_id;
            $isVendor = ! $isMarketer && (bool) $item->vendor_listing_id;
            $listing = $isMarketer
                ? $item->marketerListing
                : ($isVendor ? $item->vendorListing : $item->adminListing);

            return $listing?->productVariant?->id;
        })->filter()->unique()->values();

        $imagesByVariant = $this->imageResolver->forVariants($variantIds);

        $country = $countryId ? Country::find($countryId) : null;
        $timezone = $country?->timezone ?: 'Asia/Dubai';

        return $groups->map(function ($groupItems) use ($countryId, $country, $address, $imagesByVariant, $timezone) {
            $method = $groupItems->first()->selectedShippingMethod;

            $groupSubtotal = Money::number(round($groupItems->sum(fn (CartItem $item) => $item->unit_price * $item->quantity), 2));

            $threshold = ($method && $countryId)
                ? CountryShippingSetting::where('country_id', $countryId)
                    ->where('shipping_method_id', $method->id)
                    ->value('free_shipping_threshold')
                : null;

            $isFreeShipping = $threshold !== null && $groupSubtotal >= $threshold;

            $distancePricing = ($method && $country && $address)
                ? $this->calculationService->calculateShipping($address, $country, $method->id, $groupItems->all())['distance']
                : null;

            if ($distancePricing && in_array($distancePricing['status'], [DistanceDeliveryStatus::FreeByOrderAmount->value, DistanceDeliveryStatus::FreeWithinRadius->value], true)) {
                $isFreeShipping = true;
            }

            return [
                'shipping_method' => $method ? [
                    'id' => $method->id,
                    'name' => $method->name,
                    'code' => $method->code,
                    'badge_label_en' => $method->badge_label_en,
                    'badge_label_ar' => $method->badge_label_ar,
                    'badge_color_hex' => $method->badge_color_hex,
                    'is_express_type' => (bool) $method->is_express_type,
                    // Latest promised delivery day (Y-m-d, country timezone) for "Get it by …".
                    'estimated_delivery_date' => $method->computeEstimatedDeliveryDate($timezone)
                        ->addDays((int) $groupItems->max(fn (CartItem $item) => $item->vendorListing?->preparation_days ?? $item->adminListing?->preparation_days))
                        ->toDateString(),
                    // Absolute end of today's order window (ISO-8601) for "Order within …"; null when the
                    // method has no cutoff or it has already passed.
                    'order_cutoff_at' => $this->orderCutoffAt($method, $timezone),
                ] : null,
                'is_free_shipping' => $isFreeShipping,
                'distance_pricing' => $distancePricing,
                'group_subtotal' => $groupSubtotal,
                'items_count' => $groupItems->count(),
                'items' => $groupItems->map(function (CartItem $item) use ($method, $imagesByVariant) {
                    $isMarketer = (bool) $item->marketer_listing_id;
                    $isVendor = ! $isMarketer && (bool) $item->vendor_listing_id;
                    $listing = $isMarketer
                        ? $item->marketerListing
                        : ($isVendor ? $item->vendorListing : $item->adminListing);
                    $listingType = $isMarketer ? 'marketer' : ($isVendor ? 'vendor' : 'admin');
                    $variant = $listing?->productVariant;
                    $product = $variant?->product;
                    // ListingImageResolver applies the variant-first / product-fallback rule.
                    $images = $variant ? ($imagesByVariant[$variant->id] ?? []) : [];
                    $primaryImageUrl = $images[0]->url ?? null;

                    return [
                        'id' => $item->id,
                        'quantity' => $item->quantity,
                        'unit_price' => $item->unit_price,
                        // M2-16 / M2-03: a flash-priced or quantity-offer line shows its regular price struck through.
                        'compare_at_price' => (($item->flash_sale_submission_id !== null || $item->quantity_offer_id !== null) && $listing)
                            ? Money::number(ListingRef::regularPrice($listing))
                            : null,
                        'is_flash_price' => $item->flash_sale_submission_id !== null,
                        ...$this->campaignLinePresentation($item, $listing),
                        'line_total' => Money::number(round($item->unit_price * $item->quantity, 2)),
                        'product_url' => "/products/{$variant?->id}/".($isMarketer ? $item->marketer_listing_id : ($isVendor ? $item->vendor_listing_id : $item->admin_listing_id)),
                        'product_name_en' => $product?->name_en,
                        'product_name_ar' => $product?->name_ar,
                        'max_order_quantity' => $listing?->max_order_quantity,
                        'variant_name' => ($variant && $product) ? $variant->setRelation('product', $product)->displayName() : $variant?->variant_name,
                        'primary_image' => $primaryImageUrl,
                        'image' => $primaryImageUrl ? ['url' => $primaryImageUrl, 'alt' => $images[0]->alt ?? ['ar' => null, 'en' => null]] : null,
                        'images' => array_map(fn ($i) => $i->toArray(), $images),
                        'listing_id' => $isMarketer ? $item->marketer_listing_id : ($isVendor ? $item->vendor_listing_id : $item->admin_listing_id),
                        'listing_type' => $listingType,
                        'vendor' => ($isVendor && $item->vendorListing?->vendor) ? [
                            'id' => $item->vendorListing->vendor->id,
                            'store_name' => $item->vendorListing->vendor->store_name,
                        ] : null,
                        'selected_shipping_method' => [
                            'id' => $method?->id,
                            'name' => $method?->name,
                            'code' => $method?->code,
                        ],
                        'warranty_plan' => $item->warrantyPlan ? [
                            'id' => $item->warrantyPlan->id,
                            'name' => $item->warrantyPlan->localized_name,
                            'duration_months' => $item->warrantyPlan->duration_months,
                            'duration_label' => $item->warrantyPlan->duration_label,
                            'price' => $item->warrantyPlan->resolvePrice($item->unit_price),
                            'currency' => $item->warrantyPlan->currency,
                            'image_url' => $item->warrantyPlan->image_url,
                        ] : null,
                        'custom_attributes' => $this->presentCartItemCustomValues($item),
                    ];
                })->values(),
            ];
        })->values()->all();
    }
}
