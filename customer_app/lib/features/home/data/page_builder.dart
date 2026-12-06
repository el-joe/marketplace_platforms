import '../../../core/models/product_summary.dart';
import '../../../core/utils/brand_guard.dart';
import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';

/// `/{site}/home` → `data` (API_CONTRACT §2).
class HomeData {
  const HomeData({this.pageBuilder, this.currency, this.placements = HomePlacements.empty});

  /// Null when the site has no page (egy today) → fallback home.
  final PageBuilder? pageBuilder;
  final String? currency;

  /// Admin "Homepage …" placement banners (`placement_banners`).
  final HomePlacements placements;

  factory HomeData.fromJson(Object? data) {
    final j = asMap(data) ?? const {};
    final pb = asMap(j['page_builder']);
    return HomeData(
      pageBuilder: pb == null ? null : PageBuilder.fromJson(pb),
      currency: asString(asMap(j['meta'])?['currency']),
      placements: HomePlacements.fromJson(asMap(j['placement_banners'])),
    );
  }
}

/// `placement_banners.{hero, secondary_left, secondary_right, midpage}`; each
/// slot is null when nothing is live (web `home-placement-banners.tsx`).
class HomePlacements {
  const HomePlacements({this.hero, this.secondaryLeft, this.secondaryRight, this.midpage});

  static const empty = HomePlacements();

  final PlacementBanner? hero;
  final PlacementBanner? secondaryLeft;
  final PlacementBanner? secondaryRight;
  final PlacementBanner? midpage;

  factory HomePlacements.fromJson(Map<String, dynamic>? j) {
    if (j == null) return empty;
    return HomePlacements(
      hero: PlacementBanner.parse(j['hero']),
      secondaryLeft: PlacementBanner.parse(j['secondary_left']),
      secondaryRight: PlacementBanner.parse(j['secondary_right']),
      midpage: PlacementBanner.parse(j['midpage']),
    );
  }
}

/// One placement banner (`PlacementAdService` payload). Device targeting is
/// applied by the API (null image = hidden on that device); the app is a
/// phone client, so only the **mobile** image counts — a desktop-only banner
/// is hidden, like the web below `md`. A different mobile winner arrives as
/// `mobile_variant`.
class PlacementBanner {
  const PlacementBanner({
    this.id,
    required this.mobileImage,
    this.title = Translated.empty,
    this.subtitle = Translated.empty,
    this.ctaLabel = Translated.empty,
    this.ctaUrl,
    this.linkType,
    this.linkReferenceId,
    this.isExternal = false,
    this.isPaid = false,
    this.adId,
    this.adSig,
    this.advertiserLabel = Translated.empty,
  });

  final String? id;

  /// Mobile creative per language (`mobile_image_url` / `_ar`, each side
  /// falling back to the other).
  final Translated mobileImage;
  final Translated title;
  final Translated subtitle;
  final Translated ctaLabel;
  final String? ctaUrl;
  final String? linkType;
  final String? linkReferenceId;
  final bool isExternal;
  final bool isPaid;

  /// Paid ad meta (`ad: {id, sig, advertiser_label}`) for `/ads/*` tracking.
  final String? adId;
  final String? adSig;
  final Translated advertiserLabel;

  bool get hasLink => (ctaUrl != null && ctaUrl!.isNotEmpty) || (linkReferenceId != null && linkReferenceId!.isNotEmpty);

  /// The banner shown on a phone: this one when it has a mobile image, else
  /// its `mobile_variant`; null when nothing targets mobile.
  static PlacementBanner? parse(Object? raw) {
    final j = asMap(raw);
    if (j == null) return null;
    final own = _one(j);
    if (own != null) return own;
    final variant = asMap(j['mobile_variant']);
    return variant == null ? null : _one(variant);
  }

  static PlacementBanner? _one(Map<String, dynamic> j) {
    final image = Translated(ar: asString(j['mobile_image_url_ar']), en: asString(j['mobile_image_url']));
    if (image.isEmpty) return null;
    final ad = asMap(j['ad']);
    return PlacementBanner(
      id: asString(j['id']),
      mobileImage: image,
      title: BrandGuard.clean(Translated.field(j, 'title')),
      subtitle: BrandGuard.clean(Translated.field(j, 'subtitle')),
      ctaLabel: BrandGuard.clean(Translated.field(j, 'cta_label')),
      ctaUrl: asString(j['cta_url']),
      linkType: asString(j['link_type']),
      linkReferenceId: asString(j['link_reference_id']),
      isExternal: j['is_external'] == true,
      isPaid: j['is_paid'] == true || ad != null,
      adId: asString(ad?['id']),
      adSig: asString(ad?['sig']),
      advertiserLabel: Translated.parse(ad?['advertiser_label']),
    );
  }
}

