import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_client.dart';
import '../../core/api/api_response.dart';
import '../../core/api/endpoints.dart';
import '../../core/utils/json.dart';
import '../../shared/models/paginated.dart';
import '../../shared/state/date_range.dart';
import '../../shared/state/paged_notifier.dart';

/// Finance endpoints return plain JSON (no `{success, data}` envelope).
class FinanceRepository {
  FinanceRepository(this._dio);

  final Dio _dio;

  /// `{wallet|null, message?, transactions, withdrawal_requests, meta}`.
  Future<Paginated<Map<String, dynamic>>> wallet({required int page}) async {
    final body = payload(await _dio.get(Endpoints.financeWallet, queryParameters: {'page': page}));
    return Paginated.parse(body['transactions'], body['meta'], (m) => m, extra: {
      'wallet': body['wallet'],
      'message': body['message'],
      'withdrawal_requests': asMapList(body['withdrawal_requests']),
    });
  }

  /// `{date_from, date_to, summary[], monthly_breakdown[], commission_rate}`.
  Future<Map<String, dynamic>> revenue(Map<String, dynamic> query) async =>
      payload(await _dio.get(Endpoints.financeRevenue, queryParameters: query));

  /// `{payouts: [{period, currency, bookings_count, gross, commission, net_payout}]}`.
  Future<List<Map<String, dynamic>>> payouts() async =>
      asMapList(payload(await _dio.get(Endpoints.financePayouts))['payouts']);

  /// `{date_from, date_to, commission_rate, bookings[], meta}`.
  Future<Paginated<Map<String, dynamic>>> salesReport({required int page, required Map<String, dynamic> query}) async {
    final body = payload(await _dio.get(Endpoints.financeSalesReport, queryParameters: {...query, 'page': page}));
    return Paginated.parse(body['bookings'], body['meta'], (m) => m, extra: {
      'date_from': body['date_from'],
      'date_to': body['date_to'],
      'commission_rate': body['commission_rate'],
    });
  }
}

final financeRepositoryProvider = Provider((ref) => FinanceRepository(ref.watch(apiClientProvider)));

final walletProvider =
    StateNotifierProvider.autoDispose<PagedNotifier<Map<String, dynamic>>, PagedState<Map<String, dynamic>>>(
  (ref) => PagedNotifier((page) => ref.read(financeRepositoryProvider).wallet(page: page)),
);

final revenueProvider = FutureProvider.autoDispose<Map<String, dynamic>>(
  (ref) => ref.watch(financeRepositoryProvider).revenue(dateRangeQuery(ref.watch(dateRangeProvider))),
);

final payoutsProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) => ref.watch(financeRepositoryProvider).payouts(),
);

final salesReportProvider =
    StateNotifierProvider.autoDispose<PagedNotifier<Map<String, dynamic>>, PagedState<Map<String, dynamic>>>((ref) {
  final query = dateRangeQuery(ref.watch(dateRangeProvider));
  return PagedNotifier((page) => ref.read(financeRepositoryProvider).salesReport(page: page, query: query));
});
