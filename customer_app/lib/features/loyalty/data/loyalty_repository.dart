import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/utils/json.dart';
import 'loyalty_models.dart';

/// Nawy card & points endpoints (M1-02), JWT and site-scoped
/// (`LoyaltyController`, routes `customer.loyalty.*` / `customer.store-purchases.*`).
class LoyaltyRepository {
  LoyaltyRepository(this._api);
  final ApiClient _api;

  Future<LoyaltySummary> summary() => _api.get('/loyalty/summary', parse: (d) => LoyaltySummary.fromJson(asMap(d) ?? const {}));

  /// `data` is a plain list with `meta` beside it, so read the raw body.
  Future<LoyaltyTxnPage> transactions({LoyaltyFilter filter = LoyaltyFilter.all, int page = 1, int perPage = 20}) async =>
      LoyaltyTxnPage.fromBody(await _api.raw('GET', '/loyalty/transactions', query: {'filter': filter.api, 'page': page, 'per_page': perPage}));

  /// A fresh signed member QR (throttled 30/min server side; the card asks every 60 s).
  Future<CardToken> cardToken() => _api.get('/loyalty/card-token', parse: (d) => CardToken.fromJson(asMap(d) ?? const {}));

  Future<List<StorePurchase>> storePurchases() async {
    final body = await _api.raw('GET', '/store-purchases');
    return asMapList(body['data']).map(StorePurchase.fromJson).toList();
  }

  Future<StorePurchase> storePurchase(String saleNumber) =>
      _api.get('/store-purchases/${Uri.encodeComponent(saleNumber)}', parse: (d) => StorePurchase.fromJson(asMap(d) ?? const {}));
}

final loyaltyRepositoryProvider = Provider((ref) => LoyaltyRepository(ref.watch(apiClientProvider)));
