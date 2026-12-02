import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/config/site_controller.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';

/// `GET /{site}/categories/browse` row (API_CONTRACT §3).
class Category {
  const Category({
    required this.id,
    required this.name,
    required this.slug,
    this.imageUrl,
    this.productCount = 0,
    this.children = const [],
    this.type,
  });

  final String id;
  final Translated name;
  final String slug;
  final String? imageUrl;
  final int productCount;
  final List<Category> children;

  /// product | classified | travel.
  final String? type;

  /// Total products in this subtree (the server's `product_count` is per node).
  int get totalProducts => productCount + children.fold(0, (a, c) => a + c.totalProducts);

  factory Category.fromJson(Map<String, dynamic> j) => Category(
        id: asString(j['id']) ?? '',
        name: Translated.field(j, 'name'),
        slug: asString(j['slug']) ?? asString(j['id']) ?? '',
        imageUrl: asString(j['image_url']) ?? asString(j['icon']),
        productCount: asInt(j['product_count']) ?? 0,
        children: asMapList(j['children']).map(Category.fromJson).toList(),
        type: asString(j['type']),
      );
}

class CategoriesRepository {
  CategoriesRepository(this._api);
  final ApiClient _api;

  /// [scope] / [sort] = M1-11 sections and orderings (web `/category?scope=&sort=`);
  /// `all` / `default` send nothing.
  Future<List<Category>> browse({CategoryScope scope = CategoryScope.all, CategorySort sort = CategorySort.byDefault}) => _api.get(
        '/categories/browse',
        query: {
          if (scope != CategoryScope.all) 'scope': scope.api,
          if (sort != CategorySort.byDefault) 'sort': sort.api,
        },
        parse: (d) => asMapList(d).map(Category.fromJson).where((c) => c.name.isNotEmpty).toList(),
      );
}

/// M1-11 category sections. A category can be General, Global, Nawy Options
/// (the platform's own listings) or several of them; `all` = no filter.
enum CategoryScope {
  all('all'),
  nawyOptions('nawy_options'),
  general('general'),
  global('global');

  const CategoryScope(this.api);
  final String api;

  static CategoryScope parse(String? v) => values.firstWhere((s) => s.api == v, orElse: () => all);
}

/// M1-11 orderings; `byDefault` = the admin's manual order.
enum CategorySort {
  byDefault('default'),
  name('name'),
  newest('newest'),
  oldest('oldest');

  const CategorySort(this.api);
  final String api;

  static CategorySort parse(String? v) => values.firstWhere((s) => s.api == v, orElse: () => byDefault);
}

final categoriesRepositoryProvider = Provider((ref) => CategoriesRepository(ref.watch(apiClientProvider)));

final categoriesProvider = FutureProvider<List<Category>>((ref) {
  ref.watch(siteProvider.select((s) => s?.siteCode));
  ref.watch(localeProvider);
  return ref.watch(categoriesRepositoryProvider).browse();
});

/// Category tree for one section in one order (Categories tab tabs + sort, Nawy Options page).
final scopedCategoriesProvider = FutureProvider.autoDispose.family<List<Category>, (CategoryScope, CategorySort)>((ref, key) {
  ref.watch(siteProvider.select((s) => s?.siteCode));
  ref.watch(localeProvider);
  final (scope, sort) = key;
  return ref.watch(categoriesRepositoryProvider).browse(scope: scope, sort: sort);
});
