import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';
import '../providers/cart_controller.dart';

/// What the added-to-cart sheet shows (`POST /cart/items` → `data.item`, `data.cart`).
class AddToCartResult {
  const AddToCartResult({this.name = Translated.empty, this.imageUrl, this.cartTotal, this.currency, this.itemCount});

  final Translated name;
  final String? imageUrl;
  final num? cartTotal;
  final String? currency;
  final int? itemCount;

  factory AddToCartResult.fromJson(Object? data) {
    final j = asMap(data) ?? const {};
    final item = asMap(j['item']) ?? const {};
    final cart = asMap(j['cart']) ?? const {};
    final summary = asMap(cart['summary']) ?? const {};
    return AddToCartResult(
      name: Translated.firstOf(item, ['name', 'product_name']),
      imageUrl: asString(item['thumbnail']) ?? asString(asMap(item['image'])?['url']) ?? asString(item['primary_image']),
      cartTotal: asNum(summary['estimated_total']) ?? asNum(summary['subtotal']),
      currency: asString(cart['currency']),
      itemCount: asInt(summary['item_count']),
    );
  }
}

/// One line for `POST /cart/items` / `/cart/items/bulk`.
class CartLine {
  const CartLine({
    required this.listingId,
    required this.listingType,
    this.quantity = 1,
    this.warrantyPlanId,
    this.shippingMethodId,
    this.customAttributeValues = const [],
  });

  final String listingId;

  /// vendor | admin | marketer.
  final String listingType;
  final int quantity;
  final String? warrantyPlanId;
  final String? shippingMethodId;

  /// Made-to-measure values: `{product_custom_attribute_id, value}` (M2-34).
  final List<Map<String, String>> customAttributeValues;

  /// API_CONTRACT §6.1: admin → `admin_listing_id`; vendor and marketer → `vendor_listing_id`.
  Map<String, dynamic> toJson({bool bulk = false}) {
    final type = const {'vendor', 'admin', 'marketer'}.contains(listingType) ? listingType : 'vendor';
    final idKey = switch (type) {
      'admin' => 'admin_listing_id',
      'marketer' when bulk => 'marketer_listing_id',
      _ => 'vendor_listing_id',
    };
    return {
      'listing_type': type,
      idKey: listingId,
      'quantity': quantity,
      'warranty_plan_id': ?warrantyPlanId,
      'shipping_method_id': ?shippingMethodId,
      if (customAttributeValues.isNotEmpty) 'custom_attribute_values': customAttributeValues,
    };
  }
}

/// Cart writes used by shopping screens. Guests are identified by the stored
/// `X-Cart-Token` (the interceptor adds it and saves the one the first
/// response returns). **Write path: verify only against the local backend
/// (PLAN §8).**
class CartActions {
  CartActions(this._api, this._ref);
  final ApiClient _api;
  final Ref _ref;

  Future<AddToCartResult> add(CartLine line, {bool refresh = true}) async {
    final r = await _api.post('/cart/items', body: line.toJson(), parse: AddToCartResult.fromJson);
    if (refresh) _ref.invalidate(cartProvider);
    return r;
  }

  Future<AddToCartResult> addAll(List<CartLine> lines) async {
    final r = await _api.post('/cart/items/bulk', body: {'items': [for (final l in lines) l.toJson(bulk: true)]}, parse: AddToCartResult.fromJson);
    _ref.invalidate(cartProvider);
    return r;
  }
}

final cartActionsProvider = Provider((ref) => CartActions(ref.watch(apiClientProvider), ref));
