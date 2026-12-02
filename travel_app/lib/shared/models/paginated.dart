import '../../core/utils/json.dart';

/// One page of a list endpoint. The travel API is not uniform about where the
/// rows live (`data.items` via ApiResponse::paginated, or top-level
/// `campaigns` / `bookings` / `packages` / `transactions`), so callers pass
/// the rows and the `meta` map explicitly.
class Paginated<T> {
  const Paginated({required this.items, this.currentPage = 1, this.lastPage = 1, this.total = 0, this.extra = const {}});

  final List<T> items;
  final int currentPage;
  final int lastPage;
  final int total;

  /// Non-list parts of the response (stats, wallet, date range...).
  final Map<String, dynamic> extra;

  bool get hasMore => currentPage < lastPage;

  factory Paginated.parse(
    Object? rows,
    Object? meta,
    T Function(Map<String, dynamic>) fromJson, {
    Map<String, dynamic> extra = const {},
  }) {
    final list = asMapList(rows);
    final m = asMap(meta);
    return Paginated<T>(
      items: list.map(fromJson).toList(),
      currentPage: m['current_page'] == null ? 1 : asInt(m['current_page']),
      lastPage: m['last_page'] == null ? 1 : asInt(m['last_page']),
      total: m['total'] == null ? list.length : asInt(m['total']),
      extra: extra,
    );
  }
}
