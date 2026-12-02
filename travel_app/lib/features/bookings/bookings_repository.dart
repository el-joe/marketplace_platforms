import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_client.dart';
import '../../core/api/api_response.dart';
import '../../core/api/endpoints.dart';
import '../../shared/models/paginated.dart';
import '../../shared/state/paged_notifier.dart';

class BookingsRepository {
  BookingsRepository(this._dio);

  final Dio _dio;

  /// GET /bookings → `data: {items, meta}`.
  Future<Paginated<Map<String, dynamic>>> list({required int page, String? status}) async {
    final res = await _dio.get(Endpoints.bookings, queryParameters: {'page': page, 'status': ?status});
    final data = payload(res);
    return Paginated.parse(data['items'], data['meta'], (m) => m);
  }

  Future<Map<String, dynamic>> show(String id) async => payload(await _dio.get(Endpoints.booking(id)));
}

final bookingsRepositoryProvider = Provider((ref) => BookingsRepository(ref.watch(apiClientProvider)));

/// Status filter for the bookings list (`null` = all).
final bookingsStatusProvider = StateProvider<String?>((ref) => null);

final bookingsProvider = StateNotifierProvider.autoDispose
    .family<PagedNotifier<Map<String, dynamic>>, PagedState<Map<String, dynamic>>, String?>(
  (ref, status) => PagedNotifier((page) => ref.read(bookingsRepositoryProvider).list(page: page, status: status)),
);

final bookingDetailProvider = FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
  (ref, id) => ref.watch(bookingsRepositoryProvider).show(id),
);
