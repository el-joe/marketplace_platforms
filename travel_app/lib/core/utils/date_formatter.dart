import 'package:intl/intl.dart';

import '../i18n/locale_controller.dart';

/// Dates follow the app language; digits stay Western (customer_app rule).
class DateFormatter {
  DateFormatter._();

  /// ISO-8601 values carry their offset; raw DB timestamps
  /// (`2026-12-01 10:00:00`, notifications) are UTC (app.timezone).
  static DateTime? parse(Object? value) {
    if (value == null) return null;
    final s = '$value';
    final naiveDateTime = RegExp(r'^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(:\d{2}(\.\d+)?)?$');
    return DateTime.tryParse(naiveDateTime.hasMatch(s) ? '${s}Z' : s);
  }

  static String date(Object? value) {
    final dt = value is DateTime ? value : parse(value);
    return dt == null ? '-' : _western(DateFormat('d MMM yyyy', AppLanguage.code).format(dt.toLocal()));
  }

  static String dateTime(Object? value) {
    final dt = value is DateTime ? value : parse(value);
    return dt == null ? '-' : _western(DateFormat('d MMM yyyy, h:mm a', AppLanguage.code).format(dt.toLocal()));
  }

  /// `2026-12` → `Dec 2026`.
  static String month(Object? value) {
    final dt = parse('$value-01');
    return dt == null ? '${value ?? '-'}' : _western(DateFormat('MMM yyyy', AppLanguage.code).format(dt));
  }

  static String relative(Object? value) {
    final dt = value is DateTime ? value : parse(value);
    if (dt == null) return '-';
    final diff = DateTime.now().difference(dt.toLocal());
    final l10n = AppLanguage.strings;
    if (diff.inSeconds < 60) return l10n.justNow;
    if (diff.inMinutes < 60) return l10n.minutesAgo(diff.inMinutes);
    if (diff.inHours < 24) return l10n.hoursAgo(diff.inHours);
    if (diff.inDays < 7) return l10n.daysAgo(diff.inDays);
    return date(dt);
  }

  static String _western(String s) {
    const eastern = '٠١٢٣٤٥٦٧٨٩';
    final b = StringBuffer();
    for (final r in s.runes) {
      final ch = String.fromCharCode(r);
      final i = eastern.indexOf(ch);
      b.write(i >= 0 ? '$i' : ch);
    }
    return b.toString();
  }
}
