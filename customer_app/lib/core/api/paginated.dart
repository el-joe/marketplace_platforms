/// `data.items` + `data.meta.{current_page,last_page,per_page,total}`
/// (API_CONTRACT §0.3). Travel/classifieds nest it under `data.listings`;
/// `/streams` returns a plain array — both are handled by [Paginated.fromJson].
class Paginated<T> {
  const Paginated({
    required this.items,
    required this.currentPage,
    required this.lastPage,
    required this.perPage,
    required this.total,
    this.extra = const {},
  });

  final List<T> items;
  final int currentPage;
  final int lastPage;
  final int perPage;
  final int total;

  /// Sibling keys of `items`/`meta` (e.g. `facets`, `category`, `page_builder`).
  final Map<String, dynamic> extra;

  bool get hasMore => currentPage < lastPage;
  int get nextPage => currentPage + 1;

  static Paginated<T> empty<T>() =>
      Paginated<T>(items: const [], currentPage: 1, lastPage: 1, perPage: 0, total: 0);

  factory Paginated.fromJson(Object? data, T Function(Map<String, dynamic> json) parseItem) {
    if (data is List) {
      final items = data.whereType<Map>().map((e) => parseItem(e.cast<String, dynamic>())).toList();
      return Paginated(items: items, currentPage: 1, lastPage: 1, perPage: items.length, total: items.length);
    }
    if (data is! Map) return empty<T>();
    var map = data.cast<String, dynamic>();
    if (map['items'] == null && map['listings'] is Map) {
      final extra = Map<String, dynamic>.of(map)..remove('listings');
      final inner = Paginated.fromJson(map['listings'], parseItem);
      return Paginated(
        items: inner.items,
        currentPage: inner.currentPage,
        lastPage: inner.lastPage,
        perPage: inner.perPage,
        total: inner.total,
        extra: extra,
      );
    }
    final rawItems = map['items'] is List ? map['items'] as List : const [];
    final items = rawItems.whereType<Map>().map((e) => parseItem(e.cast<String, dynamic>())).toList();
    final meta = map['meta'] is Map ? (map['meta'] as Map).cast<String, dynamic>() : const <String, dynamic>{};
    int asInt(Object? v, int d) => v is int ? v : (v is num ? v.toInt() : int.tryParse('$v') ?? d);
    final extra = Map<String, dynamic>.of(map)
      ..remove('items')
      ..remove('meta');
    return Paginated(
      items: items,
      currentPage: asInt(meta['current_page'], 1),
      lastPage: asInt(meta['last_page'], 1),
      perPage: asInt(meta['per_page'], items.length),
      total: asInt(meta['total'], items.length),
      extra: extra,
    );
  }
}
