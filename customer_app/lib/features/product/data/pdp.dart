import '../../../core/models/product_summary.dart';
import '../../../core/utils/brand_guard.dart';
import '../../../core/utils/json.dart';
import '../../../core/utils/money.dart';
import '../../../core/utils/translated.dart';
import 'placement_banner.dart';

/// `GET /{site}/l/{identifier}` → `data` (API_CONTRACT §5).
///
/// Optional fields (P1 additions not deployed yet: `compare_at_price`,
/// `discount_pct`, `in_stock`, `available_quantity`) are nullable; absent
/// sections parse to empty lists so the UI just hides them (DESIGN §7).
class ProductDetail {
  const ProductDetail({
    required this.listing,
    required this.product,
    this.seller,
    this.deliveryOptions = const [],
    this.coupons = const [],
    this.paymentOptions = const [],
    this.bestSeller,
    this.attributes = const [],
    this.variantName = Translated.empty,
    this.variantId,
    this.otherSellers = const [],
    this.reviews = ReviewsSummary.empty,
    this.boughtTogether,
    this.related = const [],
    this.moreFromBrand = const [],
    this.previouslyBrowsed = const [],
    this.topPicks = const [],
    this.warrantyPlans = const [],
    this.customAttributes = const [],
    this.hasCustomAttributes = false,
    this.crossSellAd,
    this.topBanner,
    this.inlineBanners = const [],
  });

  final PdpListing listing;
  final PdpProduct product;
  final PdpSeller? seller;
  final List<DeliveryOption> deliveryOptions;
  final List<PdpCoupon> coupons;

  /// Installment / card offers (Tabby/Tamara). Empty on uae (G8) → row hidden.
  final List<PaymentOffer> paymentOptions;
  final BestSellerRank? bestSeller;
  final List<VariantAttribute> attributes;
  final Translated variantName;

  /// `variant.id` (wishlist add needs `product_variant_id`).
  final String? variantId;
  final List<SellerOffer> otherSellers;
  final ReviewsSummary reviews;
  final BoughtTogether? boughtTogether;
  final List<ProductSummary> related;
  final List<ProductSummary> moreFromBrand;
  final List<ProductSummary> previouslyBrowsed;
  final List<ProductSummary> topPicks;
  final List<WarrantyPlan> warrantyPlans;

  /// Made-to-measure fields the customer fills before add-to-cart (M2-34).
  final List<CustomAttributeDef> customAttributes;
  final bool hasCustomAttributes;

  /// Sponsored product shown in a bar at the top (`cross_sell_ad`).
  final CrossSellAd? crossSellAd;

  /// `top_banner` (under the gallery) and `inline_banner_1/2` (after warranty).
  final PlacementBanner? topBanner;
  final List<PlacementBanner> inlineBanners;

  /// The measurement card shows (and add-to-cart validates it) only with fields to fill.
  bool get needsMeasurements => hasCustomAttributes && customAttributes.isNotEmpty;

  /// Title: the variant's name (includes the selected options), else the product's.
  Translated get title => variantName.isNotEmpty ? variantName : product.name;

  DeliveryOption? get primaryDelivery {
    if (deliveryOptions.isEmpty) return null;
    return deliveryOptions.firstWhere((d) => d.isPrimary, orElse: () => deliveryOptions.first);
  }

  /// Offers other than the one shown (for "N more offers from …").
  List<SellerOffer> get alternativeOffers => otherSellers.where((o) => !o.isSelected && o.listingId != listing.listingId).toList();

  /// Attribute pickers worth showing: more than one value.
  List<VariantAttribute> get pickers => attributes.where((a) => a.values.length > 1).toList();

