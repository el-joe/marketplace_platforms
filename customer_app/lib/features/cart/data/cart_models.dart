import '../../../core/models/product_summary.dart';
import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';
import '../../product/data/placement_banner.dart';

/// `GET /{site}/cart` (API_CONTRACT §6.1). Every field is read leniently:
/// mutations return different envelopes (`data.cart` vs the cart itself), so
/// the app always re-reads the full cart after a write.
class Cart {
  const Cart({
    this.id,
    this.currency = 'AED',
    this.summary = const CartSummary(),
    this.items = const [],
    this.groups = const [],
    this.coupon,
    this.couponError,
    this.wallet,
    this.expiresAt,
    this.warrantyPlans = const {},
    this.suggested = const [],
    this.installments = const [],
    this.cardOffers = const [],
    this.guestToken,
    this.banner,
  });

  final String? id;
  final String currency;
  final CartSummary summary;
  final List<CartItem> items;
  final List<ShippingGroup> groups;
  final AppliedCoupon? coupon;
  final String? couponError;
  final CartWallet? wallet;
  final DateTime? expiresAt;

  /// cart_item_id → plans (`item_warranty_plans`).
  final Map<String, List<WarrantyPlan>> warrantyPlans;
  final List<ProductSummary> suggested;
  final List<Map<String, dynamic>> installments;
  final List<Map<String, dynamic>> cardOffers;
  final String? guestToken;

  /// `cart_banner` placement (storefront cart `top-banner-slides`).
  final PlacementBanner? banner;

  static const empty = Cart();

  bool get isEmpty => items.isEmpty;
  int get itemCount => summary.itemCount ?? items.fold(0, (s, i) => s + i.quantity);

  /// Sum of (compare_at - price) is not sent; savings = discount + wallet.
  num get savings => (summary.discount ?? 0);

  /// True when any line is out of stock or its price changed since it was added.
  bool get hasBlockingIssue => items.any((i) => !i.inStock);

  CartItem? item(String id) {
    for (final i in items) {
      if (i.id == id) return i;
    }
    return null;
  }

  /// Every distinct applicable coupon across lines (offers chips).
  List<CartOffer> get offers {
    final seen = <String>{};
    final out = <CartOffer>[];
    for (final i in items) {
      for (final o in i.applicableCoupons) {
        if (seen.add(o.code)) out.add(o);
      }
    }
    return out;
  }

  /// Groups as the API sends them; when `shipping_groups` is missing, one
  /// group with every item (old payloads / guest carts).
  List<ShippingGroup> get displayGroups {
    if (groups.isNotEmpty) return groups;
    if (items.isEmpty) return const [];
    return [ShippingGroup(itemIds: [for (final i in items) i.id], subtotal: summary.subtotal)];
  }

  factory Cart.fromJson(Object? data) {
    final d = asMap(data) ?? const {};
    // Mutations sometimes return the cart object itself as `data`.
    final cart = asMap(d['cart']) ?? (d.containsKey('cart_id') ? d : const <String, dynamic>{});
    final plans = <String, List<WarrantyPlan>>{};
    final rawPlans = d['item_warranty_plans'];
    if (rawPlans is Map) {
      rawPlans.forEach((k, v) => plans['$k'] = asMapList(v).map(WarrantyPlan.fromJson).toList());
    }
    final savings = asMap(d['savings_and_benefits']) ?? const {};
    final coupon = asMap(cart['coupon']);
    return Cart(
      id: asString(cart['cart_id']),
      currency: asString(cart['currency']) ?? 'AED',
      summary: CartSummary.fromJson(asMap(cart['summary']) ?? const {}),
      items: asMapList(cart['items']).map(CartItem.fromJson).toList(),
      groups: asMapList(d['shipping_groups']).map(ShippingGroup.fromJson).toList(),
      coupon: coupon == null ? null : AppliedCoupon.fromJson(coupon),
      couponError: asString(cart['coupon_error']),
      wallet: asMap(d['wallet']) == null ? null : CartWallet.fromJson(asMap(d['wallet'])!),
      expiresAt: DateTime.tryParse(asString(cart['expires_at']) ?? ''),
      warrantyPlans: plans,
      suggested: asMapList(d['suggested_products']).map(ProductSummary.fromJson).toList(),
      installments: asMapList(savings['installments']),
      cardOffers: asMapList(savings['card_offers']),
      guestToken: asString(d['guest_cart_token']) ?? asString(cart['session_token']),
      banner: PlacementBanner.tryParse(d['cart_banner']),
    );
  }
}

