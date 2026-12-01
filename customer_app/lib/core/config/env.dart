/// Build-time environment, set with `--dart-define`.
///
/// ```
/// flutter run --dart-define=API_BASE=https://api.nawyweb.com --dart-define=DEFAULT_SITE=uae
/// ```
abstract final class Env {
  /// API host, without a trailing slash and without `/api/...`.
  static const String apiBase = String.fromEnvironment('API_BASE', defaultValue: 'https://api.nawyweb.com');

  /// Site code pre-selected on the first-run country picker.
  static const String defaultSite = String.fromEnvironment('DEFAULT_SITE', defaultValue: 'uae');

  /// Enables the fire-and-forget ad/block tracking POSTs (`/ads/impressions`,
  /// `/ads/clicks`, `/blocks/{id}/click`, `/banners/{id}/click`). These are
  /// writes, so they default OFF and are never sent to production unless this
  /// flag is set explicitly (PLAN §8). See docs/handoff/P5.md.
  static const bool adTracking = bool.fromEnvironment('AD_TRACKING', defaultValue: false);

  static bool get isProduction => apiBase.contains('api.nawyweb.com');

  /// Tracking POSTs go out only with `--dart-define=AD_TRACKING=true` AND a
  /// non-production `API_BASE` (e.g. the local backend). Never on production.
  static bool get trackingEnabled => adTracking && !isProduction;

  /// `https://api.nawyweb.com/api/customer/v1`
  static String get customerV1 => '$apiBase/api/customer/v1';

  /// `https://api.nawyweb.com/api/public/v1`
  static String get publicV1 => '$apiBase/api/public/v1';

  /// Local-backend only: the host the local `APP_URL` puts on `/storage` URLs
  /// (e.g. `http://admin.noon.loc`), which neither the browser nor the
  /// emulator can resolve. When set, [mediaUrl] rewrites it to [apiBase].
  /// Empty (the default) on every real build.
  static const String localMediaHost = String.fromEnvironment('LOCAL_MEDIA_HOST');

  /// Media URL as the device should fetch it (see [localMediaHost]).
  static String mediaUrl(String url) =>
      localMediaHost.isNotEmpty && !isProduction && url.startsWith(localMediaHost) ? apiBase + url.substring(localMediaHost.length) : url;

  /// Prefix for relative storage paths (e.g. `payment-gateways[].image`).
  static String get storageBase => '$apiBase/storage/';
}