  factory ProductDetail.fromJson(Object? data) {
    final j = asMap(data) ?? const {};
    List<ProductSummary> cards(String k) =>
        asMapList(j[k]).map(ProductSummary.fromJson).where((p) => p.listingId.isNotEmpty).toList();
    final fbt = BoughtTogether.tryParse(j['frequently_bought_together']);
    return ProductDetail(
      listing: PdpListing.fromJson(asMap(j['listing']) ?? const {}),
      product: PdpProduct.fromJson(asMap(j['product']) ?? const {}),
      seller: PdpSeller.tryParse(j['seller']),
      deliveryOptions: asMapList(j['delivery_options']).map(DeliveryOption.fromJson).toList(),
      coupons: asMapList(j['coupons']).map(PdpCoupon.fromJson).where((c) => c.label.isNotEmpty).toList(),
      paymentOptions: asMapList(j['payment_options']).map(PaymentOffer.fromJson).toList(),
      bestSeller: BestSellerRank.tryParse(j['best_seller_badge']),
      attributes: asMapList(j['product_attributes']).map(VariantAttribute.fromJson).where((a) => a.values.isNotEmpty).toList(),
      variantName: Translated.field(asMap(j['variant']) ?? const {}, 'variant_name'),
      variantId: asString(asMap(j['variant'])?['id']),
      otherSellers: asMapList(j['other_sellers']).map(SellerOffer.fromJson).where((o) => o.listingId.isNotEmpty).toList(),
      reviews: ReviewsSummary.fromJson(asMap(j['reviews'])),
      boughtTogether: fbt,
      related: cards('related_products'),
      moreFromBrand: cards('more_from_brand'),
      previouslyBrowsed: cards('previously_browsed'),
      topPicks: cards('top_picks'),
      warrantyPlans: asMapList(j['warranty_plans']).map(WarrantyPlan.fromJson).where((w) => w.id.isNotEmpty).toList(),
      customAttributes: (asMapList(asMap(j['product'])?['custom_attributes']).map(CustomAttributeDef.fromJson).where((a) => a.id.isNotEmpty).toList()
        ..sort((a, b) => a.sortOrder.compareTo(b.sortOrder))),
      hasCustomAttributes: asBool(asMap(j['product'])?['has_custom_attributes']),
      crossSellAd: CrossSellAd.tryParse(j['cross_sell_ad']),
      topBanner: PlacementBanner.tryParse(j['top_banner']),
      inlineBanners: [
        for (final k in const ['inline_banner_1', 'inline_banner_2']) ?PlacementBanner.tryParse(j[k]),
      ],
    );
  }
}

/// `product.custom_attributes[]` (`ProductCustomAttribute::toCustomerArray`).
class CustomAttributeDef {
  const CustomAttributeDef({
    required this.id,
    required this.label,
    this.unit,
    this.type = 'text',
    this.options = const [],
    this.isRequired = false,
    this.sortOrder = 0,
  });

  final String id;

  /// `label_en` / `label_ar` (Arabic falls back to English).
  final Translated label;
  final String? unit;

  /// text | number | select | checkbox | notes.
  final String type;
  final List<String> options;
  final bool isRequired;
  final int sortOrder;

  factory CustomAttributeDef.fromJson(Map<String, dynamic> j) {
    final en = asString(j['label_en']) ?? asString(j['label']);
    final ar = asString(j['label_ar']);
    return CustomAttributeDef(
      id: asString(j['id']) ?? '',
      label: Translated(en: en, ar: (ar == null || ar.trim().isEmpty) ? en : ar),
      unit: asString(j['unit']),
      type: asString(j['type']) ?? 'text',
      options: (j['options'] is List ? j['options'] as List : const []).map((e) => '$e').toList(),
      isRequired: asBool(j['is_required']),
      sortOrder: asInt(j['sort_order']) ?? 0,
    );
  }
}

/// `listing.quantity_offers[]`: "Buy 2, save 15%" (server-localized `label`).
class QuantityOffer {
  const QuantityOffer({required this.id, required this.label, this.minQty = 0, this.campaignOnly = false});
  final String id;
  final String label;
  final int minQty;

  /// `availability: campaigns_only` (only while a campaign runs).
  final bool campaignOnly;

  factory QuantityOffer.fromJson(Map<String, dynamic> j) => QuantityOffer(
        id: asString(j['id']) ?? '',
        label: asString(j['label']) ?? '',
        minQty: asInt(j['min_qty']) ?? 0,
        campaignOnly: asString(j['availability']) == 'campaigns_only',
      );
}

