import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_client.dart';
import '../../core/api/api_response.dart';
import '../../core/api/endpoints.dart';
import '../../core/utils/json.dart';
import '../../shared/models/paginated.dart';
import '../../shared/state/paged_notifier.dart';

class NotificationsRepository {
  NotificationsRepository(this._dio);

  final Dio _dio;

  /// GET /notifications → `data: {items, meta: {..., unread_count}}`.
  Future<Paginated<Map<String, dynamic>>> list({required int page}) async {
    final data = payload(await _dio.get(Endpoints.notifications, queryParameters: {'page': page}));
    return Paginated.parse(data['items'], data['meta'], (m) => m);
  }

  Future<int> unreadCount() async => asInt(payload(await _dio.get(Endpoints.notificationsUnreadCount))['unread_count']);

  Future<void> markRead(String id) => _dio.post(Endpoints.notificationRead(id));

  Future<void> markAllRead() => _dio.post(Endpoints.notificationsMarkAllRead);
}

final notificationsRepositoryProvider = Provider((ref) => NotificationsRepository(ref.watch(apiClientProvider)));

final unreadCountProvider = FutureProvider.autoDispose<int>(
  (ref) => ref.watch(notificationsRepositoryProvider).unreadCount(),
);

final notificationsProvider =
    StateNotifierProvider.autoDispose<PagedNotifier<Map<String, dynamic>>, PagedState<Map<String, dynamic>>>(
  (ref) => PagedNotifier((page) => ref.read(notificationsRepositoryProvider).list(page: page)),
);
