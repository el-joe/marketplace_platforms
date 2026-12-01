import 'package:customer_app/core/api/api_client.dart';
import 'package:customer_app/core/api/api_provider.dart';
import 'package:customer_app/core/auth/token_store.dart';
import 'package:customer_app/core/config/app_prefs.dart';
import 'package:customer_app/core/i18n/locale_controller.dart';
import 'package:customer_app/core/models/product_summary.dart';
import 'package:customer_app/core/theme/app_theme.dart';
import 'package:customer_app/core/utils/image_size/image_size.dart';
import 'package:customer_app/core/utils/translated.dart';
import 'package:customer_app/core/widgets/widgets.dart';
import 'package:customer_app/features/home/data/page_builder.dart';
import 'package:customer_app/features/home/ui/blocks.dart';
import 'package:customer_app/features/home/ui/home_screen.dart';
import 'package:customer_app/features/product/ui/product_screen.dart';
import 'package:customer_app/features/product/ui/shop_product_card.dart';
import 'package:customer_app/features/wishlist/data/wishlist_repository.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../helpers/fake_adapter.dart';
import '../helpers/fixtures.dart';

/// App-like host: theme, l10n, a ProviderScope whose API answers from [routes]
/// (path suffix → `data`), everything else 404.
Future<FakeAdapter> pumpHost(
  WidgetTester tester,
  Widget child, {
  Map<String, Object?> routes = const {},
  Locale locale = const Locale('en'),
  List overrides = const [],
}) async {
  ImageSizes.disabled = true;
  SharedPreferences.setMockInitialValues({'nawy.site_code': 'uae'});
  final sp = await SharedPreferences.getInstance();
  final store = MemoryTokenStore();
  final adapter = FakeAdapter((o) async {
    for (final e in routes.entries) {
      if (o.uri.path.endsWith(e.key)) return FakeReply(200, {'success': true, 'data': e.value});
    }
    return FakeReply(404, {'message': 'not found'});
  });
  tester.view.physicalSize = const Size(390 * 3, 844 * 3);
  tester.view.devicePixelRatio = 3;
  addTearDown(tester.view.reset);
  await tester.pumpWidget(ProviderScope(
    retry: (_, _) => null,
    overrides: [
      appPrefsProvider.overrideWithValue(AppPrefs(sp)),
      tokenStoreProvider.overrideWithValue(store),
      apiClientProvider.overrideWith((ref) => ApiClient(
            apiBase: 'https://api.test',
            tokens: store,
            site: () => 'uae',
            locale: () => locale.languageCode,
            sessionId: () => 's',
            dio: Dio()..httpClientAdapter = adapter,
          )),
      ...overrides.cast(),
    ],
    child: MaterialApp(
      theme: AppTheme.light(),
      locale: locale,
      supportedLocales: AppLocalizations.supportedLocales,
      localizationsDelegates: const [
        AppLocalizations.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      home: child,
    ),
  ));
  return adapter;
}

ProductSummary card({String id = 'L1', String type = 'vendor', bool sponsored = false, bool wish = false}) => ProductSummary(
      listingId: id,
      listingType: type,
      urlParam: 'v--$id',
      name: const Translated(en: 'Trail Shoes', ar: 'حذاء'),
      price: 207,
      compareAtPrice: 359,
      currency: 'AED',
      isSponsored: sponsored,
      isWishlisted: wish,
    );

void main() {
  group('Home renderer (real uae fixture)', () {
    final pb = HomeData.fromJson(fixtureData('home_uae.json')).pageBuilder!;

    testWidgets('renders hero, image slider, mega deals and product rows in order', (tester) async {
      await pumpHost(tester, Scaffold(body: SingleChildScrollView(child: PageBuilderView(page: pb))));
      await tester.pump();
      expect(find.byKey(const ValueKey('home.block.hero_slider')), findsWidgets);
      expect(find.byKey(const ValueKey('home.block.image_slider')), findsWidgets);
      expect(find.byKey(const ValueKey('home.block.mega_deals')), findsOneWidget);
      expect(find.text('MEGA DEALS'), findsOneWidget);
      expect(find.text('Shop deals'), findsOneWidget);
      expect(find.text('Bestsellers for you'), findsOneWidget);
      // Ended mega deal: no countdown boxes / strips.
      expect(find.textContaining('Ends in'), findsNothing);
      // Product cards keyed by listing id.
      final first = (pb.sections.expand((s) => s.allBlocks).whereType<MegaDealsBlock>().single).products.first;
      expect(find.byKey(ValueKey('product.${first.listingId}')), findsWidgets);
      // Never the reference brand.
      expect(find.textContaining(RegExp('noon', caseSensitive: false)), findsNothing);
    });

    testWidgets('a running mega deal shows the HH MM SS timer and card strips', (tester) async {
      final raw = (fixtureData('home_uae.json') as Map)['page_builder'] as Map;
      final mega = [
        for (final s in raw['sections'] as List)
          for (final c in ((s as Map)['columns'] as List? ?? const [])) ...(c as List),
      ].cast<Map>().firstWhere((b) => b['block_type'] == 'mega_deals').cast<String, dynamic>();
      final block = PbBlock.parse({...mega, 'seconds_remaining': 3725})! as MegaDealsBlock;
      await pumpHost(tester, Scaffold(body: SingleChildScrollView(child: PbBlockView(block: block))));
      expect(find.text('01'), findsOneWidget); // hours
      expect(find.text('02'), findsOneWidget); // minutes
      expect(find.textContaining('Ends in'), findsWidgets);
      await tester.pump(const Duration(seconds: 1));
      expect(find.text('04'), findsOneWidget); // seconds ticked 05 → 04
    });

    testWidgets('HomeScreen: header + sections from the API', (tester) async {
      await pumpHost(tester, const HomeScreen(), routes: {'/home': fixtureData('home_uae.json'), '/search/popular': {'keywords': ['iPhone 15']}});
      for (var i = 0; i < 10; i++) {
        await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 20)));
        await tester.pump(const Duration(milliseconds: 50));
      }
      expect(find.byKey(const ValueKey('home.service.shop')), findsOneWidget);
      expect(find.byKey(const ValueKey('home.search')), findsOneWidget);
      expect(find.text('Search "iPhone 15"'), findsOneWidget);
      expect(find.byKey(const ValueKey('home.block.hero_slider')), findsWidgets);

    });

    testWidgets('HomeScreen: egy (page_builder null) → fallback home', (tester) async {
      await pumpHost(tester, const HomeScreen(), routes: {'/home': fixtureData('home_egy.json')});
      for (var i = 0; i < 5; i++) {
        await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 20)));
        await tester.pump(const Duration(milliseconds: 50));
      }
      expect(find.byKey(const ValueKey('home.fallback')), findsOneWidget);
    });

    testWidgets('HomeScreen: API error → error state with Retry', (tester) async {
      await pumpHost(tester, const HomeScreen());
      for (var i = 0; i < 5; i++) {
        await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 20)));
        await tester.pump(const Duration(milliseconds: 50));
      }
      expect(find.byKey(const ValueKey('error.retry')), findsOneWidget);
    });
  });

  group('ShopProductCard variants', () {
    testWidgets('sponsored card shows the Ad badge; admin card hides the heart', (tester) async {
      await pumpHost(
        tester,
        Scaffold(
          body: Row(children: [
            Expanded(child: ShopProductCard(product: card(sponsored: true), width: double.infinity)),
            Expanded(child: ShopProductCard(product: card(id: 'A1', type: 'admin'), width: double.infinity)),
          ]),
        ),
      );
      expect(find.text('Ad'), findsOneWidget);
      expect(find.byKey(const ValueKey('product.L1.wishlist')), findsOneWidget);
      expect(find.byKey(const ValueKey('product.A1.wishlist')), findsNothing);
      expect(find.byKey(const ValueKey('product.L1.quickadd')), findsOneWidget);
      expect(find.text('42%'), findsNWidgets(2)); // 207 vs 359
    });

    testWidgets('wishlist override flips the heart without reloading', (tester) async {
      await pumpHost(tester, Scaffold(body: Center(child: ShopProductCard(product: card(wish: false)))));
      expect(find.byIcon(Icons.favorite_rounded), findsNothing);
      final container = ProviderScope.containerOf(tester.element(find.byType(ShopProductCard)));
      container.read(wishlistOverridesProvider.notifier).set('L1', true);
      await tester.pump();
      expect(find.byIcon(Icons.favorite_rounded), findsOneWidget);
    });

    testWidgets('rail layout + countdown strip', (tester) async {
      await pumpHost(
        tester,
        Scaffold(
          body: Center(
            child: ShopProductCard(product: card(), layout: ProductCardLayout.rail, countdown: const Duration(hours: 17, minutes: 11)),
          ),
        ),
      );
      expect(tester.getSize(find.byKey(const ValueKey('product.L1'))).width, ProductCard.railWidth);
      expect(find.text('Ends in 17h 11m'), findsOneWidget);
    });
  });

  group('PDP sticky bar', () {
    testWidgets('qty tile + Add to cart; qty sheet changes the quantity', (tester) async {
      var qty = 1;
      var added = 0;
      await pumpHost(
        tester,
        StatefulBuilder(
          builder: (context, setState) => Scaffold(
            bottomNavigationBar: PdpStickyBar(qty: qty, maxQty: 5, onQty: (q) => setState(() => qty = q), onAdd: () => added++),
          ),
        ),
      );
      expect(find.text('QTY'), findsOneWidget);
      expect(find.text('Add to cart'), findsOneWidget);
      await tester.tap(find.byKey(const ValueKey('pdp.addtocart')));
      expect(added, 1);
      await tester.tap(find.byKey(const ValueKey('pdp.qty')));
      await tester.pumpAndSettle();
      expect(find.byKey(const ValueKey('qty.5')), findsOneWidget);
      expect(find.byKey(const ValueKey('qty.6')), findsNothing, reason: 'capped at max_order_quantity');
      await tester.tap(find.byKey(const ValueKey('qty.3')));
      await tester.pumpAndSettle();
      expect(qty, 3);
      expect(find.text('3'), findsOneWidget);
    });

    testWidgets('out of stock: disabled, labelled, qty locked', (tester) async {
      var added = 0;
      await pumpHost(tester, Scaffold(bottomNavigationBar: PdpStickyBar(qty: 1, maxQty: 5, outOfStock: true, onQty: (_) {}, onAdd: () => added++)));
      expect(find.text('Out of stock'), findsOneWidget);
      await tester.tap(find.byKey(const ValueKey('pdp.addtocart')));
      expect(added, 0);
    });

    testWidgets('Arabic: RTL bar', (tester) async {
      await pumpHost(tester, Scaffold(bottomNavigationBar: PdpStickyBar(qty: 2, maxQty: 5, onQty: (_) {}, onAdd: () {})), locale: const Locale('ar'));
      expect(find.text('أضف إلى السلة'), findsOneWidget);
      final qtyX = tester.getCenter(find.byKey(const ValueKey('pdp.qty'))).dx;
      final addX = tester.getCenter(find.byKey(const ValueKey('pdp.addtocart'))).dx;
      expect(qtyX, greaterThan(addX), reason: 'QTY tile sits at the start (right) in RTL');
    });
  });
}
