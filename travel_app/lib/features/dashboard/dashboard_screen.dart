import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/auth/auth_provider.dart';
import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/json.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/empty_state.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/net_image.dart';
import '../../shared/widgets/notification_bell.dart';
import '../../shared/widgets/stat_card.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/widgets/t_card.dart';
import '../../shared/widgets/ui_kit.dart';
import '../bookings/bookings_list_screen.dart';
import '../packages/packages_list_screen.dart';
import 'dashboard_repository.dart';

class DashboardScreen extends ConsumerWidget {
  const DashboardScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final dashboardAsync = ref.watch(dashboardProvider);
    final agency = ref.watch(authProvider).agency;
    final l10n = context.l10n;
    Future<void> refresh() => ref.refresh(dashboardProvider.future);

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.navDashboard),
        actions: const [NotificationBell()],
      ),
      body: dashboardAsync.when(
        loading: () => const SkeletonList(count: 5),
        error: (error, _) => ErrorView(error: error, onRetry: refresh),
        data: (data) => RefreshIndicator(
          onRefresh: refresh,
          child: ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsetsDirectional.fromSTEB(16, 8, 16, 24),
            children: [
              if (agency != null)
                TCard(
                  child: Row(
                    children: [
                      ClipOval(child: NetImage(agency.logoUrl, width: 52, height: 52, icon: Icons.business)),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(agency.name, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                            const SizedBox(height: 4),
                            if (agency.status != null) StatusChip(status: agency.status!, type: StatusChipType.agency),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              const SizedBox(height: 16),
              GridView.count(
                crossAxisCount: 2,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                mainAxisSpacing: 12,
                crossAxisSpacing: 12,
                childAspectRatio: 1.4,
                children: [
                  StatCard(label: l10n.activePackages, value: '${data.activePackages}', icon: Icons.flight_takeoff),
                  StatCard(label: l10n.totalBookings, value: '${data.totalBookings}', icon: Icons.book_online),
                  StatCard(
                    label: l10n.pendingBookings,
                    value: '${data.pendingBookings}',
                    icon: Icons.hourglass_empty,
                    color: AppColors.warning,
                  ),
                  StatCard(
                    label: l10n.confirmedBookings,
                    value: '${data.confirmedBookings}',
                    icon: Icons.check_circle_outline,
                    color: AppColors.success,
                  ),
                  StatCard(label: l10n.openInquiries, value: '${data.newInquiries}', icon: Icons.mail_outline),
                  StatCard(label: l10n.bookingsThisMonth, value: '${data.bookingsThisMonth}', icon: Icons.calendar_month),
                  for (final row in data.revenueByCurrency)
                    StatCard(
                      label: l10n.revenue,
                      value: MoneyFormatter.compact(row['revenue'] ?? row['total'], asStr(row['currency'])),
                      icon: Icons.attach_money,
                      color: AppColors.accent,
                    ),
                ],
              ),
              const SizedBox(height: 16),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  _QuickNavChip(label: l10n.allBookings, icon: Icons.book_online, onTap: () => context.go('/bookings')),
                  _QuickNavChip(label: l10n.inquiries, icon: Icons.mail_outline, onTap: () => context.push('/inquiries')),
                  _QuickNavChip(label: l10n.campaigns, icon: Icons.campaign_outlined, onTap: () => context.push('/campaigns')),
                  _QuickNavChip(label: l10n.reports, icon: Icons.bar_chart, onTap: () => context.push('/reports')),
                  _QuickNavChip(label: l10n.performance, icon: Icons.insights, onTap: () => context.push('/performance')),
                  _QuickNavChip(label: l10n.navFinance, icon: Icons.account_balance_wallet_outlined, onTap: () => context.go('/finance')),
                ],
              ),
              const SizedBox(height: 20),
              _SectionHeader(title: l10n.recentBookings, onSeeAll: () => context.go('/bookings')),
              const SizedBox(height: 8),
              if (data.recentBookings.isEmpty)
                EmptyState(message: l10n.noRecentBookings)
              else
                for (final booking in data.recentBookings)
                  Padding(padding: const EdgeInsetsDirectional.only(bottom: 8), child: BookingCard(booking: booking)),
              const SizedBox(height: 20),
              _SectionHeader(title: l10n.recentPackages, onSeeAll: () => context.go('/packages')),
              const SizedBox(height: 8),
              if (data.recentPackages.isEmpty)
                EmptyState(message: l10n.noRecentPackages)
              else
                SizedBox(
                  height: 150,
                  child: ListView.separated(
                    scrollDirection: Axis.horizontal,
                    itemCount: data.recentPackages.length,
                    separatorBuilder: (_, _) => const SizedBox(width: 10),
                    itemBuilder: (context, i) {
                      final pkg = data.recentPackages[i];
                      return SizedBox(
                        width: 170,
                        child: TCard(
                          onTap: () => context.push('/packages/${pkg['id']}'),
                          padding: EdgeInsets.zero,
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              ClipRRect(
                                borderRadius: const BorderRadius.vertical(top: Radius.circular(AppRadius.card)),
                                child: NetImage(packageImage(pkg), height: 80, width: double.infinity),
                              ),
                              Padding(
                                padding: const EdgeInsets.all(8),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      context.field(pkg, 'title') ?? '',
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
                                    ),
                                    const SizedBox(height: 4),
                                    if (pkg['status'] != null)
                                      StatusChip(status: '${pkg['status']}', type: StatusChipType.package),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
                ),
              const SizedBox(height: 20),
              _SectionHeader(title: l10n.recentInquiries, onSeeAll: () => context.push('/inquiries')),
              const SizedBox(height: 8),
              if (data.recentInquiries.isEmpty)
                EmptyState(message: l10n.noRecentInquiries)
              else
                for (final inquiry in data.recentInquiries)
                  Padding(
                    padding: const EdgeInsetsDirectional.only(bottom: 8),
                    child: TCard(
                      onTap: () => context.push('/inquiries'),
                      child: Row(
                        children: [
                          const IconTile(icon: Icons.mail_outline, size: 36),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text('${inquiry['name'] ?? ''}', style: const TextStyle(fontWeight: FontWeight.bold)),
                                Text(
                                  context.field(asMap(inquiry['package']), 'title') ?? '',
                                  style: const TextStyle(color: AppColors.textSecondary, fontSize: 12),
                                ),
                              ],
                            ),
                          ),
                          if (inquiry['status'] != null)
                            StatusChip(status: '${inquiry['status']}', type: StatusChipType.inquiry),
                        ],
                      ),
                    ),
                  ),
            ],
          ),
        ),
      ),
    );
  }
}

class _SectionHeader extends StatelessWidget {
  const _SectionHeader({required this.title, required this.onSeeAll});

  final String title;
  final VoidCallback onSeeAll;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Expanded(child: Text(title, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 16))),
        TextButton(onPressed: onSeeAll, child: Text(context.l10n.seeAll)),
      ],
    );
  }
}

class _QuickNavChip extends StatelessWidget {
  const _QuickNavChip({required this.label, required this.icon, required this.onTap});

  final String label;
  final IconData icon;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return ActionChip(
      avatar: Icon(icon, size: 18, color: AppColors.primary),
      label: Text(label, style: const TextStyle(fontWeight: FontWeight.w600)),
      onPressed: onTap,
      backgroundColor: AppColors.card,
      side: BorderSide.none,
      shape: const StadiumBorder(),
      padding: const EdgeInsetsDirectional.symmetric(horizontal: 6, vertical: 4),
    );
  }
}
