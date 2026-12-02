import 'package:intl/intl.dart';

import '../i18n/locale_controller.dart';
import 'money_formatter.dart';

/// Dates follow the app language (month names, AM/PM) with Western digits.
class DateFormatter {
  DateFormatter._();

  static String _fmt(String pattern, DateTime dt) =>
      westernDigits(DateFormat(pattern, AppLanguage.code).format(dt.toLocal()));

  static String time(DateTime? dt) => dt == null ? '--' : _fmt('h:mm a', dt);

  static String date(DateTime? dt) => dt == null ? '--' : _fmt('d MMM yyyy', dt);

  static String dateTime(DateTime? dt) => dt == null ? '--' : _fmt('d MMM yyyy, h:mm a', dt);

  /// `2026-12-01` from the API → localized date; unparseable input is returned as-is.
  static String dateString(String? value) {
    if (value == null || value.isEmpty) return '--';
    final dt = DateTime.tryParse(value);
    return dt == null ? value : _fmt('d MMM yyyy', dt);
  }

  static String relative(DateTime? dt) {
    if (dt == null) return '--';
    final local = dt.toLocal();
    final diff = DateTime.now().difference(local);
    final l10n = AppLanguage.strings;
    if (diff.inSeconds < 60) return l10n.justNow;
    if (diff.inMinutes < 60) return l10n.minutesAgo(diff.inMinutes);
    if (diff.inHours < 24) return l10n.hoursAgo(diff.inHours);
    if (diff.inDays < 7) return l10n.daysAgo(diff.inDays);
    return date(local);
  }
}
