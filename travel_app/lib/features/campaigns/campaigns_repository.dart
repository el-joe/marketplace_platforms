import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_client.dart';
import '../../core/api/api_response.dart';
import '../../core/api/endpoints.dart';
import '../../core/utils/json.dart';
import '../../shared/models/paginated.dart';
import '../../shared/state/paged_notifier.dart';

class CampaignsRepository {
  CampaignsRepository(this._dio);

  final Dio _dio;

  /// GET /campaigns → `{stats, campaigns, meta}` (no envelope).
  Future<Paginated<Map<String, dynamic>>> list({required int page}) async {
    final body = payload(await _dio.get(Endpoints.campaigns, queryParameters: {'page': page}));
    return Paginated.parse(body['campaigns'], body['meta'], (m) => m, extra: {'stats': asMap(body['stats'])});
  }

  /// GET /campaigns/{id} → `{campaign: {..., invitations}}`.
  Future<Map<String, dynamic>> show(String id) async =>
      asMap(payload(await _dio.get(Endpoints.campaign(id)))['campaign']);
}

final campaignsRepositoryProvider = Provider((ref) => CampaignsRepository(ref.watch(apiClientProvider)));

final campaignsProvider =
    StateNotifierProvider.autoDispose<PagedNotifier<Map<String, dynamic>>, PagedState<Map<String, dynamic>>>(
  (ref) => PagedNotifier((page) => ref.read(campaignsRepositoryProvider).list(page: page)),
);

final campaignDetailProvider = FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
  (ref, id) => ref.watch(campaignsRepositoryProvider).show(id),
);
