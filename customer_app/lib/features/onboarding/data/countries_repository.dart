import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/models/country.dart';
import '../../../core/utils/json.dart';

class CountriesRepository {
  CountriesRepository(this._api);

  final ApiClient _api;

  /// `GET /v1/countries` → launched countries, in the Figma order.
  Future<List<Country>> countries() => _api.get(
        '/countries',
        scope: ApiScope.global,
        parse: (d) => Country.sorted(asMapList(d).map(Country.fromJson).where((c) => c.siteCode.isNotEmpty).toList()),
      );
}

final countriesRepositoryProvider = Provider((ref) => CountriesRepository(ref.watch(apiClientProvider)));

final countriesProvider = FutureProvider<List<Country>>((ref) => ref.watch(countriesRepositoryProvider).countries());
