import '../../../core/utils/json.dart';

/// One row of a price breakdown. [amount] is signed as it affects the total
/// (discounts and credits are negative). The UI picks the label from [kind].
enum BreakdownKind { subtotal, shipping, subsidy, codFee, gatewayFee, tax, warranty, customs, coupon, discount, loyalty, giftCard, wallet }

class BreakdownLine {
  const BreakdownLine(this.kind, this.amount, {this.code, this.free = false});
  final BreakdownKind kind;
  final num amount;

  /// Coupon code for [BreakdownKind.coupon].
  final String? code;

  /// Shipping shown as "FREE" (amount 0).
  final bool free;

  bool get isCredit => amount < 0;

  @override
  String toString() => '$kind($amount${free ? ', free' : ''}${code == null ? '' : ', $code'})';
}

/// The rows to show plus the total, built from whatever the API returned.
/// Rows that are 0 are dropped, except subtotal and shipping (shipping 0 = FREE).
class PriceBreakdown {
  const PriceBreakdown({required this.lines, required this.total, this.currency});
  final List<BreakdownLine> lines;
  final num total;
  final String? currency;

  /// Sum of the negative rows, as a positive number ("You save ...").
  num get savings => lines.where((l) => l.isCredit).fold<num>(0, (s, l) => s - l.amount);

  /// Sum of rows; equals [total] when the server's numbers are consistent.
  num get computedTotal => lines.fold<num>(0, (s, l) => s + l.amount);

  static num _r(num v) => (v * 100).round() / 100;

  static List<BreakdownLine> _build({
    required num subtotal,
    num? shipping,
    num? subsidy,
    num? codFee,
    num? gatewayFee,
    num? tax,
    num? warranty,
    num? customs,
    num? discount,
    String? couponCode,
    num? loyalty,
    num? giftCard,
    num? wallet,
    bool taxIncluded = false,
  }) {
    num pos(num? v) => (v ?? 0).abs();
    return [
      BreakdownLine(BreakdownKind.subtotal, _r(subtotal)),
      if (shipping != null) BreakdownLine(BreakdownKind.shipping, _r(shipping), free: shipping == 0),
      if (pos(subsidy) > 0) BreakdownLine(BreakdownKind.subsidy, -_r(pos(subsidy))),
      if (pos(codFee) > 0) BreakdownLine(BreakdownKind.codFee, _r(pos(codFee))),
      if (pos(gatewayFee) > 0) BreakdownLine(BreakdownKind.gatewayFee, _r(pos(gatewayFee))),
      if (pos(warranty) > 0) BreakdownLine(BreakdownKind.warranty, _r(pos(warranty))),
      if (pos(customs) > 0) BreakdownLine(BreakdownKind.customs, _r(pos(customs))),
      if (pos(discount) > 0)
        BreakdownLine(couponCode != null ? BreakdownKind.coupon : BreakdownKind.discount, -_r(pos(discount)), code: couponCode),
      if (pos(loyalty) > 0) BreakdownLine(BreakdownKind.loyalty, -_r(pos(loyalty))),
      if (pos(giftCard) > 0) BreakdownLine(BreakdownKind.giftCard, -_r(pos(giftCard))),
      if (pos(wallet) > 0) BreakdownLine(BreakdownKind.wallet, -_r(pos(wallet))),
      // Tax last; when it's already inside the prices it is informational (0 effect).
      if (pos(tax) > 0) BreakdownLine(BreakdownKind.tax, taxIncluded ? 0 : _r(pos(tax))),
    ];
  }

  /// Cart `summary` (`estimated_*`). The cart total already subtracts the wallet.
  factory PriceBreakdown.fromCartSummary(Map<String, dynamic> s, {String? couponCode, String? currency}) {
    return PriceBreakdown(
      lines: _build(
        subtotal: asNum(s['subtotal']) ?? 0,
        shipping: asNum(s['estimated_shipping']) ?? 0,
        tax: asNum(s['estimated_tax']),
        warranty: asNum(s['warranty_total']),
        discount: asNum(s['discount']),
        couponCode: couponCode,
        wallet: asNum(s['wallet_amount_to_use']),
      ),
      total: asNum(s['estimated_total']) ?? 0,
      currency: currency,
    );
  }

  /// `checkout/prepare` → `order_summary` (+ shipping block for the subsidy).
  /// [walletToUse] is what the customer chose to apply on the payment step.
  factory PriceBreakdown.fromCheckout(
    Map<String, dynamic> summary, {
    Map<String, dynamic>? shipping,
    String? couponCode,
    num walletToUse = 0,
    num gatewayFee = 0,
    num loyaltyToUse = 0,
  }) {
    num subsidy = 0;
    for (final v in asMapList(shipping?['vendor_delivery'])) {
      subsidy += asNum(v['platform_subsidy']) ?? 0;
    }
    // `prepare` prices the cart without points; [loyaltyToUse] is the
    // estimated points discount the customer chose (the server confirms it).
    final serverLoyalty = asNum(summary['loyalty_discount']) ?? 0;
    final loyalty = serverLoyalty > 0 ? 0 : loyaltyToUse;
    final total = (asNum(summary['total']) ?? 0) + gatewayFee - loyalty;
    final wallet = walletToUse > total ? total : walletToUse;
    return PriceBreakdown(
      lines: _build(
        subtotal: asNum(summary['subtotal']) ?? 0,
        shipping: asNum(summary['shipping']) ?? 0,
        subsidy: subsidy > 0 ? subsidy : null,
        codFee: asNum(summary['cod_fee']),
        gatewayFee: gatewayFee,
        tax: asNum(summary['tax']),
        warranty: asNum(summary['warranty_total']),
        customs: asNum(summary['customs_duty']),
        discount: asNum(summary['discount']),
        couponCode: couponCode,
        loyalty: serverLoyalty > 0 ? serverLoyalty : loyalty,
        giftCard: asNum(summary['gift_card_applied']),
        wallet: wallet,
      ),
      total: _r(total - wallet),
      currency: asString(summary['currency']),
    );
  }

  /// Order detail / invoice `summary` (decimal strings).
  factory PriceBreakdown.fromOrderSummary(Map<String, dynamic> s, {String? currency}) {
    return PriceBreakdown(
      lines: _build(
        subtotal: asNum(s['subtotal']) ?? 0,
        shipping: asNum(s['shipping']) ?? 0,
        codFee: asNum(s['cod_fee']),
        tax: asNum(s['tax']),
        warranty: asNum(s['warranty_total']),
        discount: asNum(s['discount']),
        couponCode: asString(s['coupon_code_used']),
        loyalty: asNum(s['loyalty_discount']),
      ),
      total: asNum(s['total']) ?? 0,
      currency: currency,
    );
  }
}
