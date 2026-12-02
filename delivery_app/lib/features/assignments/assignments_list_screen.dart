import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/locale_controller.dart';
import '../../shared/widgets/empty_view.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/skeleton_list.dart';
import 'assignments_provider.dart';
import 'widgets/assignment_card.dart';

class AssignmentsListScreen extends ConsumerWidget {
  const AssignmentsListScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final assignmentsAsync = ref.watch(assignmentsProvider);
    final l10n = context.l10n;

    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: Text(l10n.deliveriesTitle),
          bottom: TabBar(
            indicatorSize: TabBarIndicatorSize.tab,
            labelStyle: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14),
            tabs: [Tab(text: l10n.tabActive), Tab(text: l10n.tabCompletedToday)],
          ),
        ),
        body: assignmentsAsync.when(
          loading: () => const SkeletonList(),
          error: (e, _) => ErrorView(
            message: e is ApiException ? e.message : l10n.assignmentsLoadFailed,
            onRetry: () => ref.read(assignmentsProvider.notifier).refresh(),
          ),
          data: (dashboard) => TabBarView(
            children: [
              RefreshIndicator(
                onRefresh: () => ref.read(assignmentsProvider.notifier).refresh(),
                child: dashboard.active.isEmpty
                    ? ListView(children: [
                        const SizedBox(height: 96),
                        EmptyView(message: l10n.noActiveDeliveries, icon: Icons.local_shipping_outlined),
                      ])
                    : ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: dashboard.active.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 12),
                        itemBuilder: (context, index) {
                          final a = dashboard.active[index];
                          return AssignmentCard(assignment: a, onTap: () => context.push('/assignments/${a.id}'));
                        },
                      ),
              ),
              RefreshIndicator(
                onRefresh: () => ref.read(assignmentsProvider.notifier).refresh(),
                child: dashboard.completedToday.isEmpty
                    ? ListView(children: [
                        const SizedBox(height: 96),
                        EmptyView(message: l10n.noCompletedToday, icon: Icons.check_circle_outline),
                      ])
                    : ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: dashboard.completedToday.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 12),
                        itemBuilder: (context, index) {
                          final a = dashboard.completedToday[index];
                          return AssignmentCard(assignment: a, onTap: () => context.push('/assignments/${a.id}'));
                        },
                      ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
