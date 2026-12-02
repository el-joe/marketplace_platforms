import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';
import '../../shared/models/dashboard.dart';
import '../../shared/widgets/d_card.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/language_picker.dart';
import '../../shared/widgets/list_row.dart';
import '../../shared/widgets/skeleton_list.dart';
import '../../shared/widgets/permission_gate.dart';
import '../../shared/widgets/status_chip.dart';
import '../auth/auth_provider.dart';
import 'dashboard_provider.dart';

class DashboardScreen extends ConsumerWidget {
  const DashboardScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final dashboardAsync = ref.watch(dashboardProvider);
    final l10n = context.l10n;

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.dashboardTitle),
        actions: [
          // Refetch so server-side texts follow the new language.
          LanguageButton(onChanged: () => ref.read(dashboardProvider.notifier).refresh()),
          IconButton(
            icon: const Icon(Icons.logout),
            tooltip: l10n.logout,
            onPressed: () => ref.read(authProvider.notifier).logout(),
          ),
        ],
      ),
      body: dashboardAsync.when(
        loading: () => const SkeletonList(padding: EdgeInsetsDirectional.fromSTEB(16, 8, 16, 16)),
        error: (e, _) => ErrorView(
          message: e is ApiException ? e.message : l10n.dashboardLoadFailed,
          onRetry: () => ref.read(dashboardProvider.notifier).refresh(),
        ),
        data: (dashboard) => RefreshIndicator(
          onRefresh: () => ref.read(dashboardProvider.notifier).refresh(),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              _CompanyHeader(company: dashboard.company),
              const SizedBox(height: 12),
              _StatGroup(
                title: l10n.navAgents,
                stats: [
                  _StatCard(
                    label: l10n.statTotal,
                    value: '${dashboard.agentsCount.total}',
                    icon: Icons.groups_outlined,
                    color: AppTheme.primary,
                  ),
                  _StatCard(
                    label: l10n.statOnShift,
                    value: '${dashboard.agentsCount.onShift}',
                    icon: Icons.badge_outlined,
                    color: AppTheme.success,
                  ),
                  _StatCard(
                    label: l10n.statAvailable,
                    value: '${dashboard.agentsCount.available}',
                    icon: Icons.check_circle_outline,
                    color: AppTheme.warning,
                  ),
                ],
              ),
              const SizedBox(height: 12),
              _StatGroup(
                title: l10n.todaysAssignments,
                stats: [
                  _StatCard(
                    label: l10n.statCompleted,
                    value: '${dashboard.todayAssignments.completed}',
                    icon: Icons.check_circle_outline,
                    color: AppTheme.success,
                  ),
                  _StatCard(
                    label: l10n.statInTransit,
                    value: '${dashboard.todayAssignments.inTransit}',
                    icon: Icons.local_shipping_outlined,
                    color: AppTheme.primary,
                  ),
                  _StatCard(
                    label: l10n.statFailed,
                    value: '${dashboard.todayAssignments.failed}',
                    icon: Icons.cancel_outlined,
                    color: AppTheme.danger,
                  ),
                ],
              ),
              const SizedBox(height: 12),
              SectionHeader(title: l10n.quickActions),
              _QuickActionsGrid(),
              const SizedBox(height: 12),
              SectionHeader(title: l10n.recentAssignments),
              if (dashboard.recentAssignments.isEmpty)
                DCard(child: Text(l10n.noRecentAssignments, style: const TextStyle(color: AppTheme.textSecondary)))
              else
                ...dashboard.recentAssignments.map(
                  (a) => Padding(
                    padding: const EdgeInsetsDirectional.only(bottom: 10),
                    child: DCard(
                      onTap: ref.watch(permissionsProvider).contains('view_orders')
                          ? () => context.push('/assignments/${a.id}')
                          : null,
                      padding: const EdgeInsetsDirectional.fromSTEB(16, 14, 12, 14),
                      child: Row(
                        children: [
                          const ListLeading(),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(a.subOrderNumber ?? '-', style: const TextStyle(fontWeight: FontWeight.w600)),
                                const SizedBox(height: 2),
                                Text(
                                  a.agentName ?? l10n.unassigned,
                                  style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12),
                                ),
                              ],
                            ),
                          ),
                          StatusChip(status: a.status),
                        ],
                      ),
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

class _CompanyHeader extends StatelessWidget {
  final DashboardCompany company;

  const _CompanyHeader({required this.company});

  @override
  Widget build(BuildContext context) {
    return DCard(
      child: Row(
        children: [
          Container(
            width: 48,
            height: 48,
            decoration: BoxDecoration(
              color: AppTheme.primary.withValues(alpha: 0.16),
              borderRadius: BorderRadius.circular(AppTheme.radiusControl),
            ),
            child: const Icon(Icons.local_shipping_outlined, color: AppTheme.primary),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(company.name, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 17)),
                const SizedBox(height: 6),
                if (company.status != null) StatusChip(status: company.status!),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _StatGroup extends StatelessWidget {
  final String title;
  final List<Widget> stats;

  const _StatGroup({required this.title, required this.stats});

  @override
  Widget build(BuildContext context) {
    return DCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12, fontWeight: FontWeight.w600),
          ),
          const SizedBox(height: 12),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              for (var i = 0; i < stats.length; i++) ...[
                if (i > 0) const SizedBox(width: 8),
                Expanded(child: stats[i]),
              ],
            ],
          ),
        ],
      ),
    );
  }
}

