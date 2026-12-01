import 'package:customer_app/features/cart/data/cart_models.dart';
import 'package:customer_app/features/checkout/data/checkout_models.dart';
import 'package:customer_app/features/checkout/data/price_breakdown.dart';
import 'package:customer_app/features/checkout/ui/checkout_shipping_screen.dart';
import 'package:customer_app/features/orders/data/order_models.dart';
import 'package:customer_app/features/orders/data/timeline.dart';
import 'package:flutter_test/flutter_test.dart';

import '../helpers/fixtures.dart';

/// P6 parsing and price math on real **local-backend** responses
/// (test/fixtures/*_local.json, captured 2026-11-27 from localhost:8090).
void main() {
  group('Cart parsing (GET /cart)', () {
    final cart = Cart.fromJson(fixtureData('cart_local.json'));

    test('summary, items, groups, coupons, wallet, warranty plans', () {
      expect(cart.currency, 'AED');
      expect(cart.summary.subtotal, 360);
      expect(cart.summary.tax, 18);
      expect(cart.summary.total, 378);
      expect(cart.itemCount, 1);
      expect(cart.items, hasLength(1));
      final i = cart.items.single;
      expect(i.id, '01a21c56-d51b-736d-8791-202095ce19f3');
      expect(i.listingType, 'vendor');
      expect(i.quantity, 3);
      expect(i.unitPrice, 120);
      expect(i.lineTotal, 360);
      expect(i.inStock, isTrue);
      expect(i.vendorName, 'TechZone Electronics');
      expect(i.title('en'), 'Bosch S5 Car Battery 74Ah');
      expect(i.variantLine('en'), '74Ah', reason: 'name minus product_name');
      expect(cart.groups, hasLength(1));
      expect(cart.displayGroups.single.itemIds, [i.id]);
      expect(cart.offers.single.code, 'BATTERY10');
      expect(cart.offers.single.saving, 12);
      expect(cart.wallet!.balance, 0);
      expect(cart.warrantyPlans[i.id]!.single.price, 25);
      expect(cart.expiresAt, isNotNull);
      expect(cart.hasBlockingIssue, isFalse);
    });

    test('mutation envelopes: data.cart and the bare cart object both parse', () {
      final bare = Cart.fromJson({'cart_id': 'x', 'currency': 'AED', 'summary': {'item_count': 2, 'estimated_total': 10}, 'items': []});
      expect(bare.id, 'x');
      expect(bare.itemCount, 2);
      final wrapped = Cart.fromJson({'cart': {'cart_id': 'y', 'summary': {'item_count': 1}}});
      expect(wrapped.id, 'y');
      expect(Cart.fromJson(null).isEmpty, isTrue);
    });

    test('out-of-stock line blocks checkout; groups fall back to one when shipping_groups is missing', () {
      final c = Cart.fromJson({
        'cart': {
          'items': [
            {'cart_item_id': 'a', 'listing_id': 'L1', 'quantity': 1, 'in_stock': false},
            {'cart_item_id': 'b', 'listing_id': 'L2', 'quantity': 2},
          ],
          'summary': {'subtotal': 30},
        },
      });
      expect(c.hasBlockingIssue, isTrue);
      expect(c.displayGroups.single.itemIds, ['a', 'b']);
      expect(c.itemCount, 3);
    });
  });

  group('Price breakdown math', () {
    test('cart summary: subtotal + VAT = total, FREE shipping row', () {
      final b = PriceBreakdown.fromCartSummary(asJson(fixtureData('cart_local.json'))['cart']['summary'] as Map<String, dynamic>, currency: 'AED');
      expect(b.lines.map((l) => l.kind), [BreakdownKind.subtotal, BreakdownKind.shipping, BreakdownKind.tax]);
      expect(b.lines[1].free, isTrue);
      expect(b.total, 378);
      expect(b.computedTotal, b.total);
      expect(b.savings, 0);
    });

    test('coupon + wallet are credits; savings sums them', () {
      final b = PriceBreakdown.fromCartSummary(
        {'subtotal': 120, 'discount': 12, 'estimated_tax': 5.4, 'estimated_shipping': 0, 'wallet_amount_to_use': 20, 'estimated_total': 93.4},
        couponCode: 'BATTERY10',
      );
      final coupon = b.lines.firstWhere((l) => l.kind == BreakdownKind.coupon);
      expect(coupon.amount, -12);
      expect(coupon.code, 'BATTERY10');
      expect(b.lines.firstWhere((l) => l.kind == BreakdownKind.wallet).amount, -20);
      expect(b.savings, 32);
      expect(b.computedTotal, closeTo(93.4, 0.001));
    });

    test('checkout prepare: COD fee, subsidy, loyalty, gift card, customs; wallet capped at total', () {
      final b = PriceBreakdown.fromCheckout(
        {
          'subtotal': 895,
          'shipping': 15,
          'cod_fee': 10,
          'discount': 89.5,
          'loyalty_discount': 5,
          'gift_card_applied': 0,
          'customs_duty': 3,
          'tax': 0,
          'total': 828.5,
          'currency': 'AED',
        },
        shipping: {
          'vendor_delivery': [
            {'platform_subsidy': 5},
            {'platform_subsidy': 0},
          ],
        },
        couponCode: 'NAWY10',
        walletToUse: 2000,
      );
      final kinds = b.lines.map((l) => l.kind).toList();
      expect(kinds, containsAllInOrder([BreakdownKind.subtotal, BreakdownKind.shipping, BreakdownKind.subsidy, BreakdownKind.codFee]));
      expect(kinds, contains(BreakdownKind.customs));
      expect(kinds, isNot(contains(BreakdownKind.giftCard)), reason: 'zero rows are dropped');
      expect(b.lines.firstWhere((l) => l.kind == BreakdownKind.wallet).amount, -828.5, reason: 'wallet never exceeds the total');
      expect(b.total, 0);
      expect(b.currency, 'AED');
    });

    test('real prepare response', () {
      final p = CheckoutPreview.fromJson(fixtureData('checkout_prepare_local.json'));
      final b = PriceBreakdown.fromCheckout(p.summary, shipping: p.shipping);
      expect(b.total, 378);
      expect(b.computedTotal, 378);
    });

    test('order summary uses decimal strings and the coupon code', () {
      final b = PriceBreakdown.fromOrderSummary({'subtotal': '120.0000', 'discount': '12.0000', 'shipping': '0.0000', 'tax': '5.4000', 'cod_fee': '0.0000', 'total': '113.4000', 'coupon_code_used': 'BATTERY10'});
      expect(b.total, 113.4);
      expect(b.lines.firstWhere((l) => l.kind == BreakdownKind.coupon).code, 'BATTERY10');
      expect(b.computedTotal, closeTo(113.4, 0.001));
    });
  });

  group('Checkout parsing', () {
    test('prepare: gateways (configured only), receivers, shipments, instructions', () {
      final p = CheckoutPreview.fromJson(fixtureData('checkout_prepare_local.json'));
      expect(p.gateways.map((g) => g.code), ['wallet', 'cod', 'bank_transfer']);
      expect(p.gateways[1].isCod, isTrue);
      expect(p.gateways.every((g) => !g.isCard), isTrue);
      expect(p.receivers.single.name, 'QA Customer');
      expect(p.receiverId, p.receivers.single.id);
      expect(p.shipments.single.images.single, contains('/storage/products/'));
      expect(p.deliveryInstructions.map((e) => e.$1), ['get_items_together', 'leave_at_door']);
      expect(p.itemsQty, 3);
      expect(p.contractGate, isNull);
    });

    test('place-order result and redirect detection', () {
      final r = PlaceOrderResult.fromJson(fixtureData('place_order_local.json'));
      expect(r.orderNumber, 'NAWY-20261127-I8XEIY');
      expect(r.needsPayment, isFalse);
      final card = PlaceOrderResult.fromJson({'order_number': 'N1', 'requires_redirect': true, 'payment_redirect_url': 'https://pay.example/x'});
      expect(card.needsPayment, isTrue);
    });

    test('payment WebView return URLs', () {
      expect(paymentReturnOf('http://10.0.2.2:8090/api/customer/v1/uae/checkout/payment/success/N1'), PaymentReturn.success);
      expect(paymentReturnOf('https://api.x/api/customer/v1/uae/checkout/payment/cancel/N1?signature=abc'), PaymentReturn.cancel);
      expect(paymentReturnOf('https://secure.paytabs.com/payment/page/123'), PaymentReturn.none);
    });

    test('addresses: city object → name; input body', () {
      final list = (fixtureData('addresses_local.json') as List).cast<Map<String, dynamic>>().map(Address.fromJson).toList();
      final home = list.firstWhere((a) => a.isDefault);
      expect(home.city!.resolve('en'), 'Dubai');
      expect(home.city!.resolve('ar'), 'دبي');
      expect(home.line('en'), endsWith('Dubai'));
      final body = const AddressInput(recipientName: ' A ', recipientPhone: '+971 50 1', cityId: 'c', street: 'S', area: '', addressType: 'work').toJson();
      expect(body['recipient_name'], 'A');
      expect(body['recipient_phone'], '+97150 1'.replaceAll(' ', ''));
      expect(body.containsKey('area'), isFalse);
      expect(body['address_type'], 'work');
    });

    test('shipment options = methods every item supports', () {
      const std = ShippingOption(id: 'std');
      const exp = ShippingOption(id: 'exp');
      const sameDay = ShippingOption(id: 'sd');
      expect(groupOptions([
        [std, exp, sameDay],
        [exp, std],
      ]).map((o) => o.id), ['std', 'exp']);
      expect(groupOptions([]), isEmpty);
    });

    test('gateway fee', () {
      const g = PaymentGateway(id: '1', code: 'paytabs', feePct: 2.5, feeFixed: 1);
      expect(g.feeFor(100), 3.5);
      expect(g.isCard, isFalse);
      expect(const PaymentGateway(id: '2', code: 'paytabs', isRedirect: true).isCard, isTrue);
      expect(const PaymentGateway(id: '3', code: 'tabby').isBnpl, isTrue);
    });
  });

  group('Orders parsing', () {
    test('list: sub-orders, items, money strings', () {
      final items = asJson(fixtureData('orders_local.json'))['items'] as List;
      final orders = items.cast<Map<String, dynamic>>().map(Order.fromJson).toList();
      expect(orders.length, greaterThanOrEqualTo(3));
      final multi = orders.firstWhere((o) => o.number == 'NAWY-20261127-Q3HXWK');
      expect(multi.subOrders, hasLength(2));
      expect(multi.total, 1510.95);
      expect(multi.items.first.imageUrl, contains('/storage/products/'));
      expect(multi.canCancel, isTrue);
      final cancelled = orders.firstWhere((o) => o.number == 'NAWY-20261127-I8XEIY');
      expect(cancelled.status, 'cancelled');
      expect(cancelled.canCancel, isFalse);
    });

    test('detail: summary, vendor, address line, labels', () {
      final o = Order.fromJson(asJson(fixtureData('order_detail_local.json')));
      expect(o.number, 'NAWY-20261127-Q3HXWK');
      expect(o.statusLabel.resolve('ar'), 'تم الطلب');
      expect(o.summary['total'], '1510.9500');
      expect(o.subOrders.map((s) => s.vendorName), ['Watsica LLC', 'TechZone Electronics']);
      expect(o.subOrders[1].items.single.quantity, 2);
      expect(o.addressLine('en'), contains('Dubai'));
      expect(o.paymentMethod, 'cod');
    });

    test('invoice: lines per seller', () {
      final inv = Invoice.fromJson(fixtureData('invoice_local.json'));
      expect(inv.lines.map((e) => e.$1), ['Watsica LLC', 'TechZone Electronics']);
      expect(inv.lines[1].$2.single.quantity, 2);
      expect(inv.order.summary['total'], isNotNull);
    });

    test('dispute: customer messages are recognised', () {
      final d = Dispute.fromJson(asJson(fixtureData('dispute_local.json')));
      expect(d.number, 'DSP-JLQGQCZV');
      expect(d.status, 'open');
      expect(d.messages.single.fromCustomer, isTrue);
    });
  });

  group('Tracking timeline', () {
    final placed = DateTime.utc(2026, 11, 27, 9);
    test('placed: first step done/current, ETA on the last step', () {
      final s = SubOrder(number: 'N-01', status: 'placed', estimatedDate: DateTime.utc(2026, 12, 1));
      final steps = buildTimeline(s, placedAt: placed);
      expect(steps.map((e) => e.status), ['placed', 'confirmed', 'shipped', 'out_for_delivery', 'delivered']);
      expect(steps.first.done && steps.first.current, isTrue);
      expect(steps.first.at, placed);
      expect(steps.skip(1).every((e) => !e.done), isTrue);
      expect(steps.last.expected, DateTime.utc(2026, 12, 1));
    });

    test('carrier events ahead of the stored status move the timeline', () {
      final s = SubOrder(number: 'N-01', status: 'confirmed', events: [
        TimelineEvent(status: 'out_for_delivery', at: DateTime.utc(2026, 11, 28, 8), location: 'Dubai hub'),
      ]);
      final steps = buildTimeline(s, placedAt: placed);
      expect(steps.where((e) => e.done).length, 4);
      expect(steps[3].current, isTrue);
      expect(steps[3].location, 'Dubai hub');
    });

    test('cancelled: reached steps then a cancelled step', () {
      final steps = buildTimeline(const SubOrder(number: 'N-01', status: 'cancelled'), placedAt: placed);
      expect(steps.map((e) => e.status), ['placed', 'cancelled']);
    });

    test('delivered: all done', () {
      final steps = buildTimeline(SubOrder(number: 'N', status: 'delivered', deliveredAt: DateTime.utc(2026, 11, 29)), placedAt: placed);
      expect(steps.every((e) => e.done), isTrue);
      expect(steps.last.at, DateTime.utc(2026, 11, 29));
    });
  });
}

Map<String, dynamic> asJson(Object? v) => (v as Map).cast<String, dynamic>();
