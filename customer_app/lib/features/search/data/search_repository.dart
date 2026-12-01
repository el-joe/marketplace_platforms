import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/config/app_prefs.dart';
import '../../../core/config/site_controller.dart';
import '../../../core/utils/brand_guard.dart';
import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';

/// `/search/suggestions?q=` (API_CONTRACT §4).
class SearchSuggestions {
  const SearchSuggestions({this.queries = const [], this.products = const [], this.categories = const []});

  final List<String> queries;
  final List<SuggestedProduct> products;
  final List<SuggestedCategory> categories;

  bool get isEmpty => queries.isEmpty && products.isEmpty && categories.isEmpty;

  factory SearchSuggestions.fromJson(Object? data) {
    final j = asMap(data) ?? const {};
    final queries = (j['queries'] is List ? j['queries'] as List : const [])
        .map((e) => '$e'.trim())
        .where((s) => s.isNotEmpty && !BrandGuard.isLeak(s))
        .toSet()
        .toList();
    return SearchSuggestions(
      queries: queries,
      products: asMapList(j['products']).map(SuggestedProduct.fromJson).where((p) => p.id.isNotEmpty && p.name.isNotEmpty).toList(),
      categories: asMapList(j['categories']).map(SuggestedCategory.fromJson).where((c) => c.name.isNotEmpty).toList(),
    );
  }
}

class SuggestedProduct {
  const SuggestedProduct({required this.id, required this.name, this.imageUrl, this.slug});

  /// Listing id (works with `GET /l/{id}`).
  final String id;
  final String name;
  final String? imageUrl;
  final String? slug;

  factory SuggestedProduct.fromJson(Map<String, dynamic> j) => SuggestedProduct(
        id: asString(j['id']) ?? '',
        name: asString(j['name']) ?? '',
        imageUrl: asString(j['primary_image']),
        slug: asString(j['slug']),
      );
}

class SuggestedCategory {
  const SuggestedCategory({required this.name, this.id, this.slug, this.link});
  final Translated name;

  /// Category UUID (`/search?category=` takes a uuid).
  final String? id;
  final String? slug;
  final String? link;

  factory SuggestedCategory.fromJson(Map<String, dynamic> j) => SuggestedCategory(
        name: Translated.field(j, 'name'),
        id: asString(j['id']),
        slug: asString(j['slug']),
        link: asString(j['link']),
      );
}

class SearchRepository {
  SearchRepository(this._api);
  final ApiClient _api;

  Future<List<String>> popular() => _api.get('/search/popular', parse: (d) {
        final list = asMap(d)?['keywords'];
        return cleanTrending(list is List ? list.map((e) => '$e').toList() : const []);
      });

  Future<SearchSuggestions> suggestions(String q) =>
      _api.get('/search/suggestions', query: {'q': q}, parse: SearchSuggestions.fromJson);

  /// `/search/popular` is raw customer input (it contains "test", "zzzzzzzz",
  /// "iph" and 80-char variant names today). Show short, real-looking terms only.
  static List<String> cleanTrending(List<String> raw) {
    final seen = <String>{};
    final out = <String>[];
    for (final s in raw) {
      final t = s.trim();
      final k = t.toLowerCase();
      if (t.length < 4 || t.length > 32) continue;
      if (RegExp(r'^(.)\1+$').hasMatch(k)) continue; // "zzzzzzzz"
      if (RegExp(r'^[a-z]+$').hasMatch(k) && !RegExp('[aeiouy]').hasMatch(k)) continue; // keyboard mash "zzqqxx"
      if (const {'test', 'testing', 'asdf', 'qwerty'}.contains(k)) continue;
      if (BrandGuard.isLeak(t)) continue;
      if (seen.add(k)) out.add(t);
    }
    return out.take(12).toList();
  }
}

final searchRepositoryProvider = Provider((ref) => SearchRepository(ref.watch(apiClientProvider)));

final popularSearchesProvider = FutureProvider<List<String>>((ref) {
  ref.watch(siteProvider.select((s) => s?.siteCode));
  return ref.watch(searchRepositoryProvider).popular();
});

/// Client-side recent searches (no API), newest first, max 10.
class RecentSearches extends Notifier<List<String>> {
  static const max = 10;

  @override
  List<String> build() => ref.read(appPrefsProvider).recentSearches;

  void add(String term) {
    final t = term.trim();
    if (t.isEmpty) return;
    final next = [t, ...state.where((s) => s.toLowerCase() != t.toLowerCase())].take(max).toList();
    state = next;
    ref.read(appPrefsProvider).setRecentSearches(next);
  }

  void remove(String term) {
    state = state.where((s) => s != term).toList();
    ref.read(appPrefsProvider).setRecentSearches(state);
  }

  void clear() {
    state = const [];
    ref.read(appPrefsProvider).setRecentSearches(const []);
  }
}

final recentSearchesProvider = NotifierProvider<RecentSearches, List<String>>(RecentSearches.new);
