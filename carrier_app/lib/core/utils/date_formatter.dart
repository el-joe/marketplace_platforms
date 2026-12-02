import 'package:intl/intl.dart';

import '../i18n/locale_controller.dart';
import 'money_formatter.dart' show westernDigits;

/// Dates in the app language ([AppLanguage.code]) with Western digits.
class DateFormatter {
  DateFormatter._();

  static String time(DateTime? dt) =>
      dt == null ? '--' : westernDigits(DateFormat.jm(AppLanguage.code).format(dt.toLocal()));

  static String date(DateTime? dt) =>
      dt == null ? '--' : westernDigits(DateFormat.yMMMd(AppLanguage.code).format(dt.toLocal()));

  static String dateTime(DateTime? dt) =>
      dt == null ? '--' : westernDigits(DateFormat.yMMMd(AppLanguage.code).add_jm().format(dt.toLocal()));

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
