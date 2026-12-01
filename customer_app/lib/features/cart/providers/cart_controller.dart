import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_provider.dart';
import '../../../core/config/site_controller.dart';
import '../../auth/providers/auth_controller.dart';
import '../data/cart_actions.dart';
import '../data/cart_models.dart';
import '../data/cart_repository.dart';

/// The cart, app-wide (tab, badge, checkout). Rebuilds when the user logs in
/// or out or switches country (carts are per customer|guest and per site).
///
/// A guest without a stored cart token has no cart yet: return [Cart.empty]
/// instead of calling `/cart`, which would create an empty guest cart.
final cartProvider = AsyncNotifierProvider<CartController, Cart>(CartController.new);

class CartController extends AsyncNotifier<Cart> {
  CartRepository get _repo => ref.read(cartRepositoryProvider);

  @override
  Future<Cart> build() async {
    final auth = ref.watch(authProvider.select((s) => s.status));
    final site = currentSiteCode(ref.watch(siteProvider));
    if (auth == AuthStatus.unknown) return Cart.empty;
    if (auth == AuthStatus.guest) {
      final token = await ref.read(tokenStoreProvider).guestCartToken(site);
      if (token == null) return Cart.empty;
    }
    return _repo.get();
  }

  /// Re-reads the cart; keeps showing the old one meanwhile.
  Future<void> refresh() async {
    final next = await AsyncValue.guard(_repo.get);
    // Keep the previous cart on a failed refresh (e.g. offline): writes rethrow below.
    if (next.hasError && state.hasValue) return;
    state = next;
  }

  Future<void> _write(Future<void> Function() op) async {
    try {
      await op();
    } finally {
      await refresh();
    }
  }

  /// Optimistic quantity change: the line updates at once, then the server's
  /// totals replace it. On error the server state comes back.
  Future<void> setQuantity(CartItem item, int qty) {
    final cur = state.value;
    if (cur != null) {
      state = AsyncData(Cart(
        id: cur.id,
        currency: cur.currency,
        summary: cur.summary,
        items: [
          for (final i in cur.items)
            if (i.id == item.id) _withQty(i, qty) else i,
        ],
        groups: cur.groups,
        coupon: cur.coupon,
        wallet: cur.wallet,
        expiresAt: cur.expiresAt,
        warrantyPlans: cur.warrantyPlans,
        suggested: cur.suggested,
        installments: cur.installments,
        cardOffers: cur.cardOffers,
      ));
    }
    return _write(() => _repo.setQuantity(item.id, qty));
  }

  Future<void> remove(CartItem item) => _write(() => _repo.remove(item.id));
  Future<void> clear() => _write(_repo.clear);

  /// Undo for a removed line: add the same listing back with its quantity.
  Future<void> restore(CartItem item) => _write(() async {
        await ref.read(cartActionsProvider).add(
              CartLine(listingId: item.listingId, listingType: item.listingType, quantity: item.quantity, warrantyPlanId: item.warrantyPlanId),
              refresh: false,
            );
      });

  Future<void> setShipping(CartItem item, String methodId) =>
      _write(() => _repo.setQuantity(item.id, item.quantity, shippingMethodId: methodId));

  Future<void> setWarranty(CartItem item, String? planId) => _write(() => _repo.setWarranty(item.id, planId));
  Future<void> applyCoupon(String code) => _write(() => _repo.applyCoupon(code));
  Future<void> removeCoupon() => _write(_repo.removeCoupon);
  Future<void> useWallet(bool use) => _write(() => _repo.useWallet(use));

  static CartItem _withQty(CartItem i, int qty) => CartItem(
        id: i.id,
        listingId: i.listingId,
        listingType: i.listingType,
        listingRef: i.listingRef,
        name: i.name,
        productName: i.productName,
        imageUrl: i.imageUrl,
        unitPrice: i.unitPrice,
        quantity: qty,
        lineTotal: i.unitPrice * qty,
        maxQuantity: i.maxQuantity,
        vendorName: i.vendorName,
        inStock: i.inStock,
        priceChanged: i.priceChanged,
        shippingMethodId: i.shippingMethodId,
        shippingMethodName: i.shippingMethodName,
        applicableCoupons: i.applicableCoupons,
        warrantyPlanId: i.warrantyPlanId,
        warrantyName: i.warrantyName,
        warrantyPrice: i.warrantyPrice,
        customAttributes: i.customAttributes,
      );
}

/// Recommendation rails for the cart (filled and empty states).
final cartRecommendationsProvider = FutureProvider<List<RecoSection>>((ref) {
  ref.watch(siteProvider);
  return ref.watch(cartRepositoryProvider).recommendations();
});
