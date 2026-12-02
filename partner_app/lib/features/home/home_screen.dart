import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/notification_bell.dart';
import '../../shared/widgets/p_card.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/widgets/ui_kit.dart';
import 'dashboard_provider.dart';
import '../../core/i18n/locale_controller.dart';

class HomeScreen extends ConsumerWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final dashboardAsync = ref.watch(dashboardProvider);

    return Scaffold(
      appBar: AppBar(title: Text(context.l10n.dashboard), actions: const [NotificationBell(), SizedBox(width: 8)]),
      body: dashboardAsync.when(
        loading: () => const SkeletonList(count: 5),
        error: (e, _) => ErrorView(
          message: e is ApiException ? e.message : context.l10n.dashboardLoadFailed,
          onRetry: () => ref.read(dashboardProvider.notifier).refresh(),
        ),
        data: (dashboard) => RefreshIndicator(
          onRefresh: () => ref.read(dashboardProvider.notifier).refresh(),
          child: ListView(
            padding: const EdgeInsetsDirectional.fromSTEB(16, 8, 16, 24),
            children: [
              _StatsGrid(dashboard: dashboard),
              const SizedBox(height: 16),
              const _QuickLinks(),
              const SizedBox(height: 12),
              SectionHeader(
                title: context.l10n.recentOrders,
                actionLabel: context.l10n.seeAll,
                onAction: () => context.go('/orders'),
              ),
              ..._recentOrders(dashboard).map(
                (o) => Padding(
                  padding: const EdgeInsetsDirectional.only(bottom: 10),
                  child: PCard(
                    onTap: () {
                      final number = o['sub_order_number'];
                      if (number != null) context.push('/orders/$number');
                    },
                    child: Row(
                      children: [
                        const IconTile(icon: Icons.receipt_long_outlined),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              LtrText(
                                '${o['sub_order_number'] ?? '-'}',
                                style: const TextStyle(fontWeight: FontWeight.w600),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                MoneyFormatter.format((o['vendor_payout'] as num?), dashboard['currency'] as String?),
                                style: const TextStyle(color: AppTheme.textSecondary),
                              ),
                            ],
                          ),
                        ),
                        if (o['status'] != null) StatusChip(status: '${o['status']}'),
                      ],
                    ),
                  ),
                ),
              ),
              if (_recentOrders(dashboard).isEmpty)
                PCard(
                  child: Row(
                    children: [
                      const IconTile(icon: Icons.receipt_long_outlined, color: AppTheme.textSecondary),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Text(context.l10n.noRecentOrders, style: const TextStyle(color: AppTheme.textSecondary)),
                      ),
                    ],
                  ),
                ),
              const SizedBox(height: 12),
              SectionHeader(title: context.l10n.revenueLast7Days),
              _RevenueChart(dashboard: dashboard),
              const SizedBox(height: 16),
              _PerformanceCard(dashboard: dashboard),
            ],
          ),
        ),
      ),
    );
  }

  List<Map<String, dynamic>> _recentOrders(Map<String, dynamic> dashboard) {
    final raw = dashboard['recent_orders'];
    if (raw is! List) return [];
    return raw.cast<Map<String, dynamic>>();
  }
}

class _StatsGrid extends StatelessWidget {
  final Map<String, dynamic> dashboard;

  const _StatsGrid({required this.dashboard});

  @override
  Widget build(BuildContext context) {
    final currency = dashboard['currency'] as String?;
    final l10n = context.l10n;
    return GridView.count(
      crossAxisCount: 2,
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      mainAxisSpacing: 12,
      crossAxisSpacing: 12,
      childAspectRatio: 1.45,
      children: [
        _StatCard(
          label: l10n.todaysRevenue,
          value: MoneyFormatter.format(dashboard['today_revenue'] as num?, currency),
          icon: Icons.payments_outlined,
          color: AppTheme.success,
        ),
        _StatCard(
          label: l10n.pendingOrders,
          value: '${dashboard['pending_orders_count'] ?? 0}',
          icon: Icons.pending_actions_outlined,
          color: AppTheme.warning,
        ),
        _StatCard(
          label: l10n.activeListings,
          value: '${dashboard['active_listings_count'] ?? 0}',
          icon: Icons.inventory_2_outlined,
          color: AppTheme.primary,
        ),
        _StatCard(
          label: l10n.lowStock,
          value: '${dashboard['low_stock_count'] ?? 0}',
          icon: Icons.warning_amber_outlined,
          color: AppTheme.error,
        ),
        _StatCard(
          label: l10n.openReturns,
          value: '${dashboard['open_returns_count'] ?? 0}',
          icon: Icons.assignment_return_outlined,
          color: AppTheme.warning,
          onTap: () => context.go('/returns'),
        ),
        _StatCard(
          label: l10n.pendingPayout,
          value: MoneyFormatter.format(dashboard['pending_payout'] as num?, currency),
          icon: Icons.account_balance_wallet_outlined,
          color: AppTheme.success,
          onTap: () => context.go('/finance'),
        ),
      ],
    );
  }
}

/// Shortcuts to the screens that don't have their own bottom-nav tab.
class _QuickLinks extends StatelessWidget {
  const _QuickLinks();

