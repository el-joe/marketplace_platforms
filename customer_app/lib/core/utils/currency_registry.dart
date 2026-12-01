import 'json.dart';

/// A row of `GET /{site}/currencies`.
class CurrencyInfo {
  const CurrencyInfo({
    required this.code,
    this.symbol,
    this.symbolType = 'text',
    this.symbolImageUrl,
    this.decimalPlaces = 2,
  });

  final String code;
  final String? symbol;

  /// `image` | `text`.
  final String symbolType;
  final String? symbolImageUrl;
  final int decimalPlaces;

  bool get usesImage => symbolType == 'image';

  factory CurrencyInfo.fromJson(Map<String, dynamic> j) => CurrencyInfo(
        code: (asString(j['code']) ?? '').toUpperCase(),
        symbol: asString(j['symbol']),
        symbolType: asString(j['symbol_type']) ?? 'text',
        symbolImageUrl: asString(j['symbol_image_url']),
        decimalPlaces: asInt(j['decimal_places']) ?? 2,
      );
}

/// Process-wide registry read by the price widgets (they are plain
/// StatelessWidgets, usable without a ProviderScope in tests).
///
/// Seeded with what production sends today (AED = image symbol, the UAE
/// dirham sign) so prices render correctly before `/currencies` answers;
/// [currenciesProvider] overwrites it with the live rows.
abstract final class CurrencyRegistry {
  static final Map<String, CurrencyInfo> _byCode = {
    'AED': const CurrencyInfo(code: 'AED', symbol: 'د.إ', symbolType: 'image'),
  };

  static CurrencyInfo? of(String? code) => code == null ? null : _byCode[code.toUpperCase()];

  static void register(Iterable<CurrencyInfo> rows) {
    for (final r in rows) {
      if (r.code.isNotEmpty) _byCode[r.code] = r;
    }
  }

  /// Bundled vector for image symbols we know (crisp, tintable, no CORS on web).
  static String? bundledSymbolAsset(String? code) =>
      (code ?? '').toUpperCase() == 'AED' ? 'assets/icons/currency_aed.svg' : null;
}

