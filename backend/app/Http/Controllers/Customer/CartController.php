<?php

namespace App\Http\Controllers\Customer;

use App\Enums\WalletOwnerType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\AddCartItemRequest;
use App\Http\Requests\Customer\AddCartItemsRequest;
use App\Http\Requests\Customer\ApplyCouponRequest;
use App\Http\Requests\Customer\UpdateCartItemRequest;
use App\Http\Resources\Customer\CartItemResource;
use App\Http\Resources\Customer\CartResource;
use App\Http\Responses\ApiResponse;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Wallet;
use App\Models\WarrantyPlan;
use App\Services\Ads\PlacementAdService;
use App\Services\BannerService;
use App\Services\Customer\CartService;
use App\Services\Customer\ListingIdentifierService;
use App\Services\Customer\SponsoredProductService;
use App\Services\SavingsBenefitsService;
use App\Services\WarrantyPlanService;
use App\Support\Money;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly ListingIdentifierService $listingIdentifierService,
        private readonly BannerService $bannerService,
        private readonly SavingsBenefitsService $savingsBenefitsService,
        private readonly WarrantyPlanService $warrantyPlanService,
        private readonly PlacementAdService $placementAds,
        private readonly SponsoredProductService $sponsored,
    ) {}

    private function resolveCart(Request $request): Cart
    {
        $customer = auth('customer')->user();
        $country = $request->attributes->get('country');

        if ($customer) {
            return $this->cartService->getOrCreateCart(
                $customer,
                $country->id,
                $country->currency_code
            );
        }

        $token = $request->attributes->get('guest_cart_token');
        if (! $token) {
            $token = (string) Str::uuid();
            $request->attributes->set('guest_cart_token', $token);
        }

        return $this->cartService->getOrCreateGuestCart(
            $token,
            $country->id,
            $country->currency_code
        );
    }

    /**
     * Resolves a CartItem by its own primary key and verifies it belongs to
     * the current customer/guest, without requiring the cart resolved from
     * the request's {country} segment to be the same cart the item lives in.
     * A cart is scoped per (customer|guest) + country (see CartService), so
     * a customer/guest legitimately has one cart per country; item-level
     * mutations (warranty, quantity, removal) must operate on whichever of
     * those carts actually owns the item, not force-resolve the "current"
     * country's cart and 404 when it doesn't match.
     *
     * Returns null if the item doesn't exist or isn't owned by the caller —
     * callers should treat that the same as "not found" (never leak whether
     * an item exists under someone else's cart).
     */
    private function resolveOwnedCartItem(Request $request, string $itemId): ?CartItem
    {
        $item = CartItem::with('cart')->find($itemId);

        if (! $item || ! $item->cart) {
            return null;
        }

        $cart = $item->cart;
        $customer = auth('customer')->user();

        if ($customer) {
            if ($cart->user_id !== $customer->id) {
                return null;
            }
        } else {
            $token = $request->attributes->get('guest_cart_token');

            if (! $token || $cart->session_token !== $token || $cart->user_id !== null) {
                return null;
            }
        }

        return $item;
    }

    private function cartResponse(Cart $cart, array $extra = [], string $message = 'Success', int $code = 200): JsonResponse
    {
        $data = array_merge(['cart' => new CartResource($cart)], $extra);

        if ($cart->session_token) {
            $data['guest_cart_token'] = $cart->session_token;
        }

        return ApiResponse::success($data, $message, $code);
    }

    public function show(Request $request, $country): JsonResponse
    {
        $cart = $this->resolveCart($request);

        // M2-16: a flash sale that started, ended or sold out since the cart was priced
        // re-prices the affected lines (flagged price_changed). loadMissing keeps those flags.
        $this->cartService->refreshFlashPricing($cart);

        $cart->loadMissing([
            'items.vendorListing.vendor',
            'items.vendorListing.productVariant.product.category',
            'items.vendorListing.productVariant.product.images',
            'items.vendorListing.productVariant.images',
            'items.vendorListing.warehouseInventories',
            'items.vendorListing.primaryShippingMethod',
            'items.adminListing.productVariant.product.category',
            'items.adminListing.productVariant.product.images',
            'items.adminListing.productVariant.images',
            'items.adminListing.warehouseInventories',
            'items.adminListing.primaryShippingMethod',
            'items.marketerListing.productVariant.product.category',
            'items.marketerListing.productVariant.product.images',
            'items.marketerListing.productVariant.images',
            'items.selectedShippingMethod',
            'items.warrantyPlan',
            'coupon',
        ]);

        $country = $request->attributes->get('country');

        return $this->cartResponse($cart, [
            'shipping_groups' => $this->cartService->buildShippingGroups($cart, $country?->id, $this->resolveDeliveryAddress($request)),
            'cart_banner' => $this->resolveCartBanner($request),
            'savings_and_benefits' => $this->savingsBenefitsService->get(
                $cart->estimated_total,
                $cart->country_id,
                $cart->currency,
            ),
            'wallet' => $this->resolveWalletInfo($cart),
            'item_warranty_plans' => $country ? $this->buildItemWarrantyPlans($cart, $country) : [],
            'suggested_products' => $country ? $this->resolveSuggestedProducts($cart, $country) : [],
        ]);
    }

    /**
     * Sponsored "you might also like" items for the cart page, drawn from the
     * categories of products already in the cart. Excludes page-1 restriction
     * quirks by always treating the cart as page 1 (there is no pagination here).
     */
    private function resolveSuggestedProducts(Cart $cart, $country): array
    {
        $categoryIds = $cart->items
            ->map(function ($item) {
                $listing = $item->vendorListing ?? $item->adminListing ?? $item->marketerListing;

                return $listing?->productVariant?->product?->category_id;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($categoryIds)) {
            return [];
        }

        return $this->sponsored->inject(
            items: [],
            country: $country,
            page: 1,
            placement: 'cart_suggestions',
            query: null,
            categoryIds: $categoryIds,
            attributeFilters: [],
            slots: [1, 2, 3],
        );
    }

    /**
     * Builds a map of cart_item_id => available warranty plans for that item's product,
     * priced against the item's unit_price.
     *
     * @return array<string, array>
     */
    private function buildItemWarrantyPlans(Cart $cart, $country): array
    {
        $map = [];

        foreach ($cart->items as $item) {
            $listing = $item->vendor_listing_id ? $item->vendorListing : $item->adminListing;
            $product = $listing?->productVariant?->product;

            if (! $product) {
                continue;
            }

            $map[$item->id] = $this->warrantyPlanService->getPlansForProduct(
                $product,
                $country->id,
                $country->currency_code,
                $item->unit_price,
            );
        }

        return $map;
    }

    /**
     * Toggles whether the customer wants to pay with their wallet balance.
     * When enabled, applies min(wallet balance, estimated_total); when
     * disabled, clears the amount. Persists to carts.wallet_amount_to_use so
     * CheckoutService can read it when the order is placed.
     */
    public function toggleWallet(Request $request, $country): JsonResponse
    {
        $customer = auth('customer')->user();

        if (! $customer) {
            return ApiResponse::error(__('common.exceptions.cart.wallet_login_required'), [], 401);
        }

        $cart = $this->resolveCart($request);
        $useWallet = $request->boolean('use_wallet');

        if ($useWallet) {
            $wallet = Wallet::where('owner_type', WalletOwnerType::Customer)
                ->where('owner_id', $customer->id)
                ->where('currency', $cart->currency)
                ->first();

            $walletAmount = min($wallet?->balance ?? 0, $cart->estimated_total);
        } else {
            $walletAmount = 0;
        }

        $cart->update(['wallet_amount_to_use' => $walletAmount]);

        return $this->cartResponse($cart, [
            'wallet' => $this->resolveWalletInfo($cart),
        ], __('common.exceptions.cart.wallet_usage_updated'));
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveWalletInfo(Cart $cart): array
    {
        $customer = auth('customer')->user();

        if (! $customer) {
            return [
                'balance' => 0,
                'currency_code' => $cart->currency,
                'applicable' => false,
                'max_usable' => 0,
                'remaining_after_wallet' => $cart->estimated_total,
            ];
        }

        $customerCurrency = $customer->country?->currency_code;

        $wallet = Wallet::where('owner_type', WalletOwnerType::Customer)
            ->where('owner_id', $customer->id)
            ->where('currency', $cart->currency)
            ->first();
        $walletBalance = $wallet?->balance ?? 0;
        $walletCurrency = $wallet?->currency ?? $customerCurrency;

        $walletApplicable = $walletBalance > 0 && $walletCurrency === $cart->currency;

        $maxUsable = $walletApplicable ? min($walletBalance, $cart->estimated_total) : 0;
        $applied = $walletApplicable ? min($cart->wallet_amount_to_use, $maxUsable) : 0;

        return [
            'balance' => $walletBalance,
            'currency_code' => $walletCurrency,
            'applicable' => $walletApplicable,
            'max_usable' => $maxUsable,
            'amount_applied' => $applied,
            'remaining_after_wallet' => Money::number(round($cart->estimated_total - $applied, 4)),
        ];
    }

    /**
     * Address used to preview distance-based delivery in the cart: the requested one (?address_id, own
     * addresses only) or the customer's default (non-billing) address. Guests have none.
     */
    private function resolveDeliveryAddress(Request $request): ?Address
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return null;
        }

        $addressId = $request->query('address_id');

        return $customer->addresses()
            ->when(
                $addressId,
                fn ($query) => $query->whereKey($addressId),
                fn ($query) => $query->where('is_default', 1)->where('address_type', '!=', 'billing'),
            )
            ->first();
    }

    private function resolveCartBanner(Request $request): ?array
    {
        $country = $request->attributes->get('country');
        $audience = auth('customer')->check() ? 'logged_in' : 'guest';
        $sessionId = $request->header('X-Session-Id') ?? $request->cookie('session_id') ?? ($request->hasSession() ? $request->session()->getId() : null);

        if (! $country) {
            return null;
        }

        return $this->placementAds->resolve('cart_banner', $country, $audience, $sessionId);
    }

    public function addItem(AddCartItemRequest $request, $country): JsonResponse
    {
        $cart = $this->resolveCart($request);
        $countryId = $request->attributes->get('country')->id;

        $listingType = $request->input('listing_type', 'vendor');

        $customAttributeValues = $request->input('custom_attribute_values', []);

        try {
            if ($listingType === 'admin') {
                $item = $this->cartService->addAdminItem($cart, $request->admin_listing_id, $request->quantity, $request->shipping_method_id, $countryId, $customAttributeValues);
            } elseif ($listingType === 'marketer') {
                $item = $this->cartService->addMarketerItem($cart, $request->vendor_listing_id, $request->quantity, $countryId);
            } else {
                $item = $this->cartService->addItem($cart, $request->vendor_listing_id, $request->quantity, $request->shipping_method_id, $countryId, $customAttributeValues);
            }
        } catch (\DomainException $e) {
            return ApiResponse::error($e->getMessage(), [], 422);
        }

        if ($request->filled('warranty_plan_id')) {
            $country = $request->attributes->get('country');
            $error = $this->applyWarrantyPlanToItem($item, $request->input('warranty_plan_id'), $country);

            if ($error) {
                return ApiResponse::error($error, [], 422);
            }
        }

        $item->load([
            'vendorListing.vendor',
            'vendorListing.productVariant.product.images',
            'vendorListing.productVariant.images',
            'vendorListing.primaryShippingMethod',
            'vendorListing.warehouseInventories',
            'adminListing.productVariant.product.images',
            'adminListing.productVariant.images',
            'marketerListing.productVariant.product.images',
            'marketerListing.productVariant.images',
            'selectedShippingMethod',
            'warrantyPlan',
        ]);

        return $this->cartResponse($cart, [
            'item' => new CartItemResource($item),
            'listing_ref' => $listingType === 'vendor' ? $this->listingIdentifierService->buildListingRef($item->vendorListing) : null,
        ], __('common.exceptions.cart.item_added'), 201);
    }

    public function addItems(AddCartItemsRequest $request, $country): JsonResponse
    {
        $cart = $this->resolveCart($request);
        $countryId = $request->attributes->get('country')->id;

        try {
            $this->cartService->addItems($cart, $request->items, $countryId);
        } catch (\DomainException $e) {
            return ApiResponse::error($e->getMessage(), [], 422);
        }

        return $this->cartResponse($cart, [], __('common.exceptions.cart.items_added'), 201);
    }

    public function updateItem(UpdateCartItemRequest $request, $country, string $id): JsonResponse
    {
        $owned = $this->resolveOwnedCartItem($request, $id);

        if (! $owned) {
            return ApiResponse::error(__('common.exceptions.cart.item_not_found'), [], 404);
        }

        $cart = $owned->cart;
        $countryId = $request->attributes->get('country')->id;

        try {
            $item = $this->cartService->updateItem($cart, $id, $request->quantity, $request->shipping_method_id, $request->has('shipping_method_id'), $countryId);
        } catch (ModelNotFoundException) {
            return ApiResponse::error(__('common.exceptions.cart.item_not_found'), [], 404);
        } catch (\DomainException $e) {
            return ApiResponse::error($e->getMessage(), [], 422);
        }

        $item->load([
            'vendorListing.vendor',
            'vendorListing.productVariant.product.images',
            'vendorListing.productVariant.images',
            'vendorListing.primaryShippingMethod',
            'vendorListing.warehouseInventories',
            'adminListing.productVariant.product.images',
            'adminListing.productVariant.images',
            'adminListing.warehouseInventories',
            'marketerListing.productVariant.product.images',
            'marketerListing.productVariant.images',
            'selectedShippingMethod',
        ]);

        $listing = $item->vendor_listing_id
            ? $item->vendorListing
            : ($item->admin_listing_id ? $item->adminListing : null);

        return ApiResponse::success([
            'cart' => new CartResource($cart),
            'item' => new CartItemResource($item),
            'listing_ref' => $listing
                ? $this->listingIdentifierService->buildListingRef($listing)
                : null,
        ], __('common.exceptions.cart.item_updated'));
    }

    /**
     * Shared warranty-plan validation/assignment for both addItem() and
     * updateItemWarranty() — the two entry points a warranty can be attached
     * from must enforce the exact same applicability rule (plan active +
     * applicable to the item's product in this country at the item's unit
     * price), rather than addItem() silently setting whatever plan id it was
     * given. Callers keep their own status-code mapping for "plan doesn't
     * exist" (updateItemWarranty uses 404 for that case; addItem treats it
     * as a 422 validation error) since the error message alone doesn't
     * distinguish the two.
     *
     * @return string|null an error message on failure, or null on success
     *                     (in which case the item's warranty_plan_id has
     *                     already been updated)
     */
    private function applyWarrantyPlanToItem(CartItem $item, ?string $warrantyPlanId, $country): ?string
    {
        if ($warrantyPlanId === null) {
            $item->update(['warranty_plan_id' => null]);
            $this->cartService->refreshTotals($item->cart);

            return null;
        }

        $plan = WarrantyPlan::active()->find($warrantyPlanId);

        if (! $plan) {
            return __('common.exceptions.cart.warranty_plan_not_found');
        }

        $listing = $item->vendor_listing_id ? $item->vendorListing : $item->adminListing;
        $product = $listing?->productVariant?->product;

        $applicablePlanIds = $product && $country
            ? collect($this->warrantyPlanService->getPlansForProduct($product, $country->id, $country->currency_code, $item->unit_price))
                ->pluck('id')
                ->all()
            : [];

        if (! in_array($plan->id, $applicablePlanIds, true)) {
            return __('common.exceptions.cart.warranty_plan_not_applicable');
        }

        $item->update(['warranty_plan_id' => $plan->id]);
        // The warranty is part of the cart total (checkout charges it), and guest
        // carts are not recalculated on load — refresh the totals now.
        $this->cartService->refreshTotals($item->cart);

        return null;
    }

    public function updateItemWarranty(Request $request, $country, string $id): JsonResponse
    {
        $request->validate([
            'warranty_plan_id' => ['nullable', 'uuid', 'exists:warranty_plans,id'],
        ]);

        $item = $this->resolveOwnedCartItem($request, $id);

        if (! $item) {
            return ApiResponse::error(__('common.exceptions.cart.item_not_found'), [], 404);
        }

        $cart = $item->cart;

        $warrantyPlanId = $request->input('warranty_plan_id');
        $country = $request->attributes->get('country');

        $error = $this->applyWarrantyPlanToItem($item, $warrantyPlanId, $country);

        if ($error) {
            $code = $error === __('common.exceptions.cart.warranty_plan_not_found') ? 404 : 422;

            return ApiResponse::error($error, [], $code);
        }

        $item->load([
            'vendorListing.vendor',
            'vendorListing.productVariant.product.images',
            'vendorListing.productVariant.images',
            'vendorListing.primaryShippingMethod',
            'vendorListing.warehouseInventories',
            'adminListing.productVariant.product.images',
            'adminListing.productVariant.images',
            'adminListing.warehouseInventories',
            'selectedShippingMethod',
            'warrantyPlan',
        ]);

        return ApiResponse::success([
            'cart' => new CartResource($cart),
            'item' => new CartItemResource($item),
        ], __('common.exceptions.cart.warranty_updated'));
    }

    public function removeItem(Request $request, $country, string $id): JsonResponse
    {
        $owned = $this->resolveOwnedCartItem($request, $id);

        if (! $owned) {
            return ApiResponse::error(__('common.exceptions.cart.item_not_found'), [], 404);
        }

        $cart = $owned->cart;

        try {
            $this->cartService->removeItem($cart, $id);
        } catch (ModelNotFoundException) {
            return ApiResponse::error(__('common.exceptions.cart.item_not_found'), [], 404);
        }

        return ApiResponse::success(new CartResource($cart), __('common.exceptions.cart.item_removed'));
    }

    public function clear(Request $request, $country): JsonResponse
    {
        $cart = $this->resolveCart($request);

        $this->cartService->clearCart($cart);

        return ApiResponse::success(null, __('common.exceptions.cart.cleared'));
    }

    public function applyCoupon(ApplyCouponRequest $request, $country): JsonResponse
    {
        $customer = auth('customer')->user();
        $cart = $this->resolveCart($request);

        try {
            $coupon = $this->cartService->applyCoupon($cart, $customer, $request->code);
        } catch (ModelNotFoundException) {
            return ApiResponse::error(__('common.exceptions.cart.coupon_not_found'), [], 404);
        } catch (\DomainException $e) {
            return ApiResponse::error($e->getMessage(), [], 422);
        }

        return ApiResponse::success(new CartResource($cart), __('common.exceptions.cart.coupon_applied', ['code' => $coupon->code]));
    }

    public function removeCoupon(Request $request, $country): JsonResponse
    {
        $cart = $this->resolveCart($request);

        $this->cartService->removeCoupon($cart);

        return ApiResponse::success(new CartResource($cart), __('common.exceptions.cart.coupon_removed'));
    }

    public function applyPromoCode(ApplyCouponRequest $request, $country): JsonResponse
    {
        $customer = auth('customer')->user();
        $cart = $this->resolveCart($request);
        $code = $request->code;

        try {
            $coupon = $this->cartService->applyCoupon($cart, $customer, $code);
        } catch (ModelNotFoundException) {
            return ApiResponse::error(__('common.exceptions.cart.coupon_not_found'), [], 404);
        } catch (\DomainException $e) {
            return ApiResponse::error($e->getMessage(), [], 422);
        }

        return ApiResponse::success([
            'success' => true,
            'message' => __('common.exceptions.cart.coupon_applied', ['code' => $code]),
            'data' => [
                'discount_amount' => $cart->discount,
                'type' => 'coupon',
            ],
            'cart' => new CartResource($cart),
        ], __('common.exceptions.cart.coupon_applied', ['code' => $code]));
    }

    public function removePromoCode(Request $request, $country): JsonResponse
    {
        $cart = $this->resolveCart($request);

        $this->cartService->removeCoupon($cart);

        return ApiResponse::success(new CartResource($cart), __('common.exceptions.cart.promo_removed'));
    }

    public function mergeCart(Request $request, $country): JsonResponse
    {
        $customer = auth('customer')->user();
        $country = $request->attributes->get('country');
        $token = $request->input('guest_cart_token');

        if (! $token) {
            return ApiResponse::error(__('common.exceptions.cart.guest_token_required'), [], 422);
        }

        $cart = $this->cartService->mergeGuestCart(
            $token,
            $customer,
            $country->id,
            $country->currency_code
        );

        return ApiResponse::success(new CartResource($cart), __('common.exceptions.cart.merged'));
    }
}