/// `cross_sell_ad`: a sponsored product of the same category.
class CrossSellAd {
  const CrossSellAd({
    required this.impressionId,
    required this.listingId,
    required this.urlParam,
    required this.name,
    required this.price,
    required this.currency,
    this.thumbnail,
    this.badge = Translated.empty,
    this.badgeColor,
    this.badgeTextColor,
  });

  final String impressionId;
  final String listingId;
  final String urlParam;
  final Translated name;
  final num price;
  final String currency;
  final String? thumbnail;
  final Translated badge;
  final String? badgeColor;
  final String? badgeTextColor;

  static CrossSellAd? tryParse(Object? v) {
    final j = asMap(v);
    final listingId = asString(j?['listing_id']);
    if (j == null || listingId == null) return null;
    final badge = asMap(j['shipping_badge']);
    return CrossSellAd(
      impressionId: asString(j['impression_id']) ?? '',
      listingId: listingId,
      urlParam: asString(j['url_param']) ?? listingId,
      name: Translated.parse(j['name']),
      price: asNum(j['price']) ?? 0,
      currency: asString(j['currency']) ?? '',
      thumbnail: asString(j['thumbnail']),
      badge: badge == null ? Translated.empty : Translated.parse(badge['label']),
      badgeColor: asString(badge?['color_hex']),
      badgeTextColor: asString(badge?['text_color_hex']),
    );
  }
}

class PdpListing {
  const PdpListing({
    required this.listingId,
    required this.listingType,
    required this.price,
    required this.currency,
    this.compareAtPrice,
    this.discountPct,
    this.inStock,
    this.availableQuantity,
    this.maxOrderQuantity,
    this.totalSold = 0,
    this.ratingAvg,
    this.ratingCount = 0,
    this.isWishlisted = false,
    this.condition,
    this.isExpress = false,
    this.quantityOffers = const [],
    this.campaignName = Translated.empty,
  });

  final String listingId;

  /// vendor | admin | marketer.
  final String listingType;
  final num price;
  final String currency;
  final num? compareAtPrice;
  final int? discountPct;

  /// Null = unknown (field not deployed yet) → treat as purchasable.
  final bool? inStock;
  final int? availableQuantity;
  final int? maxOrderQuantity;
  final int totalSold;
  final double? ratingAvg;
  final int ratingCount;
  final bool isWishlisted;
  final String? condition;
  final bool isExpress;
  final List<QuantityOffer> quantityOffers;

  /// Live campaign (`listing.campaign.name_en/ar`), empty when none.
  final Translated campaignName;

  bool get isOutOfStock => inStock == false || (availableQuantity != null && availableQuantity! <= 0 && inStock != true);

  /// "Only N left" when stock is known and low.
  int? get lowStock => (availableQuantity != null && availableQuantity! > 0 && availableQuantity! <= 5) ? availableQuantity : null;

  int? get effectiveDiscountPct => discountPct ?? Money.discountPct(price, compareAtPrice);

  /// Upper bound for the qty picker.
  int get maxQty {
    var m = maxOrderQuantity ?? 10;
    if (availableQuantity != null && availableQuantity! > 0) m = m < availableQuantity! ? m : availableQuantity!;
    return m.clamp(1, 30);
  }

  factory PdpListing.fromJson(Map<String, dynamic> j) => PdpListing(
        listingId: asString(j['listing_id']) ?? '',
        listingType: asString(j['listing_type']) ?? 'vendor',
        price: asNum(j['price']) ?? 0,
        currency: asString(j['currency']) ?? '',
        compareAtPrice: asNum(j['compare_at_price']),
        discountPct: asInt(j['discount_pct']),
        inStock: asBoolOrNull(j['in_stock']),
        availableQuantity: asInt(j['available_quantity']),
        maxOrderQuantity: asInt(j['max_order_quantity']),
        totalSold: asInt(j['total_sold']) ?? 0,
        ratingAvg: asDouble(j['rating_avg']),
        ratingCount: asInt(j['rating_count']) ?? 0,
        isWishlisted: asBool(j['is_wishlisted']),
        condition: asString(j['condition']),
        isExpress: asBool(j['is_express_fbn']),
        quantityOffers: asMapList(j['quantity_offers']).map(QuantityOffer.fromJson).where((o) => o.label.isNotEmpty).toList(),
        campaignName: Translated.field(asMap(j['campaign']) ?? const {}, 'name'),
      );
}

