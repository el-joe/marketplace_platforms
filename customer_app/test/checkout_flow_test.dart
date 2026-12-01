import 'package:customer_app/app.dart';
import 'package:customer_app/core/api/api_client.dart';
import 'package:customer_app/core/api/api_provider.dart';
import 'package:customer_app/core/auth/token_store.dart';
import 'package:customer_app/core/config/app_prefs.dart';
import 'package:customer_app/core/utils/image_size/image_size.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'helpers/fake_adapter.dart';
import 'helpers/fixtures.dart';

/// Integration-style: the whole app against a fake API built from real
/// local-backend responses. Guest with a cart → Checkout → login prompt →
/// login (cart merge) → address → shipping → payment (COD) → review →
/// place order → success screen.
void main() {
  testWidgets('guest → login → checkout → COD order → success', (tester) async {
    ImageSizes.disabled = true;
    tester.view.physicalSize = const Size(390 * 3, 844 * 3);
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);
    SharedPreferences.setMockInitialValues({'nawy.site_code': 'uae', 'nawy.locale': 'en'});
    final sp = await SharedPreferences.getInstance();
    final store = MemoryTokenStore()..carts['uae'] = 'GUEST';
    const listing = 'be8f1519-58d1-4d31-8e98-9bcec8db0fe7';
    var placed = false;

    final adapter = FakeAdapter((o) async {
      final p = o.uri.path;
      FakeReply ok(Object? data) => FakeReply(200, {'success': true, 'data': data});
      if (p.endsWith('/countries')) return ok(const []);
      if (p.endsWith('/auth/login')) {
        return ok({
          'customer': {'id': 'c1', 'name': 'QA Customer', 'email': 'qa+customer@nawy.test'},
          'access_token': 'A',
          'refresh_token': 'R',
        });
      }
      if (p.endsWith('/auth/me')) return ok({'id': 'c1', 'name': 'QA Customer'});
      if (p.endsWith('/cart/merge')) return ok({});
      if (p.endsWith('/cart/recommendations')) return ok({'sections': []});
      if (p.endsWith('/cart')) return placed ? ok({'cart': {'items': [], 'summary': {'item_count': 0}}}) : FakeReply(200, fixture('cart_local.json'));
      if (p.endsWith('/addresses')) return FakeReply(200, fixture('addresses_local.json'));
      if (p.endsWith('/receivers')) return ok(const []);
      if (p.endsWith('/cities')) {
        return ok([
          {'id': '7fdc4f6d-f308-4f75-a57a-2754636bc41b', 'name': 'Dubai', 'cod_available': true},
        ]);
      }
      if (p.endsWith('/l/$listing')) {
        return ok({
          'delivery_options': [
            {'shipping_method_id': 'std', 'name': {'en': 'Standard Delivery'}, 'is_free': true, 'shipping_fee': 0, 'is_primary': true, 'estimated_delivery_date': '2026-12-01'},
          ],
        });
      }
      if (p.endsWith('/payment-gateways')) {
        return ok({
          'gateways': [
            {'id': '01a21c6b-874d-721d-9bc6-8342e0c51280', 'gateway_code': 'cod', 'type': 'offline', 'display_name': {'en': 'Cash on Delivery'}},
          ],
        });
      }
      if (p.endsWith('/checkout/payment-options')) return ok({'payment_options': []});
      if (p.endsWith('/checkout/prepare')) return FakeReply(200, fixture('checkout_prepare_local.json'));
      if (p.endsWith('/checkout/place-order')) {
        placed = true;
        return FakeReply(201, fixture('place_order_local.json'));
      }
      if (p.contains('/confirmation')) return FakeReply(200, fixture('confirmation_local.json'));
      if (p.endsWith('/products')) return ok({'items': [], 'meta': {'current_page': 1, 'last_page': 1}});
      return FakeReply(404, {'message': 'not found'});
    });

    await tester.pumpWidget(ProviderScope(
      retry: (_, _) => null,
      overrides: [
        appPrefsProvider.overrideWithValue(AppPrefs(sp)),
        tokenStoreProvider.overrideWithValue(store),
        apiClientProvider.overrideWith((ref) => ApiClient(
              apiBase: 'https://api.test',
              tokens: store,
              site: () => 'uae',
              locale: () => 'en',
              sessionId: () => 's',
              dio: Dio()..httpClientAdapter = adapter,
            )),
      ],
      child: const NawyApp(),
    ));
    await tester.pump(const Duration(seconds: 1));
    await settle(tester);

    Future<void> tap(String id) async {
      final f = find.byKey(ValueKey(id));
      await tester.ensureVisible(f);
      await tester.pump();
      await tester.tap(f);
      await settle(tester);
    }

    // Guest cart (token GUEST) → badge + Cart tab.
    expect(find.byKey(const ValueKey('tab.cart.badge')), findsOneWidget);
    await tap('tab.cart');
    expect(find.text('Bosch S5 Car Battery 74Ah'), findsOneWidget);
    final cartGet = adapter.requests.firstWhere((r) => r.uri.path.endsWith('/cart'));
    expect(cartGet.headers['X-Cart-Token'], 'GUEST');

    // Checkout as guest → login prompt → login screen.
    await tap('cart.checkout');
    expect(find.byKey(const ValueKey('cart.login.sheet')), findsOneWidget);
    await tap('cart.login');
    expect(find.text('Welcome back'), findsOneWidget);
    await tester.enterText(find.descendant(of: find.byKey(const ValueKey('login.email')), matching: find.byType(TextField)), 'qa+customer@nawy.test');
    await tester.enterText(find.descendant(of: find.byKey(const ValueKey('login.password')), matching: find.byType(TextField)), 'Test@12345');
    await tap('login.submit');

    // Merged, back to checkout step 1 with the default address preselected.
    expect(adapter.requests.any((r) => r.uri.path.endsWith('/cart/merge')), isTrue);
    expect(find.byKey(const ValueKey('checkout.address.9')), findsOneWidget);
    await tap('checkout.address.continue');

    // Shipping: one shipment with its delivery option; pick an instruction.
    expect(find.byKey(const ValueKey('checkout.shipment.0.std')), findsOneWidget);
    await tap('checkout.instruction.leave_at_door');
    await tap('checkout.shipping.continue');

    // Payment: gateways from prepare (wallet, cod, bank transfer; no card).
    expect(find.byKey(const ValueKey('checkout.gateway.cod')), findsOneWidget);
    expect(find.byKey(const ValueKey('checkout.gateway.paytabs')), findsNothing);
    await tap('checkout.gateway.cod');
    await tap('checkout.payment.continue');

    // Review → place order.
    expect(find.byKey(const ValueKey('checkout.summary.total')), findsOneWidget);
    await tap('checkout.place');
    final place = adapter.requests.lastWhere((r) => r.uri.path.endsWith('/checkout/place-order'));
    final body = place.data as Map;
    expect(body['address_id'], 9);
    expect(body['country_payment_gateway_id'], '01a21c6b-874d-721d-9bc6-8342e0c51280');
    expect(body['delivery_instruction'], 'leave_at_door');
    expect(body['idempotency_key'], isA<String>());
    expect(place.headers['Authorization'], 'Bearer A');

    // Success screen with the order number; badge gone.
    expect(find.byKey(const ValueKey('success.title')), findsOneWidget);
    expect(find.text('NAWY-20261127-I8XEIY'), findsOneWidget);
    expect(find.byKey(const ValueKey('tab.cart.badge')), findsNothing);
  });
}

/// pumpAndSettle that tolerates endless spinners/shimmers: pump frames for up
/// to 3 s of fake time.
Future<void> settle(WidgetTester tester) async {
  for (var i = 0; i < 30; i++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
}
