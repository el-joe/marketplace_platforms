import 'package:intl/intl.dart';

import '../i18n/locale_controller.dart';
import 'json.dart';

/// Money is in **major units** (never multiply/divide), formatted like
/// customer_app's `Money`: Western digits in both languages; EN puts the code
/// first (`AED 2,799`), AR puts the Arabic symbol last (`2,799 د.إ`). Whole
/// amounts drop the fraction; others use the currency's decimal places.
class MoneyFormatter {
  MoneyFormatter._();

  static const Map<String, int> decimals = {'KWD': 3, 'OMR': 3, 'BHD': 3, 'JOD': 3};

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

  static String amount(Object? value, String? currency) {
    final n = asNum(value) ?? 0;
    final places = decimals[currency?.toUpperCase()] ?? 2;
    final whole = n == n.roundToDouble();
    return NumberFormat.decimalPatternDigits(locale: 'en_US', decimalDigits: whole ? 0 : places).format(n);
  }

  static String label(String? currency, String lang) {
    final code = (currency ?? '').toUpperCase();
    if (lang == 'ar') return arabicSymbols[code] ?? code;
    return code;
  }

  /// `AED 2,799` (en) / `2,799 د.إ` (ar). [lang] defaults to the app language.
  static String format(Object? value, String? currency, {String? lang}) {
    final l = lang ?? AppLanguage.code;
    final a = amount(value, currency);
    final c = label(currency, l);
    if (c.isEmpty) return a;
    return l == 'ar' ? '$a $c' : '$c $a';
  }

  /// `AED 53.8K` / `53.8K د.إ`.
  static String compact(Object? value, String? currency, {String? lang}) {
    final l = lang ?? AppLanguage.code;
    final a = NumberFormat.compact(locale: 'en_US').format(asNum(value) ?? 0);
    final c = label(currency, l);
    if (c.isEmpty) return a;
    return l == 'ar' ? '$a $c' : '$c $a';
  }
}
