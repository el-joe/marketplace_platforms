import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/config/app_prefs.dart';
import '../../../core/router/routes.dart';
import '../../../core/utils/json.dart';

/// Where a tracked short link lands (`GET /api/public/v1/links/resolve`).
class ShortLinkTarget {
  const ShortLinkTarget({required this.type, this.id, this.slug, this.path, this.tracked = false});

  /// `product` | `classified` | `classifieds` | `travel` | `seller` | `home`.
  final String type;
  final String? id;
  final String? slug;

  /// Storefront path, e.g. `/products/{slug}?ref=CODE`.
  final String? path;
  final bool tracked;

  factory ShortLinkTarget.fromJson(Map<String, dynamic> j) => ShortLinkTarget(
    type: asString(j['type']) ?? 'home',
    id: asString(j['id']),
    slug: asString(j['slug']),
    path: asString(j['path']),
    tracked: asBool(j['tracked']),
  );

  /// In-app location, and whether it is a tab (`go`) rather than a page.
  (String, bool) get location {
    final s = slug;
    final i = id;
    return switch (type) {
      'product' when s != null => (Routes.product(s), false),
      'classified' when s != null => (Routes.classified(s), false),
      'classifieds' => (Routes.classifieds, false),
      'travel' when s != null => (Routes.travelPackage(s), false),
      'seller' when i != null => (Routes.vendor(i), false),
      _ => (Routes.home, true),
    };
  }
}

class ShortLinkRepository {
  ShortLinkRepository(this._api, this._sessionId);
  final ApiClient _api;
  final String Function() _sessionId;

  /// Records the visit for this install's session id (the same id checkout and
  /// bookings send as `X-Session-Id`, so the sale/inquiry is attributed) and
  /// returns the target. Mirrors the web pages `/r`, `/s`, `/n`, `/c`.
  Future<ShortLinkTarget> resolve(String type, String code, {String? channel}) => _api.get(
    '/links/resolve',
    scope: ApiScope.public,
    query: {'type': type, 'code': code, 'session_id': _sessionId(), 'c': channel == 'qr' ? 'qr' : 'link'},
    parse: (d) => ShortLinkTarget.fromJson(asMap(d) ?? const {}),
  );
}

final shortLinkRepositoryProvider = Provider((ref) {
  final prefs = ref.watch(appPrefsProvider);
  return ShortLinkRepository(ref.watch(apiClientProvider), () => prefs.sessionId);
});
