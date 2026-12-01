import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../api/api_provider.dart';
import '../config/site_controller.dart';
import '../utils/currency_registry.dart';
import '../utils/json.dart';

export '../utils/currency_registry.dart';

/// Loads `/currencies` once per site and feeds [CurrencyRegistry].
final currenciesProvider = FutureProvider<List<CurrencyInfo>>((ref) async {
  ref.watch(siteProvider.select((s) => s?.siteCode));
  final api = ref.watch(apiClientProvider);
  final rows = await api.get('/currencies', parse: (d) => asMapList(d).map(CurrencyInfo.fromJson).toList());
  CurrencyRegistry.register(rows);
  return rows;
});