class CartSummary {
  const CartSummary({
    this.subtotal = 0,
    this.discount,
    this.walletToUse,
    this.shipping,
    this.warranty,
    this.tax,
    this.total = 0,
    this.itemCount,
  });

  final num subtotal;
  final num? discount;
  final num? walletToUse;
  final num? shipping;
  final num? warranty;
  final num? tax;
  final num total;
  final int? itemCount;

  factory CartSummary.fromJson(Map<String, dynamic> j) => CartSummary(
        subtotal: asNum(j['subtotal']) ?? 0,
        discount: asNum(j['discount']),
        walletToUse: asNum(j['wallet_amount_to_use']),
        shipping: asNum(j['estimated_shipping']),
        warranty: asNum(j['warranty_total']),
        tax: asNum(j['estimated_tax']),
        total: asNum(j['estimated_total']) ?? asNum(j['subtotal']) ?? 0,
        itemCount: asInt(j['item_count']),
      );
}

class CartItem {
  const CartItem({
    required this.id,
    required this.listingId,
    this.listingType = 'vendor',
    this.listingRef,
    this.name = Translated.empty,
    this.productName = Translated.empty,
    this.imageUrl,
    this.unitPrice = 0,
    this.quantity = 1,
    this.lineTotal = 0,
    this.maxQuantity,
    this.vendorName,
    this.inStock = true,
    this.priceChanged = false,
    this.shippingMethodId,
    this.shippingMethodName,
    this.applicableCoupons = const [],
    this.warrantyPlanId,
    this.warrantyName = Translated.empty,
    this.warrantyPrice,
    this.customAttributes = const [],
  });

  final String id;
  final String listingId;
  final String listingType;
  final String? listingRef;
  final Translated name;
  final Translated productName;
  final String? imageUrl;
  final num unitPrice;
  final int quantity;
  final num lineTotal;
  final int? maxQuantity;
  final String? vendorName;
  final bool inStock;
  final bool priceChanged;
  final String? shippingMethodId;
  final String? shippingMethodName;
  final List<CartOffer> applicableCoupons;
  final String? warrantyPlanId;
  final Translated warrantyName;
  final num? warrantyPrice;

  /// `[{name, value}]` rendered as "Name: value".
  final List<String> customAttributes;

  /// Variant line ("74Ah", "40 · Sage"): the part of `name` after `product_name`.
  String variantLine(String lang) {
    final full = name.resolve(lang).trim();
    final base = productName.resolve(lang).trim();
    if (base.isNotEmpty && full.length > base.length && full.startsWith(base)) {
      return full.substring(base.length).trim();
    }
    return '';
  }

  String title(String lang) {
    final p = productName.resolve(lang);
    return p.isNotEmpty ? p : name.resolve(lang);
  }

  /// PDP id: the listing UUID works for every listing type (P5 G20).
  String get pdpId => listingId;

  factory CartItem.fromJson(Map<String, dynamic> j) {
    final vendor = asMap(j['vendor']);
    final sm = asMap(j['selected_shipping_method']);
    final wp = asMap(j['warranty_plan']);
    return CartItem(
      id: asString(j['cart_item_id']) ?? asString(j['id']) ?? '',
      listingId: asString(j['listing_id']) ?? '',
      listingType: asString(j['listing_type']) ?? (asBool(j['is_admin_listing']) ? 'admin' : 'vendor'),
      listingRef: asString(j['listing_ref']),
      name: Translated.field(j, 'name'),
      productName: Translated.field(j, 'product_name'),
      imageUrl: asString(j['thumbnail']) ?? asString(asMap(j['image'])?['url']) ?? asString(j['primary_image']),
      unitPrice: asNum(j['unit_price']) ?? 0,
      quantity: asInt(j['quantity']) ?? 1,
      lineTotal: asNum(j['line_total']) ?? 0,
      maxQuantity: asInt(j['max_order_quantity']),
      vendorName: asString(vendor?['store_name']),
      inStock: asBool(j['in_stock'], true),
      priceChanged: asBool(j['price_changed']),
      shippingMethodId: asString(sm?['id']),
      shippingMethodName: asString(sm?['name']),
      applicableCoupons: asMapList(j['applicable_coupons']).map(CartOffer.fromJson).toList(),
      warrantyPlanId: asString(j['warranty_plan_id']) ?? asString(wp?['id']),
      warrantyName: wp == null ? Translated.empty : Translated.field(wp, 'name'),
      warrantyPrice: asNum(wp?['price']),
      customAttributes: [
        for (final a in asMapList(j['custom_attributes']))
          [asString(a['name']) ?? asString(a['label']), asString(a['value'])].whereType<String>().join(': '),
      ].where((s) => s.isNotEmpty).toList(),
    );
  }
}

