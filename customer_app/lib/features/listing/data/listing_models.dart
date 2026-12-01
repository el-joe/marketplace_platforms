import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/models/product_summary.dart';
import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';

/// `sort` enum shared by `/search` and `/products` (API_CONTRACT §4).
enum ListingSort {
  relevance('relevance'),
  priceAsc('price_asc'),
  priceDesc('price_desc'),
  rating('rating'),
  newest('newest'),
  bestSelling('best_selling');

  const ListingSort(this.api);
  final String api;

  static ListingSort fromApi(String? v) => values.firstWhere((s) => s.api == v, orElse: () => relevance);
}

/// Every filter the listing screen can send. Immutable; equality by value so
/// it can key providers and drive reloads.
@immutable
class ListingQuery {
  const ListingQuery({
    this.q,
    this.category,
    this.brand,
    this.sort = ListingSort.relevance,
    this.priceMin,
    this.priceMax,
    this.ratingMin,
    this.fulfillment,
    this.attributes = const {},
  });

  /// Search text → `GET /search?q=`; without it → `GET /products`.
  final String? q;

  /// Category slug or id.
  final String? category;
  final String? brand;
  final ListingSort sort;
  final num? priceMin;
  final num? priceMax;
  final int? ratingMin;

  /// `fbm` | `fbn` | `cross_dock`.
  final String? fulfillment;

  /// `attributes[code][]=value` (values are matched on `value_en` / `value_ar`).
  final Map<String, Set<String>> attributes;

  bool get isSearch => q != null && q!.trim().isNotEmpty;

  /// Number of active filters (the "Filter · N" chip). Sort is not a filter.
  int get filterCount =>
      (priceMin != null || priceMax != null ? 1 : 0) +
      (ratingMin != null ? 1 : 0) +
      (fulfillment != null ? 1 : 0) +
      attributes.values.where((v) => v.isNotEmpty).length;

  ListingQuery copyWith({
    ListingSort? sort,
    num? Function()? priceMin,
    num? Function()? priceMax,
    int? Function()? ratingMin,
    String? Function()? fulfillment,
    Map<String, Set<String>>? attributes,
  }) =>
      ListingQuery(
        q: q,
        category: category,
        brand: brand,
        sort: sort ?? this.sort,
        priceMin: priceMin != null ? priceMin() : this.priceMin,
        priceMax: priceMax != null ? priceMax() : this.priceMax,
        ratingMin: ratingMin != null ? ratingMin() : this.ratingMin,
        fulfillment: fulfillment != null ? fulfillment() : this.fulfillment,
        attributes: attributes ?? this.attributes,
      );

  ListingQuery clearFilters() => ListingQuery(q: q, category: category, brand: brand, sort: sort);

  /// Query parameters for the API (Dio encodes `attributes[code][]` lists).
  Map<String, dynamic> toParams() => {
        if (isSearch) 'q': q!.trim(),
        if (category != null && category!.isNotEmpty) 'category': category,
        if (brand != null && brand!.isNotEmpty) 'brand': brand,
        if (sort != ListingSort.relevance) 'sort': sort.api,
        if (priceMin != null) 'price_min': priceMin,
        if (priceMax != null) 'price_max': priceMax,
        if (ratingMin != null) 'rating_min': ratingMin,
        if (fulfillment != null) 'fulfillment_model': fulfillment,
        for (final e in attributes.entries)
          if (e.value.isNotEmpty) 'attributes[${e.key}][]': e.value.toList(),
      };

  @override
  bool operator ==(Object other) =>
      other is ListingQuery &&
      other.q == q &&
      other.category == category &&
      other.brand == brand &&
      other.sort == sort &&
      other.priceMin == priceMin &&
      other.priceMax == priceMax &&
      other.ratingMin == ratingMin &&
      other.fulfillment == fulfillment &&
      mapEquals(_flat(other.attributes), _flat(attributes));

  static Map<String, String> _flat(Map<String, Set<String>> m) =>
      {for (final e in m.entries) if (e.value.isNotEmpty) e.key: (e.value.toList()..sort()).join('|')};

