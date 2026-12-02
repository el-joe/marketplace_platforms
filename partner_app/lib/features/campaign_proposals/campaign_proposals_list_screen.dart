import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../shared/widgets/empty_state.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/loading_view.dart';
import '../../shared/widgets/p_card.dart';
import 'campaign_proposal_strings.dart';
import 'campaign_proposals_provider.dart';

/// Statuses of a vendor proposal (CampaignProposal::STATUSES), in filter order.
const proposalStatuses = ['draft', 'submitted', 'under_review', 'changes_requested', 'accepted', 'rejected', 'withdrawn'];

/// Same colour rules as the web badge (CampaignProposal::statusColor).
Color proposalStatusColor(String? status) => switch (status) {
  'accepted' => AppTheme.success,
  'rejected' || 'withdrawn' => AppTheme.error,
  'changes_requested' => AppTheme.warning,
  'submitted' || 'under_review' => AppTheme.primary,
  _ => AppTheme.textSecondary,
};

class ProposalStatusPill extends StatelessWidget {
  final String? status;

  const ProposalStatusPill({super.key, required this.status});

  @override
  Widget build(BuildContext context) {
    final color = proposalStatusColor(status);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: color.withValues(alpha: 0.16), borderRadius: BorderRadius.circular(20)),
      child: Text(
        CpStrings.of(context).status(status),
        style: TextStyle(color: color, fontSize: 12, fontWeight: FontWeight.w600),
      ),
    );
  }
}

/// Partner › Campaign proposals (M2-18): the vendor's proposals with their review status.
class CampaignProposalsListScreen extends ConsumerWidget {
  const CampaignProposalsListScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final s = CpStrings.of(context);
    final proposalsAsync = ref.watch(campaignProposalsProvider);
    final filter = ref.watch(campaignProposalsStatusFilterProvider);

    return CpDirectionality(
      child: Scaffold(
        appBar: AppBar(title: Text(s.title)),
        floatingActionButton: FloatingActionButton.extended(
          onPressed: () async {
            await context.push('/campaign-proposals/new');
            ref.read(campaignProposalsProvider.notifier).refresh();
          },
          icon: const Icon(Icons.add),
          label: Text(s.newProposal),
        ),
        body: Column(
          children: [
            SizedBox(
              height: 52,
              child: ListView(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
                children: [
                  for (final status in [null, ...proposalStatuses])
                    Padding(
                      padding: const EdgeInsetsDirectional.only(end: 8),
                      child: ChoiceChip(
                        label: Text(status == null ? s.all : s.status(status)),
                        selected: filter == status,
                        onSelected: (_) => ref.read(campaignProposalsStatusFilterProvider.notifier).state = status,
                      ),
                    ),
                ],
              ),
            ),
            Expanded(
              child: proposalsAsync.when(
                loading: () => const LoadingView(),
                error: (e, _) => ErrorView(
                  message: e is ApiException ? e.message : s.loadFailed,
                  onRetry: () => ref.read(campaignProposalsProvider.notifier).refresh(),
                ),
                data: (paginated) => RefreshableList(
                  onRefresh: () => ref.read(campaignProposalsProvider.notifier).refresh(),
                  isEmpty: paginated.items.isEmpty,
                  emptyMessage: '${s.none}\n\n${s.intro}',
                  emptyIcon: Icons.local_offer_outlined,
                  child: ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 8, 16, 96),
                    itemCount: paginated.items.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 10),
                    itemBuilder: (context, index) {
                      final p = paginated.items[index];
                      final start = DateFormatter.parse(p['proposed_start_at'] as String?);
                      return PCard(
                        onTap: () async {
                          await context.push('/campaign-proposals/${p['id']}');
                          ref.read(campaignProposalsProvider.notifier).refresh();
                        },
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(
                                  child: Text('${p['title'] ?? '-'}', style: const TextStyle(fontWeight: FontWeight.w600)),
                                ),
                                const SizedBox(width: 8),
                                ProposalStatusPill(status: p['status'] as String?),
                              ],
                            ),
                            const SizedBox(height: 6),
                            Text(
                              '${s.campaignType(p['campaign_type'] as String?)} · ${s.itemsCount((p['items_count'] as num?)?.toInt() ?? 0)}',
                              style: const TextStyle(color: AppTheme.textSecondary, fontSize: 13),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              '${DateFormatter.date(start)} · ${s.daysShort(p['proposed_days'] ?? '-')}',
                              style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12),
                            ),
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
      ),
    );
  }
}