class PageBuilder {
  const PageBuilder({required this.pageId, required this.sections});

  final String pageId;

  /// Renderable sections, in position order. Empty sections and unsectioned
  /// `blocks` are dropped (the web ignores those too).
  final List<PbSection> sections;

  bool get isEmpty => sections.isEmpty;

  factory PageBuilder.fromJson(Map<String, dynamic> j) {
    final sections = asMapList(j['sections']).map(PbSection.fromJson).whereType<PbSection>().toList()
      ..sort((a, b) => a.position.compareTo(b.position));
    return PageBuilder(pageId: asString(j['page_id']) ?? '', sections: sections);
  }
}

class PbSection {
  const PbSection({
    required this.id,
    required this.position,
    required this.columns,
    this.widths = const [],
    this.backgroundColor,
    this.name = Translated.empty,
  });

  final String id;
  final int position;

  /// One list per column. `stack` layout = a single column.
  final List<List<PbBlock>> columns;

  /// Relative column widths from `columns_config.widths` ("2/3 1/3") as flex values.
  final List<double> widths;
  final String? backgroundColor;
  final Translated name;

  bool get isColumns => columns.length > 1;
  List<PbBlock> get allBlocks => [for (final c in columns) ...c];

  /// Null when nothing in the section is renderable.
  static PbSection? fromJson(Map<String, dynamic> j) {
    final layout = asString(j['layout']) ?? 'stack';
    List<PbBlock> parse(Object? list) {
      final out = asMapList(list).map(PbBlock.parse).whereType<PbBlock>().toList()
        ..sort((a, b) => a.position.compareTo(b.position));
      return out;
    }

    var columns = <List<PbBlock>>[];
    if (layout == 'columns' && j['columns'] is List) {
      columns = [for (final col in j['columns'] as List) parse(col)];
    }
    if (columns.every((c) => c.isEmpty)) columns = [parse(j['blocks'])];
    final nonEmpty = columns.where((c) => c.isNotEmpty).toList();
    if (nonEmpty.isEmpty) return null;

    final cfg = asMap(j['columns_config']);
    final rawWidths = (asString(cfg?['widths']) ?? '').split(RegExp(r'\s+')).where((s) => s.isNotEmpty).map(_fraction).toList();
    final widths = <double>[];
    for (var i = 0; i < columns.length; i++) {
      if (columns[i].isNotEmpty) widths.add(i < rawWidths.length && rawWidths[i] > 0 ? rawWidths[i] : 1);
    }
    return PbSection(
      id: asString(j['id']) ?? '',
      position: asInt(j['position']) ?? 0,
      columns: nonEmpty,
      widths: widths,
      backgroundColor: asString(j['background_color']),
      name: Translated.parse(j['name_i18n']),
    );
  }

  static double _fraction(String s) {
    final p = s.split('/');
    if (p.length == 2) {
      final a = double.tryParse(p[0]);
      final b = double.tryParse(p[1]);
      if (a != null && b != null && b != 0) return a / b;
    }
    return double.tryParse(s) ?? 1;
  }
}

/// A link carried by a slide/tile/banner.
class PbLink {
  const PbLink({this.url, this.type, this.referenceId});
  final String? url;
  final String? type;
  final String? referenceId;
  bool get isEmpty => (url == null || url!.isEmpty) && (referenceId == null || referenceId!.isEmpty);
}

/// Base for every block. Unknown / empty / desktop-only blocks parse to null.
sealed class PbBlock {
  const PbBlock({required this.id, required this.type, required this.position, this.backgroundColor});

  final String id;
  final String type;
  final int position;
  final String? backgroundColor;

  static const supportedTypes = {
    'hero_slider',
    'image_slider',
    'product_row',
    'promo_tiles',
    'category_pills',
    'full_banner',
    'mega_deals',
    'ad_images_2col',
    'ad_images_3col',
    'ad_images_4col',
    'flash_sale',
    'deal_of_day',
    'sponsored_grid',
    'brand_strip',
    'search_trends',
    'quick_entries',
  };

