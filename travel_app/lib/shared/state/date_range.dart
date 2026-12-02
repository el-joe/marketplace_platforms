import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/theme/app_theme.dart';

/// Period shared by finance / reports / performance. `null` = the API
/// default (last 30 days).
final dateRangeProvider = StateProvider<DateTimeRange?>((ref) => null);

Map<String, dynamic> dateRangeQuery(DateTimeRange? range) {
  if (range == null) return const {};
  final f = DateFormat('yyyy-MM-dd', 'en');
  return {'date_from': f.format(range.start), 'date_to': f.format(range.end)};
}

/// App-bar button that opens a date range picker.
class DateRangeAction extends ConsumerWidget {
  const DateRangeAction({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final range = ref.watch(dateRangeProvider);
    return IconButton(
      tooltip: context.l10n.selectPeriod,
      icon: Icon(Icons.date_range, color: range == null ? null : AppColors.primary),
      onPressed: () async {
        final now = DateTime.now();
        final picked = await showDateRangePicker(
          context: context,
          firstDate: DateTime(now.year - 5),
          lastDate: now,
          initialDateRange: range ?? DateTimeRange(start: now.subtract(const Duration(days: 29)), end: now),
        );
        if (picked != null) ref.read(dateRangeProvider.notifier).state = picked;
      },
    );
  }
}

/// `3 Nov 2026 → 2 Dec 2026` line from a response's `date_from` / `date_to`.
class PeriodLabel extends StatelessWidget {
  const PeriodLabel({super.key, required this.from, required this.to});

  final Object? from;
  final Object? to;

  @override
  Widget build(BuildContext context) {
    if (from == null || to == null) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          const Icon(Icons.calendar_today, size: 14, color: AppColors.textSecondary),
          const SizedBox(width: 6),
          Expanded(
            child: Text(
              '${DateFormatter.date(from)} ${context.arrow} ${DateFormatter.date(to)}',
              style: const TextStyle(color: AppColors.textSecondary, fontSize: 12),
            ),
          ),
        ],
      ),
    );
  }
}
