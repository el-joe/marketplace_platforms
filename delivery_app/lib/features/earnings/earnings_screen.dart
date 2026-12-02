import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/locale_controller.dart';
import '../../core/i18n/status_labels.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/d_card.dart';
import '../../shared/widgets/empty_view.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/skeleton_list.dart';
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
        loading: () => const SkeletonList(count: 3),
        error: (e, _) => ErrorView(
          message: e is ApiException ? e.message : l10n.earningsLoadFailed,
          onRetry: () => ref.read(earningsProvider.notifier).refresh(),
        ),
        data: (summary) => RefreshIndicator(
          onRefresh: () => ref.read(earningsProvider.notifier).refresh(),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              // Today hero (brand teal).
              Container(
                padding: const EdgeInsetsDirectional.all(20),
                decoration: BoxDecoration(
                  color: AppTheme.primary,
                  borderRadius: BorderRadius.circular(AppTheme.radiusCard),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l10n.today, style: const TextStyle(color: AppTheme.onBrand, fontSize: 14)),
                    const SizedBox(height: 6),
                    FittedBox(
                      fit: BoxFit.scaleDown,
                      alignment: AlignmentDirectional.centerStart,
                      child: Text(
                        MoneyFormatter.format(summary.todayTotal, summary.currency),
                        style: const TextStyle(
                          color: AppTheme.onBrand,
                          fontSize: 30,
                          fontWeight: FontWeight.w700,
                          fontFeatures: [FontFeature.tabularFigures()],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              if (summary.days.isEmpty)
                Padding(
                  padding: const EdgeInsetsDirectional.only(top: 32),
                  child: EmptyView(message: l10n.noEarnings, icon: Icons.payments_outlined),
                )
              else
                ...summary.days.map((day) => Padding(
                      padding: const EdgeInsetsDirectional.only(bottom: 12),
                      child: DCard(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    DateFormatter.dateString(day.date),
                                    textDirection: TextDirection.ltr,
                                    textAlign: Directionality.of(context) == TextDirection.rtl ? TextAlign.right : TextAlign.left,
                                    style: const TextStyle(fontWeight: FontWeight.w700),
                                  ),
                                ),
                                Text(
                                  MoneyFormatter.format(day.total, summary.currency),
                                  style: const TextStyle(color: AppTheme.primary, fontWeight: FontWeight.w700),
                                ),
                              ],
                            ),
                            const Divider(height: 24),
                            ...day.earnings.map((e) => Padding(
                                  padding: const EdgeInsets.symmetric(vertical: 4),
                                  child: Row(
                                    children: [
                                      Expanded(
                                        child: Text(e.earningType == null ? '-' : earningTypeLabel(l10n, e.earningType!),
                                            style: const TextStyle(color: AppTheme.textSecondary)),
                                      ),
                                      Text(DateFormatter.time(e.earnedAt),
                                          textDirection: TextDirection.ltr,
                                          style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                                      const SizedBox(width: 12),
                                      Text(
                                        MoneyFormatter.format(e.amount, e.currency ?? summary.currency),
                                        style: const TextStyle(fontWeight: FontWeight.w600),
                                      ),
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
