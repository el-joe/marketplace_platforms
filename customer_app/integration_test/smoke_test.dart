// On-device smoke flows (docs/qa). Emulator + LOCAL backend only:
//
//   flutter test integration_test/smoke_test.dart -d emulator-5554 \
//     --dart-define=API_BASE=http://10.0.2.2:8090 \
//     --dart-define=LOCAL_MEDIA_HOST=http://admin.noon.loc \
//     --dart-define=E2E_EMAIL=qa+e2eemu@nawy.test --dart-define=E2E_PASSWORD=Test@12345
//
// The account is created by `php e2e/support/local-db.php seed emu`.
import 'package:customer_app/core/config/env.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';

import 'helpers.dart';

const email = String.fromEnvironment('E2E_EMAIL', defaultValue: 'qa+e2eemu@nawy.test');
const password = String.fromEnvironment('E2E_PASSWORD', defaultValue: 'Test@12345');

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  setUpAll(() {
    expect(Env.isProduction, isFalse, reason: 'never run these against production');
  });

  testWidgets('first run, browse, login, add to cart, COD checkout', (t) => allowingKnownBugs(() async {
    await bootApp(t);
    await tapId(t, 'welcome.continue');
    await waitFor(t, byId('home.search'));

    // Browse.
    await tapId(t, 'tab.categories');
    await tapId(t, 'category.electronics');
    await scrollTo(t, 'category.electronics.all');
    await tapId(t, 'category.electronics.all');
    await waitFor(t, byId('listing.sort'));
    await waitFor(t, byIdPrefix('product.'));
    // Android back: product -> listing.
    await t.tap(find.textContaining('Sony WH-1000XM5').first);
    await waitFor(t, byId('pdp.addtocart'));
    await systemBack(t);
    await waitFor(t, byId('listing.sort'), reason: 'back to listing');
    await systemBack(t);
    await waitFor(t, byId('categories.search'), reason: 'back to categories');

    // Login from Account.
    await tapId(t, 'tab.account');
    await tapId(t, 'account.login');
    await typeId(t, 'login.email', email);
    await typeId(t, 'login.password', password);
    await tapId(t, 'login.submit');
    await waitFor(t, byId('account.profile'), reason: 'signed-in hub');

    // Add to cart and check out with cash on delivery.
    await tapId(t, 'tab.categories');
    await scrollTo(t, 'category.electronics.all');
    await tapId(t, 'category.electronics.all');
    await waitFor(t, byIdPrefix('product.'));
    await t.tap(find.textContaining('Sony WH-1000XM5').first);
    await tapId(t, 'pdp.addtocart');
    await tapId(t, 'added.viewcart');
    await waitFor(t, byId('cart.checkout'));
    await tapId(t, 'cart.checkout');
    await tapId(t, 'checkout.address.continue');
    await tapId(t, 'checkout.shipping.continue');
    await tapId(t, 'checkout.gateway.cod');
    await settle(t, 2500);
    await tapId(t, 'checkout.payment.continue');
    await tapId(t, 'checkout.place');
    await waitFor(t, byId('success.number'), reason: 'order success');

    // Back from success must not return into checkout.
    await systemBack(t);
    expect(byId('checkout.place'), findsNothing);
    expect(appExits, 0, reason: 'BUG-024: system Back on the order-success screen closes the app');
  }));

  testWidgets('every account hub screen opens; Android back returns to the hub', (t) => allowingKnownBugs(() async {
    await bootApp(t, locale: 'en', site: 'uae');
    await waitFor(t, byId('home.search'));
    await tapId(t, 'tab.account');
    await tapId(t, 'account.login');
    await typeId(t, 'login.email', email);
    await typeId(t, 'login.password', password);
    await tapId(t, 'login.submit');
    await waitFor(t, byId('account.profile'));

    const rows = <String, String?>{
      'account.profile': 'profile.name',
      'account.addresses': 'account.addresses.add',
      'account.payments': 'payments.method.cod',
      'account.wallet': 'wallet.redeem',
      'account.giftcards': 'giftcard.redeem',
      'account.warranties': 'warranties.tab',
      'account.disputes': null,
      'account.tickets': 'tickets.new',
      'account.chats': null,
      'account.contracts': null,
      'account.bookings': null,
      'account.myads': 'myads.post',
      'account.qrcode': 'qr.card',
      'account.notifications': 'notifications.settings',
      'account.security': 'security.delete',
      'account.language': 'language.ar',
      'account.country': 'country.uae',
      'account.help': 'help.contact',
      'account.about': 'page.body',
      'account.policies': 'page.body',
    };
    final failures = <String>[];
    for (final e in rows.entries) {
      await scrollTo(t, e.key);
      await tapId(t, e.key);
      await settle(t, 2000);
      if (e.value != null && byIdPrefix(e.value!).evaluate().isEmpty) failures.add('${e.key}: ${e.value} missing');
      if (byId('error.retry').evaluate().isNotEmpty) failures.add('${e.key}: error state');
      await systemBack(t);
      await settle(t, 600);
      if (appExits > 0) fail('Back on ${e.key} closed the app');
      expect(byId('tab.account').evaluate().isNotEmpty || byId('account.profile').evaluate().isNotEmpty, isTrue, reason: 'back from ${e.key}');
    }
    expect(failures, isEmpty);
  }));

  testWidgets('every vertical opens from Categories', (t) => allowingKnownBugs(() async {
    await bootApp(t, locale: 'en', site: 'uae');
    await waitFor(t, byId('home.search'));
    await tapId(t, 'tab.categories');
    const services = <String, String>{
      'classifieds': 'classifieds.section.qa-property',
      'travel': 'travel.package.qa-istanbul-city-break-isdxio',
      'marketers': 'marketers.type.all',
      'live': 'live.stream.',
      'giftcards': 'giftstore.redeem',
      'deals': 'deals.search',
    };
    for (final e in services.entries) {
      await waitFor(t, byId('categories.service.${e.key}'));
      await t.ensureVisible(byId('categories.service.${e.key}'));
      await settle(t, 500);
      await tapId(t, 'categories.service.${e.key}');
      await waitFor(t, byIdPrefix(e.value), reason: e.key);
      if (e.key == 'deals') {
        await tapId(t, 'tab.categories');
      } else {
        await systemBack(t);
      }
      await waitFor(t, byId('categories.search'), reason: 'back from ${e.key}');
    }
  }));

  testWidgets('switching to Arabic mirrors the app', (t) => allowingKnownBugs(() async {
    await bootApp(t, locale: 'en', site: 'uae');
    await waitFor(t, byId('home.search'));
    await tapId(t, 'tab.account');
    await tapId(t, 'account.language.1');
    await settle(t, 1500);
    expect(find.text('حسابي'), findsWidgets);
    expect(Directionality.of(t.element(byId('tab.home'))), TextDirection.rtl);
    expect(t.getCenter(byId('tab.home')).dx, greaterThan(t.getCenter(byId('tab.cart')).dx));
    for (final tab in const {'tab.home': 'home.search', 'tab.categories': 'categories.search', 'tab.deals': 'deals.search', 'tab.cart': 'cart.empty'}.entries) {
      await tapId(t, tab.key);
      await waitFor(t, byId(tab.value), reason: tab.value);
    }
  }));
}
