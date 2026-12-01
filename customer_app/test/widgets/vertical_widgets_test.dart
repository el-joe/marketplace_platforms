import 'package:customer_app/features/account/ui/activity_screens.dart';
import 'package:customer_app/features/verticals/data/vertical_models.dart';
import 'package:customer_app/features/verticals/ui/classifieds_screens.dart';
import 'package:customer_app/features/verticals/ui/giftcard_store_screens.dart';
import 'package:customer_app/features/verticals/ui/live_screens.dart';
import 'package:customer_app/features/verticals/ui/marketers_screens.dart';
import 'package:customer_app/features/verticals/ui/travel_screens.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import '../checkout_flow_test.dart' show settle;
import '../helpers/fake_adapter.dart';
import '../helpers/fixtures.dart';
import 'cart_checkout_widgets_test.dart' show pumpHostWith;

/// Verticals GETs from the saved fixtures; anything else is a 404.
FakeReply verticalsApi(RequestOptions o, {Map<String, FakeReply> overrides = const {}}) {
  final path = o.uri.path;
  for (final e in overrides.entries) {
    final [method, suffix] = e.key.split(' ');
    if (o.method == method && path.endsWith(suffix)) return e.value;
  }
  const files = {
    '/listings/classified/CL-QAP80001': 'classified_detail_local.json',
    '/listings/classified/CL-QAP80001/customer-contract': 'classified_contract_local.json',
    '/uae/travel': 'travel_local.json',
    '/listings/travel/qa-maldives-overwater-escape-2xpncb': 'travel_detail_local.json',
    '/uae/marketers': 'marketers_uae.json',
    '/streams': 'streams_local.json',
    '/gift-card-store/available': 'giftcard_store_local.json',
  };
  for (final e in files.entries) {
    if (o.method == 'GET' && path.endsWith(e.key)) return FakeReply(200, fixture(e.value));
  }
  return FakeReply(404, {'message': 'not found'});
}

Finder byId(String id) => find.byKey(ValueKey(id));

Finder field(String id) => find.descendant(of: byId(id), matching: find.byType(TextField));

