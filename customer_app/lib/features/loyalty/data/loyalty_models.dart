import '../../../core/utils/json.dart';

/// Nawy card & points (M1-02) — `GET /loyalty/*` and `/store-purchases*`.
/// Balances are per country (the site of the request).

class LoyaltyTier {
  const LoyaltyTier({
    required this.code,
    required this.name,
    this.nameAr,
    this.nameEn,
    this.minPoints = 0,
    this.multiplier = 1,
    this.color,
    this.benefits,
    this.pointsNeeded,
  });

  final String code;
  final String name;
  final String? nameAr;
  final String? nameEn;
  final double minPoints;
  final double multiplier;

  /// `#RRGGBB` badge colour set by admin.
  final String? color;
  final String? benefits;

  /// Only on `next_tier`.
  final double? pointsNeeded;

  String nameFor(String lang) => (lang == 'ar' ? nameAr : nameEn) ?? name;

  static LoyaltyTier? fromJson(Object? raw) {
    final j = asMap(raw);
    if (j == null) return null;
    return LoyaltyTier(
      code: asString(j['code']) ?? '',
      name: asString(j['name']) ?? '',
      nameAr: asString(j['name_ar']),
      nameEn: asString(j['name_en']),
      minPoints: asDouble(j['min_points']) ?? 0,
      multiplier: asDouble(j['multiplier']) ?? 1,
      color: asString(j['color']),
      benefits: asString(j['benefits']),
      pointsNeeded: asDouble(j['points_needed']),
    );
  }
}

class LoyaltySummary {
  const LoyaltySummary({
    required this.enabled,
    this.memberNumber,
    this.currency,
    this.balance = 0,
    this.pending = 0,
    this.balanceValue = 0,
    this.pointValue = 0,
    this.earnRate = 0,
    this.minRedeem = 0,
    this.maxRedeemPct = 0,
    this.expiryMonths,
    this.tier,
    this.nextTier,
    this.tierProgressPct = 0,
    this.nextExpiryDate,
    this.nextExpiryPoints,
    this.memberSince,
  });

  final bool enabled;
  final String? memberNumber;
  final String? currency;
  final double balance;
  final double pending;
  final double balanceValue;
  final double pointValue;
  final double earnRate;
  final num minRedeem;
  final num maxRedeemPct;
  final int? expiryMonths;
  final LoyaltyTier? tier;
  final LoyaltyTier? nextTier;
  final int tierProgressPct;
  final DateTime? nextExpiryDate;
  final double? nextExpiryPoints;
  final DateTime? memberSince;

  factory LoyaltySummary.fromJson(Map<String, dynamic> j) {
    final expiry = asMap(j['next_expiry']);
    return LoyaltySummary(
      enabled: asBool(j['enabled']),
      memberNumber: asString(j['member_number']),
      currency: asString(j['currency']),
      balance: asDouble(j['balance']) ?? 0,
      pending: asDouble(j['pending']) ?? 0,
      balanceValue: asDouble(j['balance_value']) ?? 0,
      pointValue: asDouble(j['point_value']) ?? 0,
      earnRate: asDouble(j['earn_rate']) ?? 0,
      minRedeem: asNum(j['min_redeem']) ?? 0,
      maxRedeemPct: asNum(j['max_redeem_pct']) ?? 0,
      expiryMonths: asInt(j['expiry_months']),
      tier: LoyaltyTier.fromJson(j['tier']),
      nextTier: LoyaltyTier.fromJson(j['next_tier']),
      tierProgressPct: (asInt(j['tier_progress_pct']) ?? 0).clamp(0, 100),
      nextExpiryDate: DateTime.tryParse(asString(expiry?['date']) ?? ''),
      nextExpiryPoints: asDouble(expiry?['points']),
      memberSince: DateTime.tryParse(asString(j['member_since']) ?? ''),
    );
  }
}

/// History filter chips (storefront board 05).
enum LoyaltyFilter {
  all('all'),
  inStore('in_store'),
  online('online'),
  redeemed('redeemed'),
  expired('expired');

  const LoyaltyFilter(this.api);
  final String api;
}

class LoyaltyTxn {
  const LoyaltyTxn({
    required this.id,
    required this.type,
    required this.points,
    this.label,
    this.status,
    this.statusLabel,
    this.channel,
    this.balanceAfter,
    this.store,
    this.reference,
    this.expiresAt,
    this.createdAt,
  });

  final String id;
  final String type;
  final double points;
  final String? label;
  final String? status;
  final String? statusLabel;
  final String? channel;
  final double? balanceAfter;
  final String? store;
  final String? reference;
  final DateTime? expiresAt;
  final DateTime? createdAt;