  @override
  int get hashCode => Object.hash(q, category, brand, sort, priceMin, priceMax, ratingMin, fulfillment, Object.hashAllUnordered(_flat(attributes).entries.map((e) => '${e.key}=${e.value}')));
}

/// `facets` of a listing response.
class Facets {
  const Facets({this.priceMin, this.priceMax, this.attributes = const []});

  final num? priceMin;
  final num? priceMax;
  final List<FacetAttribute> attributes;

  bool get hasPriceRange => priceMin != null && priceMax != null && priceMax! > priceMin!;

  static const empty = Facets();

  factory Facets.fromJson(Object? v) {
    final j = asMap(v);
    if (j == null) return empty;
    final pr = asMap(j['price_range']);
    return Facets(
      priceMin: asNum(pr?['min']),
      priceMax: asNum(pr?['max']),
      attributes: asMapList(j['attributes']).map(FacetAttribute.fromJson).where((a) => a.values.isNotEmpty).toList(),
    );
  }
}

class FacetAttribute {
  const FacetAttribute({required this.code, required this.name, required this.type, required this.values});

  final String code;
  final Translated name;

  /// `color` | `select` | ...
  final String type;

  /// Only values that match at least one product (count > 0).
  final List<FacetValue> values;

  bool get isColor => type == 'color';

  factory FacetAttribute.fromJson(Map<String, dynamic> j) => FacetAttribute(
        code: asString(j['code']) ?? '',
        name: Translated.field(j, 'name'),
        type: asString(j['type']) ?? 'select',
        values: asMapList(j['values'])
            .map(FacetValue.fromJson)
            .where((v) => v.apiValue.isNotEmpty && (v.count == null || v.count! > 0))
            .toList(),
      );
}

class FacetValue {
  const FacetValue({required this.label, required this.apiValue, this.colorHex, this.count});

  final Translated label;

  /// What the filter sends: the English value (the API matches `value_en` / `value_ar`).
  final String apiValue;
  final String? colorHex;
  final int? count;

  factory FacetValue.fromJson(Map<String, dynamic> j) {
    final label = Translated.field(j, 'value');
    return FacetValue(
      label: label,
      apiValue: label.en ?? label.ar ?? '',
      colorHex: asString(j['color_hex']),
      count: asInt(j['count']),
    );
  }
}

/// One page of a listing response.
class ListingPage {
  const ListingPage({
    required this.items,
    required this.page,
    required this.lastPage,
    required this.total,
    this.facets = Facets.empty,
    this.categoryName = Translated.empty,
  });

  final List<ProductSummary> items;
  final int page;
  final int lastPage;
  final int total;
  final Facets facets;

  /// `/products` → `category.name` (the listing title).
  final Translated categoryName;

  bool get hasMore => page < lastPage;

  factory ListingPage.fromPaginated(Paginated<ProductSummary> p) => ListingPage(
        items: p.items.where((e) => e.listingId.isNotEmpty).toList(),
        page: p.currentPage,
        lastPage: p.lastPage,
        total: p.total,
        facets: Facets.fromJson(p.extra['facets']),
        categoryName: Translated.field(asMap(p.extra['category']) ?? const {}, 'name'),
      );
}

class ListingRepository {
  ListingRepository(this._api);
  final ApiClient _api;

  static const perPage = 20;

  Future<ListingPage> fetch(ListingQuery query, {int page = 1}) async {
    final p = await _api.getPage(
      query.isSearch ? '/search' : '/products',
      query: query.toParams(),
      page: page,
      perPage: perPage,
      item: ProductSummary.fromJson,
    );
    return ListingPage.fromPaginated(p);
  }

  /// One large page (max per_page 100) for client-side aggregation (Deals tab).
  Future<ListingPage> fetchMany(ListingQuery query) async {
    final p = await _api.getPage(
      query.isSearch ? '/search' : '/products',
      query: query.toParams(),
      perPage: 100,
      item: ProductSummary.fromJson,
    );
    return ListingPage.fromPaginated(p);
  }
}

final listingRepositoryProvider = Provider((ref) => ListingRepository(ref.watch(apiClientProvider)));
