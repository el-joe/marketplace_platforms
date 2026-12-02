import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';

/// A customer's "special request" (web `(profile)/special-requests`): a
/// request for an item the shop doesn't list, routed to matching brokers.
class SpecialRequest {
  const SpecialRequest({
    required this.id,
    required this.status,
    required this.title,
    this.description = Translated.empty,
    this.budget,
    this.budgetCurrency,
    this.brokersNotified = 0,
    this.createdAt,
    this.category = Translated.empty,
    this.city,
  });

  final String id;

  /// `open` | `in_progress` | `closed`.
  final String status;
  final Translated title;
  final Translated description;
  final num? budget;
  final String? budgetCurrency;
  final int brokersNotified;
  final DateTime? createdAt;
  final Translated category;

  /// Null = all cities.
  final Translated? city;

  bool get canClose => status == 'open' || status == 'in_progress';

  factory SpecialRequest.fromJson(Map<String, dynamic> j) {
    final city = asMap(j['city']);
    return SpecialRequest(
      id: asString(j['id']) ?? '',
      status: asString(j['status']) ?? 'open',
      title: Translated.field(j, 'title'),
      description: Translated.field(j, 'description'),
      budget: asNum(j['budget']),
      budgetCurrency: asString(j['budget_currency']),
      brokersNotified: asInt(j['brokers_notified']) ?? 0,
      createdAt: DateTime.tryParse(asString(j['created_at']) ?? '')?.toLocal(),
      category: Translated.field(asMap(j['category']) ?? const {}, 'name'),
      city: city == null ? null : Translated.field(city, 'name'),
    );
  }
}

class SpecialRequestsRepository {
  SpecialRequestsRepository(this._api);
  final ApiClient _api;

  /// `GET /special-requests` — Laravel paginator (`data.data`), newest first.
  Future<List<SpecialRequest>> list() => _api.get(
    '/special-requests',
    query: {'per_page': 100},
    parse: (d) => asMapList(d is Map ? d['data'] : d).map(SpecialRequest.fromJson).toList(),
  );

  Future<SpecialRequest> show(String id) =>
      _api.get('/special-requests/${Uri.encodeComponent(id)}', parse: (d) => SpecialRequest.fromJson(asMap(d) ?? const {}));

  /// `POST /special-requests` → number of brokers notified.
  Future<int> create({
    required String categoryId,
    String? cityId,
    required String title,
    required String description,
    num? budget,
    String? budgetCurrency,
  }) => _api.post(
    '/special-requests',
    body: {
      'category_id': categoryId,
      'city_id': cityId,
      'title_en': title,
      'description_en': description,
      'budget': budget,
      'budget_currency': budget == null ? null : budgetCurrency,
    },
    parse: (d) => asInt(asMap(d)?['brokers_notified']) ?? 0,
  );

  Future<SpecialRequest> close(String id) =>
      _api.patch('/special-requests/${Uri.encodeComponent(id)}/close', parse: (d) => SpecialRequest.fromJson(asMap(d) ?? const {}));
}

final specialRequestsRepositoryProvider = Provider((ref) => SpecialRequestsRepository(ref.watch(apiClientProvider)));

final specialRequestsProvider = FutureProvider.autoDispose<List<SpecialRequest>>((ref) => ref.watch(specialRequestsRepositoryProvider).list());

final specialRequestProvider = FutureProvider.autoDispose.family<SpecialRequest, String>(
  (ref, id) => ref.watch(specialRequestsRepositoryProvider).show(id),
);
