import 'package:customer_app/app.dart';
import 'package:customer_app/core/api/api_client.dart';
import 'package:customer_app/core/api/api_provider.dart';
import 'package:customer_app/core/auth/token_store.dart';
import 'package:customer_app/core/config/app_prefs.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'helpers/fake_adapter.dart';

const _countries = [
  {'id': '1', 'site_code': 'egy', 'name': 'مصر', 'flag_emoji': '🇪🇬', 'phone_prefix': '+20', 'currency_code': 'EGP', 'iso_code_2': 'EG'},
  {'id': '2', 'site_code': 'uae', 'name': 'الإمارات', 'flag_emoji': '🇦🇪', 'phone_prefix': '+971', 'currency_code': 'AED', 'iso_code_2': 'AE'},
];

Future<(FakeAdapter, MemoryTokenStore)> pumpApp(WidgetTester tester, {Map<String, Object> prefs = const {}, MemoryTokenStore? tokens}) async {
  SharedPreferences.setMockInitialValues(prefs);
  final sp = await SharedPreferences.getInstance();
  final store = tokens ?? MemoryTokenStore();
  final adapter = FakeAdapter((o) async {
    final p = o.uri.path;
    if (p.endsWith('/countries')) return FakeReply(200, {'success': true, 'data': _countries});
    if (p.endsWith('/auth/login')) {
      return FakeReply(200, {
        'success': true,
        'data': {
          'customer': {'id': 'c1', 'name': 'Test User', 'email': 't@example.com', 'phone_verified': false},
          'access_token': 'A',
          'refresh_token': 'R',
        },
      });
    }
    if (p.endsWith('/auth/me')) return FakeReply(200, {'success': true, 'data': {'id': 'c1', 'name': 'Test User'}});
    if (p.endsWith('/cart/merge')) return FakeReply(200, {'success': true, 'data': {}});
    if (p.endsWith('/cart')) return FakeReply(200, {'success': true, 'data': {'cart': {'summary': {'item_count': 2}}}});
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
            site: () => sp.getString('nawy.site_code') ?? 'uae',
            locale: () => 'en',
            sessionId: () => 's',
            dio: Dio()..httpClientAdapter = adapter,
          )),
    ],
    child: const NawyApp(),
  ));
  return (adapter, store);
}

void main() {
  testWidgets('first run: splash → country & language → home shell', (tester) async {
    tester.view.physicalSize = const Size(1170, 2532);
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);

    await pumpApp(tester);
    expect(find.bySemanticsIdentifier('splash'), findsOneWidget);
    await tester.pump(const Duration(seconds: 1));
    await tester.pumpAndSettle();

    expect(find.text('Welcome to Nawy'), findsOneWidget);
    expect(find.text('United Arab Emirates'), findsOneWidget);
    expect(find.text('Egypt'), findsOneWidget);

    await tester.tap(find.byKey(const ValueKey('welcome.continue')));
    await tester.pumpAndSettle();
    expect(find.byKey(const ValueKey('tab.home')), findsOneWidget);
    expect(find.byKey(const ValueKey('home.search')), findsOneWidget);

    // Switch to Account → guest hero + login entry.
    await tester.tap(find.byKey(const ValueKey('tab.account')));
    await tester.pumpAndSettle();
    expect(find.text('Shop smarter with Nawy'), findsOneWidget);
  });

  testWidgets('login merges the guest cart and shows the signed-in account', (tester) async {
    tester.view.physicalSize = const Size(1170, 2532);
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);

    final tokens = MemoryTokenStore()..carts['uae'] = 'GUEST';
    final (adapter, store) = await pumpApp(tester, prefs: {'nawy.site_code': 'uae', 'nawy.locale': 'en'}, tokens: tokens);
    await tester.pump(const Duration(seconds: 1));
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const ValueKey('tab.account')));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const ValueKey('account.login')));
    await tester.pumpAndSettle();
    expect(find.text('Welcome back'), findsOneWidget);

    // Empty submit → inline validation, no request.
    final before = adapter.requests.length;
    await tester.tap(find.byKey(const ValueKey('login.submit')));
    await tester.pumpAndSettle();
    expect(find.text('This field is required'), findsNWidgets(2));
    expect(adapter.requests.length, before);

    await tester.enterText(find.descendant(of: find.byKey(const ValueKey('login.email')), matching: find.byType(TextField)), 't@example.com');
    await tester.enterText(find.descendant(of: find.byKey(const ValueKey('login.password')), matching: find.byType(TextField)), 'secret123');
    await tester.tap(find.byKey(const ValueKey('login.submit')));
    await tester.pumpAndSettle();

    expect(store.access, 'A');
    expect(store.carts.containsKey('uae'), isFalse, reason: 'guest token cleared after merge');
    final merge = adapter.requests.firstWhere((r) => r.uri.path.endsWith('/cart/merge'));
    expect(merge.data, {'guest_cart_token': 'GUEST'});
    expect(merge.headers['Authorization'], 'Bearer A');
    expect(find.text('Hi, Test User'), findsOneWidget); // Figma 11b header (P7)
    for (final t in ['orders', 'returns', 'wishlist', 'credits']) {
      expect(find.byKey(ValueKey('account.tile.$t')), findsOneWidget);
    }
    expect(find.byKey(const ValueKey('tab.cart.badge')), findsOneWidget);
  });
}
