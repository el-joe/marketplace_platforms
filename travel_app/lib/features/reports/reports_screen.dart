import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/i18n/status_labels.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/json.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/state/date_range.dart';
import '../../shared/widgets/daily_bar_chart.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/info_row.dart';
import '../../shared/widgets/paged_list_view.dart';
import '../../shared/widgets/stat_card.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/widgets/t_card.dart';
import 'reports_repository.dart';

class ReportsScreen extends StatelessWidget {
  const ReportsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return DefaultTabController(
      length: 3,
      child: Scaffold(
        appBar: AppBar(
          title: Text(l10n.reports),
          actions: const [DateRangeAction()],
          bottom: TabBar(tabs: [Tab(text: l10n.revenue), Tab(text: l10n.navBookings), Tab(text: l10n.navPackages)]),
        ),
        body: const TabBarView(children: [_RevenueReport(), _BookingsReport(), _PackagesReport()]),
      ),
    );
  }
}

class _RevenueReport extends ConsumerWidget {
  const _RevenueReport();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(revenueReportProvider);
    final l10n = context.l10n;
    Future<void> refresh() => ref.refresh(revenueReportProvider.future);

    return async.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (e, _) => ErrorView(error: e, onRetry: refresh),
      data: (data) {
        final byCurrency = asMapList(data['revenue_by_currency']);
        final daily = currencySeries(data['daily_revenue']);
        final monthly = asMapList(data['monthly_breakdown']);
        return RefreshIndicator(
          onRefresh: refresh,
          child: ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(16),
            children: [
              PeriodLabel(from: data['date_from'], to: data['date_to']),
              if (byCurrency.isEmpty)
                TCard(child: Text(l10n.noCompletedRevenue, style: const TextStyle(color: AppColors.textSecondary)))
              else
                for (final r in byCurrency)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: TCard(
                      child: Column(
                        children: [
                          InfoRow(label: l10n.revenue, value: MoneyFormatter.format(r['revenue'], asStr(r['currency']))),
                          InfoRow(label: l10n.commission, value: MoneyFormatter.format(r['commission'], asStr(r['currency']))),
                          InfoRow(
                            label: l10n.net,
                            value: MoneyFormatter.format(r['net'], asStr(r['currency'])),
                            valueColor: AppColors.success,
                          ),
                        ],
                      ),
                    ),
                  ),
              for (final e in daily.entries) ...[
                SectionTitle(l10n.dailyRevenue(e.key)),
                DailyBarChart(points: e.value, color: AppColors.accent),
              ],
              if (monthly.isNotEmpty) ...[
                SectionTitle(l10n.monthlyBreakdown),
                for (final m in monthly)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: TCard(
                      child: Column(
                        children: [
                          InfoRow(label: DateFormatter.month(m['month']), value: l10n.bookingsCount(asInt(m['bookings_count']))),
                          InfoRow(label: l10n.revenue, value: MoneyFormatter.format(m['revenue'], asStr(m['currency']))),
                          InfoRow(
                            label: l10n.net,
                            value: MoneyFormatter.format(m['net'], asStr(m['currency'])),
                            valueColor: AppColors.success,
                          ),
                        ],
                      ),
                    ),
                  ),
              ],
            ],
          ),
        );
      },
    );
  }
}

class _BookingsReport extends ConsumerWidget {
  const _BookingsReport();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(bookingsReportProvider);
    final l10n = context.l10n;
    Future<void> refresh() => ref.refresh(bookingsReportProvider.future);

    return async.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (e, _) => ErrorView(error: e, onRetry: refresh),
      data: (data) {
        final s = asMap(data['summary']);
        final byStatus = asMap(data['by_status']);
        final daily = asMapList(data['daily_bookings']);
        final byPackage = asMapList(data['by_package']);
        return RefreshIndicator(
          onRefresh: refresh,
          child: ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(16),
            children: [
              PeriodLabel(from: data['date_from'], to: data['date_to']),
              GridView.count(
                crossAxisCount: 3,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                mainAxisSpacing: 8,
                crossAxisSpacing: 8,
                childAspectRatio: 1.1,
                children: [
                  StatCard(label: l10n.total, value: '${asInt(s['total'])}'),
                  StatCard(label: l10n.statusPendingDocuments, value: '${asInt(s['pending'])}', color: AppColors.warning),
                  StatCard(label: l10n.statusConfirmed, value: '${asInt(s['confirmed'])}'),
                  StatCard(label: l10n.statusCompleted, value: '${asInt(s['completed'])}', color: AppColors.success),
                  StatCard(label: l10n.statusCancelled, value: '${asInt(s['cancelled'])}', color: AppColors.error),
                ],
              ),
              if (byStatus.isNotEmpty) ...[
                SectionTitle(l10n.byStatus),
                TCard(
                  child: Column(
                    children: [
                      for (final e in byStatus.entries) InfoRow(label: statusLabel(l10n, e.key), value: '${asInt(e.value)}'),
                    ],
                  ),
                ),
              ],
              if (daily.isNotEmpty) ...[
                SectionTitle(l10n.bookingsOverTime),
                DailyBarChart(points: daily),
              ],
              if (byPackage.isNotEmpty) ...[
                SectionTitle(l10n.topPackages),
                TCard(
                  child: Column(
                    children: [
                      for (final p in byPackage)
                        InfoRow(label: '${p['title'] ?? '-'}', value: l10n.bookingsCount(asInt(p['bookings_count']))),
                    ],
                  ),
                ),
              ],
            ],
          ),
        );
      },
    );
  }
}

class _PackagesReport extends ConsumerWidget {
  const _PackagesReport();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = ref.watch(packagesReportProvider);
    final l10n = context.l10n;
    return PagedListView<Map<String, dynamic>>(
      state: state,
      notifier: ref.read(packagesReportProvider.notifier),
      emptyMessage: l10n.noPackages,
      emptyIcon: Icons.flight_takeoff,
      itemBuilder: (context, p) => TCard(
        onTap: () => context.push('/packages/${p['id']}'),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(child: Text('${p['title'] ?? '-'}', style: const TextStyle(fontWeight: FontWeight.bold))),
                if (p['status'] != null) StatusChip(status: '${p['status']}', type: StatusChipType.package),
              ],
            ),
            if ('${p['destination'] ?? ''}'.trim().isNotEmpty)
              Text('${p['destination']}', style: const TextStyle(color: AppColors.textSecondary, fontSize: 12)),
            const SizedBox(height: 6),
            InfoRow(label: l10n.price, value: MoneyFormatter.format(p['price'], asStr(p['currency']))),
            InfoRow(label: l10n.totalBookings, value: '${asInt(p['total_bookings'])}'),
            InfoRow(label: l10n.completedBookings, value: '${asInt(p['completed_bookings'])}'),
          ],
        ),
      ),
    );
  }
}
