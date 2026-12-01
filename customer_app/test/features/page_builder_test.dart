import 'package:customer_app/core/router/app_links.dart';
import 'package:customer_app/core/router/routes.dart';
import 'package:customer_app/core/utils/brand_guard.dart';
import 'package:customer_app/core/utils/translated.dart';
import 'package:customer_app/features/home/data/page_builder.dart';
import 'package:flutter_test/flutter_test.dart';

import '../helpers/fixtures.dart';

void main() {
  group('HomeData / PageBuilder (real uae fixture)', () {
    final home = HomeData.fromJson(fixtureData('home_uae.json'));
    final pb = home.pageBuilder!;

    test('renders sections in position order, drops empty sections and unsectioned blocks', () {
      // 13 sections on uae; "back to school" has no blocks → dropped.
      expect(pb.sections.length, 12);
      final positions = pb.sections.map((s) => s.position).toList();
      expect(positions, [...positions]..sort());
      expect(pb.sections.any((s) => s.allBlocks.isEmpty), isFalse);
      expect(home.currency, 'AED');
    });

    test('parses every live block type', () {
      final types = pb.sections.expand((s) => s.allBlocks).map((b) => b.type).toSet();
      expect(types, containsAll(['hero_slider', 'image_slider', 'mega_deals', 'product_row']));
    });

    test('columns layout keeps only filled columns with their widths', () {
      final hero = pb.sections.firstWhere((s) => s.allBlocks.any((b) => b is HeroSliderBlock && b.slides.length == 3));
      expect(hero.columns.length, 1, reason: '"hero section" is 2/3 1/3 but only column 1 has a block');
      expect(hero.widths.single, closeTo(2 / 3, 0.001));
    });

    test('hero_slider: mobile image per language, falls back across languages', () {
      final b = pb.sections.first.allBlocks.single as HeroSliderBlock;
      expect(b.slides.length, 2);
      expect(b.slides.first.imageUrl.en, contains('_mobile'));
      expect(b.slides.first.imageUrl.ar, b.slides.first.imageUrl.en, reason: 'ar is null on the server → en');
      expect(b.autoplaySeconds, 4);
      expect(b.slides.first.link.isEmpty, isTrue);
    });

    test('image_slider: rail settings and items', () {
      final b = pb.sections.expand((s) => s.allBlocks).whereType<ImageSliderBlock>().first;
      expect(b.items.length, 15);
      expect(b.scrollable, isTrue);
      expect(b.columns, 12);
      expect(b.sizePreset, 'medium');
      expect(b.items.first.link.url, '/smartphones');
    });

    test('mega_deals: title, products, ended timer hidden', () {
      final b = pb.sections.expand((s) => s.allBlocks).whereType<MegaDealsBlock>().single;
      expect(b.title.en, 'Mega Deals');
      expect(b.title.ar, 'عروض ميجا');
      expect(b.products.length, 4);
      expect(b.secondsRemaining, 0);
      expect(b.hasTimer, isFalse);
      expect(b.viewAllUrl, '/deals');
    });

    test('product_row: title from config, source and products', () {
      final rows = pb.sections.expand((s) => s.allBlocks).whereType<ProductRowBlock>().toList();
      expect(rows.map((r) => r.title.en), contains('Bestsellers for you'));
      final best = rows.firstWhere((r) => r.source == 'best_sellers');
      expect(best.products, isNotEmpty);
      expect(best.products.first.urlParam, contains('--'));
      final cat = rows.firstWhere((r) => r.source == 'category');
      expect(cat.categoryId, isNotEmpty);
    });

    test('egy: page_builder null → fallback home', () {
      expect(HomeData.fromJson(fixtureData('home_egy.json')).pageBuilder, isNull);
    });
  });

  group('PbBlock.parse (shapes from API_CONTRACT §2.2 / desktop fixture)', () {
    final desktop = HomeData.fromJson(fixtureData('home_uae_desktop.json'));
    final rawDesktop = (fixtureData('home_uae_desktop.json') as Map)['page_builder'] as Map;
    final rawBlocks = [
      for (final s in rawDesktop['sections'] as List) ...[
        ...((s as Map)['blocks'] as List? ?? const []),
        for (final c in (s['columns'] as List? ?? const [])) ...(c as List),
      ],
      ...(rawDesktop['blocks'] as List),
    ].cast<Map>().map((m) => m.cast<String, dynamic>()).toList();

    Map<String, dynamic> asMobile(Map<String, dynamic> b) => {...b, 'device_target': 'all'};

    test('desktop-only blocks are dropped (mobile client)', () {
      final types = desktop.pageBuilder!.sections.expand((s) => s.allBlocks).map((b) => b.type).toSet();
      expect(types, isNot(contains('promo_tiles')));
      expect(types, isNot(contains('full_banner')));
    });

    test('promo_tiles: tiles, paid flag, and the branded AR title is filtered', () {
      final raw = rawBlocks.firstWhere((b) => b['block_type'] == 'promo_tiles' && (b['tiles'] as List).length == 4);
      final b = PbBlock.parse(asMobile(raw)) as PromoTilesBlock;
      expect(b.tiles.length, 4);
      expect(b.columns, 2);
      expect(b.title.en, 'More reasons to shop');
      expect(b.title.ar, isNull, reason: '"نوّنها ..." is the reference brand (G9)');
      final paid = PbBlock.parse(asMobile(rawBlocks.firstWhere((b) => b['block_type'] == 'promo_tiles' && (b['tiles'] as List).length == 2))) as PromoTilesBlock;
      expect(paid.tiles.last.isPaid, isTrue);
    });

    test('full_banner: mobile image + mobile aspect ratio; absent banner → skipped', () {
      final raw = rawBlocks.firstWhere((b) => b['block_type'] == 'full_banner');
      final b = PbBlock.parse(asMobile(raw)) as FullBannerBlock;
      expect(b.imageUrl.en, contains('mobile_en'));
      expect(b.aspectRatio, 2);
      expect(b.bannerId, isNotEmpty);
      expect(PbBlock.parse({...asMobile(raw), 'banner': null}), isNull);
    });

    test('category_pills: names, slugs, images', () {
      final b = PbBlock.parse(rawBlocks.firstWhere((b) => b['block_type'] == 'category_pills')) as CategoryPillsBlock;
      expect(b.categories.first.name.en, 'Automotive');
      expect(b.categories.first.slug, 'automotive');
      expect(b.categories.first.imageUrl, startsWith('https://'));
    });

    test('ad_images_2col: no items on uae → skipped; items use `url`', () {
      final raw = rawBlocks.firstWhere((b) => b['block_type'] == 'ad_images_2col');
      expect(PbBlock.parse(raw), isNull);
      final withItems = PbBlock.parse({
        ...raw,
        'items': [
          {'url': {'en': 'https://x/a.png'}, 'link_url': '/beauty', 'is_paid': true},
          {'url': {'en': 'https://x/b.png'}, 'link_url': null},
        ],
      }) as AdImagesBlock;
      expect(withItems.images.length, 2);
      expect(withItems.images.first.isPaid, isTrue);
      expect(withItems.aspectRatio, closeTo(4 / 3, 0.001));
      expect(withItems.columns, 2);
    });

    test('unknown or malformed blocks never throw', () {
      expect(PbBlock.parse({'block_type': 'newsletter_signup', 'id': 'x'}), isNull);
      expect(PbBlock.parse({'block_type': 'hero_slider', 'slides': 'oops'}), isNull);
      expect(PbBlock.parse({'block_type': 'product_row', 'products': []}), isNull);
    });

    test('parseAspectRatio', () {
      expect(parseAspectRatio('4:3'), closeTo(1.333, 0.001));
      expect(parseAspectRatio('2:1'), 2);
      expect(parseAspectRatio('4375×938'), closeTo(4.664, 0.001));
      expect(parseAspectRatio(''), isNull);
      expect(parseAspectRatio('wide'), isNull);
    });
  });

  group('BrandGuard', () {
    test('drops whole-word brand in either language, keeps ordinary words', () {
      expect(BrandGuard.isLeak('Noon Express'), isTrue);
      expect(BrandGuard.isLeak('selling on noon'), isTrue);
      expect(BrandGuard.isLeak('نوّنها أكثر'), isTrue);
      expect(BrandGuard.isLeak('نون إكسبرس'), isTrue);
      expect(BrandGuard.isLeak('afternoon tea'), isFalse);
      expect(BrandGuard.isLeak('قانون العمل'), isFalse);
      expect(BrandGuard.isLeak('Mega Deals'), isFalse);
      expect(BrandGuard.clean(const Translated(en: 'Noon deals', ar: 'عروض')), const Translated(ar: 'عروض'));
    });
  });

  group('AppLinks.resolve (web paths → app routes)', () {
    InternalLink? r(String? url, {String? type, String? ref}) => AppLinks.resolve(url, linkType: type, referenceId: ref) as InternalLink?;

    test('maps the paths the page builder sends', () {
      expect(r('/smartphones')!.location, Routes.listing(category: 'smartphones'));
      expect(r('/products/abc--def')!.location, Routes.product('abc--def'));
      expect(r('/browse/product/c3ba')!.location, Routes.listing(category: 'c3ba'));
      expect(r('/search?q=iphone')!.location, Routes.listing(q: 'iphone'));
      expect(r('/deals'), const InternalLink(Routes.deals, tab: true));
      expect(r('/travel')!.location, Routes.travel);
      expect(r('/classified/cars')!.location, Routes.classifiedSection('cars'));
      expect(r('https://nawyweb.com/en/laptops')!.location, Routes.listing(category: 'laptops'));
      expect(r('/'), const InternalLink(Routes.home, tab: true));
    });

    test('typed links win; empty links do nothing; foreign hosts are external', () {
      expect(r('/ignored', type: 'product', ref: 'L1')!.location, Routes.product('L1'));
      expect(r(null, type: 'category', ref: 'shoes')!.location, Routes.listing(category: 'shoes'));
      expect(AppLinks.resolve(null), isNull);
      expect(AppLinks.resolve('  '), isNull);
      expect(AppLinks.resolve('https://example.com/x'), isA<ExternalLink>());
    });
  });
}
