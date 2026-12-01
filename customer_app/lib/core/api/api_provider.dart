import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../auth/token_store.dart';
import '../config/app_info.dart';
import '../config/app_prefs.dart';
import '../config/env.dart';
import '../config/site_controller.dart';
import '../i18n/locale_controller.dart';
import 'api_client.dart';

/// Secure token storage. Overridden with [MemoryTokenStore] in tests.
final tokenStoreProvider = Provider<TokenStore>((ref) => SecureTokenStore());

/// Fires when a refresh is rejected; the auth controller listens and drops to guest.
final sessionExpiredSignal = NotifierProvider<_Counter, int>(_Counter.new);

class _Counter extends Notifier<int> {
  @override
  int build() => 0;
  void bump() => state++;
}

/// The single API client. Reads site and locale lazily on every request, so
/// switching country/language never rebuilds Dio.
final apiClientProvider = Provider<ApiClient>((ref) {
  final prefs = ref.read(appPrefsProvider);
  final client = ApiClient(
    apiBase: Env.apiBase,
    tokens: ref.read(tokenStoreProvider),
    site: () => currentSiteCode(ref.read(siteProvider)),
    locale: () => ref.read(localeProvider).languageCode,
    sessionId: () => prefs.sessionId,
    userAgent: ref.read(appInfoProvider).userAgent,
  );
  client.onSessionExpired = () => ref.read(sessionExpiredSignal.notifier).bump();
  return client;
});
