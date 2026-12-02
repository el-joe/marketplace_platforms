import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_client.dart';
import '../../core/api/api_response.dart';
import '../../core/api/endpoints.dart';
import '../../shared/models/paginated.dart';
import '../../shared/state/date_range.dart';
import '../../shared/state/paged_notifier.dart';

/// Report endpoints return plain JSON (no envelope); per-currency series
/// (`daily_revenue`, `by_status`) arrive as `[]` when empty.
class ReportsRepository {
  ReportsRepository(this._dio);

  final Dio _dio;

  Future<Map<String, dynamic>> revenue(Map<String, dynamic> query) async =>
      payload(await _dio.get(Endpoints.reportsRevenue, queryParameters: query));

  Future<Map<String, dynamic>> bookings(Map<String, dynamic> query) async =>
      payload(await _dio.get(Endpoints.reportsBookings, queryParameters: query));

  Future<Paginated<Map<String, dynamic>>> packages({required int page}) async {
    final body = payload(await _dio.get(Endpoints.reportsPackages, queryParameters: {'page': page}));
    return Paginated.parse(body['packages'], body['meta'], (m) => m);
  }

  /// GET /performance — KPI block for the period.
  Future<Map<String, dynamic>> performance(Map<String, dynamic> query) async =>
      payload(await _dio.get(Endpoints.performance, queryParameters: query));
}

final reportsRepositoryProvider = Provider((ref) => ReportsRepository(ref.watch(apiClientProvider)));

final revenueReportProvider = FutureProvider.autoDispose<Map<String, dynamic>>(
  (ref) => ref.watch(reportsRepositoryProvider).revenue(dateRangeQuery(ref.watch(dateRangeProvider))),
);

final bookingsReportProvider = FutureProvider.autoDispose<Map<String, dynamic>>(
  (ref) => ref.watch(reportsRepositoryProvider).bookings(dateRangeQuery(ref.watch(dateRangeProvider))),
);

final packagesReportProvider =
    StateNotifierProvider.autoDispose<PagedNotifier<Map<String, dynamic>>, PagedState<Map<String, dynamic>>>(
  (ref) => PagedNotifier((page) => ref.read(reportsRepositoryProvider).packages(page: page)),
);

final performanceProvider = FutureProvider.autoDispose<Map<String, dynamic>>(
  (ref) => ref.watch(reportsRepositoryProvider).performance(dateRangeQuery(ref.watch(dateRangeProvider))),
);
