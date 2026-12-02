import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_client.dart';
import '../../core/api/api_response.dart';
import '../../core/api/endpoints.dart';
import '../../shared/models/paginated.dart';
import '../../shared/state/paged_notifier.dart';

class InquiriesRepository {
  InquiriesRepository(this._dio);

  final Dio _dio;

  /// GET /inquiries → `data: {items, meta}`.
  Future<Paginated<Map<String, dynamic>>> list({required int page, String? status}) async {
    final res = await _dio.get(Endpoints.inquiries, queryParameters: {'page': page, 'status': ?status});
    final data = payload(res);
    return Paginated.parse(data['items'], data['meta'], (m) => m);
  }

  /// POST /inquiries/{id}/contacted (only from `new`). Returns the updated row.
  Future<Map<String, dynamic>> markContacted(String id) async =>
      payload(await _dio.post(Endpoints.inquiryContacted(id)));
}

final inquiriesRepositoryProvider = Provider((ref) => InquiriesRepository(ref.watch(apiClientProvider)));

final inquiriesStatusProvider = StateProvider<String?>((ref) => null);

final inquiriesProvider = StateNotifierProvider.autoDispose
    .family<PagedNotifier<Map<String, dynamic>>, PagedState<Map<String, dynamic>>, String?>(
  (ref, status) => PagedNotifier((page) => ref.read(inquiriesRepositoryProvider).list(page: page, status: status)),
);
