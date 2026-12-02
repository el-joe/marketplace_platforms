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
import '../../shared/widgets/skeleton_list.dart';
import '../../shared/widgets/status_chip.dart';
import 'agents_provider.dart';

class AgentsListScreen extends ConsumerStatefulWidget {
  const AgentsListScreen({super.key});

  @override
  ConsumerState<AgentsListScreen> createState() => _AgentsListScreenState();
}

class _AgentsListScreenState extends ConsumerState<AgentsListScreen> {
  final _searchController = TextEditingController();

  static const _statuses = ['', 'active', 'on_shift', 'inactive', 'suspended'];

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final agentsAsync = ref.watch(agentsProvider);
    final filter = ref.watch(agentsFilterProvider);
    final l10n = context.l10n;

    return Scaffold(
      appBar: AppBar(title: Text(l10n.navAgents)),
      floatingActionButton: FloatingActionButton(
        tooltip: l10n.addAgent,
        backgroundColor: AppTheme.brand,
        foregroundColor: AppTheme.onBrand,
        onPressed: () => context.push('/agents/new'),
        child: const Icon(Icons.add),
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsetsDirectional.fromSTEB(16, 4, 16, 12),
            child: Column(
              children: [
                TextField(
                  controller: _searchController,
                  decoration: InputDecoration(
                    hintText: l10n.searchAgentsHint,
                    prefixIcon: const Icon(Icons.search),
                  ),
                  onSubmitted: (v) {
                    ref.read(agentsFilterProvider.notifier).state = filter.copyWith(search: v);
                    ref.invalidate(agentsProvider);
                  },
                ),
                const SizedBox(height: 12),
                SizedBox(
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
                          ref.read(agentsFilterProvider.notifier).state = filter.copyWith(status: status);
                          ref.invalidate(agentsProvider);
                        },
                      );
                    },
                  ),
                ),
              ],
            ),
          ),
          Expanded(
            child: agentsAsync.when(
              loading: () => const SkeletonList(),
              error: (e, _) => ErrorView(
                message: e is ApiException ? e.message : l10n.agentsLoadFailed,
                onRetry: () => ref.read(agentsProvider.notifier).refresh(),
              ),
              data: (paginated) => paginated.items.isEmpty
                  ? EmptyView(message: l10n.noAgentsFound, icon: Icons.groups_outlined)
                  : RefreshIndicator(
                      onRefresh: () => ref.read(agentsProvider.notifier).refresh(),
                      child: ListView.separated(
                        padding: const EdgeInsetsDirectional.fromSTEB(16, 0, 16, 88),
                        itemCount: paginated.items.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 10),
                        itemBuilder: (context, index) {
                          final agent = paginated.items[index];
                          return DCard(
                            onTap: () => context.push('/agents/${agent.id}'),
                            padding: const EdgeInsetsDirectional.fromSTEB(16, 14, 8, 14),
                            child: Row(
                              children: [
                                ListLeading(initialsOf: agent.name),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(agent.name, style: const TextStyle(fontWeight: FontWeight.w600)),
                                      const SizedBox(height: 2),
                                      Text(agent.email ?? agent.phone ?? '-',
                                          textDirection: TextDirection.ltr,
                                          style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                                      if (agent.zone?.name != null) ...[
                                        const SizedBox(height: 2),
                                        Text(l10n.zoneLabel(agent.zone!.name!),
                                            style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                                      ],
                                    ],
                                  ),
                                ),
                                StatusChip(status: agent.status),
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
