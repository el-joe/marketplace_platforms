import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/models/product_summary.dart';
import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';
import '../../auth/providers/auth_controller.dart';

/// `GET /wishlist/groups` row.
class WishlistGroup {
  const WishlistGroup({required this.id, required this.name, this.isDefault = false, this.itemsCount = 0});
  final String id;
  final String name;
  final bool isDefault;
  final int itemsCount;

  factory WishlistGroup.fromJson(Map<String, dynamic> j) => WishlistGroup(
        id: asString(j['id']) ?? '',
        name: asString(j['name']) ?? '',
        isDefault: asBool(j['is_default']),
        itemsCount: asInt(j['items_count']) ?? 0,
      );
}

/// An item of `GET /wishlist/groups/{id}` (`{id, added_at, type, listing_type, listing}`).
class WishlistEntry {
  const WishlistEntry({required this.itemId, required this.product});

  /// Wishlist item id (for DELETE / move), not the listing id.
  final String itemId;
  final ProductSummary product;

  static WishlistEntry? tryParse(Map<String, dynamic> j) {
    final listing = asMap(j['listing']);
    if (listing == null || asString(j['type']) == 'classified') return null;
    final type = switch (asString(j['listing_type'])) {
      'admin_listing' => 'admin',
      'marketer_listing' => 'marketer',
      _ => 'vendor',
    };
    final product = asMap(listing['product']) ?? const {};
    // The wishlist listing resources nest the product name; fold it into the card shape.
    var name = Translated.firstOf(listing, ['name', 'variant_name', 'product_name']);
    if (name.isEmpty) name = Translated.field(product, 'name');
    final card = ProductSummary.fromJson({
      ...listing,
      'listing_type': type,
      'name': {'en': name.en, 'ar': name.ar},
      'is_wishlisted': true,
      'product_id': listing['product_id'] ?? product['id'],
      'product_slug': listing['product_slug'] ?? product['slug'],
    });
    if (card.listingId.isEmpty) return null;
    return WishlistEntry(itemId: asString(j['id']) ?? '', product: card);
  }
}

class WishlistGroupPage {
  const WishlistGroupPage({required this.items, required this.page, required this.lastPage});
  final List<WishlistEntry> items;
  final int page;
  final int lastPage;
  bool get hasMore => page < lastPage;
}

/// Wishlist calls (JWT). Writes: verify only against the local backend (PLAN §8).
class WishlistRepository {
  WishlistRepository(this._api);
  final ApiClient _api;

  Future<List<WishlistGroup>> groups() =>
      _api.get('/wishlist/groups', parse: (d) => asMapList(d).map(WishlistGroup.fromJson).where((g) => g.id.isNotEmpty).toList());

  Future<WishlistGroupPage> group(String id, {int page = 1}) => _api.get('/wishlist/groups/$id', query: {'page': page}, parse: (d) {
        final j = asMap(d) ?? const {};
        final pg = asMap(asMap(j['meta'])?['pagination']) ?? asMap(j['meta']) ?? const {};
        return WishlistGroupPage(
          items: asMapList(j['items']).map(WishlistEntry.tryParse).whereType<WishlistEntry>().toList(),
          page: asInt(pg['current_page']) ?? 1,
          lastPage: asInt(pg['last_page']) ?? 1,
        );
      });

  Future<WishlistGroup> createGroup(String name) =>
      _api.post('/wishlist/groups', body: {'name': name}, parse: (d) => WishlistGroup.fromJson(asMap(asMap(d)?['group']) ?? asMap(d) ?? const {}));

  /// Adds a product listing. Admin listings are not supported in main mode (G16).
  Future<void> add(ProductSummary p, {String? groupId}) => _api.post<void>('/wishlist/items',
      body: {
        'listing_id': p.listingId,
        'product_variant_id': ?p.variantId,
        if (p.listingType == 'marketer') 'item_type': 'marketer',
        'group_id': ?groupId,
      },
      parse: (_) {});

  Future<void> removeItem(String itemId) => _api.delete<void>('/wishlist/items/$itemId', parse: (_) {});

  /// Wishlist item ids holding [listingId] (from `/wishlist/check`).
  Future<List<String>> itemIdsFor(String listingId) => _api.get('/wishlist/check', query: {'listing_id': listingId}, parse: (d) {
        return asMapList(asMap(d)?['groups']).map((g) => asString(g['item_id'])).whereType<String>().toList();
      });

  /// Removes [listingId] from every list.
  Future<void> removeListing(String listingId) async {
    for (final id in await itemIdsFor(listingId)) {
      await removeItem(id);
    }
  }
}

final wishlistRepositoryProvider = Provider((ref) => WishlistRepository(ref.watch(apiClientProvider)));

/// Optimistic heart state: listing id → wishlisted, overriding what cards
/// were loaded with. Cleared on logout.
class WishlistOverrides extends Notifier<Map<String, bool>> {
  @override
  Map<String, bool> build() {
    ref.watch(authProvider.select((s) => s.status));
    return const {};
  }

  void set(String listingId, bool value) => state = {...state, listingId: value};
}

final wishlistOverridesProvider = NotifierProvider<WishlistOverrides, Map<String, bool>>(WishlistOverrides.new);

final wishlistGroupsProvider = FutureProvider.autoDispose<List<WishlistGroup>>((ref) {
  ref.watch(authProvider.select((s) => s.status));
  return ref.watch(wishlistRepositoryProvider).groups();
});
