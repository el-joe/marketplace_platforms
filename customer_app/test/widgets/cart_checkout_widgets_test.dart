import 'package:customer_app/core/api/api_client.dart';
import 'package:customer_app/core/api/api_provider.dart';
import 'package:customer_app/core/auth/token_store.dart';
import 'package:customer_app/core/config/app_prefs.dart';
import 'package:customer_app/core/i18n/locale_controller.dart';
import 'package:customer_app/core/theme/app_theme.dart';
import 'package:customer_app/core/utils/image_size/image_size.dart';
import 'package:customer_app/features/cart/providers/cart_controller.dart';
import 'package:dio/dio.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:customer_app/core/utils/translated.dart';
import 'package:customer_app/features/cart/data/cart_models.dart';
import 'package:customer_app/features/cart/ui/cart_item_tile.dart';
import 'package:customer_app/features/cart/ui/cart_tab_screen.dart';
import 'package:customer_app/features/checkout/data/checkout_models.dart';
import 'package:customer_app/features/checkout/data/price_breakdown.dart';
import 'package:customer_app/features/checkout/providers/checkout_controller.dart';
import 'package:customer_app/features/checkout/ui/checkout_review_screen.dart';
import 'package:customer_app/features/checkout/ui/commerce_widgets.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

import '../helpers/fake_adapter.dart';
import '../helpers/fixtures.dart';
import '../checkout_flow_test.dart' show settle;
import 'shopping_widgets_test.dart' show pumpHost;

