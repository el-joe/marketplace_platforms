import 'package:intl/intl.dart';

import '../i18n/locale_controller.dart';
import 'money_formatter.dart';

class DateFormatter {
  DateFormatter._();

  static String date(DateTime? dt) => dt == null ? '-' : westernDigits(DateFormat('d MMM yyyy', AppLanguage.code).format(dt.toLocal()));

  static String dateTime(DateTime? dt) =>
      dt == null ? '-' : westernDigits(DateFormat('d MMM yyyy, h:mm a', AppLanguage.code).format(dt.toLocal()));

  static DateTime? parse(String? value) => value == null ? null : DateTime.tryParse(value);

  static String relative(DateTime? dt) {
    if (dt == null) return '-';
    final diff = DateTime.now().difference(dt.toLocal());
    final l10n = AppLanguage.strings;
    if (diff.inSeconds < 60) return l10n.justNow;
    if (diff.inMinutes < 60) return l10n.minutesAgo(diff.inMinutes);
    if (diff.inHours < 24) return l10n.hoursAgo(diff.inHours);
    if (diff.inDays < 7) return l10n.daysAgo(diff.inDays);
    return date(dt);
  }
}
