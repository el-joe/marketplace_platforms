import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_client.dart';
import '../../core/api/api_response.dart';
import '../../core/api/endpoints.dart';
import '../../core/utils/json.dart';

class ProfileRepository {
  ProfileRepository(this._dio);

  final Dio _dio;

  /// GET /profile → `data: TravelAgencyProfileResource`.
  Future<Map<String, dynamic>> profile() async => payload(await _dio.get(Endpoints.profile));

  /// GET /bank-accounts → `{bank_accounts: [...]}` (no envelope).
  Future<List<Map<String, dynamic>>> bankAccounts() async =>
      asMapList(payload(await _dio.get(Endpoints.bankAccounts))['bank_accounts']);
}

final profileRepositoryProvider = Provider((ref) => ProfileRepository(ref.watch(apiClientProvider)));

final profileProvider = FutureProvider.autoDispose<Map<String, dynamic>>(
  (ref) => ref.watch(profileRepositoryProvider).profile(),
);

final bankAccountsProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) => ref.watch(profileRepositoryProvider).bankAccounts(),
);
