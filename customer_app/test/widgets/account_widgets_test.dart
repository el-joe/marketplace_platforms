import 'package:customer_app/features/account/ui/activity_screens.dart';
import 'package:customer_app/features/account/ui/addresses_screen.dart';
import 'package:customer_app/features/account/ui/money_screens.dart';
import 'package:customer_app/features/account/ui/settings_screens.dart';
import 'package:customer_app/features/account/data/account_models.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import '../checkout_flow_test.dart' show settle;
import '../helpers/fake_adapter.dart';
import '../helpers/fixtures.dart';
import 'cart_checkout_widgets_test.dart' show pumpHostWith;

/// Answers account GETs from the saved local fixtures; writes return `{success:true}`.
FakeReply accountApi(RequestOptions o, {Map<String, FakeReply> overrides = const {}}) {
  final path = o.uri.path.replaceFirst(RegExp(r'^/api/customer/v1/uae'), '');
  final key = '${o.method} $path';
  if (overrides.containsKey(key)) return overrides[key]!;
  if (o.method != 'GET') return FakeReply(200, {'success': true, 'message': 'OK'});
  const files = {
    '/wallet': 'account_wallet_local.json',
    '/wallet/transactions': 'account_wallet_tx_local.json',
    '/addresses': 'addresses_local.json',
    '/notifications': 'account_notifications_local.json',
    '/notifications/unread-count': null,
    '/gift-cards/mine': 'account_gc_mine_local.json',
    '/security/active-sessions': 'account_sessions_local.json',
    '/support/tickets': 'account_tickets_local.json',
  };
  final f = files[path];
  if (f != null) return FakeReply(200, fixture(f));
  if (path == '/notifications/unread-count') return FakeReply(200, {'success': true, 'data': {'unread_count': 4}});
  return FakeReply(404, {'message': 'not found'});
}

