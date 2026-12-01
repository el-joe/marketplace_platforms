import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../config/app_prefs.dart';
import '../config/env.dart';
import 'api_client.dart';
import 'api_provider.dart';

/// Fire-and-forget analytics for the page builder and sponsored products
/// (API_CONTRACT §2: `/ads/impressions`, `/ads/clicks`, `/blocks/{id}/click`,
/// `/banners/{id}/click`).
///
/// These are **writes**, so nothing is sent unless [enabled] — by default
/// `Env.trackingEnabled` (`--dart-define=AD_TRACKING=true` against a
/// non-production `API_BASE`). On production the calls are no-ops. Failures
/// are swallowed: tracking never affects the UI.
class AdTracker {
  AdTracker(this._api, this._sessionId, {bool? enabled}) : enabled = enabled ?? Env.trackingEnabled;

  final ApiClient _api;
  final String Function() _sessionId;
  final bool enabled;

  final Set<String> _seen = {};
  final List<Map<String, String>> _pending = [];
  Timer? _flush;

  /// Number of calls actually sent (for tests).
  int sent = 0;

  /// Queues a sponsored impression once per ad id per app session (batched ~1 s).
  void impression(String? adId, String? sig) {
    if (!enabled || adId == null || sig == null || !_seen.add(adId)) return;
    _pending.add({'id': adId, 'sig': sig});
    _flush ??= Timer(const Duration(seconds: 1), flush);
  }

  void flush() {
    _flush?.cancel();
    _flush = null;
    if (_pending.isEmpty) return;
    final items = List.of(_pending);
    _pending.clear();
    _post('/ads/impressions', {'items': items, 'session_id': _sessionId()});
  }

  void adClick(String? adId, String? sig) {
    if (!enabled || adId == null || sig == null) return;
    _post('/ads/clicks', {'id': adId, 'sig': sig, 'session_id': _sessionId()});
  }

  /// `click_target_type`: product | category | url | cta.
  void blockClick(String? blockId, {required String target, required String targetType}) {
    if (!enabled || blockId == null) return;
    _post('/blocks/$blockId/click', {
      'click_target': target,
      'click_target_type': targetType,
      'session_id': _sessionId(),
      'device_type': 'app',
    });
  }

  void bannerClick(String? bannerId) {
    if (!enabled || bannerId == null) return;
    _post('/banners/$bannerId/click', const {});
  }

  void _post(String path, Map<String, Object?> body) {
    sent++;
    _api.post<void>(path, body: body, parse: (_) {}).catchError((Object _) {});
  }
}

final adTrackerProvider = Provider<AdTracker>((ref) {
  final prefs = ref.read(appPrefsProvider);
  return AdTracker(ref.read(apiClientProvider), () => prefs.sessionId);
});