  static PbBlock? parse(Map<String, dynamic> j) {
    final type = asString(j['block_type']) ?? '';
    // The app is a mobile client: the server already filters by UA, but on Flutter
    // web the browser UA counts as desktop, so desktop-only blocks are dropped here.
    if (asString(j['device_target']) == 'desktop') return null;
    final id = asString(j['id']) ?? '';
    final pos = asInt(j['position']) ?? 0;
    final cfg = asMap(j['config']) ?? const {};
    final bg = asString(j['background_color']) ?? asString(cfg['background_color']);
    try {
      final PbBlock? b = switch (type) {
        'hero_slider' => HeroSliderBlock._(j, id, pos, bg, cfg),
        'image_slider' => ImageSliderBlock._(j, id, pos, bg),
        'product_row' || 'flash_sale' || 'deal_of_day' || 'sponsored_grid' => ProductRowBlock._(j, id, type, pos, bg, cfg),
        'mega_deals' => MegaDealsBlock._(j, id, pos, bg, cfg),
        'promo_tiles' => PromoTilesBlock._(j, id, pos, bg, cfg),
        'category_pills' => CategoryPillsBlock._(j, id, pos, bg, cfg),
        'full_banner' => FullBannerBlock._tryParse(j, id, pos, bg, cfg),
        'ad_images_2col' || 'ad_images_3col' || 'ad_images_4col' => AdImagesBlock._(j, id, type, pos, bg, cfg),
        'brand_strip' => BrandStripBlock._(j, id, pos, bg),
        'search_trends' => SearchTrendsBlock._(j, id, pos, bg),
        'quick_entries' => QuickEntriesBlock._(j, id, pos, bg),
        _ => null,
      };
      if (b == null || b.isEmpty) return null;
      return b;
    } catch (_) {
      return null; // A malformed block never breaks the page.
    }
  }

  bool get isEmpty;
}

Translated _t(Object? v) => BrandGuard.clean(Translated.parse(v));

Translated _title(Map<String, dynamic> j, Map<String, dynamic> cfg) {
  final t = _t(j['title']);
  if (t.isNotEmpty) return t;
  return BrandGuard.clean(Translated(ar: asString(cfg['title_ar']), en: asString(cfg['title_en'])));
}

class HeroSlide {
  const HeroSlide({
    required this.id,
    required this.imageUrl,
    required this.link,
    this.title = Translated.empty,
    this.subtitle = Translated.empty,
    this.ctaLabel = Translated.empty,
    this.isPaid = false,
  });

  final String id;

  /// Mobile image per language, falling back to desktop.
  final Translated imageUrl;
  final PbLink link;
  final Translated title;
  final Translated subtitle;
  final Translated ctaLabel;
  final bool isPaid;
}

class HeroSliderBlock extends PbBlock {
  HeroSliderBlock._(Map<String, dynamic> j, String id, int pos, String? bg, Map<String, dynamic> cfg)
      : slides = asMapList(j['slides'])
            .map((s) {
              final mobile = Translated.parse(s['mobile_url']);
              final desktop = Translated.parse(s['desktop_url']);
              return HeroSlide(
                id: asString(s['id']) ?? '',
                imageUrl: Translated(ar: mobile.ar ?? mobile.en ?? desktop.ar ?? desktop.en, en: mobile.en ?? mobile.ar ?? desktop.en ?? desktop.ar),
                link: PbLink(url: asString(s['cta_url']), type: asString(s['link_type']), referenceId: asString(s['link_reference_id'])),
                title: _t(s['title']),
                subtitle: _t(s['subtitle']),
                ctaLabel: _t(s['cta_label']),
                isPaid: asBool(s['is_paid']),
              );
            })
            .where((s) => s.imageUrl.isNotEmpty)
            .toList(),
        autoplaySeconds = asInt(cfg['autoplay_seconds']) ?? 4,
        showDots = asBool(cfg['show_dots'], true),
        loop = asBool(cfg['loop'], true),
        isAnnouncement = asBool(cfg['is_announcement']),
        super(id: id, type: 'hero_slider', position: pos, backgroundColor: bg);