/// One compact stat inside a [_StatGroup]: semantic dot/icon, value, label.
class _StatCard extends StatelessWidget {
  final String label;
  final String value;
  final IconData icon;
  final Color color;

  const _StatCard({required this.label, required this.value, required this.icon, required this.color});

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Icon(icon, color: color, size: 16),
            const SizedBox(width: 6),
            Flexible(
              child: FittedBox(
                fit: BoxFit.scaleDown,
                alignment: AlignmentDirectional.centerStart,
                child: Text(
                  value,
                  style: const TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textPrimary,
                    fontFeatures: [FontFeature.tabularFigures()],
                  ),
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 2),
        Text(label, style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
      ],
    );
  }
}

class _QuickActionsGrid extends ConsumerWidget {
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    return Column(
      children: [
        Row(
          children: [
            Expanded(
              child: PermissionGate(
                permission: 'view_orders',
                child: _QuickActionCard(
                  label: l10n.unassignedShipments,
                  icon: Icons.assignment_late_outlined,
                  onTap: () => context.push('/assignments/unassigned'),
                ),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: PermissionGate(
                permission: 'manage_agents',
                child: _QuickActionCard(
                  label: l10n.manageAgents,
                  icon: Icons.groups_outlined,
                  onTap: () => context.push('/agents'),
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 12),
        Row(
          children: [
            Expanded(
              child: PermissionGate(
                permission: 'view_reports',
                child: _QuickActionCard(
                  label: l10n.navReports,
                  icon: Icons.bar_chart_outlined,
                  onTap: () => context.push('/reports'),
                ),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: PermissionGate(
                permission: 'manage_agents',
                child: _QuickActionCard(
                  label: l10n.supervisors,
                  icon: Icons.admin_panel_settings_outlined,
                  onTap: () => context.push('/supervisors'),
                ),
              ),
            ),
          ],
        ),
      ],
    );
  }
}

class _QuickActionCard extends StatelessWidget {
  final String label;
  final IconData icon;
  final VoidCallback onTap;

  const _QuickActionCard({required this.label, required this.icon, required this.onTap});

  @override
  Widget build(BuildContext context) {
    return DCard(
      onTap: onTap,
      padding: const EdgeInsetsDirectional.fromSTEB(12, 14, 12, 14),
      child: Row(
        children: [
          Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(
              color: AppTheme.primary.withValues(alpha: 0.16),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(icon, color: AppTheme.primary, size: 20),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              label,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
            ),
          ),
        ],
      ),
    );
  }
}