void main() {
  testWidgets('Wallet: balance card, credit/debit rows, redeem sheet validates locally', (tester) async {
    final adapter = await pumpHostWith(tester, const WalletScreen(), handler: accountApi);
    await settle(tester);
    expect(find.byKey(const ValueKey('wallet.balance')), findsOneWidget);
    expect(find.textContaining('196.00', findRichText: true), findsOneWidget);
    expect(find.text('Post-purchase warranty: Battery Care 12 Months'), findsOneWidget);
    expect(find.textContaining('− AED 25'), findsOneWidget);
    expect(find.textContaining('+ AED 150'), findsOneWidget);
    expect(find.textContaining('+ AED 50'), findsOneWidget, reason: 'gift card redemption is a credit');

    await tester.tap(find.byKey(const ValueKey('wallet.redeem')));
    await settle(tester);
    final before = adapter.requests.length;
    await tester.tap(find.byKey(const ValueKey('giftcard.redeem')));
    await settle(tester);
    expect(find.text('Enter the 16-character code'), findsOneWidget);
    expect(find.text('Enter the 4-digit PIN'), findsOneWidget);
    expect(adapter.requests.length, before, reason: 'no request on invalid input');
  });

  testWidgets('Gift card redeem posts code + PIN and refreshes the wallet', (tester) async {
    final adapter = await pumpHostWith(
      tester,
      const Scaffold(body: Padding(padding: EdgeInsets.all(16), child: RedeemForm())),
      handler: (o) => accountApi(o, overrides: {
        'POST /gift-card-wallet/redeem-gift-card': FakeReply(200, {
          'success': true,
          'data': {
            'gift_card': {'amount_credited': 100, 'currency_code': 'AED'},
            'wallet': {'new_balance': 246, 'currency_code': 'AED'},
          },
        }),
      }),
    );
    await tester.enterText(find.descendant(of: find.byKey(const ValueKey('giftcard.code')), matching: find.byType(TextField)), 'qagi-ftae-d000-0100');
    await tester.enterText(find.descendant(of: find.byKey(const ValueKey('giftcard.pin')), matching: find.byType(TextField)), '1234');
    await tester.tap(find.byKey(const ValueKey('giftcard.redeem')));
    await settle(tester);
    final post = adapter.requests.firstWhere((r) => r.method == 'POST');
    expect(post.data, {'code': 'QAGIFTAED0000100', 'pin': '1234'});
    expect(find.text('AED 100.00 added to your wallet'), findsOneWidget);
  });

  testWidgets('Addresses: default first with pill; set default + delete', (tester) async {
    final adapter = await pumpHostWith(tester, const AddressesScreen(), handler: accountApi);
    await settle(tester);
    final list = (fixtureData('addresses_local.json') as List).cast<Map<String, dynamic>>();
    final def = list.firstWhere((a) => a['is_default'] == true)['id'];
    final other = list.firstWhere((a) => a['is_default'] != true)['id'];
    expect(find.byKey(ValueKey('account.addresses.item.$def.default')), findsOneWidget);
    expect(find.byKey(ValueKey('account.addresses.item.$other.setdefault')), findsOneWidget);
    expect(tester.getTopLeft(find.byKey(ValueKey('account.addresses.item.$def'))).dy,
        lessThan(tester.getTopLeft(find.byKey(ValueKey('account.addresses.item.$other'))).dy));

    await tester.tap(find.byKey(ValueKey('account.addresses.item.$other.setdefault')));
    await settle(tester);
    expect(adapter.requests.any((r) => r.method == 'PUT' && r.uri.path.endsWith('/addresses/$other/set-default')), isTrue);

    await tester.tap(find.byKey(ValueKey('account.addresses.item.$other.delete')));
    await settle(tester);
    await tester.tap(find.byKey(const ValueKey('account.addresses.delete.confirm')));
    await settle(tester);
    expect(adapter.requests.any((r) => r.method == 'DELETE' && r.uri.path.endsWith('/addresses/$other')), isTrue);
  });

  testWidgets('Notifications: unread dots, mark all read', (tester) async {
    final adapter = await pumpHostWith(tester, const NotificationsScreen(), handler: accountApi);
    await settle(tester);
    expect(find.text('QA: Your order has shipped'), findsOneWidget);
    expect(find.byWidgetPredicate((w) => w.key is ValueKey && '${(w.key as ValueKey).value}'.startsWith('notifications.unread.')), findsNWidgets(4));
    await tester.tap(find.byKey(const ValueKey('notifications.readall')));
    await settle(tester);
    expect(adapter.requests.any((r) => r.method == 'PATCH' && r.uri.path.endsWith('/notifications/read-all')), isTrue);
    expect(find.byWidgetPredicate((w) => w.key is ValueKey && '${(w.key as ValueKey).value}'.startsWith('notifications.unread.')), findsNothing);
    expect(find.byKey(const ValueKey('notifications.readall')), findsNothing);
  });

  testWidgets('Notifications in Arabic show the Arabic title', (tester) async {
    await pumpHostWith(tester, const NotificationsScreen(), handler: accountApi, locale: const Locale('ar'));
    await settle(tester);
    expect(find.text('QA: تم شحن طلبك'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('Security: delete needs the typed word; sessions listed', (tester) async {
    final adapter = await pumpHostWith(tester, const SecurityScreen(), handler: accountApi);
    await settle(tester);
    expect(find.byWidgetPredicate((w) => w.key is ValueKey && '${(w.key as ValueKey).value}'.startsWith('security.device.')), findsWidgets);
    await tester.scrollUntilVisible(find.byKey(const ValueKey('security.delete')), 200);
    await tester.tap(find.byKey(const ValueKey('security.delete')));
    await settle(tester);
    TextButton confirm() => tester.widget<TextButton>(find.descendant(of: find.byKey(const ValueKey('security.delete.confirm')), matching: find.byType(TextButton)));
    expect(confirm().onPressed, isNull);
    await tester.enterText(find.descendant(of: find.byKey(const ValueKey('security.delete.input')), matching: find.byType(TextField)), 'delete');
    await tester.pump();
    expect(confirm().onPressed, isNull, reason: 'must match exactly');
    await tester.tap(find.byKey(const ValueKey('security.delete.cancel')));
    await settle(tester);
    expect(adapter.requests.any((r) => r.method == 'DELETE' && r.uri.path.endsWith('/profile')), isFalse);
  });

  testWidgets('Ticket thread falls back cleanly when the detail API fails (G43)', (tester) async {
    await pumpHostWith(
      tester,
      const TicketScreen(number: 'TKT-QA000001', fromList: SupportTicket(id: 'x', number: 'TKT-QA000001', subject: 'QA: Where is my order?', status: 'open')),
      handler: (o) => accountApi(o, overrides: {'GET /support/tickets/TKT-QA000001': FakeReply(500, {'message': 'Server Error'})}),
    );
    await settle(tester);
    expect(find.text('QA: Where is my order?'), findsOneWidget);
    expect(find.byKey(const ValueKey('ticket.unavailable')), findsOneWidget);
    expect(find.byKey(const ValueKey('error.retry')), findsNothing);
  });
}