class ShippingGroup {
  const ShippingGroup({
    this.methodId,
    this.methodName,
    this.methodCode,
    this.badge = Translated.empty,
    this.badgeColor,
    this.badgeTextColor,
    this.isExpress = false,
    this.estimatedDate,
    this.cutoffAt,
    this.isFree = false,
    this.subtotal = 0,
    this.itemIds = const [],
    this.vendorName,
  });

  final String? methodId;
  final String? methodName;
  final String? methodCode;
  final Translated badge;
  final String? badgeColor;
  final String? badgeTextColor;
  final bool isExpress;
  final DateTime? estimatedDate;
  final DateTime? cutoffAt;
  final bool isFree;
  final num subtotal;
  final List<String> itemIds;

  /// Seller of the group when every item has the same one.
  final String? vendorName;

  factory ShippingGroup.fromJson(Map<String, dynamic> j) {
    final m = asMap(j['shipping_method']);
    final items = asMapList(j['items']);
    final vendors = {for (final i in items) asString(asMap(i['vendor'])?['store_name'])}..remove(null);
    return ShippingGroup(
      methodId: asString(m?['id']),
      methodName: asString(m?['name']),
      methodCode: asString(m?['code']),
      badge: m == null ? Translated.empty : Translated(en: asString(m['badge_label_en']), ar: asString(m['badge_label_ar'])),
      badgeColor: asString(m?['badge_color_hex']),
      badgeTextColor: asString(m?['badge_text_color_hex']),
      isExpress: asBool(m?['is_express_type']),
      estimatedDate: DateTime.tryParse(asString(m?['estimated_delivery_date']) ?? ''),
      cutoffAt: DateTime.tryParse(asString(m?['order_cutoff_at']) ?? ''),
      isFree: asBool(m?['is_free_shipping']) || asBool(j['is_free_shipping']),
      subtotal: asNum(j['group_subtotal']) ?? 0,
      itemIds: [for (final i in items) asString(i['id']) ?? asString(i['cart_item_id']) ?? ''],
      vendorName: vendors.length == 1 ? vendors.first : null,
    );
  }
}

/// `applicable_coupons[]` on a cart line (offer chips).
class CartOffer {
  const CartOffer({required this.code, this.title = Translated.empty, this.saving, this.isBankOffer = false, this.terms = const []});

  final String code;
  final Translated title;
  final num? saving;
  final bool isBankOffer;
  final List<String> terms;

  factory CartOffer.fromJson(Map<String, dynamic> j) => CartOffer(
        code: asString(j['code']) ?? '',
        title: Translated.firstOf(j, ['title', 'name']),
        saving: asNum(j['estimated_saving']),
        isBankOffer: asBool(j['is_bank_offer']),
        terms: [for (final t in (asMap(j['terms'])?['en'] as List? ?? const [])) '$t'],
      );
}

class AppliedCoupon {
  const AppliedCoupon({required this.code, this.type, this.description});
  final String code;
  final String? type;
  final String? description;

  factory AppliedCoupon.fromJson(Map<String, dynamic> j) =>
      AppliedCoupon(code: asString(j['code']) ?? '', type: asString(j['type']), description: asString(j['description']));
}

class CartWallet {
  const CartWallet({this.balance = 0, this.currency, this.applicable = false, this.maxUsable = 0, this.applied = 0});
  final num balance;
  final String? currency;
  final bool applicable;
  final num maxUsable;
  final num applied;

  factory CartWallet.fromJson(Map<String, dynamic> j) => CartWallet(
        balance: asNum(j['balance']) ?? 0,
        currency: asString(j['currency_code']),
        applicable: asBool(j['applicable']),
        maxUsable: asNum(j['max_usable']) ?? 0,
        applied: asNum(j['amount_applied']) ?? 0,
      );
}

class WarrantyPlan {
  const WarrantyPlan({required this.id, this.name = Translated.empty, this.duration = Translated.empty, this.price = 0, this.currency});
  final String id;
  final Translated name;
  final Translated duration;
  final num price;
  final String? currency;

  factory WarrantyPlan.fromJson(Map<String, dynamic> j) => WarrantyPlan(
        id: asString(j['id']) ?? '',
        name: Translated.field(j, 'name'),
        duration: Translated.field(j, 'duration_label'),
        price: asNum(j['price']) ?? 0,
        currency: asString(j['currency']),
      );
}
