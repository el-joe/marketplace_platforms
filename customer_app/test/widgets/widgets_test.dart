import 'package:customer_app/core/i18n/locale_controller.dart';
import 'package:customer_app/core/models/product_summary.dart';
import 'package:customer_app/core/theme/app_theme.dart';
import 'package:customer_app/core/utils/translated.dart';
import 'package:customer_app/core/widgets/widgets.dart';
import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_test/flutter_test.dart';

Widget host(Widget child, {Locale locale = const Locale('en')}) => MaterialApp(
      theme: AppTheme.light(),
      locale: locale,
      supportedLocales: AppLocalizations.supportedLocales,
      localizationsDelegates: const [
        AppLocalizations.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      home: Scaffold(body: Center(child: child)),
    );

const product = ProductSummary(
  listingId: 'L1',
  listingType: 'vendor',
  urlParam: 'p-L1',
  name: Translated(en: 'Wireless Headphones', ar: 'سماعات لاسلكية'),
  price: 2799,
  compareAtPrice: 5099,
  currency: 'AED',
  ratingAvg: 4.7,
  ratingCount: 53900,
  isBestSeller: true,
  isSponsored: true,
);

void main() {
  group('NawyTabBar', () {
    testWidgets('shows 5 labelled tabs, switches on tap, cart badge', (tester) async {
      var index = 0;
      await tester.pumpWidget(host(StatefulBuilder(
        builder: (context, setState) => NawyTabBar(currentIndex: index, cartCount: 3, onTap: (i) => setState(() => index = i)),
      )));
      for (final l in ['Home', 'Categories', 'Deals', 'Account', 'Cart']) {
        expect(find.text(l), findsOneWidget);
      }
      expect(find.byKey(const ValueKey('tab.cart.badge')), findsOneWidget);
      expect(find.text('3'), findsOneWidget);

      await tester.tap(find.byKey(const ValueKey('tab.account')));
      await tester.pump();
      expect(index, 3);
      final accountLabel = tester.widget<Text>(find.text('Account'));
      expect(accountLabel.style?.color, NawyColors.light.textBrand);
      expect(tester.widget<Text>(find.text('Home')).style?.color, NawyColors.light.textSecondary);

      // The raised Deals circle is tappable too.
      await tester.tap(find.byKey(const ValueKey('tab.deals')));
      await tester.pump();
      expect(index, 2);
    });

    testWidgets('hides the badge at 0, renders 99+, Arabic labels', (tester) async {
      await tester.pumpWidget(host(NawyTabBar(currentIndex: 0, onTap: (_) {})));
      expect(find.byKey(const ValueKey('tab.cart.badge')), findsNothing);

      await tester.pumpWidget(host(NawyTabBar(currentIndex: 0, cartCount: 120, onTap: (_) {}), locale: const Locale('ar')));
      await tester.pumpAndSettle();
      expect(find.text('99+'), findsOneWidget);
      expect(find.text('الرئيسية'), findsOneWidget);
      expect(find.text('السلة'), findsOneWidget);
    });
  });

  group('ProductCard', () {
    testWidgets('grid: name, price, was-price, discount, badges, rating, fallback delivery tag', (tester) async {
      var taps = 0;
      var quick = 0;
      var wish = 0;
      await tester.pumpWidget(host(ProductCard(
        product: product,
        onTap: () => taps++,
        onQuickAdd: () => quick++,
        onWishlistToggle: () => wish++,
      )));
      expect(find.text('Wireless Headphones'), findsOneWidget);
      // AED renders the dirham sign (CurrencyLabel → bundled SVG), not the code.
      expect(find.descendant(of: find.byType(CurrencyLabel), matching: find.byType(SvgPicture)), findsOneWidget);
      expect(find.textContaining('2,799'), findsOneWidget);
      expect(find.byWidgetPredicate((w) => w is Semantics && (w.properties.label ?? '').startsWith('AED 2,799')), findsWidgets);
      expect(find.text('5,099'), findsOneWidget);
      expect(find.text('45%'), findsOneWidget);
      expect(find.text('Best Seller'), findsOneWidget);
      expect(find.text('Ad'), findsOneWidget);
      expect(find.text('4.7'), findsOneWidget);
      expect(find.text('(53.9K)'), findsOneWidget);
      expect(find.text('Fast delivery'), findsOneWidget);
      expect(find.textContaining('Nawy Now'), findsNothing);

      await tester.tap(find.byKey(const ValueKey('product.L1.quickadd')));
      await tester.tap(find.byKey(const ValueKey('product.L1.wishlist')));
      await tester.tap(find.text('Wireless Headphones'));
      expect((taps, quick, wish), (1, 1, 1));
      expect(tester.getSize(find.byKey(const ValueKey('product.L1'))).width, 175);
    });

    testWidgets('rail toggles: no rating at 0, no heart for admin, API badge label, countdown', (tester) async {
      const p = ProductSummary(
        listingId: 'L2',
        listingType: 'admin',
        urlParam: 'p-L2',
        name: Translated(en: 'Air fryer'),
        price: 120,
        compareAtPrice: 120,
        currency: 'AED',
        shippingBadge: ShippingBadge(label: Translated(en: 'Express Delivery'), colorHex: '#3866DF', textColorHex: '#FFFFFF'),
      );
      await tester.pumpWidget(host(const ProductCard(
        product: p,
        layout: ProductCardLayout.rail,
        countdown: Duration(hours: 17, minutes: 11),
      )));
      expect(tester.getSize(find.byKey(const ValueKey('product.L2'))).width, 150);
      expect(find.byKey(const ValueKey('product.L2.wishlist')), findsNothing);
      expect(find.byKey(const ValueKey('product.L2.quickadd')), findsNothing);
      expect(find.text('Express Delivery'), findsOneWidget);
      expect(find.text('Fast delivery'), findsNothing);
      expect(find.text('Ends in 17h 11m'), findsOneWidget);
      expect(find.textContaining('%'), findsNothing);
      expect(find.byType(RatingView), findsNothing);
    });

    testWidgets('Arabic: RTL, Arabic name and currency symbol', (tester) async {
      await tester.pumpWidget(host(const ProductCard(product: product, showDeliveryTag: false), locale: const Locale('ar')));
      await tester.pumpAndSettle();
      expect(find.text('سماعات لاسلكية'), findsOneWidget);
      expect(find.byWidgetPredicate((w) => w is Semantics && (w.properties.label ?? '').startsWith('2,799 د.إ')), findsWidgets);
      expect(find.text('إعلان'), findsOneWidget);
      final ctx = tester.element(find.text('سماعات لاسلكية'));
      expect(Directionality.of(ctx), TextDirection.rtl);
    });
  });
}