class PdpProduct {
  const PdpProduct({
    required this.id,
    required this.name,
    this.slug,
    this.descriptionHtml = Translated.empty,
    this.brandId,
    this.brandName = Translated.empty,
    this.brandSlug,
    this.categorySlug,
    this.categoryName = Translated.empty,
    this.images = const [],
    this.ratingAvg,
    this.ratingCount = 0,
    this.highlights = const [],
    this.specifications = const [],
    this.isFlashSale = false,
    this.flashSaleEndsAt,
    this.sizeGuide,
    this.sizeGuideImage,
  });

  final String id;
  final Translated name;
  final String? slug;
  final Translated descriptionHtml;
  final String? brandId;
  final Translated brandName;
  final String? brandSlug;
  final String? categorySlug;
  final Translated categoryName;
  final List<String> images;
  final double? ratingAvg;
  final int ratingCount;
  final List<Translated> highlights;
  final List<(Translated, Translated)> specifications;
  final bool isFlashSale;
  final DateTime? flashSaleEndsAt;
  final SizeGuide? sizeGuide;
  final String? sizeGuideImage;

  bool get hasSizeGuide => sizeGuide != null || sizeGuideImage != null;

  factory PdpProduct.fromJson(Map<String, dynamic> j) {
    final brand = asMap(j['brand']);
    final cat = asMap(j['category']);
    final imgs = asMapList(j['images']);
    // Primary first, then the server order.
    imgs.sort((a, b) => (asBool(b['is_primary']) ? 1 : 0) - (asBool(a['is_primary']) ? 1 : 0));
    return PdpProduct(
      id: asString(j['id']) ?? '',
      name: Translated.field(j, 'name'),
      slug: asString(j['slug']),
      descriptionHtml: Translated.field(j, 'description'),
      brandId: asString(brand?['id']),
      // A catalog brand is literally named after the reference brand ("Noon Brand"): never shown.
      brandName: BrandGuard.clean(Translated.field(brand ?? const {}, 'name')),
      brandSlug: asString(brand?['slug']),
      categorySlug: asString(cat?['slug']),
      categoryName: Translated.field(cat ?? const {}, 'name'),
      images: imgs.map((e) => asString(e['url'])).whereType<String>().toList(),
      ratingAvg: asDouble(j['rating_avg']),
      ratingCount: asInt(j['rating_count']) ?? 0,
      highlights: asMapList(j['highlights']).map((h) => Translated.field(h, 'text')).where((t) => t.isNotEmpty).toList(),
      specifications: asMapList(j['specifications'])
          .map((s) => (Translated.field(s, 'key'), Translated.field(s, 'value')))
          .where((s) => s.$1.isNotEmpty && s.$2.isNotEmpty)
          .toList(),
      isFlashSale: asBool(j['is_flash_sale']),
      flashSaleEndsAt: DateTime.tryParse(asString(j['flash_sale_ends_at']) ?? ''),
      sizeGuide: SizeGuide.tryParse(j['size_guide']),
      sizeGuideImage: asString(j['size_guide_image']),
    );
  }
}

class PdpSeller {
  const PdpSeller({
    this.id,
    required this.name,
    this.ratingAvg,
    this.ratingCount = 0,
    this.positivePct,
    this.itemAsShownPct,
    this.partnerSinceYears,
    this.warrantyMonths,
    this.easyReturns = false,
    this.securePayments = false,
    this.isAdmin = false,
  });

  final String? id;
  final String name;
  final double? ratingAvg;
  final int ratingCount;
  final int? positivePct;
  final int? itemAsShownPct;
  final int? partnerSinceYears;
  final int? warrantyMonths;
  final bool easyReturns;
  final bool securePayments;
  final bool isAdmin;