  final List<HeroSlide> slides;
  final int autoplaySeconds;
  final bool showDots;
  final bool loop;
  final bool isAnnouncement;

  @override
  bool get isEmpty => slides.isEmpty;
}

class ImageSliderItem {
  const ImageSliderItem({required this.imageUrl, required this.link, this.title = Translated.empty, this.badge = Translated.empty});
  final Translated imageUrl;
  final PbLink link;
  final Translated title;
  final Translated badge;
}

class ImageSliderBlock extends PbBlock {
  ImageSliderBlock._(Map<String, dynamic> j, String id, int pos, String? bg)
      : title = _t(j['title']),
        items = asMapList(j['items'])
            .map((i) => ImageSliderItem(
                  imageUrl: Translated.parse(i['image_url']),
                  link: PbLink(url: asString(i['link_url'])),
                  title: _t(i['title']),
                  badge: _t(i['badge']),
                ))
            .where((i) => i.imageUrl.isNotEmpty)
            .toList(),
        columns = (asInt(j['columns']) ?? 4).clamp(1, 24),
        rows = (asInt(j['rows']) ?? 1).clamp(1, 4),
        scrollable = asBool(j['scrollable'], true),
        showLabel = asBool(j['show_label'], true),
        showBadge = asBool(j['show_badge']),
        circle = (asString(j['image_shape']) ?? '') == 'circle',
        sizePreset = asString(j['size_preset']) ?? 'medium',
        super(id: id, type: 'image_slider', position: pos, backgroundColor: bg);

  final Translated title;
  final List<ImageSliderItem> items;
  final int columns;
  final int rows;
  final bool scrollable;
  final bool showLabel;
  final bool showBadge;
  final bool circle;

  /// small | medium | large.
  final String sizePreset;

  double get tileSize => switch (sizePreset) {
        'small' => 64,
        'large' => 96,
        _ => 80,
      };

  @override
  bool get isEmpty => items.isEmpty;
}

class ProductRowBlock extends PbBlock {
  ProductRowBlock._(Map<String, dynamic> j, String id, String type, int pos, String? bg, Map<String, dynamic> cfg)
      : title = _title(j, cfg),
        products = asMapList(j['products']).map(ProductSummary.fromJson).where((p) => p.listingId.isNotEmpty).toList(),
        source = asString(cfg['source']),
        scrollable = asBool(cfg['scrollable_row'], true),
        showViewAll = asBool(cfg['show_view_all']),
        viewAllUrl = asString(cfg['view_all_url']) ?? asString(j['view_all_url']),
        categoryId = asString(cfg['category_id']),
        showRatings = asBool(cfg['show_ratings'], true),
        showDiscountBadge = asBool(cfg['show_discount_badge'], true),
        showSponsoredBadge = asBool(j['show_sponsored_badge'], true),
        super(id: id, type: type, position: pos, backgroundColor: bg);

  final Translated title;
  final List<ProductSummary> products;
  final String? source;
  final bool scrollable;
  final bool showViewAll;
  final String? viewAllUrl;
  final String? categoryId;
  final bool showRatings;
  final bool showDiscountBadge;
  final bool showSponsoredBadge;

  @override
  bool get isEmpty => products.isEmpty;
}

class MegaDealsBlock extends PbBlock {
  MegaDealsBlock._(Map<String, dynamic> j, String id, int pos, String? bg, Map<String, dynamic> cfg)
      : title = _title(j, cfg),
        products = asMapList(j['products']).map(ProductSummary.fromJson).where((p) => p.listingId.isNotEmpty).toList(),
        showCountdown = asBool(j['show_countdown'] ?? cfg['show_countdown']),
        secondsRemaining = asInt(j['seconds_remaining']),
        endsAt = DateTime.tryParse(asString(j['ends_at']) ?? ''),
        showViewAll = asBool(j['show_view_all'] ?? cfg['show_view_all']),
        viewAllUrl = asString(j['view_all_url']) ?? asString(cfg['view_all_url']),
        super(id: id, type: 'mega_deals', position: pos, backgroundColor: bg);

  final Translated title;
  final List<ProductSummary> products;
  final bool showCountdown;

  /// 0 / null = ended → timer hidden.
  final int? secondsRemaining;
  final DateTime? endsAt;
  final bool showViewAll;
  final String? viewAllUrl;

  bool get hasTimer => showCountdown && (secondsRemaining ?? 0) > 0;

