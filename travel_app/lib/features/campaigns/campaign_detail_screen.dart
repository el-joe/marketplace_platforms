import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/json.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/empty_state.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/info_row.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/widgets/t_card.dart';
import 'campaigns_repository.dart';

class CampaignDetailScreen extends ConsumerWidget {
  const CampaignDetailScreen({super.key, required this.id});

  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(campaignDetailProvider(id));
    final l10n = context.l10n;
    Future<void> refresh() => ref.refresh(campaignDetailProvider(id).future);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.campaignDetails)),
      body: async.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => ErrorView(error: e, onRetry: refresh),
        data: (c) {
          final currency = asStr(c['currency']);
          final invitations = asMapList(c['invitations']);
          return RefreshIndicator(
            onRefresh: refresh,
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text('${c['title'] ?? '-'}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                    ),
                    if (c['status'] != null) StatusChip(status: '${c['status']}', type: StatusChipType.campaign),
                  ],
                ),
                const SizedBox(height: 12),
                TCard(
                  child: Column(
                    children: [
                      InfoRow(label: l10n.trip, value: asStr(c['trip'])),
                      InfoRow(label: l10n.maxBudget, value: MoneyFormatter.format(c['max_commission_budget'], currency)),
                      InfoRow(label: l10n.budgetSpent, value: MoneyFormatter.format(c['commission_budget_spent'], currency)),
                      InfoRow(label: l10n.influencerReserved, value: MoneyFormatter.format(c['influencer_fixed_reserved'], currency)),
                      InfoRow(label: l10n.openToAffiliates, value: c['open_to_affiliates'] == true ? l10n.yes : l10n.no),
                      InfoRow(label: l10n.endsAt, value: DateFormatter.date(c['ends_at'])),
                      InfoRow(label: l10n.createdAt, value: DateFormatter.date(c['created_at'])),
                    ],
                  ),
                ),
                SectionTitle(l10n.invitations),
                if (invitations.isEmpty)
                  EmptyState(message: l10n.noInvitations, icon: Icons.group_outlined)
                else
                  for (final inv in invitations)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: TCard(
                        child: Row(
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text('${inv['marketer_name'] ?? '-'}', style: const TextStyle(fontWeight: FontWeight.w600)),
                                  const SizedBox(height: 2),
                                  Text(
                                    l10n.conversionsCount(asInt(inv['total_conversions'])),
                                    style: const TextStyle(color: AppColors.textSecondary, fontSize: 12),
                                  ),
                                ],
                              ),
                            ),
                            if (inv['status'] != null) StatusChip(status: '${inv['status']}', type: StatusChipType.campaign),
                          ],
                        ),
                      ),
                    ),
              ],
            ),
          );
        },
      ),
    );
  }
}
