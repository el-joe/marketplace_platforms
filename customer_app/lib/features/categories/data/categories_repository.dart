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
  });

  final String id;
  final Translated name;
  final String slug;
  final String? imageUrl;
  final int productCount;
  final List<Category> children;

  /// Total products in this subtree (the server's `product_count` is per node).
  int get totalProducts => productCount + children.fold(0, (a, c) => a + c.totalProducts);

  factory Category.fromJson(Map<String, dynamic> j) => Category(
        id: asString(j['id']) ?? '',
        name: Translated.field(j, 'name'),
        slug: asString(j['slug']) ?? asString(j['id']) ?? '',
        imageUrl: asString(j['image_url']) ?? asString(j['icon']),
        productCount: asInt(j['product_count']) ?? 0,
        children: asMapList(j['children']).map(Category.fromJson).toList(),
      );
}

class CategoriesRepository {
  CategoriesRepository(this._api);
  final ApiClient _api;

  Future<List<Category>> browse() =>
      _api.get('/categories/browse', parse: (d) => asMapList(d).map(Category.fromJson).where((c) => c.name.isNotEmpty).toList());
}

final categoriesRepositoryProvider = Provider((ref) => CategoriesRepository(ref.watch(apiClientProvider)));

final categoriesProvider = FutureProvider<List<Category>>((ref) {
  ref.watch(siteProvider.select((s) => s?.siteCode));
  ref.watch(localeProvider);
  return ref.watch(categoriesRepositoryProvider).browse();
});