  static PdpSeller? tryParse(Object? v) {
    final j = asMap(v);
    if (j == null) return null;
    final name = BrandGuard.cleanString(asString(j['store_name']));
    if (name == null) return null;
    final d = asMap(j['vendor_details']) ?? const {};
    return PdpSeller(
      id: asString(j['id']),
      name: name,
      ratingAvg: asDouble(d['rating_avg'] ?? j['rating_avg']),
      ratingCount: asInt(d['rating_count'] ?? j['rating_count']) ?? 0,
      positivePct: asInt(d['positive_rating_pct']),
      itemAsShownPct: asInt(d['item_as_shown_pct']),
      partnerSinceYears: asInt(d['partner_since_years']),
      warrantyMonths: asInt(d['warranty_months']),
      easyReturns: asBool(d['easy_returns_enabled']),
      securePayments: asBool(d['secure_payments_enabled']),
      isAdmin: asBool(j['is_admin_listing']),
    );
  }
}

class DeliveryOption {
  const DeliveryOption({
    required this.id,
    required this.name,
    this.badgeLabel = Translated.empty,
    this.isExpress = false,
    this.isPrimary = false,
    this.fee,
    this.isFree = false,
    this.estimatedDate,
    this.orderBeforeSeconds,
  });

  final String id;
  final Translated name;
  final Translated badgeLabel;
  final bool isExpress;
  final bool isPrimary;
  final num? fee;
  final bool isFree;
  final DateTime? estimatedDate;
  final int? orderBeforeSeconds;

  factory DeliveryOption.fromJson(Map<String, dynamic> j) => DeliveryOption(
        id: asString(j['shipping_method_id']) ?? '',
        name: Translated.field(j, 'name'),
        badgeLabel: Translated.field(j, 'badge_label'),
        isExpress: asBool(j['is_express']),
        isPrimary: asBool(j['is_primary']),
        fee: asNum(j['shipping_fee']),
        isFree: asBool(j['is_free']) || asNum(j['shipping_fee']) == 0,
        estimatedDate: DateTime.tryParse(asString(j['estimated_delivery_date']) ?? ''),
        orderBeforeSeconds: asInt(j['order_before_seconds']),
      );
}

class PdpCoupon {
  const PdpCoupon({required this.code, required this.label});
  final String? code;
  final Translated label;

  /// Coupons arrive in a few shapes; take the code and the best description.
  factory PdpCoupon.fromJson(Map<String, dynamic> j) {
    final code = asString(j['code']);
    var label = Translated.firstOf(j, ['label', 'title', 'description', 'name']);
    if (label.isEmpty && code != null) label = Translated.same(code);
    return PdpCoupon(code: code, label: label);
  }
}

/// `payment_options[]`: BNPL (`method_type: bnpl`) and wallet offers
/// (`ProductDetailEnrichmentService::getPaymentOptions`).
class PaymentOffer {
  const PaymentOffer({required this.label, this.methodType, this.provider, this.logoUrl, this.balance, this.learnMoreUrl});

  /// `display_name {ar,en}` (older payloads: `label` / `title`).
  final Translated label;

  /// bnpl | wallet.
  final String? methodType;
  final String? provider;
  final String? logoUrl;

  /// Wallet balance (wallet offers, signed-in customers).
  final num? balance;
  final String? learnMoreUrl;

  bool get isWallet => methodType == 'wallet';

  factory PaymentOffer.fromJson(Map<String, dynamic> j) => PaymentOffer(
        label: Translated.firstOf(j, ['display_name', 'label', 'title', 'description', 'name', 'provider']),
        methodType: asString(j['method_type']),
        provider: asString(j['provider']),
        logoUrl: asString(j['provider_logo_path']),
        balance: asNum(j['balance']),
        learnMoreUrl: asString(j['learn_more_url']),
      );
}

/// `best_seller_badge` = `{rank, category_name_en, category_name_ar, category_slug}`.
class BestSellerRank {
  const BestSellerRank({required this.rank, required this.category, this.slug});
  final int rank;
  final Translated category;
  final String? slug;

  static BestSellerRank? tryParse(Object? v) {
    final j = asMap(v);
    final rank = asInt(j?['rank']);
    if (j == null || rank == null || rank <= 0) return null;
    return BestSellerRank(rank: rank, category: Translated.field(j, 'category_name'), slug: asString(j['category_slug']));
  }
}

class VariantAttribute {
  const VariantAttribute({required this.id, required this.name, required this.values});
  final String id;
  final Translated name;
  final List<VariantValue> values;

