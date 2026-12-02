import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/locale_controller.dart';
import '../../core/i18n/status_labels.dart';
import '../../core/theme/app_theme.dart';
import '../../shared/models/supervisor.dart';
import '../../shared/widgets/d_card.dart';
import '../../shared/widgets/empty_view.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/loading_view.dart';
import '../auth/auth_provider.dart';
import 'supervisor_form_sheet.dart';
import 'supervisors_provider.dart';

class SupervisorsListScreen extends ConsumerWidget {
  const SupervisorsListScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final supervisorsAsync = ref.watch(supervisorsProvider);
    final currentSupervisorId = ref.watch(authProvider).supervisor?.id;
    final l10n = context.l10n;

    return Scaffold(
      appBar: AppBar(title: Text(l10n.supervisors)),
      floatingActionButton: FloatingActionButton(
        tooltip: l10n.addSupervisor,
        onPressed: () => showModalBottomSheet(
          context: context,
          isScrollControlled: true,
          builder: (_) => const SupervisorFormSheet(),
        ),
        child: const Icon(Icons.add),
      ),
      body: supervisorsAsync.when(
        loading: () => const LoadingView(),
        error: (e, _) => ErrorView(
          message: e is ApiException ? e.message : l10n.supervisorsLoadFailed,
          onRetry: () => ref.read(supervisorsProvider.notifier).refresh(),
        ),
        data: (paginated) => paginated.items.isEmpty
            ? EmptyView(message: l10n.noSupervisors, icon: Icons.admin_panel_settings_outlined)
            : RefreshIndicator(
                onRefresh: () => ref.read(supervisorsProvider.notifier).refresh(),
                child: ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: paginated.items.length,
                  separatorBuilder: (_, __) => const SizedBox(height: 12),
                  itemBuilder: (context, index) {
                    final supervisor = paginated.items[index];
                    final isSelf = supervisor.id == currentSupervisorId;
                    return DCard(
                      onTap: () => showModalBottomSheet(
                        context: context,
                        isScrollControlled: true,
                        builder: (_) => SupervisorFormSheet(supervisor: supervisor),
                      ),
                      child: Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    Flexible(child: Text(supervisor.name, style: const TextStyle(fontWeight: FontWeight.w600))),
                                    if (isSelf) ...[
                                      const SizedBox(width: 6),
                                      Text(l10n.youTag, style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                                    ],
                                    if (!supervisor.isActive) ...[
                                      const SizedBox(width: 6),
                                      Text(l10n.inactiveTag, style: const TextStyle(color: AppTheme.danger, fontSize: 12)),
                                    ],
                                  ],
                                ),
                                const SizedBox(height: 4),
                                Text(supervisor.email, style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                                const SizedBox(height: 6),
                                Wrap(
                                  spacing: 6,
                                  runSpacing: 6,
                                  children: supervisor.permissions
                                      .map((p) => Container(
                                            padding: const EdgeInsetsDirectional.symmetric(horizontal: 8, vertical: 3),
                                            decoration: BoxDecoration(
                                              color: AppTheme.primary.withValues(alpha: 0.14),
                                              borderRadius: BorderRadius.circular(12),
                                            ),
                                            child: Text(permissionLabel(l10n, p),
                                                style: const TextStyle(color: AppTheme.primary, fontSize: 11)),
                                          ))
                                      .toList(),
                                ),
                              ],
                            ),
                          ),
                          IconButton(
                            icon: const Icon(Icons.delete_outline, color: AppTheme.danger),
                            onPressed: isSelf
                                ? () => ScaffoldMessenger.of(context).showSnackBar(
                                      SnackBar(content: Text(l10n.cannotDeleteSelf)),
                                    )
                                : () => _confirmDelete(context, ref, supervisor),
                          ),
                        ],
                      ),
                    );
                  },
                ),
              ),
      ),
    );
  }

  void _confirmDelete(BuildContext context, WidgetRef ref, Supervisor supervisor) {
    final l10n = context.l10n;
    showDialog(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(l10n.deleteSupervisor),
        content: Text(l10n.deleteSupervisorConfirm(supervisor.name)),
        actions: [
          TextButton(onPressed: () => Navigator.of(dialogContext).pop(), child: Text(l10n.cancel)),
          TextButton(
            onPressed: () async {
              Navigator.of(dialogContext).pop();
              try {
                await ref.read(supervisorsProvider.notifier).delete(supervisor.id);
              } catch (e) {
                if (context.mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text(e is ApiException ? e.message : l10n.supervisorDeleteFailed)),
                  );
                }
              }
            },
            child: Text(l10n.delete, style: const TextStyle(color: AppTheme.danger)),
          ),
        ],
      ),
    );
  }
}
