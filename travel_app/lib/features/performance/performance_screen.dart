import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/json.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/state/date_range.dart';
import '../../shared/widgets/daily_bar_chart.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/info_row.dart';
import '../../shared/widgets/stat_card.dart';
import '../../shared/widgets/t_card.dart';
import '../reports/reports_repository.dart';

class PerformanceScreen extends ConsumerWidget {
  const PerformanceScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(performanceProvider);
    final l10n = context.l10n;
    Future<void> refresh() => ref.refresh(performanceProvider.future);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.performance), actions: const [DateRangeAction()]),
      body: async.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => ErrorView(error: e, onRetry: refresh),
        data: (d) {
          final avgValue = asMapList(d['avg_booking_value']);
          final overTime = asMapList(d['bookings_over_time']);
          final revenue = currencySeries(d['revenue_over_time']);
          final packages = asMapList(d['package_performance']);
          final response = d['avg_response_minutes'];
          return RefreshIndicator(
            onRefresh: refresh,
            child: ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.all(16),
              children: [
                PeriodLabel(from: d['date_from'], to: d['date_to']),
                GridView.count(
                  crossAxisCount: 2,
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  mainAxisSpacing: 10,
                  crossAxisSpacing: 10,
                  childAspectRatio: 1.6,
                  children: [
                    StatCard(label: l10n.totalBookings, value: '${asInt(d['total_bookings'])}', icon: Icons.book_online),
                    StatCard(
                      label: l10n.completedBookings,
                      value: '${asInt(d['completed_bookings'])}',
                      icon: Icons.check_circle_outline,
                      color: AppColors.success,
                    ),
                    StatCard(
                      label: l10n.cancellationRate,
                      value: '${asNum(d['cancellation_rate']) ?? 0}%',
                      icon: Icons.cancel_outlined,
                      color: AppColors.error,
                    ),
                    StatCard(label: l10n.inquiries, value: '${asInt(d['total_inquiries'])}', icon: Icons.mail_outline),
                    StatCard(
                      label: l10n.avgResponseTime,
                      value: response == null ? '-' : l10n.minutesShort(asInt(response)),
                      icon: Icons.timer_outlined,
                      color: AppColors.accent,
                    ),
                  ],
                ),
                if (avgValue.isNotEmpty) ...[
                  SectionTitle(l10n.avgBookingValue),
                  TCard(
                    child: Column(
                      children: [
                        for (final a in avgValue) ...[
                          InfoRow(label: l10n.avgBookingValue, value: MoneyFormatter.format(a['avg_value'], asStr(a['currency']))),
                          InfoRow(label: l10n.revenue, value: MoneyFormatter.format(a['total_revenue'], asStr(a['currency']))),
                        ],
                      ],
                    ),
                  ),
                ],
                if (overTime.isNotEmpty) ...[
                  SectionTitle(l10n.bookingsOverTime),
                  DailyBarChart(points: overTime),
                ],
                for (final e in revenue.entries) ...[
                  SectionTitle(l10n.dailyRevenue(e.key)),
                  DailyBarChart(points: e.value, color: AppColors.accent),
                ],
                if (packages.isNotEmpty) ...[
                  SectionTitle(l10n.packagePerformance),
                  for (final p in packages)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: TCard(
                        onTap: () => context.push('/packages/${p['package_id']}'),
                        child: Row(
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text('${p['title'] ?? '-'}', style: const TextStyle(fontWeight: FontWeight.w600)),
                                  Text(l10n.bookingsCount(asInt(p['bookings'])),
                                      style: const TextStyle(color: AppColors.textSecondary, fontSize: 12)),
                                ],
                              ),
                            ),
                            Text(MoneyFormatter.format(p['revenue'], asStr(p['currency'])),
                                style: const TextStyle(fontWeight: FontWeight.w600, color: AppColors.primary)),
                          ],
                        ),
                      ),
                    ),
                ],
              ],
            ),
          );
        },
      ),
    );
  }
}