  bool get isVisual => values.any((v) => v.imageUrl != null || v.colorHex != null);
  VariantValue? get selected => values.where((v) => v.selected).firstOrNull;

  factory VariantAttribute.fromJson(Map<String, dynamic> j) => VariantAttribute(
        id: asString(j['attribute_id']) ?? '',
        name: Translated.field(j, 'name'),
        values: asMapList(j['values']).map(VariantValue.fromJson).where((v) => v.label.isNotEmpty).toList(),
      );
}

class VariantValue {
  const VariantValue({
    required this.id,
    required this.label,
    this.urlParam,
    this.listingId,
    this.colorHex,
    this.imageUrl,
    this.selected = false,
    this.disabled = false,
  });

  final String id;
  final Translated label;
  final String? urlParam;
  final String? listingId;
  final String? colorHex;
  final String? imageUrl;
  final bool selected;

  /// Out of stock / no listing for this combination.
  final bool disabled;

  /// PDP id to switch to, null when unavailable.
  String? get target {
    if (disabled) return null;
    final u = urlParam;
    if (u != null && u.isNotEmpty) return ProductSummary.pdpIdentifier(u, listingId ?? '');
    return listingId;
  }

  factory VariantValue.fromJson(Map<String, dynamic> j) => VariantValue(
        id: asString(j['attribute_value_id']) ?? '',
        label: Translated.field(j, 'value'),
        urlParam: asString(j['url_param']),
        listingId: asString(j['listing_id']),
        colorHex: asString(j['color_hex']),
        imageUrl: asString(j['variant_image']),
        selected: asBool(j['selected']),
        disabled: asBool(j['disabled']) || (asString(j['url_param']) == null && asString(j['listing_id']) == null),
      );
}

class SellerOffer {
  const SellerOffer({
    required this.listingId,
    required this.listingType,
    required this.sellerName,
    required this.price,
    required this.currency,
    this.sellerRating,
    this.isSelected = false,
    this.shippingBadge,
    this.condition,
  });

  final String listingId;
  final String listingType;
  final String sellerName;
  final num price;
  final String currency;
  final double? sellerRating;
  final bool isSelected;
  final ShippingBadge? shippingBadge;
  final String? condition;

  factory SellerOffer.fromJson(Map<String, dynamic> j) => SellerOffer(
        listingId: asString(j['listing_id']) ?? '',
        listingType: asString(j['listing_type']) ?? 'vendor',
        sellerName: BrandGuard.cleanString(asString(j['seller_name'])) ?? '',
        price: asNum(j['price']) ?? 0,
        currency: asString(j['currency']) ?? '',
        sellerRating: asDouble(j['seller_rating']),
        isSelected: asBool(j['is_selected']),
        shippingBadge: ShippingBadge.tryParse(j['shipping_badge']),
        condition: asString(j['condition']),
      );
}

class ReviewsSummary {
  const ReviewsSummary({this.average = 0, this.count = 0, this.breakdown = const {}, this.items = const []});

  final double average;
  final int count;

  /// stars (1..5) → percentage (0..100).
  final Map<int, double> breakdown;
  final List<Review> items;

  static const empty = ReviewsSummary();

  factory ReviewsSummary.fromJson(Map<String, dynamic>? j) {
    if (j == null) return empty;
    return ReviewsSummary(
      average: asDouble(j['rating_avg']) ?? 0,
      count: asInt(j['rating_count']) ?? 0,
      breakdown: parseBreakdown(j['rating_breakdown']),
      items: asMapList(j['items']).map(Review.fromJson).toList(),
    );
  }

  static Map<int, double> parseBreakdown(Object? v) => {
        for (final r in asMapList(v))
          if (asInt(r['stars']) != null) asInt(r['stars'])!: asDouble(r['percentage']) ?? 0,
      };
}

class Review {
  const Review({
    required this.id,
    required this.rating,
    this.title,
    this.body,
    this.reviewerName,
    this.createdAt,
    this.verified = false,
    this.helpfulCount = 0,
    this.images = const [],
    this.vendorReply,
  });

  final String id;
  final double rating;
  final String? title;
  final String? body;
  final String? reviewerName;
  final DateTime? createdAt;
  final bool verified;
  final int helpfulCount;
  final List<String> images;
  final String? vendorReply;

