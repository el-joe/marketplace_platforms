import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/config/site_controller.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';
import '../../verticals/data/vertical_models.dart';
import '../../auth/providers/auth_controller.dart';
import 'page_builder.dart';

class HomeRepository {
  HomeRepository(this._api);
  final ApiClient _api;

  Future<HomeData> home() => _api.get('/home', parse: HomeData.fromJson);

  /// M2-02 `GET /{site}/featured-marketers` (rows without a slug or name are dropped, like the web).
  Future<List<Marketer>> featuredMarketers() => _api.get('/featured-marketers',
      parse: (d) => asMapList(d).map(Marketer.fromJson).where((m) => m.slug.isNotEmpty && m.name.isNotEmpty).toList());

  /// `GET /api/public/v1/{site}/active-popup` → `{popup: {...} | null}`.
  Future<FeaturedPopup?> activePopup() => _api.get('/${_api.site()}/active-popup',
      scope: ApiScope.public, parse: (d) => FeaturedPopup.parse(asMap(d)?['popup']));
}

/// Site-wide featured ad popup (web `ads/serious-featured-popup.tsx`).
class FeaturedPopup {
  const FeaturedPopup({
    required this.id,
    this.title = Translated.empty,
    this.body = Translated.empty,
    this.ctaLabel = Translated.empty,
    this.image = Translated.empty,
    this.ctaUrl,
  });

  final String id;
  final Translated title;
  final Translated body;
  final Translated ctaLabel;

  /// Mobile creative per language, falling back to the desktop one.
  final Translated image;

  /// Built server-side from the booked destination; `/products/{slug}` fallback.
  final String? ctaUrl;

  static FeaturedPopup? parse(Object? raw) {
    final j = asMap(raw);
    if (j == null) return null;
    String? s(String k) {
      final v = asString(j[k]);
      return v == null || v.isEmpty ? null : v;
    }

    final slug = s('product_slug');
    return FeaturedPopup(
      id: asString(j['id']) ?? '',
      title: Translated.field(j, 'title'),
      body: Translated.field(j, 'body'),
      ctaLabel: Translated.field(j, 'cta_label'),
      image: Translated(
        en: s('image_url_mobile') ?? s('image_url'),
        ar: s('image_url_mobile_ar') ?? s('image_url_mobile') ?? s('image_url_ar') ?? s('image_url'),
      ),
      ctaUrl: s('cta_url') ?? (slug == null ? null : '/products/$slug'),
    );
  }
}

final homeRepositoryProvider = Provider((ref) => HomeRepository(ref.watch(apiClientProvider)));

/// Home page builder. The audience (guest / authenticated) and site change the page.
final homeProvider = FutureProvider<HomeData>((ref) {
  ref.watch(siteProvider.select((s) => s?.siteCode));
  ref.watch(localeProvider);
  ref.watch(authProvider.select((s) => s.status));
  return ref.watch(homeRepositoryProvider).home();
});

final featuredMarketersProvider = FutureProvider<List<Marketer>>((ref) {
  ref.watch(siteProvider.select((s) => s?.siteCode));
  return ref.watch(homeRepositoryProvider).featuredMarketers();
});
