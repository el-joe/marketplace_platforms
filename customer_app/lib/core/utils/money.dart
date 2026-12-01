import 'package:intl/intl.dart';

import 'currency_registry.dart';
import 'json.dart';

/// Money is always in **major units** (API_CONTRACT header). Never multiply or divide.
///
/// Display rules (DESIGN.md §2.3): Western digits in both languages; EN puts
/// the code first (`AED 2,799`), AR puts the Arabic symbol last (`2,799 د.إ`).
/// Whole amounts drop the fraction (`2,799`); others use the currency's
/// decimal places (`2,799.50`, KWD/OMR/BHD `12.500`).
abstract final class Money {
  /// Decimal places per ISO code (`/currencies` → `decimal_places`).
  static const Map<String, int> decimals = {'KWD': 3, 'OMR': 3, 'BHD': 3, 'JOD': 3};

  /// Arabic display symbol per code. Unknown codes fall back to the code.
  static const Map<String, String> arabicSymbols = {
    'AED': 'د.إ',
    'SAR': 'ر.س',
    'EGP': 'ج.م',
    'KWD': 'د.ك',
    'OMR': 'ر.ع.',
    'BHD': 'د.ب',
    'QAR': 'ر.ق',
    'JOD': 'د.أ',
  };

  /// `2,799` / `2,799.50` — the amount only.
  static String amount(Object? value, String? currency, {bool keepFraction = false}) {
    final n = asNum(value) ?? 0;
    final places = CurrencyRegistry.of(currency)?.decimalPlaces ?? decimals[currency?.toUpperCase()] ?? 2;
    final whole = n == n.roundToDouble();
    final digits = (whole && !keepFraction) ? 0 : places;
    final f = NumberFormat.decimalPatternDigits(locale: 'en_US', decimalDigits: digits);
    return f.format(n);
  }

  /// The currency label for [lang]: `AED` (en) or `د.إ` (ar).
  static String label(String? currency, String lang) {
    final code = (currency ?? '').toUpperCase();
    if (lang == 'ar') return arabicSymbols[code] ?? code;
    return code;
  }

  /// `AED 2,799` (en) / `2,799 د.إ` (ar).
  static String format(Object? value, String? currency, {String lang = 'en', bool keepFraction = false}) {
    final a = amount(value, currency, keepFraction: keepFraction);
    final l = label(currency, lang);
    if (l.isEmpty) return a;
    return lang == 'ar' ? '$a $l' : '$l $a';
  }

  /// Discount % = round((1 - price / compareAt) * 100) when compareAt > price.
  static int? discountPct(Object? price, Object? compareAt) {
    final p = asNum(price);
    final c = asNum(compareAt);
    if (p == null || c == null || c <= 0 || c <= p) return null;
    final pct = ((1 - p / c) * 100).round();
    return pct > 0 ? pct : null;
  }

  /// Compact count for ratings: 950 → `950`, 53900 → `53.9K`.
  static String compactCount(int n) {
    if (n < 1000) return '$n';
    return NumberFormat.compact(locale: 'en_US').format(n);
  }
}

/// Arabic-Indic / Persian digits → Western 0–9 (DESIGN §2.3: digits stay
/// Western in Arabic too). Use on `intl` dates formatted with `ar`.
String westernDigits(String s) {
  const eastern = '٠١٢٣٤٥٦٧٨٩';
  const persian = '۰۱۲۳۴۵۶۷۸۹';
  final b = StringBuffer();
  for (final r in s.runes) {
    final ch = String.fromCharCode(r);
    final i = eastern.indexOf(ch);
    final j = persian.indexOf(ch);
    b.write(i >= 0 ? '$i' : (j >= 0 ? '$j' : ch));
  }
  return b.toString();
}
