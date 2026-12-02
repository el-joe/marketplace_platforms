import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/models/product_summary.dart';
import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';

/// `GET /vendors/{id}` → `data.vendor` (`VendorPageVendorResource`).
class SellerStore {
  const SellerStore({
    required this.id,
    required this.name,
    this.description = Translated.empty,
    this.specialization = Translated.empty,
    this.logoUrl,
    this.ratingAvg = 0,
    this.ratingCount = 0,
    this.positivePct,
    this.since,
    this.city = Translated.empty,
    this.country = Translated.empty,
  });

  final String id;
  final String name;
  final Translated description;
  final Translated specialization;
  final String? logoUrl;
  final double ratingAvg;
  final int ratingCount;
  final num? positivePct;
  final DateTime? since;
  final Translated city;
  final Translated country;

  factory SellerStore.fromJson(Map<String, dynamic> j) {
    final address = asMap(j['address']);
    return SellerStore(
      id: asString(j['id']) ?? '',
      name: asString(j['store_name']) ?? '',
      description: Translated(en: asString(j['store_description']), ar: asString(j['store_description_ar'])),
      specialization: Translated.field(j, 'specialization'),
      logoUrl: asString(j['logo_url']),
      ratingAvg: asDouble(j['store_rating_avg']) ?? 0,
      ratingCount: asInt(j['store_rating_count']) ?? 0,
      positivePct: asNum(j['positive_rating_pct']),
      since: DateTime.tryParse(asString(j['seller_since']) ?? ''),
      city: Translated.parse(address?['city']),
      country: Translated.parse(j['country']),
    );
  }
}

/// `GET /api/public/v1/sellers/{id}` (public seller profile): the numbers the
/// store page doesn't carry. Its text fields are English-only, so only the
/// numbers and the review list are read.
class SellerRatings {
  const SellerRatings({
    this.customersCount,
    this.asDescribedPct,
    this.totalRatings = 0,
    this.breakdown = const [],
    this.reviews = const [],
  });

  /// Distinct customers in the last 90 days (the API sends it formatted, e.g. "1.2K").
  final String? customersCount;
  final num? asDescribedPct;
  final int totalRatings;

  /// `(stars, percentage)` from 5 down to 1.
  final List<(int, int)> breakdown;
  final List<SellerReview> reviews;

  factory SellerRatings.fromJson(Map<String, dynamic> j) => SellerRatings(
        customersCount: asString(j['customers_count']),
        asDescribedPct: asNum(j['product_as_described_pct']),
        totalRatings: asInt(j['total_ratings_count']) ?? 0,
        breakdown: [
          for (final b in asMapList(j['rating_breakdown'])) (asInt(b['stars']) ?? 0, asInt(b['percentage']) ?? 0),
        ],
        reviews: asMapList(j['reviews']).map(SellerReview.fromJson).toList(),
      );
}

class SellerReview {
  const SellerReview({required this.id, required this.name, required this.rating, required this.comment, this.verified = false});

  final String id;

  /// Already masked by the API.
  final String name;
  final int rating;
  final String comment;
  final bool verified;

  factory SellerReview.fromJson(Map<String, dynamic> j) => SellerReview(
        id: asString(j['id']) ?? '',
        name: asString(j['reviewer_name']) ?? '',
        rating: asInt(j['rating']) ?? 0,
        comment: asString(j['comment']) ?? '',
        verified: asBool(j['is_verified_purchase']),
      );
}

/// One page of the store: the vendor block plus its active listings.
class SellerPage {
  const SellerPage({required this.store, required this.products});
  final SellerStore store;
  final Paginated<ProductSummary> products;
}

class SellerRepository {
  SellerRepository(this._api);
  final ApiClient _api;

  /// `GET /vendors/{id}` (public, site-scoped): vendor + `listings.{items,meta}`.
  Future<SellerPage> page(String id, {int page = 1}) => _api.get(
        '/vendors/${Uri.encodeComponent(id)}',
        query: {'page': page, 'per_page': 20},
        parse: (d) {
          final products = Paginated<ProductSummary>.fromJson(d, ProductSummary.fromJson);
          return SellerPage(store: SellerStore.fromJson(asMap(asMap(d)?['vendor']) ?? const {}), products: products);
        },
      );

  /// `GET /api/public/v1/sellers/{id}`.
  Future<SellerRatings> ratings(String id) => _api.get(
        '/sellers/${Uri.encodeComponent(id)}',
        scope: ApiScope.public,
        parse: (d) => SellerRatings.fromJson(asMap(d) ?? const {}),
      );
}

final sellerRepositoryProvider = Provider((ref) => SellerRepository(ref.watch(apiClientProvider)));

/// Ratings are extra: the page still shows without them.
final sellerRatingsProvider = FutureProvider.autoDispose.family<SellerRatings, String>((ref, id) => ref.watch(sellerRepositoryProvider).ratings(id));