  factory LoyaltyTxn.fromJson(Map<String, dynamic> j) => LoyaltyTxn(
    id: asString(j['id']) ?? '',
    type: asString(j['type']) ?? '',
    points: asDouble(j['points']) ?? 0,
    label: asString(j['label']),
    status: asString(j['status']),
    statusLabel: asString(j['status_label']),
    channel: asString(j['channel']),
    balanceAfter: asDouble(j['balance_after']),
    store: asString(j['store']),
    reference: asString(j['reference']),
    expiresAt: DateTime.tryParse(asString(j['expires_at']) ?? ''),
    createdAt: DateTime.tryParse(asString(j['created_at']) ?? ''),
  );
}

/// One page of `/loyalty/transactions` (`data` list + sibling `meta`).
class LoyaltyTxnPage {
  const LoyaltyTxnPage({required this.items, required this.currentPage, required this.lastPage, required this.total});

  final List<LoyaltyTxn> items;
  final int currentPage;
  final int lastPage;
  final int total;

  bool get hasMore => currentPage < lastPage;

  factory LoyaltyTxnPage.fromBody(Map<String, dynamic> body) {
    final meta = asMap(body['meta']) ?? const {};
    return LoyaltyTxnPage(
      items: asMapList(body['data']).map(LoyaltyTxn.fromJson).toList(),
      currentPage: asInt(meta['current_page']) ?? 1,
      lastPage: asInt(meta['last_page']) ?? 1,
      total: asInt(meta['total']) ?? 0,
    );
  }
}

/// A signed, single-use member QR token (valid `ttl_seconds`, refreshed every 60 s).
class CardToken {
  const CardToken({required this.token, this.expiresAt, this.ttlSeconds});

  final String token;
  final DateTime? expiresAt;
  final int? ttlSeconds;

  factory CardToken.fromJson(Map<String, dynamic> j) => CardToken(
    token: asString(j['token']) ?? '',
    expiresAt: DateTime.tryParse(asString(j['expires_at']) ?? ''),
    ttlSeconds: asInt(j['ttl_seconds']),
  );
}

class StorePurchaseItem {
  const StorePurchaseItem({required this.description, required this.qty, this.refundedQty = 0, this.unitPrice = 0, this.lineTotal = 0});

  final String description;
  final num qty;
  final num refundedQty;
  final double unitPrice;
  final double lineTotal;

  factory StorePurchaseItem.fromJson(Map<String, dynamic> j) => StorePurchaseItem(
    description: asString(j['description']) ?? '',
    qty: asNum(j['qty']) ?? 0,
    refundedQty: asNum(j['refunded_qty']) ?? 0,
    unitPrice: asDouble(j['unit_price']) ?? 0,
    lineTotal: asDouble(j['line_total']) ?? 0,
  );
}

class StorePurchase {
  const StorePurchase({
    required this.saleNumber,
    this.store,
    this.status,
    this.statusLabel,
    this.currency,
    this.total = 0,
    this.pointsEarned = 0,
    this.pointsRedeemed = 0,
    this.itemsCount = 0,
    this.createdAt,
    this.items = const [],
    this.payments = const [],
    this.subtotal,
    this.discountTotal,
    this.taxTotal,
  });

  final String saleNumber;
  final String? store;
  final String? status;
  final String? statusLabel;
  final String? currency;
  final double total;
  final double pointsEarned;
  final double pointsRedeemed;
  final int itemsCount;
  final DateTime? createdAt;

  /// Detail only.
  final List<StorePurchaseItem> items;
  final List<({String method, String label, double amount})> payments;
  final double? subtotal;
  final double? discountTotal;
  final double? taxTotal;

  factory StorePurchase.fromJson(Map<String, dynamic> j) => StorePurchase(
    saleNumber: asString(j['sale_number']) ?? '',
    store: asString(j['store']),
    status: asString(j['status']),
    statusLabel: asString(j['status_label']),
    currency: asString(j['currency']),
    total: asDouble(j['total']) ?? 0,
    pointsEarned: asDouble(j['points_earned']) ?? 0,
    pointsRedeemed: asDouble(j['points_redeemed']) ?? 0,
    itemsCount: asInt(j['items_count']) ?? 0,
    createdAt: DateTime.tryParse(asString(j['created_at']) ?? ''),
    items: asMapList(j['items']).map(StorePurchaseItem.fromJson).toList(),
    payments: [
      for (final p in asMapList(j['payments']))
        (
          method: asString(p['method']) ?? '',
          label: asString(p['method_label']) ?? asString(p['method']) ?? '',
          amount: asDouble(p['amount']) ?? 0,
        ),
    ],
    subtotal: asDouble(j['subtotal']),
    discountTotal: asDouble(j['discount_total']),
    taxTotal: asDouble(j['tax_total']),
  );
}