  factory Review.fromJson(Map<String, dynamic> j) {
    final reply = j['vendor_reply'];
    return Review(
      id: asString(j['id']) ?? '',
      rating: asDouble(j['rating']) ?? 0,
      title: asString(j['title']),
      body: asString(j['body']) ?? asString(j['comment']),
      reviewerName: asString(j['reviewer_name']),
      createdAt: DateTime.tryParse(asString(j['created_at']) ?? ''),
      verified: asBool(j['is_verified_purchase']),
      helpfulCount: asInt(j['helpful_count']) ?? 0,
      images: (j['images'] is List ? j['images'] as List : const [])
          .map((e) => e is Map ? asString(e['url']) : asString(e))
          .whereType<String>()
          .toList(),
      vendorReply: reply is Map ? asString(reply['body'] ?? reply['reply'] ?? reply['text']) : asString(reply),
    );
  }
}

class BoughtTogether {
  const BoughtTogether({required this.items, this.total, this.currency});
  final List<BoughtTogetherItem> items;
  final num? total;
  final String? currency;

  static BoughtTogether? tryParse(Object? v) {
    final j = asMap(v);
    if (j == null) return null;
    final items = asMapList(j['items']).map(BoughtTogetherItem.fromJson).where((i) => i.listingId.isNotEmpty).toList();
    // Only worth showing with at least one *other* product.
    if (items.length < 2) return null;
    return BoughtTogether(items: items, total: asNum(j['total_price']), currency: asString(j['currency']));
  }
}

class BoughtTogetherItem {
  const BoughtTogetherItem({
    required this.listingId,
    required this.listingType,
    required this.name,
    required this.price,
    required this.currency,
    this.imageUrl,
  });

  final String listingId;
  final String listingType;
  final Translated name;
  final num price;
  final String currency;
  final String? imageUrl;

  factory BoughtTogetherItem.fromJson(Map<String, dynamic> j) => BoughtTogetherItem(
        listingId: asString(j['listing_id']) ?? '',
        listingType: asString(j['listing_type']) ?? 'vendor',
        name: Translated.field(j, 'name'),
        price: asNum(j['price']) ?? 0,
        currency: asString(j['currency']) ?? '',
        imageUrl: asString(j['image_url']),
      );
}

class WarrantyPlan {
  const WarrantyPlan({required this.id, required this.name, required this.price, required this.currency, this.durationLabel = Translated.empty, this.durationMonths});
  final String id;
  final Translated name;
  final num price;
  final String currency;
  final Translated durationLabel;
  final int? durationMonths;

  factory WarrantyPlan.fromJson(Map<String, dynamic> j) => WarrantyPlan(
        id: asString(j['id']) ?? '',
        name: Translated.field(j, 'name'),
        price: asNum(j['price']) ?? 0,
        currency: asString(j['currency']) ?? '',
        durationLabel: Translated.field(j, 'duration_label'),
        durationMonths: asInt(j['duration_months']),
      );
}

class SizeGuide {
  const SizeGuide({required this.title, this.intro = Translated.empty, this.howToMeasure = Translated.empty, this.unit, this.imageUrl, this.columns = const [], this.rows = const []});
  final Translated title;
  final Translated intro;
  final Translated howToMeasure;
  final String? unit;
  final String? imageUrl;
  final List<(String key, Translated label)> columns;
  final List<(String size, Map<String, String> values)> rows;

  static SizeGuide? tryParse(Object? v) {
    final j = asMap(v);
    if (j == null) return null;
    return SizeGuide(
      title: Translated.field(j, 'title'),
      intro: Translated.field(j, 'intro'),
      howToMeasure: Translated.field(j, 'how_to_measure'),
      unit: asString(j['unit']),
      imageUrl: asString(j['image_url']),
      columns: asMapList(j['columns']).map((c) => (asString(c['key']) ?? '', Translated.field(c, 'label'))).toList(),
      rows: asMapList(j['rows'])
          .map((r) => (asString(r['size']) ?? '', {for (final e in (asMap(r['values']) ?? const {}).entries) e.key: '${e.value}'}))
          .toList(),
    );
  }
}
