// Small screen (360x640 dp) + large text (1.3x and 2.0x) sweep in EN and AR.
// Collects layout overflows per screen; any overflow fails the test and is listed.
//
//   flutter test integration_test/layout_test.dart -d emulator-5554 \
//     --dart-define=API_BASE=http://10.0.2.2:8090 --dart-define=LOCAL_MEDIA_HOST=http://admin.noon.loc \
//     --dart-define=E2E_ACCESS=<token> --dart-define=E2E_REFRESH=<token> --dart-define=E2E_ORDER=<order>
//
// Tokens: `php e2e/support/local-db.php seed emu`.
import 'package:customer_app/core/config/env.dart';
import 'package:customer_app/core/router/app_router.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';

import 'helpers.dart';

const access = String.fromEnvironment('E2E_ACCESS');
const refresh = String.fromEnvironment('E2E_REFRESH');
const order = String.fromEnvironment('E2E_ORDER');

const pdp = '/p/1c6a7c66-471d-48ab-afef-881ae8be0d5b--84815e43-7f1f-41ea-b8d9-57c2c2905f83';

const routes = <String>[
  '/home', '/categories', '/deals', '/account', '/cart', pdp, '/products?category=electronics', '/search',
  '/auth/login', '/auth/signup', '/account/orders', if (order != '') '/account/orders/$order',
  if (order != '') '/account/orders/$order/tracking', if (order != '') '/account/orders/$order/invoice',
  '/account/profile', '/account/addresses', '/account/addresses/new', '/account/payments', '/account/wallet',
  '/account/gift-cards', '/account/warranties', '/account/tickets/new', '/account/notifications',
  '/account/security', '/account/qr-code', '/account/my-ads', '/account/my-ads/new', '/checkout',
  '/classifieds', '/classifieds/section/qa-property', '/classifieds/ad/CL-QAP80001', '/travel',
  '/travel/qa-istanbul-city-break-isdxio', '/marketers', '/marketers/omar-the-tech-guy-profile', '/live',
  '/gift-cards', '/help',
];

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  setUpAll(() => expect(Env.isProduction, isFalse));

  for (final (locale, scale) in const [('en', 1.0), ('ar', 1.0), ('en', 1.3), ('ar', 1.3), ('en', 2.0)]) {
    testWidgets('360x640, $locale, text x$scale: no layout overflow', (t) async {
      final dpr = t.view.devicePixelRatio;
      t.view.physicalSize = Size(360 * dpr, 640 * dpr);
      t.platformDispatcher.textScaleFactorTestValue = scale;
      addTearDown(t.view.reset);
      addTearDown(t.platformDispatcher.clearAllTestValues);

      final problems = <String>{};
      var current = 'boot';
      final previous = FlutterError.onError;
      FlutterError.onError = (details) {
        final text = details.toString();
        if (text.contains('overflowed')) {
          final what = RegExp(r'A RenderFlex overflowed by [^\n]+').firstMatch(text)?.group(0) ?? details.exceptionAsString().split('\n').first;
          final where = RegExp(r'lib/[a-z_/]+\.dart:\d+').firstMatch(text)?.group(0) ?? RegExp(r'[a-z_]+\.dart:\d+:\d+').firstMatch(text)?.group(0) ?? '?';
          problems.add('$current | $what | $where');
        } else {
          debugPrint('OTHER $current: ${details.exceptionAsString().split('\n').first}');
        }
      };
      try {
        // Non-overflow errors are only printed here (the smoke flows cover them).
        await bootApp(t, locale: locale, site: 'uae', accessToken: access, refreshToken: refresh);
        await waitFor(t, byId('home.search'));
        final router = ProviderScope.containerOf(t.element(byId('home.search'))).read(routerProvider);
        for (final route in routes) {
          current = route.startsWith('/p/') ? '/p/<sony>' : route;
          router.go(route);
          await settle(t, 3000);
          // Scroll once or twice so lazily built rows are laid out too.
          for (var i = 0; i < 3; i++) {
            await t.dragFrom(const Offset(180, 450), const Offset(0, -350));
            await settle(t, 500);
          }
        }
      } finally {
        FlutterError.onError = previous;
      }
      for (final p in problems) {
        debugPrint('OVERFLOW [$locale x$scale] $p');
      }
      expect(problems, isEmpty);
    });
  }
}