  static const _links = [
    (path: '/listings', icon: Icons.storefront_outlined, label: 'listings'),
    (path: '/returns', icon: Icons.assignment_return_outlined, label: 'returns'),
    (path: '/warranty', icon: Icons.verified_outlined, label: 'warranty'),
    (path: '/classifieds', icon: Icons.campaign_outlined, label: 'classifieds'),
    (path: '/performance', icon: Icons.insights_outlined, label: 'performance'),
    (path: '/warehouses', icon: Icons.warehouse_outlined, label: 'warehouses'),
    (path: '/campaign-proposals', icon: Icons.local_offer_outlined, label: 'campaigns'),
  ];

  static String _label(BuildContext context, String key) {
    final l10n = context.l10n;
    return switch (key) {
      'listings' => l10n.listings,
      'returns' => l10n.returns,
      'warranty' => l10n.warranty,
      'classifieds' => l10n.classifieds,
      'performance' => l10n.performance,
      'warehouses' => l10n.warehouses,
      'campaigns' => l10n.cpShortTitle,
      _ => key,
    };
  }

  @override
  Widget build(BuildContext context) {
    return GridView.count(
      crossAxisCount: 4,
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      mainAxisSpacing: 8,
      crossAxisSpacing: 8,
      childAspectRatio: 0.98,
      children: [
        for (final link in _links)
          PCard(
            onTap: () => context.push(link.path),
            padding: const EdgeInsetsDirectional.symmetric(horizontal: 4, vertical: 8),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(link.icon, color: AppTheme.primary, size: 24),
                const SizedBox(height: 6),
                Text(
                  _label(context, link.label),
                  textAlign: TextAlign.center,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, height: 1.2),
                ),
              ],
            ),
          ),
      ],
    );
  }
}

class _StatCard extends StatelessWidget {
  final String label;
  final String value;
  final IconData icon;
  final Color color;
  final VoidCallback? onTap;

  const _StatCard({required this.label, required this.value, required this.icon, required this.color, this.onTap});

  @override
  Widget build(BuildContext context) {
    return KpiTile(label: label, value: value, icon: icon, color: color, onTap: onTap);
  }
}

class _RevenueChart extends StatelessWidget {
  final Map<String, dynamic> dashboard;

  const _RevenueChart({required this.dashboard});

  @override
  Widget build(BuildContext context) {
    final raw = dashboard['revenue_last_7_days'];
    final days = raw is List ? raw.cast<Map<String, dynamic>>() : <Map<String, dynamic>>[];

    if (days.isEmpty) {
      return PCard(
        child: Text(context.l10n.noRevenueData, style: const TextStyle(color: AppTheme.textSecondary)),
      );
    }

    final maxAmount = days.map((d) => (d['amount'] as num?)?.toDouble() ?? 0).fold<double>(0, (a, b) => a > b ? a : b);

    // Time axis stays left-to-right in Arabic too (08-mobile-ux-spec §1.3).
    return PCard(
      child: SizedBox(
        height: 160,
        child: Directionality(
          textDirection: TextDirection.ltr,
          child: BarChart(
            BarChartData(
              maxY: maxAmount <= 0 ? 10 : maxAmount * 1.2,
              gridData: const FlGridData(show: false),
              borderData: FlBorderData(show: false),
              titlesData: FlTitlesData(
                leftTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
                rightTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
                topTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
                bottomTitles: AxisTitles(
                  sideTitles: SideTitles(
                    showTitles: true,
                    getTitlesWidget: (value, meta) {
                      final index = value.toInt();
                      if (index < 0 || index >= days.length) return const SizedBox.shrink();
                      final date = days[index]['date'] as String? ?? '';
                      final short = date.length >= 10 ? date.substring(8, 10) : date;
                      return Padding(
                        padding: const EdgeInsets.only(top: 6),
                        child: Text(short, style: const TextStyle(color: AppTheme.textSecondary, fontSize: 10)),
                      );
                    },
                  ),
                ),
              ),
              barGroups: List.generate(days.length, (i) {
                final amount = (days[i]['amount'] as num?)?.toDouble() ?? 0;
                return BarChartGroupData(
                  x: i,
                  barRods: [
                    BarChartRodData(
                      toY: amount,
                      color: AppTheme.primary,
                      width: 16,
                      borderRadius: const BorderRadius.vertical(top: Radius.circular(4)),
                    ),
                  ],
                );
              }),
            ),
          ),
        ),
      ),
    );
  }
}

class _PerformanceCard extends StatelessWidget {
  final Map<String, dynamic> dashboard;

  const _PerformanceCard({required this.dashboard});

  @override
  Widget build(BuildContext context) {
    final perf = (dashboard['performance'] as Map?)?.cast<String, dynamic>() ?? {};
    final slaBreaches = (dashboard['sla_breaches'] as Map?)?.cast<String, dynamic>() ?? {};
    final l10n = context.l10n;

    return PCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const IconTile(icon: Icons.insights_outlined, size: 32),
              const SizedBox(width: 10),
              Expanded(child: Text(l10n.performance30Days, style: Theme.of(context).textTheme.titleMedium)),
            ],
          ),
          const SizedBox(height: 8),
          _perfRow(l10n.onTimeShipRate, perf['on_time_ship_rate'] != null ? '${perf['on_time_ship_rate']}%' : '-'),
          _perfRow(l10n.cancellationRate, perf['cancellation_rate'] != null ? '${perf['cancellation_rate']}%' : '-'),
          _perfRow(l10n.averageRating, perf['avg_rating'] != null ? '${perf['avg_rating']}' : '-'),
          _perfRow(l10n.slaBreaches, '${slaBreaches['count'] ?? 0}'),
        ],
      ),
    );
  }

  Widget _perfRow(String label, String value) => DetailRow(label: label, value: value);
}
