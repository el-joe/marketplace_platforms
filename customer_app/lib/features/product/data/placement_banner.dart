import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';

/// An admin placement banner or a paid placement ad
/// (`PlacementAdService::resolve`): PDP `top_banner` / `inline_banner_1|2`,
/// cart `cart_banner`. Images are already resolved per locale × device.
class PlacementBanner {
  const PlacementBanner({
    this.id,
    this.title = Translated.empty,
    this.subtitle = Translated.empty,
    this.ctaLabel = Translated.empty,
    this.ctaUrl,
    this.linkType,
    this.linkReferenceId,
    this.mobileImage = Translated.empty,
    this.desktopImage = Translated.empty,
    this.isPaid = false,
    this.adId,
    this.adSig,
    this.advertiserLabel = Translated.empty,
  });

  /// Banner row id (click tracking for admin banners); null for paid ads.
  final String? id;
  final Translated title;
  final Translated subtitle;
  final Translated ctaLabel;
  final String? ctaUrl;
  final String? linkType;
  final String? linkReferenceId;
  final Translated mobileImage;
  final Translated desktopImage;
  final bool isPaid;
  final String? adId;
  final String? adSig;
  final Translated advertiserLabel;

  /// Phone image for [lang], falling back to the desktop one.
  String? image(String lang) {
    final m = mobileImage.resolve(lang);
    if (m.isNotEmpty) return m;
    final d = desktopImage.resolve(lang);
    return d.isEmpty ? null : d;
  }

  /// Paid ads made from a product (square photo + title) render as a compact card.
  bool get isProductCard => isPaid && title.isNotEmpty;

  static PlacementBanner? tryParse(Object? v) {
    final j = asMap(v);
    if (j == null) return null;
    // A different banner won the mobile slot: that one is the phone's banner.
    final mobile = asMap(j['mobile_variant']);
    if (mobile != null) {
      final m = tryParse(mobile);
      if (m != null) return m;
    }
    final ad = asMap(j['ad']);
    final b = PlacementBanner(
      id: asString(j['id']),
      title: Translated.field(j, 'title'),
      subtitle: Translated.field(j, 'subtitle'),
      ctaLabel: Translated.field(j, 'cta_label'),
      ctaUrl: asString(j['cta_url']),
      linkType: asString(j['link_type']),
      linkReferenceId: asString(j['link_reference_id']),
      mobileImage: Translated(en: asString(j['mobile_image_url']), ar: asString(j['mobile_image_url_ar'])),
      desktopImage: Translated(en: asString(j['desktop_image_url']), ar: asString(j['desktop_image_url_ar'])),
      isPaid: asBool(j['is_paid']),
      adId: asString(ad?['id']),
      adSig: asString(ad?['sig']),
      advertiserLabel: Translated.parse(ad?['advertiser_label']),
    );
    return b.mobileImage.isEmpty && b.desktopImage.isEmpty ? null : b;
  }
}