void main() {
  testWidgets('classified detail: price, seller, actions', (tester) async {
    await pumpHostWith(tester, const ClassifiedDetailScreen(number: 'CL-QAP80001'), handler: verticalsApi);
    await settle(tester);
    expect(byId('classified.price'), findsOneWidget);
    expect(find.text('TechZone Electronics'), findsOneWidget);
    expect(find.textContaining('5 active ads'), findsOneWidget);
    expect(byId('classifieds.ad.inquire'), findsOneWidget);
    expect(byId('classifieds.ad.chat'), findsOneWidget);
  });

  testWidgets('contract: name and acceptance are required before the sign POST', (tester) async {
    final adapter = await pumpHostWith(tester, const ClassifiedContractScreen(number: 'CL-QAP80001'), handler: verticalsApi);
    await settle(tester);
    await tester.enterText(field('classifieds.contract.name'), 'QA Customer');
    await tester.tap(byId('classifieds.contract.sign'));
    await settle(tester);
    expect(byId('classifieds.contract.error'), findsOneWidget);
    expect(adapter.requests.where((r) => r.method == 'POST'), isEmpty);
  });

  testWidgets('travel list: cards and category chips; search filters on the device', (tester) async {
    await pumpHostWith(tester, const TravelScreen(), handler: verticalsApi);
    await settle(tester);
    expect(byId('travel.package.qa-maldives-overwater-escape-2xpncb'), findsOneWidget);
    expect(find.text('Beach & Resorts (1)'), findsOneWidget);
    await tester.enterText(field('travel.search'), 'istanbul');
    await settle(tester);
    expect(byId('travel.package.qa-maldives-overwater-escape-2xpncb'), findsNothing);
    expect(byId('travel.package.qa-istanbul-city-break-isdxio'), findsOneWidget);
  });

  testWidgets('travel detail: total follows the traveller stepper', (tester) async {
    await pumpHostWith(tester, const TravelPackageScreen(slug: 'qa-maldives-overwater-escape-2xpncb'), handler: verticalsApi);
    await settle(tester);
    Finder total(String v) => find.descendant(of: byId('travel.total'), matching: find.textContaining(v, findRichText: true));
    expect(total('12,900'), findsOneWidget);
    expect(find.text('2 travellers'), findsOneWidget);
    final plus = find.bySemanticsIdentifier('travel.travellers.inc');
    await tester.dragUntilVisible(plus, find.byType(ListView).first, const Offset(0, -300));
    await tester.ensureVisible(plus);
    await tester.pump();
    await tester.tap(plus);
    await settle(tester);
    expect(total('19,350'), findsOneWidget);
  });

  testWidgets('booking pending documents offers the passport upload; a confirmed one does not', (tester) async {
    for (final status in ['pending_documents', 'confirmed']) {
      await pumpHostWith(
        tester,
        BookingDetailScreen(key: ValueKey(status), id: 'b1'),
        handler: (o) => FakeReply(200, {'success': true, 'data': {'id': 'b1', 'status': status, 'booking_number': 'TRV-1'}}),
      );
      await settle(tester);
      expect(byId('booking.passport'), status == 'pending_documents' ? findsOneWidget : findsNothing);
      await tester.pumpWidget(const SizedBox());
    }
  });

  testWidgets('marketers directory: singular type on the card, plural on the chip, banner fills the card', (tester) async {
    await pumpHostWith(tester, const MarketersScreen(), handler: verticalsApi);
    await settle(tester);
    final card = byId('marketers.item.yasmin-style-profile');
    expect(card, findsOneWidget);
    expect(find.descendant(of: card, matching: find.text('Influencer')), findsOneWidget);
    expect(find.descendant(of: byId('marketers.type.influencer'), matching: find.text('Influencers')), findsOneWidget);
    final banner = find.descendant(of: card, matching: find.byType(Stack)).first;
    expect(tester.getSize(banner).width, tester.getSize(card).width);
  });

  testWidgets('live list: live card first, then upcoming and replays', (tester) async {
    await pumpHostWith(tester, const LiveScreen(), handler: verticalsApi);
    await settle(tester);
    expect(find.text('QA Live: gadget unboxing'), findsOneWidget);
    expect(find.text('Upcoming & replays'), findsOneWidget);
    expect(find.text('Scheduled'), findsOneWidget);
  });

  testWidgets('live player: an ended stream without a replay shows the fallback', (tester) async {
    await pumpHostWith(
      tester,
      const LivePlayerScreen(id: 'x'),
      handler: (o) => FakeReply(200, {'success': true, 'data': {'id': 'x', 'title': {'en': 'QA Ended'}, 'status': 'ended', 'source': 'live'}}),
    );
    await settle(tester);
    expect(byId('live.player.fallback'), findsOneWidget);
    expect(find.text('This stream has ended and has no replay.'), findsOneWidget);
    expect(byId('live.player.video'), findsNothing);
  });

  testWidgets('gift-card store: the four amounts', (tester) async {
    await pumpHostWith(tester, const GiftCardStoreScreen(), handler: verticalsApi);
    await settle(tester);
    for (final a in [50, 100, 250, 500]) {
      expect(byId('giftstore.amount.$a'), findsOneWidget);
    }
  });

  testWidgets('purchased card: code masked until tapped; resend posts', (tester) async {
    final p = GiftCardPurchase.fromJson(((fixtureData('giftcard_store_purchases_local.json') as Map)['items'] as List).first as Map<String, dynamic>);
    final adapter = await pumpHostWith(
      tester,
      Scaffold(body: PurchasedCardTile(p: p)),
      handler: (o) => FakeReply(200, {'success': true}),
    );
    await settle(tester);
    expect(find.text('QAST••••••••'), findsOneWidget);
    expect(find.text('QASTORE005000002'), findsNothing);
    await tester.tap(find.text('QAST••••••••'));
    await settle(tester);
    expect(find.text('QASTORE005000002'), findsOneWidget);
    await tester.tap(byId('giftstore.purchase.${p.id}.resend'));
    await settle(tester);
    expect(adapter.requests.single.method, 'POST');
    expect(adapter.requests.single.uri.path, endsWith('/gift-card-store/resend/${p.id}'));
    await tester.pump(const Duration(seconds: 5));
  });

  testWidgets('Arabic classified detail is RTL with plural forms', (tester) async {
    await pumpHostWith(tester, const ClassifiedDetailScreen(number: 'CL-QAP80001'), handler: verticalsApi, locale: const Locale('ar'));
    await settle(tester);
    expect(find.textContaining('5 إعلانات نشطة'), findsOneWidget);
    expect(Directionality.of(tester.element(byId('classified.price'))), TextDirection.rtl);
  });
}
