import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/loading_view.dart';
import '../../shared/widgets/notification_bell.dart';
import '../../shared/widgets/p_card.dart';
import '../../shared/widgets/ui_kit.dart';
import '../auth/auth_provider.dart';
import 'finance_provider.dart';
import '../../core/i18n/locale_controller.dart';

/// Finance tab landing screen — summary at a glance, with quick links to
/// payouts, ledger, commission rates, sales report and bank accounts (each
/// their own read-only screen given how much data every one of them holds).
class FinanceScreen extends ConsumerWidget {
  const FinanceScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final summaryAsync = ref.watch(financeSummaryProvider);
    final currency = ref.watch(authProvider).admin?.vendor.currencyCode;
    final l10n = context.l10n;

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.navFinance),
        actions: const [NotificationBell(), SizedBox(width: 8)],
      ),
      body: summaryAsync.when(
        loading: () => const LoadingView(),
        error: (e, _) => ErrorView(
          message: e is ApiException ? e.message : l10n.financeSummaryLoadFailed,
          onRetry: () => ref.invalidate(financeSummaryProvider),
        ),
        data: (s) => RefreshIndicator(
          onRefresh: () async => ref.invalidate(financeSummaryProvider),
          child: ListView(
            padding: const EdgeInsetsDirectional.fromSTEB(16, 8, 16, 24),
            children: [
              Container(
                padding: const EdgeInsetsDirectional.all(20),
                decoration: BoxDecoration(
                  color: AppTheme.brand,
                  borderRadius: BorderRadius.circular(AppTheme.radiusCard),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l10n.pendingPayout, style: TextStyle(color: AppTheme.onBrand.withValues(alpha: 0.85))),
                    const SizedBox(height: 6),
                    Text(MoneyFormatter.format(s['pending_payout'] as num?, currency),
                        style: const TextStyle(fontSize: 28, fontWeight: FontWeight.bold, color: AppTheme.onBrand)),
                    if (s['payout_on_hold'] == true) ...[
                      const SizedBox(height: 8),
                      Container(
                        padding: const EdgeInsetsDirectional.symmetric(horizontal: 10, vertical: 3),
                        decoration: BoxDecoration(color: AppTheme.background, borderRadius: BorderRadius.circular(999)),
                        child: Text(l10n.payoutOnHold,
                            style: const TextStyle(color: AppTheme.error, fontSize: 12, fontWeight: FontWeight.w600)),
                      ),
                    ],
                    const SizedBox(height: 12),
                    Text(l10n.nextPayout('${s['next_payout_date'] ?? '-'}', '${s['payout_schedule'] ?? '-'}'),
                        style: TextStyle(color: AppTheme.onBrand.withValues(alpha: 0.85), fontSize: 12)),
                    Text(l10n.lastPayout('${s['last_payout_date'] ?? '-'}'),
                        style: TextStyle(color: AppTheme.onBrand.withValues(alpha: 0.85), fontSize: 12)),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: _StatTile(
                      label: l10n.totalGmv,
                      value: MoneyFormatter.format(s['total_gmv'] as num?, currency),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: _StatTile(
                      label: l10n.commissionPaid,
                      value: MoneyFormatter.format(s['total_commission_paid'] as num?, currency),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              SectionHeader(title: l10n.details),
              GroupedCard(
                children: [
                  MenuRow(icon: Icons.payments_outlined, label: l10n.payouts, onTap: () => context.push('/finance/payouts')),
                  MenuRow(icon: Icons.receipt_outlined, label: l10n.transactions, onTap: () => context.push('/finance/transactions')),
                  MenuRow(icon: Icons.list_alt_outlined, label: l10n.ledger, onTap: () => context.push('/finance/ledger')),
                  MenuRow(icon: Icons.percent_outlined, label: l10n.commissionRates, onTap: () => context.push('/finance/commission-rates')),
                  MenuRow(icon: Icons.summarize_outlined, label: l10n.salesReport, onTap: () => context.push('/finance/sales-report')),
                  MenuRow(icon: Icons.account_balance_outlined, label: l10n.bankAccounts, onTap: () => context.push('/finance/bank-accounts')),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _StatTile extends StatelessWidget {
  final String label;
  final String value;

  const _StatTile({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return PCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
          const SizedBox(height: 6),
          Text(value, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16), overflow: TextOverflow.ellipsis),
        ],
      ),
    );
  }
}
