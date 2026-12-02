import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/json.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/paged_list_view.dart';
import '../../shared/widgets/stat_card.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/widgets/t_card.dart';
import 'campaigns_repository.dart';

class CampaignsListScreen extends ConsumerWidget {
  const CampaignsListScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = ref.watch(campaignsProvider);
    final notifier = ref.read(campaignsProvider.notifier);
    final l10n = context.l10n;
    final stats = asMap(state.extra['stats']);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.campaigns)),
      body: PagedListView<Map<String, dynamic>>(
        state: state,
        notifier: notifier,
        emptyMessage: l10n.noCampaigns,
        emptyIcon: Icons.campaign_outlined,
        header: stats.isEmpty
            ? null
            : Row(
                children: [
                  Expanded(child: StatCard(label: l10n.totalCampaigns, value: '${asInt(stats['total'])}')),
                  const SizedBox(width: 8),
                  Expanded(child: StatCard(label: l10n.activeCampaigns, value: '${asInt(stats['active'])}', color: AppColors.success)),
                  const SizedBox(width: 8),
                  Expanded(child: StatCard(label: l10n.commissionSpent, value: MoneyFormatter.amount(stats['commission_spent'], null))),
                ],
              ),
        itemBuilder: (context, c) => CampaignCard(campaign: c),
      ),
    );
  }
}

class CampaignCard extends StatelessWidget {
  const CampaignCard({super.key, required this.campaign});

  final Map<String, dynamic> campaign;

  @override
  Widget build(BuildContext context) {
    final c = campaign;
    final l10n = context.l10n;
    final currency = asStr(c['currency']);
    final max = asNum(c['max_commission_budget']) ?? 0;
    final spent = asNum(c['commission_budget_spent']) ?? 0;
    return TCard(
      onTap: () => context.push('/campaigns/${c['id']}'),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(child: Text('${c['title'] ?? '-'}', style: const TextStyle(fontWeight: FontWeight.bold))),
              if (c['status'] != null) StatusChip(status: '${c['status']}', type: StatusChipType.campaign),
            ],
          ),
          if (c['trip'] != null) ...[
            const SizedBox(height: 4),
            Text('${c['trip']}', style: const TextStyle(color: AppColors.textSecondary, fontSize: 12)),
          ],
          const SizedBox(height: 10),
          LinearProgressIndicator(
            value: max > 0 ? (spent / max).clamp(0, 1).toDouble() : 0,
            backgroundColor: AppColors.background,
            borderRadius: BorderRadius.circular(4),
          ),
          const SizedBox(height: 6),
          Text(
            l10n.budgetSpentOf(MoneyFormatter.format(spent, currency), MoneyFormatter.format(max, currency)),
            style: const TextStyle(fontSize: 12),
          ),
          const SizedBox(height: 4),
          Text(
            [
              if (c['invitations_count'] != null) l10n.invitationsAccepted(asInt(c['accepted_count']), asInt(c['invitations_count'])),
              if (c['ends_at'] != null) l10n.endsOn(DateFormatter.date(c['ends_at'])),
            ].join(' · '),
            style: const TextStyle(color: AppColors.textSecondary, fontSize: 12),
          ),
        ],
      ),
    );
  }
}