  @override
  bool get isEmpty => products.isEmpty;
}

class PromoTile {
  const PromoTile({required this.imageUrl, required this.link, this.label = Translated.empty, this.badge = Translated.empty, this.isPaid = false});
  final Translated imageUrl;
  final PbLink link;
  final Translated label;
  final Translated badge;
  final bool isPaid;
}

class PromoTilesBlock extends PbBlock {
  PromoTilesBlock._(Map<String, dynamic> j, String id, int pos, String? bg, Map<String, dynamic> cfg)
      : title = _title(j, cfg),
        tiles = asMapList(j['tiles'])
            .map((t) => PromoTile(
                  imageUrl: Translated.parse(t['image_url']),
                  link: PbLink(url: asString(t['link_url'])),
                  label: _t(t['label']),
                  badge: _t(t['badge']),
                  isPaid: asBool(t['is_paid']),
                ))
            .where((t) => t.imageUrl.isNotEmpty || t.label.isNotEmpty)
            .toList(),
        columns = (asInt(j['columns']) ?? 2).clamp(1, 4),
        super(id: id, type: 'promo_tiles', position: pos, backgroundColor: bg);

  final Translated title;
  final List<PromoTile> tiles;
  final int columns;

  @override
  bool get isEmpty => tiles.isEmpty;
}

class PillCategory {
  const PillCategory({required this.id, required this.name, this.slug, this.imageUrl});
  final String id;
  final Translated name;
  final String? slug;
  final String? imageUrl;
}

class CategoryPillsBlock extends PbBlock {
  CategoryPillsBlock._(Map<String, dynamic> j, String id, int pos, String? bg, Map<String, dynamic> cfg)
      : title = _t(j['title']),
        categories = asMapList(j['categories'])
            .take(asInt(cfg['max_items']) ?? 50)
            .map((c) => PillCategory(
                  id: asString(c['id']) ?? '',
                  name: _t(c['name']),
                  slug: asString(c['slug']),
                  imageUrl: asString(c['image_url']),
                ))
            .where((c) => c.name.isNotEmpty)
            .toList(),
        super(id: id, type: 'category_pills', position: pos, backgroundColor: bg);

  final Translated title;
  final List<PillCategory> categories;

  @override
  bool get isEmpty => categories.isEmpty;
}

class FullBannerBlock extends PbBlock {
  FullBannerBlock._(String id, int pos, String? bg,
      {required this.imageUrl, required this.link, required this.aspectRatio, this.bannerId, this.alt = Translated.empty})
      : super(id: id, type: 'full_banner', position: pos, backgroundColor: bg);

  static FullBannerBlock? _tryParse(Map<String, dynamic> j, String id, int pos, String? bg, Map<String, dynamic> cfg) {
    final b = asMap(j['banner']);
    if (b == null) return null;
    final mobile = Translated.parse(b['mobile_image_url']);
    final img = mobile.isNotEmpty ? mobile : Translated.parse(b['image_url']);
    return FullBannerBlock._(
      id,
      pos,
      bg,
      imageUrl: img,
      link: PbLink(url: asString(b['link_url']), type: asString(b['link_type']), referenceId: asString(b['link_reference_id'])),
      aspectRatio: parseAspectRatio(asString(b['mobile_aspect_ratio']) ?? asString(cfg['mobile_aspect_ratio'])) ?? 2,
      bannerId: asString(cfg['banner_id']),
      alt: _t(b['alt_text']),
    );
  }

  final Translated imageUrl;
  final PbLink link;
  final double aspectRatio;
  final String? bannerId;
  final Translated alt;

  @override
  bool get isEmpty => imageUrl.isEmpty;
}

class AdImage {
  const AdImage({required this.imageUrl, required this.link, this.title = Translated.empty, this.showTitle = false, this.isPaid = false});
  final Translated imageUrl;
  final PbLink link;
  final Translated title;
  final bool showTitle;
  final bool isPaid;
}

