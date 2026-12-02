import 'package:intl/intl.dart';

import '../i18n/locale_controller.dart';

/// Money values from the API are BIGINT base-currency units (already whole
/// currency units for this backend — never divide or multiply). Always
/// display via this formatter so formatting stays consistent app-wide.
///
/// Follows customer_app's `Money` convention: Western digits in both
/// languages; English puts the ISO code first (`AED 2,799`), Arabic puts the
/// Arabic symbol last (`2,799 د.إ`). Whole amounts drop the fraction; others
/// use the currency's decimal places (2, or 3 for KWD/OMR/BHD/JOD). The
/// language is the app language ([AppLanguage.code]); the currency is the
/// code the API sends with each report.
class MoneyFormatter {
  MoneyFormatter._();

  static const Map<String, int> _decimals = {'KWD': 3, 'OMR': 3, 'BHD': 3, 'JOD': 3};

  static const Map<String, String> _arabicSymbols = {
    'AED': 'د.إ',
    'SAR': 'ر.س',
    'EGP': 'ج.م',
    'KWD': 'د.ك',
    'OMR': 'ر.ع.',
    'BHD': 'د.ب',
    'QAR': 'ر.ق',
    'JOD': 'د.أ',
  };

  /// `2,799` / `2,799.50` — the amount only, no currency.
  static String amount(num amount, [String? currency]) {
    final places = _decimals[currency?.toUpperCase()] ?? 2;
    final digits = amount == amount.roundToDouble() ? 0 : places;
    return NumberFormat.decimalPatternDigits(locale: 'en_US', decimalDigits: digits).format(amount);
  }

  /// `AED` (en) / `د.إ` (ar); unknown codes fall back to the code.
  static String label(String? currency) {
    final code = (currency ?? '').toUpperCase();
    if (AppLanguage.code == 'ar') return _arabicSymbols[code] ?? code;
    return code;
  }

  /// `AED 2,799` (en) / `2,799 د.إ` (ar).
  static String format(num amount, String currency) => _withLabel(MoneyFormatter.amount(amount, currency), currency);

  /// Short form for KPI cards: `AED 12.5K` (en) / `12.5 ألف د.إ` (ar).
  static String formatCompact(num amount, String currency) {
    final compact = westernDigits(NumberFormat.compact(locale: AppLanguage.code).format(amount));
    return _withLabel(compact, currency);
  }

  static String _withLabel(String value, String currency) {
    final l = label(currency);
    if (l.isEmpty) return value;
    return AppLanguage.code == 'ar' ? '$value $l' : '$l $value';
  }
}

/// Arabic-Indic / Persian digits → Western 0–9 (digits stay Western in
/// Arabic too, as in customer_app). Use on `intl` output formatted with `ar`.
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
