import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/models/product_summary.dart';
import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';
import 'cart_models.dart';

/// A recommendation rail (`/cart/recommendations` sections, else bestsellers).
class RecoSection {
  const RecoSection({required this.title, required this.products, this.type, this.subtitle = Translated.empty, this.badges = const {}});
  final Translated title;
  final List<ProductSummary> products;

  /// `section_type`: nawy_options | best_sellers | ...
  final String? type;
  final Translated subtitle;

  /// listing id → `upsell_badge` (Nawy Options).
  final Map<String, Translated> badges;

  /// M1-01 "Complete your order with Nawy Options" (admin-picked listings).
  bool get isNawyOptions => type == 'nawy_options';
}

/// Cart reads and writes (API_CONTRACT §6.1). Guests are identified by the
/// `X-Cart-Token` header the interceptor adds. **Writes: local backend only.**
class CartRepository {
  CartRepository(this._api);
  final ApiClient _api;

  Future<Cart> get({int? addressId}) =>
      _api.get('/cart', query: {'address_id': ?addressId}, parse: Cart.fromJson);

  Future<void> setQuantity(String itemId, int quantity, {String? shippingMethodId}) =>
      _api.put('/cart/items/$itemId', body: {'quantity': quantity, 'shipping_method_id': ?shippingMethodId}, parse: (_) {});

  Future<void> remove(String itemId) => _api.delete('/cart/items/$itemId', parse: (_) {});

  Future<void> clear() => _api.delete('/cart', parse: (_) {});

  Future<void> setWarranty(String itemId, String? planId) =>
      _api.patch('/cart/items/$itemId/warranty', body: {'warranty_plan_id': planId}, parse: (_) {});

  /// Platform and vendor coupons both go through `/cart/coupon`; the server
  /// decides which lines a vendor coupon applies to.
  Future<void> applyCoupon(String code) => _api.post('/cart/coupon', body: {'code': code}, parse: (_) {});
  Future<void> removeCoupon() => _api.delete('/cart/coupon', parse: (_) {});

  Future<void> useWallet(bool use) => _api.post('/cart/wallet', body: {'use_wallet': use}, parse: (_) {});

  /// M1-01 report: a Nawy Options listing shown in the cart strip was added to
  /// the cart (`POST /cart/upsell-events`). Failures are ignored.
  Future<void> recordUpsellAdd(String adminListingId, {String? sessionId}) => _api
      .post<void>('/cart/upsell-events', body: {'admin_listing_id': adminListingId, 'session_id': ?sessionId}, parse: (_) {})
      .catchError((Object _) {});

  Future<List<RecoSection>> recommendations() async {
    final sections = await _api.get('/cart/recommendations', parse: (d) {
      return [
        for (final s in asMapList(asMap(d)?['sections']))
          RecoSection(
            title: Translated.firstOf(s, ['title', 'name']),
            products: asMapList(s['listings'] ?? s['products'] ?? s['items']).map(ProductSummary.fromJson).toList(),
            type: asString(s['section_type']),
            subtitle: Translated.field(s, 'subtitle'),
            badges: {
              for (final l in asMapList(s['listings']))
                if (asString(l['listing_id']) != null && Translated.parse(l['upsell_badge']).isNotEmpty)
                  asString(l['listing_id'])!: Translated.parse(l['upsell_badge']),
            },
          ),
      ].where((s) => s.products.isNotEmpty).toList();
    });
    if (sections.isNotEmpty) return sections;
    // Fallback: bestsellers (same as the empty-cart frame 08b).
    final page = await _api.getPage('/products', query: {'sort': 'best_selling'}, perPage: 12, item: ProductSummary.fromJson);
    return [if (page.items.isNotEmpty) RecoSection(title: Translated.empty, products: page.items)];
  }
}

final cartRepositoryProvider = Provider((ref) => CartRepository(ref.watch(apiClientProvider)));
