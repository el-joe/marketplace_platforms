import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/locale_controller.dart';
import '../../core/i18n/status_labels.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/d_card.dart';
import '../../shared/widgets/empty_view.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/loading_view.dart';
import 'earnings_provider.dart';

class EarningsScreen extends ConsumerWidget {
  const EarningsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final earningsAsync = ref.watch(earningsProvider);
    final l10n = context.l10n;

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.earningsTitle),
        actions: [
          IconButton(
            icon: const Icon(Icons.account_balance_wallet_outlined),
            onPressed: () => context.push('/wallet'),
            tooltip: l10n.wallet,
          ),
          IconButton(
            icon: const Icon(Icons.receipt_long_outlined),
            onPressed: () => context.push('/cod-settlements'),
            tooltip: l10n.codSettlements,
          ),
        ],
      ),
      body: earningsAsync.when(
        loading: () => const LoadingView(),
        error: (e, _) => ErrorView(
          message: e is ApiException ? e.message : l10n.earningsLoadFailed,
          onRetry: () => ref.read(earningsProvider.notifier).refresh(),
        ),
        data: (summary) => RefreshIndicator(
          onRefresh: () => ref.read(earningsProvider.notifier).refresh(),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              DCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l10n.today, style: TextStyle(color: Colors.grey.shade600)),
                    const SizedBox(height: 4),
                    Text(
                      MoneyFormatter.format(summary.todayTotal, summary.currency),
                      style: const TextStyle(fontSize: 28, fontWeight: FontWeight.bold),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 24),
              if (summary.days.isEmpty)
                EmptyView(message: l10n.noEarnings, icon: Icons.payments_outlined)
              else
                ...summary.days.map((day) => Padding(
                      padding: const EdgeInsetsDirectional.only(bottom: 12),
                      child: DCard(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Text(DateFormatter.dateString(day.date), style: const TextStyle(fontWeight: FontWeight.w600)),
                                const Spacer(),
                                Text(MoneyFormatter.format(day.total, summary.currency)),
                              ],
                            ),
                            const Divider(height: 20),
                            ...day.earnings.map((e) => Padding(
                                  padding: const EdgeInsets.symmetric(vertical: 4),
                                  child: Row(
                                    children: [
                                      Expanded(
                                        child: Text(e.earningType == null ? '-' : earningTypeLabel(l10n, e.earningType!),
                                            style: TextStyle(color: Colors.grey.shade700)),
                                      ),
                                      Text(DateFormatter.time(e.earnedAt),
                                          style: TextStyle(color: Colors.grey.shade500, fontSize: 12)),
                                      const SizedBox(width: 12),
                                      Text(MoneyFormatter.format(e.amount, e.currency ?? summary.currency)),
                                    ],
                                  ),
                                )),
                          ],
                        ),
                      ),
                    )),
            ],
          ),
        ),
      ),
    );
  }
}
