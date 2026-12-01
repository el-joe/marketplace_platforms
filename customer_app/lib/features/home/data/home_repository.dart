import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/config/site_controller.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../auth/providers/auth_controller.dart';
import 'page_builder.dart';

class HomeRepository {
  HomeRepository(this._api);
  final ApiClient _api;

  Future<HomeData> home() => _api.get('/home', parse: HomeData.fromJson);
}

final homeRepositoryProvider = Provider((ref) => HomeRepository(ref.watch(apiClientProvider)));

/// Home page builder. The audience (guest / authenticated) and site change the page.
final homeProvider = FutureProvider<HomeData>((ref) {
  ref.watch(siteProvider.select((s) => s?.siteCode));
  ref.watch(localeProvider);
  ref.watch(authProvider.select((s) => s.status));
  return ref.watch(homeRepositoryProvider).home();
});