/// Like [pumpHost] but with a full request handler (method-agnostic paths,
/// failures, envelopes taken verbatim from fixtures).
Future<FakeAdapter> pumpHostWith(WidgetTester tester, Widget child, {required FakeReply Function(RequestOptions o) handler, Locale locale = const Locale('en')}) async {
  ImageSizes.disabled = true;
  SharedPreferences.setMockInitialValues({'nawy.site_code': 'uae'});
  final sp = await SharedPreferences.getInstance();
  final store = MemoryTokenStore();
  final adapter = FakeAdapter((o) async => handler(o));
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

CartItem item({int qty = 1, bool inStock = true, bool priceChanged = false, int? max}) => CartItem(
      id: 'ci1',
      listingId: 'L1',
      name: const Translated(en: 'Bosch S5 Car Battery 74Ah 74Ah', ar: 'بطارية سيارة بوش 74Ah'),
      productName: const Translated(en: 'Bosch S5 Car Battery', ar: 'بطارية سيارة بوش'),
      unitPrice: 120,
      quantity: qty,
      lineTotal: 120.0 * qty,
      inStock: inStock,
      priceChanged: priceChanged,
      maxQuantity: max,
    );

void main() {
  group('CartItemTile', () {
    testWidgets('name, variant pill, price; qty 1 shows trash; + raises qty', (tester) async {
      int? q;
      var removed = false;
      await pumpHost(tester, Scaffold(body: CartItemTile(item: item(), currency: 'AED', onQuantity: (v) => q = v, onRemove: () => removed = true)));
      await settle(tester);
      expect(find.text('Bosch S5 Car Battery'), findsOneWidget);
      expect(find.text('S5 Car Battery 74Ah 74Ah'.replaceFirst('S5 Car Battery ', '')), findsOneWidget, reason: 'variant line = name − product name');
      expect(find.byKey(const ValueKey('cart.item.ci1.price')), findsOneWidget);
      await tester.tap(find.bySemanticsIdentifier('cart.item.ci1.qty.inc'));
      expect(q, 2);
      await tester.tap(find.bySemanticsIdentifier('cart.item.ci1.qty.remove'));
      expect(removed, isTrue);
    });

    testWidgets('qty 3 shows minus and the line total; stock/price notes', (tester) async {
      int? q;
      await pumpHost(tester, Scaffold(body: CartItemTile(item: item(qty: 3, priceChanged: true, max: 4), currency: 'AED', onQuantity: (v) => q = v, onRemove: () {})));
      await settle(tester);
      await tester.tap(find.bySemanticsIdentifier('cart.item.ci1.qty.dec'));
      expect(q, 2);
      expect(find.textContaining('× 3 ='), findsOneWidget);
      expect(find.byKey(const ValueKey('cart.item.ci1.pricechanged')), findsOneWidget);
      expect(find.text('Only 4 left in stock'), findsOneWidget);
    });

    testWidgets('out of stock: warning, stepper locked', (tester) async {
      int? q;
      await pumpHost(tester, Scaffold(body: CartItemTile(item: item(qty: 2, inStock: false), currency: 'AED', onQuantity: (v) => q = v, onRemove: () {})));
      await settle(tester);
      expect(find.byKey(const ValueKey('cart.item.ci1.oos')), findsOneWidget);
      await tester.tap(find.bySemanticsIdentifier('cart.item.ci1.qty.inc'));
      expect(q, isNull);
    });

    testWidgets('Arabic: RTL tile', (tester) async {
      await pumpHost(tester, Scaffold(body: CartItemTile(item: item(), currency: 'AED', onQuantity: (_) {}, onRemove: () {})), locale: const Locale('ar'));
      await settle(tester);
      expect(find.text('بطارية سيارة بوش'), findsOneWidget);
      expect(Directionality.of(tester.element(find.byType(CartItemTile))), TextDirection.rtl);
      // Image is at the start (right) edge in RTL.
      final img = tester.getTopLeft(find.byType(ClipRRect).first);
      expect(img.dx, greaterThan(200));
    });
  });

  testWidgets('PriceBreakdownCard: rows, FREE shipping, credit sign, total', (tester) async {
    final b = PriceBreakdown.fromCartSummary(
      {'subtotal': 120, 'discount': 12, 'estimated_tax': 5.4, 'estimated_shipping': 0, 'estimated_total': 113.4},
      couponCode: 'BATTERY10',
      currency: 'EGP',
    );
    await pumpHost(tester, Scaffold(body: PriceBreakdownCard(id: 'sum', title: 'Order summary', breakdown: b, itemCount: 1)));
    await settle(tester);
    expect(find.text('Subtotal (1 item)'), findsOneWidget);
    expect(find.text('Free'), findsOneWidget);
    expect(find.text('Coupon BATTERY10'), findsOneWidget);
    expect(find.byKey(const ValueKey('sum.coupon')), findsOneWidget);
    expect(find.textContaining('12.00'), findsOneWidget);
    expect(find.textContaining('113.40'), findsOneWidget);
  });

  testWidgets('Cart tab: groups, offers strip, summary; remove → Undo re-adds the line', (tester) async {
    final cart = fixtureData('cart_local.json');
    final adapter = await pumpHost(tester, const CartTabScreen(), routes: {
      '/cart/recommendations': {'sections': []},
      '/products': {'items': [], 'meta': {'current_page': 1, 'last_page': 1}},
      '/cart/items/01a21c56-d51b-736d-8791-202095ce19f3': {},
      '/cart/items': {'item': {}, 'cart': {}},
      '/cart': cart,
    });
    // The cart provider skips /cart for a guest without a token; log in as a token holder.
    final container = ProviderScope.containerOf(tester.element(find.byType(CartTabScreen)));
    await tester.runAsync(() => container.read(tokenStoreProvider).saveGuestCartToken('uae', 'G'));
    container.invalidate(cartProvider);
    await settle(tester);
    expect(find.byKey(const ValueKey('cart.group.0')), findsOneWidget);
    expect(find.byKey(const ValueKey('cart.offer.BATTERY10')), findsOneWidget);
    expect(find.byKey(const ValueKey('cart.summary.total')), findsOneWidget);
    expect(find.byKey(const ValueKey('cart.checkout')), findsOneWidget);

    await tester.tap(find.bySemanticsIdentifier('cart.item.01a21c56-d51b-736d-8791-202095ce19f3.qty.dec'));
    await settle(tester);
    final put = adapter.requests.lastWhere((r) => r.method == 'PUT');
    expect(put.data, {'quantity': 2});

    // Remove (trash appears at qty 1 only; call through the stepper's remove at qty≥1 via the delete route).
    final removing = container.read(cartProvider.notifier).remove(Cart.fromJson(cart).items.single);
    await settle(tester);
    await removing;
    expect(adapter.requests.any((r) => r.method == 'DELETE' && r.uri.path.endsWith('/cart/items/01a21c56-d51b-736d-8791-202095ce19f3')), isTrue);
    final restoring = container.read(cartProvider.notifier).restore(Cart.fromJson(cart).items.single);
    await settle(tester);
    await restoring;
    final readd = adapter.requests.lastWhere((r) => r.method == 'POST' && r.uri.path.endsWith('/cart/items'));
    expect(readd.data, {'listing_type': 'vendor', 'vendor_listing_id': 'be8f1519-58d1-4d31-8e98-9bcec8db0fe7', 'quantity': 3});
  });

  group('Checkout review', () {
    Future<FakeAdapter> pumpReview(WidgetTester tester, {required FakeReply Function() place, Locale locale = const Locale('en')}) async {
      final adapter = await pumpHostWith(tester, const CheckoutReviewScreen(), locale: locale, handler: (o) {
        final p = o.uri.path;
        if (p.endsWith('/checkout/prepare')) return FakeReply(200, fixture('checkout_prepare_local.json'));
        if (p.endsWith('/checkout/place-order')) return place();
        if (p.endsWith('/addresses')) return FakeReply(200, fixture('addresses_local.json'));
        if (p.endsWith('/receivers')) return FakeReply(200, {'success': true, 'data': []});
        if (p.endsWith('/cities')) return FakeReply(200, {'success': true, 'data': []});
        if (p.endsWith('/cart')) return FakeReply(200, fixture('cart_local.json'));
        return FakeReply(404, {'message': 'nf'});
      });
      final container = ProviderScope.containerOf(tester.element(find.byType(CheckoutReviewScreen)));
      container.read(checkoutProvider.notifier)
        ..setAddress(9)
        ..setGateway(const PaymentGateway(id: '01a21c6b-874d-721d-9bc6-8342e0c51280', code: 'cod', name: Translated(en: 'Cash on Delivery', ar: 'الدفع عند الاستلام')));
      await settle(tester);
      return adapter;
    }

    testWidgets('address, payment, items, breakdown from prepare, sticky total', (tester) async {
      await pumpReview(tester, place: () => FakeReply(500, {'success': false}));
      expect(find.text('Cash on Delivery'), findsOneWidget);
      expect(find.textContaining('Home'), findsWidgets);
      expect(find.text('3 items · 1 shipment'), findsOneWidget);
      expect(find.byKey(const ValueKey('checkout.summary.tax')), findsOneWidget);
      expect(find.textContaining('378.00'), findsWidgets);
      expect(find.byKey(const ValueKey('checkout.place')), findsOneWidget);
    });

    testWidgets('place-order failure: banner + Retry; network retry reuses the idempotency key, 4xx gets a new one', (tester) async {
      var n = 0;
      final adapter = await pumpReview(tester, place: () {
        n++;
        return n == 1 ? FakeReply(0, null) : FakeReply(422, {'success': false, 'message': 'Out of stock'});
      });
      await tester.tap(find.bySemanticsIdentifier('checkout.place'));
      await settle(tester);
      expect(find.byKey(const ValueKey('checkout.error')), findsOneWidget);
      await tester.tap(find.bySemanticsIdentifier('checkout.retry'));
      await settle(tester);
      expect(find.text('Out of stock'), findsOneWidget);
      final places = adapter.requests.where((r) => r.uri.path.endsWith('/place-order')).toList();
      expect(places, hasLength(2));
      final k1 = (places[0].data as Map)['idempotency_key'];
      expect(k1, (places[1].data as Map)['idempotency_key'], reason: 'network failure → same attempt');
      expect((places[0].data as Map)['address_id'], 9);
      expect((places[0].data as Map)['country_payment_gateway_id'], '01a21c6b-874d-721d-9bc6-8342e0c51280');
      final container = ProviderScope.containerOf(tester.element(find.byType(CheckoutReviewScreen)));
      expect(container.read(checkoutProvider).idempotencyKey, isNull, reason: '422 → next attempt gets a new key');
    });

    testWidgets('Arabic review is RTL with Arabic labels', (tester) async {
      await pumpReview(tester, place: () => FakeReply(500, {}), locale: const Locale('ar'));
      expect(find.text('ملخص الطلب'), findsOneWidget);
      expect(find.text('تأكيد الطلب'), findsOneWidget);
      expect(Directionality.of(tester.element(find.text('ملخص الطلب'))), TextDirection.rtl);
    });
  });

  test('statusLabel maps API statuses', () {
    final l10n = lookupAppLocalizations(const Locale('en'));
    expect(statusLabel(l10n, 'placed'), 'Order placed');
    expect(statusLabel(l10n, 'out_for_delivery'), 'Out for delivery');
    expect(statusLabel(l10n, 'weird_state', serverLabel: 'Server'), 'Server');
  });
}
