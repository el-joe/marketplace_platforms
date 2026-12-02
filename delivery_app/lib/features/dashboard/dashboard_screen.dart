import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/d_card.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/section_header.dart';
import '../../shared/widgets/skeleton_list.dart';
import '../../shared/widgets/sticky_action_bar.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/models/dashboard.dart';
import '../assignments/assignments_provider.dart';
import '../assignments/widgets/assignment_card.dart';
import '../auth/auth_provider.dart';
import 'dashboard_provider.dart';
import 'location_tracking_provider.dart';

class DashboardScreen extends ConsumerWidget {
  const DashboardScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final dashboardAsync = ref.watch(dashboardProvider);
    final locationError = ref.watch(locationTrackingProvider);
    final l10n = context.l10n;

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.dashboardTitle),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            tooltip: l10n.logout,
            onPressed: () => ref.read(authProvider.notifier).logout(),
          ),
        ],
      ),
      body: dashboardAsync.when(
        loading: () => const SkeletonList(count: 4),
        error: (e, _) => ErrorView(
          message: e is ApiException ? e.message : l10n.dashboardLoadFailed,
          onRetry: () => ref.read(dashboardProvider.notifier).refresh(),
        ),
        data: (dashboard) => RefreshIndicator(
          onRefresh: () => ref.read(dashboardProvider.notifier).refresh(),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (locationError != null)
                Container(
                  margin: const EdgeInsetsDirectional.only(bottom: 12),
                  padding: const EdgeInsetsDirectional.all(14),
                  decoration: BoxDecoration(
                    color: AppTheme.danger.withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(AppTheme.radiusControl),
                    border: Border.all(color: AppTheme.danger.withValues(alpha: 0.24)),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.location_off, color: AppTheme.danger),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Text(
                          locationError,
                          style: const TextStyle(color: AppTheme.danger, fontWeight: FontWeight.w500),
                        ),
                      ),
                    ],
                  ),
                ),
              _ShiftCard(dashboard: dashboard),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: _StatCard(
                      label: l10n.earningsToday,
                      value: MoneyFormatter.format(dashboard.earningsToday, dashboard.currency),
                      icon: Icons.payments_outlined,
                      color: AppTheme.success,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: _StatCard(
                      label: l10n.statCompleted,
                      value: '${dashboard.stats.completed}/${dashboard.stats.total}',
                      icon: Icons.check_circle_outline,
                      color: AppTheme.primary,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: _StatCard(
                      label: l10n.statActive,
                      value: '${dashboard.stats.active}',
                      icon: Icons.local_shipping_outlined,
                      color: AppTheme.warning,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: _StatCard(
                      label: l10n.statFailed,
                      value: '${dashboard.stats.failed}',
                      icon: Icons.cancel_outlined,
                      color: AppTheme.danger,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              SectionHeader(title: l10n.pendingAssignments, count: dashboard.pendingAssignments.length),
              const SizedBox(height: 8),
              if (dashboard.pendingAssignments.isEmpty)
                DCard(
                  child: Row(
                    children: [
                      const IconChip(icon: Icons.inbox_outlined, color: AppTheme.textSecondary, size: 36),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Text(l10n.noPendingAssignments, style: const TextStyle(color: AppTheme.textSecondary)),
                      ),
                    ],
                  ),
                )
              else
                ...dashboard.pendingAssignments.map(
                  (a) => Padding(
                    padding: const EdgeInsetsDirectional.only(bottom: 12),
                    child: AssignmentCard(
                      assignment: a,
                      onTap: () {
                        context.push('/assignments/${a.id}');
                        ref.invalidate(assignmentsProvider);
                      },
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

class _ShiftCard extends ConsumerWidget {
  final Dashboard dashboard;

  const _ShiftCard({required this.dashboard});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isOnShift = dashboard.status == 'on_shift';
    final busy = ref.watch(_shiftBusyProvider);
    final l10n = context.l10n;

    return DCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              IconChip(
                icon: Icons.power_settings_new,
                color: isOnShift ? AppTheme.success : AppTheme.textSecondary,
                size: 48,
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    StatusChip(status: dashboard.status),
                    if (dashboard.zone != null) ...[
                      const SizedBox(height: 4),
                      Text(
                        l10n.zoneLabel(dashboard.zone?.name ?? '-'),
                        style: const TextStyle(color: AppTheme.textSecondary, fontSize: 13),
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ),
          if (isOnShift) ...[
            const SizedBox(height: 12),
            // 56px availability control (same Switch + handler as before).
            Container(
              constraints: const BoxConstraints(minHeight: 56),
              padding: const EdgeInsetsDirectional.fromSTEB(16, 4, 8, 4),
              decoration: BoxDecoration(
                color: AppTheme.surface,
                borderRadius: BorderRadius.circular(AppTheme.radiusControl),
              ),
              child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        dashboard.isAvailable ? l10n.available : l10n.onBreak,
                        style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 15),
                      ),
                    ),
                    Switch(
                      value: dashboard.isAvailable,
                      onChanged: busy
                          ? null
                          : (value) async {
                              ref.read(_shiftBusyProvider.notifier).state = true;
                              try {
                                await ref.read(dashboardProvider.notifier).setAvailability(value);
                              } catch (_) {
                                if (context.mounted) {
                                  ScaffoldMessenger.of(context)
                                      .showSnackBar(SnackBar(content: Text(l10n.availabilityUpdateFailed)));
                                }
                              } finally {
                                ref.read(_shiftBusyProvider.notifier).state = false;
                              }
                            },
                    ),
                  ],
              ),
            ),
          ],
          const SizedBox(height: 12),
          SizedBox(
            width: double.infinity,
            child: isOnShift
                ? OutlinedButton.icon(
                    onPressed: busy
                        ? null
                        : () async {
                            ref.read(_shiftBusyProvider.notifier).state = true;
                            try {
                              await ref.read(dashboardProvider.notifier).endShift();
                            } catch (e) {
                              if (context.mounted) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(content: Text(e is ApiException ? e.message : l10n.endShiftFailed)),
                                );
                              }
                            } finally {
                              ref.read(_shiftBusyProvider.notifier).state = false;
                            }
                          },
                    icon: const Icon(Icons.stop_circle_outlined),
                    label: Text(l10n.endShift),
                  )
                : ElevatedButton.icon(
                    onPressed: busy
                        ? null
                        : () async {
                            ref.read(_shiftBusyProvider.notifier).state = true;
                            try {
                              await ref.read(dashboardProvider.notifier).startShift();
                            } catch (e) {
                              if (context.mounted) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(content: Text(e is ApiException ? e.message : l10n.startShiftFailed)),
                                );
                              }
                            } finally {
                              ref.read(_shiftBusyProvider.notifier).state = false;
                            }
                          },
                    icon: const Icon(Icons.play_circle_outline),
                    label: Text(l10n.startShift),
                  ),
          ),
        ],
      ),
    );
  }
}

final _shiftBusyProvider = StateProvider<bool>((ref) => false);

class _StatCard extends StatelessWidget {
  final String label;
  final String value;
  final IconData icon;
  final Color color;

  const _StatCard({required this.label, required this.value, required this.icon, required this.color});

  @override
  Widget build(BuildContext context) {
    return DCard(
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          IconChip(icon: icon, color: color, size: 32),
          const SizedBox(height: 10),
          FittedBox(
            fit: BoxFit.scaleDown,
            alignment: AlignmentDirectional.centerStart,
            child: Text(
              value,
              style: const TextStyle(
                fontSize: 22,
                fontWeight: FontWeight.w700,
                fontFeatures: [FontFeature.tabularFigures()],
              ),
            ),
          ),
          const SizedBox(height: 2),
          Text(label, style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
        ],
      ),
    );
  }
}
