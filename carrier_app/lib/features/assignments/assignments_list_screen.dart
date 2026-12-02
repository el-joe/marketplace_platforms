import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/locale_controller.dart';
import '../../core/i18n/status_labels.dart';
import '../../core/theme/app_theme.dart';
import '../../shared/widgets/d_card.dart';
import '../../shared/widgets/empty_view.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/list_row.dart';
import '../../shared/widgets/permission_gate.dart';
import '../../shared/widgets/skeleton_list.dart';
import '../../shared/widgets/status_chip.dart';
import 'assignments_provider.dart';

class AssignmentsListScreen extends ConsumerStatefulWidget {
  const AssignmentsListScreen({super.key});

  @override
  ConsumerState<AssignmentsListScreen> createState() => _AssignmentsListScreenState();
}

class _AssignmentsListScreenState extends ConsumerState<AssignmentsListScreen> {
  static const _statuses = ['', 'assigned', 'accepted', 'picked_up', 'delivered', 'failed'];

  @override
  Widget build(BuildContext context) {
    final assignmentsAsync = ref.watch(assignmentsProvider);
    final filter = ref.watch(assignmentsFilterProvider);
    final l10n = context.l10n;

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.navOrders),
        actions: [
          PermissionGate(
            permission: 'assign_orders',
            child: IconButton(
              icon: const Icon(Icons.assignment_late_outlined),
              tooltip: l10n.unassignedShipments,
              onPressed: () => context.push('/assignments/unassigned'),
            ),
          ),
        ],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsetsDirectional.fromSTEB(16, 4, 16, 12),
            child: SizedBox(
              height: 40,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: _statuses.length,
                separatorBuilder: (_, _) => const SizedBox(width: 8),
                itemBuilder: (context, index) {
                  final status = _statuses[index];
                  final label = status.isEmpty ? l10n.all : statusLabel(l10n, status);
                  final selected = (filter.status ?? '') == status;
                  return ChoiceChip(
                    label: Text(label),
                    selected: selected,
                    onSelected: (_) {
                      ref.read(assignmentsFilterProvider.notifier).state = filter.copyWith(status: status);
                      ref.invalidate(assignmentsProvider);
                    },
                  );
                },
              ),
            ),
          ),
          Expanded(
            child: assignmentsAsync.when(
              loading: () => const SkeletonList(),
              error: (e, _) => ErrorView(
                message: e is ApiException ? e.message : l10n.ordersLoadFailed,
                onRetry: () => ref.read(assignmentsProvider.notifier).refresh(),
              ),
              data: (paginated) => paginated.items.isEmpty
                  ? EmptyView(message: l10n.noAssignmentsFound, icon: Icons.local_shipping_outlined)
                  : RefreshIndicator(
                      onRefresh: () => ref.read(assignmentsProvider.notifier).refresh(),
                      child: ListView.separated(
                        padding: const EdgeInsetsDirectional.fromSTEB(16, 0, 16, 16),
                        itemCount: paginated.items.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 10),
                        itemBuilder: (context, index) {
                          final a = paginated.items[index];
                          return DCard(
                            onTap: () => context.push('/assignments/${a.id}'),
                            padding: const EdgeInsetsDirectional.fromSTEB(16, 14, 8, 14),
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
                                      Text(a.agent?.name ?? l10n.unassigned,
                                          style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                                    ],
                                  ),
                                ),
                                StatusChip(status: a.status),
                                const Icon(Icons.chevron_right, color: AppTheme.textSecondary),
                              ],
                            ),
                          );
                        },
                      ),
                    ),
            ),
          ),
        ],
      ),
    );
  }
}