class AdImagesBlock extends PbBlock {
  AdImagesBlock._(Map<String, dynamic> j, String id, String type, int pos, String? bg, Map<String, dynamic> cfg)
      : columns = switch (type) {
          'ad_images_3col' => 3,
          'ad_images_4col' => 2, // 4 across is too small on a phone: 2×2.
          _ => 2,
        },
        aspectRatio = parseAspectRatio(asString(cfg['aspect_ratio'])) ?? 4 / 3,
        images = [
          // ad_images_2col/4col use `items[].url`; ad_images_3col uses `images[].image_url` (G17).
          ...asMapList(j['items']).map((i) => AdImage(
                imageUrl: Translated.parse(i['url'] ?? i['image_url']),
                link: PbLink(url: asString(i['link_url'])),
                title: _t(i['title']),
                showTitle: asBool(i['show_title_overlay']),
                isPaid: asBool(i['is_paid']),
              )),
          ...asMapList(j['images']).map((i) => AdImage(
                imageUrl: Translated.parse(i['image_url'] ?? i['url']),
                link: PbLink(url: asString(i['link_url'])),
                title: _t(i['title']),
                isPaid: asBool(i['is_paid']),
              )),
        ].where((i) => i.imageUrl.isNotEmpty).toList(),
        super(id: id, type: type, position: pos, backgroundColor: bg);

  final int columns;
  final double aspectRatio;
  final List<AdImage> images;

  @override
  bool get isEmpty => images.isEmpty;
}

class BrandItem {
  const BrandItem({required this.id, required this.name, this.logoUrl, this.url});
  final String id;
  final Translated name;
  final String? logoUrl;
  final String? url;
}

class BrandStripBlock extends PbBlock {
  BrandStripBlock._(Map<String, dynamic> j, String id, int pos, String? bg)
      : title = _t(j['title']),
        brands = asMapList(j['brands'])
            .map((b) => BrandItem(
                  id: asString(b['id']) ?? '',
                  name: _t(b['name']),
                  logoUrl: asString(b['logo_url']),
                  url: asString(b['browse_url']),
                ))
            .toList(),
        super(id: id, type: 'brand_strip', position: pos, backgroundColor: bg);

  final Translated title;
  final List<BrandItem> brands;

  @override
  bool get isEmpty => brands.isEmpty;
}

class SearchTrendsBlock extends PbBlock {
  SearchTrendsBlock._(Map<String, dynamic> j, String id, int pos, String? bg)
      : title = _t(j['title']),
        terms = (j['terms'] is List ? (j['terms'] as List) : const []).map((e) => '$e'.trim()).where((s) => s.isNotEmpty && !BrandGuard.isLeak(s)).toList(),
        super(id: id, type: 'search_trends', position: pos, backgroundColor: bg);

  final Translated title;
  final List<String> terms;

  @override
  bool get isEmpty => terms.isEmpty;
}

/// "4:3" → 1.333, "2:1" → 2, "4375×938" → 4.66. Null when unparseable.
double? parseAspectRatio(String? s) {
  if (s == null || s.trim().isEmpty) return null;
  final parts = s.split(RegExp(r'[:x×/]'));
  if (parts.length != 2) return null;
  final w = double.tryParse(parts[0].trim());
  final h = double.tryParse(parts[1].trim());
  if (w == null || h == null || w <= 0 || h <= 0) return null;
  return w / h;
}

/// NW-17: prominent home entry tiles (celebrity stores, global store, classifieds, custom) — admin shows/hides
/// each tile in the Page Builder; the server sends visible, available tiles only.
class QuickEntry {
  const QuickEntry({required this.key, required this.title, required this.href, this.subtitle = Translated.empty, this.imageUrl = Translated.empty, this.icon});
  final String key;
  final Translated title;
  final String href;
  final Translated subtitle;
  final Translated imageUrl;
  final String? icon;
}

class QuickEntriesBlock extends PbBlock {
  QuickEntriesBlock._(Map<String, dynamic> j, String id, int pos, String? bg)
      : title = _t(j['title']),
        entries = asMapList(j['entries'])
            .map((e) => QuickEntry(
                  key: asString(e['key']) ?? 'custom',
                  title: _t(e['title']),
                  href: asString(e['href']) ?? '',
                  subtitle: _t(e['subtitle']),
                  imageUrl: Translated.parse(e['image_url']),
                  icon: asString(e['icon']),
                ))
            .where((e) => e.href.isNotEmpty && e.title.isNotEmpty)
            .toList(),
        super(id: id, type: 'quick_entries', position: pos, backgroundColor: bg);

  final Translated title;
  final List<QuickEntry> entries;

  @override
  bool get isEmpty => entries.isEmpty;
}
