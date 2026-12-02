import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_client.dart';
import '../../core/api/api_response.dart';
import '../../core/api/endpoints.dart';
import '../../shared/models/paginated.dart';
import '../../shared/state/paged_notifier.dart';

class PackagesRepository {
  PackagesRepository(this._dio);

  final Dio _dio;

  /// GET /packages → `data: {items, meta}`.
  Future<Paginated<Map<String, dynamic>>> list({required int page, String? status}) async {
    final res = await _dio.get(Endpoints.packages, queryParameters: {'page': page, 'status': ?status});
    final data = payload(res);
    return Paginated.parse(data['items'], data['meta'], (m) => m);
  }

  Future<Map<String, dynamic>> show(String id) async => payload(await _dio.get(Endpoints.package(id)));
}

final packagesRepositoryProvider = Provider((ref) => PackagesRepository(ref.watch(apiClientProvider)));

/// Status filter for the packages list (`null` = all).
final packagesStatusProvider = StateProvider<String?>((ref) => null);

final packagesProvider = StateNotifierProvider.autoDispose
    .family<PagedNotifier<Map<String, dynamic>>, PagedState<Map<String, dynamic>>, String?>(
  (ref, status) => PagedNotifier((page) => ref.read(packagesRepositoryProvider).list(page: page, status: status)),
);

final packageDetailProvider = FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
  (ref, id) => ref.watch(packagesRepositoryProvider).show(id),
);
