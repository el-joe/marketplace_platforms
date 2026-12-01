import 'package:customer_app/core/api/paginated.dart';
import 'package:customer_app/core/router/routes.dart';
import 'package:customer_app/features/account/data/account_models.dart';
import 'package:customer_app/features/account/ui/money_screens.dart' show giftCodeFormatter;
import 'package:customer_app/features/account/ui/settings_screens.dart' show notificationTarget, qrSvg;
import 'package:customer_app/core/i18n/gen/app_localizations.dart';
import 'package:customer_app/features/cart/ui/deliver_to.dart' show addressLabel, deliveryAddress;
import 'package:flutter/widgets.dart' show Locale;
import 'package:customer_app/features/checkout/data/checkout_models.dart';
import 'package:customer_app/core/utils/json.dart';
import 'package:flutter_test/flutter_test.dart';

import '../helpers/fixtures.dart';

/// P7 account models, parsed from real responses of the local backend
/// (`test/fixtures/account_*_local.json`, 2026-11-27, test customer).
void main() {
  group('profile & wallet', () {
    test('profile', () {
      final p = Profile.fromJson(asMap(fixtureData('account_profile_local.json'))!);
      expect(p.name, 'QA Customer');
      expect(p.email, 'qa+customer@nawy.test');
      expect(p.completionPct, 25);
      expect(p.loyaltyTier, 'standard');
      expect(p.referralCode, 'C4W6QYYQ');
      expect(p.emailVerified, isFalse);
      expect(p.memberSince, isNotNull);
    });

    test('ProfileInput body: blanks → null, ISO date', () {
      final j = ProfileInput(name: ' Sara ', phone: ' ', nationality: 'AE', dateOfBirth: DateTime(1990, 3, 7), gender: 'female').toJson();
      expect(j, {'name': 'Sara', 'phone': null, 'gender': 'female', 'nationality': 'AE', 'date_of_birth': '1990-03-07', 'is_tourist': false});
    });

    test('wallet + transactions: direction from the running balance (G41)', () {
      final w = Wallet.fromJson(asMap(fixtureData('account_wallet_local.json'))!);
      expect(w.currency, 'AED');
      expect(w.balance, 196);
      expect(w.frozen, isFalse);
      final raw = Paginated.fromJson(fixtureData('account_wallet_tx_local.json'), WalletTx.fromJson).items;
      expect(raw, hasLength(4));
      final tx = WalletTx.withDirections(raw);
      bool credit(String type) => tx.firstWhere((t) => t.type == type).isCredit;
      expect(credit('gift_card_redemption'), isTrue);
      expect(credit('warranty_purchase'), isFalse);
      expect(tx.where((t) => t.type == 'credit').every((t) => t.isCredit), isTrue);
      expect(tx.last.isCredit, isTrue, reason: 'oldest row: balance == amount');
      // Without balances, the type list decides.
      expect(WalletTx.fromJson({'type': 'gift_card_redemption', 'amount': 5}).isCredit, isTrue);
      expect(WalletTx.fromJson({'type': 'debit', 'amount': 5}).isCredit, isFalse);
    });

    test('payment history', () {
      final p = Paginated.fromJson(fixtureData('account_payment_history_local.json'), PaymentRecord.fromJson);
      final q = p.items.firstWhere((r) => r.orderNumber == 'NAWY-20261127-Q3HXWK');
      expect(q.gateway, 'cod');
      expect(q.amount, 1510.95);
      expect(q.status, 'pending');
    });

    test('gift card redeem/balance results', () {
      final r = GiftCardRedeemResult.fromJson({
        'gift_card': {'code_masked': 'QAGI****0100', 'amount_credited': 100, 'currency_code': 'AED'},
        'wallet': {'currency_code': 'AED', 'new_balance': 246},
      });
      expect((r.amount, r.currency, r.newBalance), (100, 'AED', 246));
      expect(GiftCardBalance.fromJson({'found': false}).found, isFalse);
      final b = GiftCardBalance.fromJson({'found': true, 'remaining_balance': 50, 'currency_code': 'AED', 'expires_at': '2027-11-27T00:00:00+00:00'});
      expect((b.balance, b.currency, b.expiresAt?.year), (50, 'AED', 2027));
    });

    test('gift code input keeps 16 upper-case letters/digits', () {
      final v = giftCodeFormatter.formatEditUpdate(TextEditingValue.empty, const TextEditingValue(text: 'qagi-ftae-d000-0100-99'));
      expect(v.text, 'QAGIFTAED0000100');
    });
  });

  group('warranties, tickets, chats', () {
    test('warranty purchase', () {
      final w = Paginated.fromJson(fixtureData('account_warranties_local.json'), Warranty.fromJson).items.single;
      expect(w.status, 'active');
      expect(w.planName?.resolve('en'), 'Battery Care 12 Months');
      expect(w.productName?.resolve('en'), 'Bosch S5 Car Battery 74Ah');
      expect(w.productName?.resolve('ar'), 'Bosch S5 Car Battery 74Ah', reason: 'single-locale string → same in both');
      expect(w.features, ['Free battery replacement for 12 months']);
      expect(w.endsAt?.year, 2027);
      expect(w.claimable, isTrue);
      expect(w.orderItemId, isNotEmpty);
    });

    test('warranty claim with messages', () {
      final c = WarrantyClaim.fromJson(asMap(fixtureData('account_warranty_claim_local.json'))!);
      expect(c.number, startsWith('WC-'));
      expect(c.status, 'submitted');
      expect(c.issueType, 'defective');
      expect(c.coveredByPlatform, isTrue);
      expect(c.vendorName, 'TechZone Electronics');
      expect(c.messages.single.mine, isTrue);
      expect(c.messages.single.body, 'QA: photos to follow.');
    });

    test('support tickets list (detail 500s, G43)', () {
      final t = Paginated.fromJson(fixtureData('account_tickets_local.json'), SupportTicket.fromJson).items.single;
      expect(t.number, 'TKT-QA000001');
      expect(t.category, 'order_issue');
      expect(t.status, 'open');
      expect(t.messages, isNull, reason: 'list items carry no thread');
      final withThread = SupportTicket.fromJson({
        'ticket_number': 'T1',
        'messages': [
          {'id': 'a', 'sender_role': 'customer', 'message': 'hi'},
          {'id': 'b', 'sender_role': 'support', 'message': 'hello'},
        ],
      });
      expect(withThread.messages!.map((m) => m.mine), [true, false]);
    });

    test('chats list + thread', () {
      final list = Paginated.fromJson(fixtureData('account_chats_local.json'), ChatConversation.fromJson);
      final c = list.items.single;
      expect(c.marketerName, 'Omar The Tech Guy');
      expect(c.lastMessage, startsWith('QA: Hi!'));
      expect(c.unread, isTrue);
      final t = ChatConversation.fromJson(asMap(fixtureData('account_chat_local.json'))!);
      expect(t.messages.map((m) => m.mine), [true, false]);
    });
  });

  group('misc account data', () {
    test('QR code has no envelope (G38)', () {
      final q = QrInfo.fromJson(fixture('account_qr_local.json'));
      expect(q.referralCode, 'C4W6QYYQ');
      expect(q.payload, q.referralLink);
      expect(qrSvg(q.payload!), contains('<svg'));
      expect(QrInfo.fromJson({'data': {'referral_code': 'X'}}).payload, 'X');
    });

    test('notifications: bilingual titles, unread, humanized date (G42)', () {
      final items = Paginated.fromJson(fixtureData('account_notifications_local.json'), AppNotification.fromJson).items;
      expect(items, hasLength(4));
      final shipped = items.firstWhere((n) => n.actionType == 'order');
      expect(shipped.title.resolve('en'), 'QA: Your order has shipped');
      expect(shipped.title.resolve('ar'), 'QA: تم شحن طلبك');
      expect(shipped.read, isFalse);
      expect(shipped.createdAt, isNull);
      expect(shipped.createdLabel, contains('ago'));
      expect(notificationTarget(shipped.actionType, shipped.actionId), Routes.order('NAWY-20261127-Q3HXWK'));
      expect(notificationTarget('wallet', null), Routes.wallet);
      expect(notificationTarget('general', null), isNull);
    });

    test('notification preferences', () {
      final p = NotificationPrefs.fromJson(asMap(fixtureData('account_notif_prefs_local.json'))!);
      expect((p.email, p.sms, p.whatsapp), (true, true, true));
      expect(p.copyWith(sms: false).toJson(), {
        'marketing_preferences': {'email': true, 'sms': false, 'whatsapp': true},
      });
    });

    test('active sessions', () {
      final d = asMapList(asMap(fixtureData('account_sessions_local.json'))!['devices']).map(DeviceSession.fromJson).toList();
      expect(d, isNotEmpty);
      expect(d.first.platform, 'web');
      expect(d.first.tokenMasked, startsWith('••••'));
      expect(d.first.lastUsedAt, isNotNull);
    });

    test('help tree drops text with the reference brand (G9)', () {
      final cats = HelpCategory.parseTree(fixtureData('account_help_tree_local.json'));
      expect(cats, isNotEmpty);
      for (final c in cats) {
        expect(c.description.resolve('en').toLowerCase(), isNot(contains('noon')));
        for (final a in c.articles) {
          expect(a.title.resolve('en').toLowerCase(), isNot(contains('noon')));
        }
      }
      final getting = cats.firstWhere((c) => c.title.resolve('en') == 'Getting Started');
      expect(getting.description.isEmpty, isTrue, reason: 'its description says "selling on noon"');
    });

    test('contracts & bookings (resource shape; no local rows yet)', () {
      final k = CustomerContract.fromJson({
        'id': 'k1',
        'status': 'active',
        'name': 'Rental contract',
        'listing': {'id': 'l1', 'number': 'CL-1', 'title': 'Villa in Dubai Marina'},
        'category': {'id': 'c', 'name': 'Rent'},
        'signer_name': 'QA Customer',
        'signed_at': '2026-11-20T10:00:00+00:00',
      });
      expect((k.listingTitle, k.category, k.signerName, k.signedAt?.day), ('Villa in Dubai Marina', 'Rent', 'QA Customer', 20));
      final b = TravelBooking.fromJson({
        'id': 'b1',
        'booking_number': 'TB-1',
        'status': 'confirmed',
        'travelers_count': 2,
        'total_price': '5200.0000',
        'package': {'title': {'en': 'Baku 5 days', 'ar': 'باكو 5 أيام'}, 'currency': 'AED', 'departure_date': '2026-12-20', 'agency': {'name': 'Sky'}},
      });
      expect(b.cancellable, isTrue);
      expect(b.total, 5200);
      expect(b.packageTitle.resolve('ar'), 'باكو 5 أيام');
      expect(b.agency, 'Sky');
      expect(TravelBooking.fromJson({'id': 'x', 'status': 'cancelled'}).cancellable, isFalse);
    });

    test('cart deliver-to: chosen, else default, else first', () {
      final list = (fixtureData('addresses_local.json') as List).cast<Map<String, dynamic>>().map(Address.fromJson).toList();
      final def = list.firstWhere((a) => a.isDefault);
      final other = list.firstWhere((a) => !a.isDefault);
      expect(deliveryAddress(list, null)?.id, def.id);
      expect(deliveryAddress(list, other.id)?.id, other.id);
      expect(deliveryAddress(list, 999999)?.id, def.id);
      expect(deliveryAddress(const [], null), isNull);
    });
  });

  test('address label: default type names follow the app language', () {
    final ar = lookupAppLocalizations(const Locale('ar'));
    final en = lookupAppLocalizations(const Locale('en'));
    const home = Address(id: 1, label: 'Home', addressType: 'home');
    const custom = Address(id: 2, label: "Mum's place", addressType: 'shipping');
    expect(addressLabel(ar, home), ar.addressTypeHome);
    expect(addressLabel(en, Address(id: 3, label: ar.addressTypeWork, addressType: 'work')), 'Work');
    expect(addressLabel(ar, custom), "Mum's place");
    expect(addressLabel(en, const Address(id: 4, addressType: 'shipping')), en.addressTypeOther);
  });
}
