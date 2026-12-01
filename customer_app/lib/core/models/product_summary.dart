import '../utils/brand_guard.dart';
import '../utils/json.dart';
import '../utils/money.dart';
import '../utils/translated.dart';

/// `ProductCard` (API_CONTRACT §2.3), shared by home rows, listing, search
/// and PDP rails. Only what the card needs; keep the raw json for P5.
///
/// Note: the API also sends `express_badge.label` = "Noon Express" (G9-style
/// branding leak). It is deliberately NOT parsed or shown.
class ProductSummary {
  const ProductSummary({
    required this.listingId,
    required this.listingType,
    required this.urlParam,
    required this.name,
    required this.price,
    required this.currency,
    this.imageUrl,
    this.compareAtPrice,
    this.ratingAvg,
    this.ratingCount = 0,
    this.shippingBadge,
    this.isSponsored = false,
    this.isWishlisted = false,
    this.isBestSeller = false,
    this.brandName = Translated.empty,
    this.variantId,
    this.productId,
    this.productSlug,
    this.adId,
    this.adSig,
    this.raw = const {},
  });

  final String listingId;

  /// `vendor` | `admin` | `marketer`.
  final String listingType;

  /// PDP identifier: `GET /{site}/l/{urlParam}`. Never use `listing_ref` (G11).
  final String urlParam;
  final Translated name;
  final String? imageUrl;
  final num price;
  final num? compareAtPrice;
  final String currency;
  final double? ratingAvg;
  final int ratingCount;
  final ShippingBadge? shippingBadge;
  final bool isSponsored;
  final bool isWishlisted;
  final bool isBestSeller;
  final Translated brandName;
  final String? variantId;
  final String? productId;
  final String? productSlug;

  /// Sponsored placement signature (`ad: {id, sig}`) for `/ads/*` tracking.
  final String? adId;
  final String? adSig;
  final Map<String, dynamic> raw;

  /// Identifier for `GET /{site}/l/{id}`. Uses `url_param` verbatim, except the
  /// admin-card form `p-<listingId>`, which the PDP endpoint 404s on
  /// (P5 API gap): the listing UUID works for every listing type.
  String get pdpId => pdpIdentifier(urlParam, listingId);

  static String pdpIdentifier(String urlParam, String listingId) {
    if (urlParam.startsWith('p-') && listingId.isNotEmpty) return listingId;
    return urlParam.isNotEmpty ? urlParam : listingId;
  }

  int? get discountPct => Money.discountPct(price, compareAtPrice);

  /// Wishlist is hidden for admin listings (G16).
  bool get canWishlist => listingType != 'admin';

  factory ProductSummary.fromJson(Map<String, dynamic> j) {
    final image = asMap(j['image']);
    final badges = j['promo_badges'];
    final bestSeller = j['best_seller_badge'] != null ||
        (badges is List &&
            badges.any((b) => '${b is Map ? (b['type'] ?? b['code'] ?? b['key']) : b}'.toLowerCase().contains('best')));
    return ProductSummary(
      listingId: asString(j['listing_id']) ?? '',
      listingType: asString(j['listing_type']) ?? 'vendor',
      urlParam: asString(j['url_param']) ?? asString(j['listing_id']) ?? '',
      name: Translated.firstOf(j, ['name', 'product_name', 'variant_name']),
      imageUrl: asString(image?['url']) ?? asString(j['thumbnail']) ?? asString(j['primary_image']) ?? asString(j['variant_image']),
      price: asNum(j['price']) ?? 0,
      compareAtPrice: asNum(j['compare_at_price']),
      currency: asString(j['currency']) ?? '',
      ratingAvg: asDouble(j['rating_avg']),
      ratingCount: asInt(j['rating_count']) ?? 0,
      shippingBadge: ShippingBadge.tryParse(j['shipping_badge']),
      isSponsored: asBool(j['is_sponsored']),
      isWishlisted: asBool(j['is_wishlisted']),
      isBestSeller: bestSeller,
      brandName: BrandGuard.clean(Translated.parse(asMap(j['brand'])?['name'])),
      variantId: asString(j['variant_id']),
      productId: asString(j['product_id']),
      productSlug: asString(j['product_slug']) ?? asString(j['slug']),
      adId: asString(asMap(j['ad'])?['id']),
      adSig: asString(asMap(j['ad'])?['sig']),
      raw: j,
    );
  }
}

/// `shipping_badge` — shown exactly as sent (PLAN §7). Absent → the app's
/// neutral yellow "Fast delivery" tag.
class ShippingBadge {
  const ShippingBadge({
    required this.label,
    this.colorHex,
    this.textColorHex,
    this.iconColorHex,
    this.deliveryText = Translated.empty,
    this.showDeliveryTime = false,
    this.isExpress = false,
  });

  final Translated label;
  final String? colorHex;
  final String? textColorHex;
  final String? iconColorHex;
  final Translated deliveryText;
  final bool showDeliveryTime;
  final bool isExpress;

  static ShippingBadge? tryParse(Object? v) {
    final j = asMap(v);
    if (j == null) return null;
    final label = Translated.parse(j['label']);
    if (label.isEmpty) return null;
    return ShippingBadge(
      label: label,
      colorHex: asString(j['color_hex']),
      textColorHex: asString(j['text_color_hex']),
      iconColorHex: asString(j['icon_color_hex']),
      deliveryText: Translated.parse(j['delivery_text']),
      showDeliveryTime: asBool(j['show_delivery_time']),
      isExpress: asBool(j['is_express']),
    );
  }
}
