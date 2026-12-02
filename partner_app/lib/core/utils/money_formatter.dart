import 'package:intl/intl.dart';

import '../i18n/locale_controller.dart';

/// Money values from the Partner API are BIGINT base-currency (major) units —
/// never divide or multiply. Always display via this formatter so formatting
/// stays consistent app-wide.
///
/// Same convention as customer_app (`core/utils/money.dart`): Western digits
/// in both languages; English puts the ISO code first (`AED 1,250`), Arabic
/// puts the Arabic symbol last (`1,250 د.إ`). Whole amounts drop the fraction;
/// others use the currency's decimal places (2, or 3 for KWD/OMR/BHD/JOD).
class MoneyFormatter {
  MoneyFormatter._();

  static const Map<String, int> decimals = {'KWD': 3, 'OMR': 3, 'BHD': 3, 'JOD': 3};

  /// Arabic display symbol per ISO code; unknown codes fall back to the code.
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

  /// `1,250` / `1,250.50` — the amount only.
  static String amount(num? value, String? currency, {bool keepFraction = false}) {
    final n = value ?? 0;
    final places = decimals[currency?.toUpperCase()] ?? 2;
    final whole = n == n.roundToDouble();
    final digits = (whole && !keepFraction) ? 0 : places;
    return NumberFormat.decimalPatternDigits(locale: 'en_US', decimalDigits: digits).format(n);
  }

  /// Currency label for [lang] (defaults to the app language): `AED` / `د.إ`.
  static String label(String? currency, [String? lang]) {
    final code = (currency ?? '').toUpperCase();
    if ((lang ?? AppLanguage.code) == 'ar') return arabicSymbols[code] ?? code;
    return code;
  }

  /// `AED 1,250` (en) / `1,250 د.إ` (ar).
  static String format(num? value, String? currency, {String? lang, bool keepFraction = false}) {
    final language = lang ?? AppLanguage.code;
    final a = amount(value, currency, keepFraction: keepFraction);
    final l = label(currency, language);
    if (l.isEmpty) return a;
    return language == 'ar' ? '$a $l' : '$l $a';
  }

  /// Signed amount for ledgers: `+AED 50` / `-AED 50` (en), `+50 د.إ` (ar).
  static String formatSigned(num? value, String? currency, {String? lang}) {
    final n = value ?? 0;
    final sign = n > 0 ? '+' : (n < 0 ? '-' : '');
    return '$sign${format(n.abs(), currency, lang: lang)}';
  }

  /// `AED 1.2K` (en) / `1.2K د.إ` (ar).
  static String formatCompact(num? value, String? currency, {String? lang}) {
    final language = lang ?? AppLanguage.code;
    final a = NumberFormat.compact(locale: 'en_US').format(value ?? 0);
    final l = label(currency, language);
    if (l.isEmpty) return a;
    return language == 'ar' ? '$a $l' : '$l $a';
  }
}

/// Arabic-Indic / Persian digits → Western 0–9 (digits stay Western in
/// Arabic too, as in customer_app). Use on `intl` dates formatted with `ar`.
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
