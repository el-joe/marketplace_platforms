import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/config/site_controller.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/utils/json.dart';
import '../../auth/providers/auth_controller.dart';
import 'pdp.dart';

class ReviewsPage {
  const ReviewsPage({required this.items, required this.page, required this.lastPage, required this.total, this.breakdown = const {}});
  final List<Review> items;
  final int page;
  final int lastPage;
  final int total;
  final Map<int, double> breakdown;
  bool get hasMore => page < lastPage;
}

class ProductRepository {
  ProductRepository(this._api);
  final ApiClient _api;

  /// [id] = `url_param` (or listing UUID / slug).
  Future<ProductDetail> detail(String id) => _api.get('/l/${Uri.encodeComponent(id)}', parse: ProductDetail.fromJson);

  /// M2-34 "Use my last measurements": `{attribute_id: value}` from the
  /// signed-in customer's earlier orders (empty when none).
  Future<Map<String, String>> lastMeasurements(String productId) => _api.get(
        '/products/${Uri.encodeComponent(productId)}/last-measurements',
        parse: (d) => {
          for (final e in (asMap(asMap(d)?['values']) ?? const {}).entries)
            if (e.value != null && '${e.value}'.isNotEmpty) e.key: '${e.value}',
        },
      );

  Future<ReviewsPage> reviews(String productSlug, {int page = 1}) async {
    final p = await _api.getPage('/products/${Uri.encodeComponent(productSlug)}/reviews', page: page, item: Review.fromJson);
    return ReviewsPage(
      items: p.items,
      page: p.currentPage,
      lastPage: p.lastPage,
      total: p.total,
      breakdown: ReviewsSummary.parseBreakdown(p.extra['rating_breakdown']),
    );
  }
}

final productRepositoryProvider = Provider((ref) => ProductRepository(ref.watch(apiClientProvider)));

/// PDP by identifier. Re-fetched on site/language/auth change (`is_wishlisted`).
final productDetailProvider = FutureProvider.autoDispose.family<ProductDetail, String>((ref, id) {
  ref.watch(siteProvider.select((s) => s?.siteCode));
  ref.watch(localeProvider);
  ref.watch(authProvider.select((s) => s.status));
  return ref.watch(productRepositoryProvider).detail(id);
});
