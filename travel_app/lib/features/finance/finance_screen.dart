import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/json.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/state/date_range.dart';
import '../../shared/widgets/empty_state.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/info_row.dart';
import '../../shared/widgets/paged_list_view.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/widgets/t_card.dart';
import '../../shared/widgets/ui_kit.dart';
import 'finance_repository.dart';

/// Wallet / revenue / payouts / sales report — all read-only.
class FinanceScreen extends StatelessWidget {
  const FinanceScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return DefaultTabController(
      length: 4,
      child: Scaffold(
        appBar: AppBar(
          title: Text(l10n.navFinance),
          actions: const [DateRangeAction()],
          bottom: TabBar(
            isScrollable: true,
            tabAlignment: TabAlignment.start,
            tabs: [
              Tab(text: l10n.wallet),
              Tab(text: l10n.revenue),
              Tab(text: l10n.payouts),
              Tab(text: l10n.salesReport),
            ],
          ),
        ),
        body: const TabBarView(children: [_WalletTab(), _RevenueTab(), _PayoutsTab(), _SalesReportTab()]),
      ),
    );
  }
}

class _WalletTab extends ConsumerWidget {
  const _WalletTab();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = ref.watch(walletProvider);
    final notifier = ref.read(walletProvider.notifier);
    final l10n = context.l10n;
    final wallet = state.extra['wallet'];

    if (!state.isLoading && state.error == null && wallet is! Map) {
      return RefreshableList(
        onRefresh: notifier.refresh,
        isEmpty: true,
        emptyMessage: l10n.walletUnavailable,
        emptyIcon: Icons.account_balance_wallet_outlined,
        child: const SizedBox.shrink(),
      );
    }
    final w = asMap(wallet);
    final currency = asStr(w['currency']);
    final withdrawals = asMapList(state.extra['withdrawal_requests']);

    return PagedListView<Map<String, dynamic>>(
      state: state,
      notifier: notifier,
      emptyMessage: l10n.noTransactions,
      emptyIcon: Icons.receipt_long_outlined,
      header: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Container(
            padding: const EdgeInsetsDirectional.all(20),
            decoration: BoxDecoration(color: AppColors.brand, borderRadius: BorderRadius.circular(AppRadius.card)),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Icon(Icons.account_balance_wallet, color: AppColors.onBrand, size: 20),
                    const SizedBox(width: 8),
                    Text(l10n.balance, style: TextStyle(color: AppColors.onBrand.withValues(alpha: 0.85))),
                  ],
                ),
                const SizedBox(height: 8),
                Text(
                  MoneyFormatter.format(w['balance'], currency),
                  style: const TextStyle(fontSize: 28, fontWeight: FontWeight.bold, color: AppColors.onBrand),
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    const Icon(Icons.hourglass_empty, color: AppColors.onBrand, size: 16),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        '${l10n.pendingBalance}  ${MoneyFormatter.format(w['pending_balance'], currency)}',
                        style: const TextStyle(color: AppColors.onBrand, fontWeight: FontWeight.w600, fontSize: 13),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          if (w['is_frozen'] == true) ...[
            const SizedBox(height: 8),
            TCard(child: Text(l10n.walletFrozen, style: const TextStyle(color: AppColors.error))),
          ],
          if (withdrawals.isNotEmpty) ...[
            SectionTitle(l10n.withdrawalRequests),
            for (final r in withdrawals)
              Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: TCard(
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(MoneyFormatter.format(r['amount'], asStr(r['currency']) ?? currency),
                                style: const TextStyle(fontWeight: FontWeight.w600)),
                            Text(DateFormatter.date(r['created_at']),
                                style: const TextStyle(color: AppColors.textSecondary, fontSize: 12)),
                          ],
                        ),
                      ),
                      if (r['status'] != null) StatusChip(status: '${r['status']}', type: StatusChipType.bankAccount),
                    ],
                  ),
                ),
              ),
          ],
          SectionTitle(l10n.transactions),
        ],
      ),
      itemBuilder: (context, t) {
        final amount = asNum(t['amount']) ?? 0;
        final isDebit = t['type'] == 'debit' || amount < 0;
        return TCard(
          child: Row(
            children: [
              IconTile(
                icon: isDebit ? Icons.south_west : Icons.north_east,
                color: isDebit ? AppColors.error : AppColors.success,
                size: 36,
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('${t['description'] ?? '-'}', maxLines: 2, overflow: TextOverflow.ellipsis),
                    Text(DateFormatter.dateTime(t['created_at']),
                        style: const TextStyle(color: AppColors.textSecondary, fontSize: 12)),
                  ],
                ),
              ),
              Text(
                MoneyFormatter.format(amount, currency),
                style: TextStyle(fontWeight: FontWeight.w600, color: isDebit ? AppColors.error : AppColors.success),
              ),
            ],
          ),
        );
      },
    );
  }
}

class _RevenueTab extends ConsumerWidget {
  const _RevenueTab();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(revenueProvider);
    final l10n = context.l10n;
    Future<void> refresh() => ref.refresh(revenueProvider.future);

    return async.when(
      loading: () => const SkeletonList(count: 4),
      error: (e, _) => ErrorView(error: e, onRetry: refresh),
      data: (data) {
        final summary = asMapList(data['summary']);
        final monthly = asMapList(data['monthly_breakdown']);
        final rate = asNum(data['commission_rate']);
        return RefreshIndicator(
          onRefresh: refresh,
          child: ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(16),
            children: [
              PeriodLabel(from: data['date_from'], to: data['date_to']),
              if (rate != null)
                Text(l10n.commissionRate('${(rate * 100).toStringAsFixed(rate * 100 % 1 == 0 ? 0 : 1)}%'),
                    style: const TextStyle(color: AppColors.textSecondary, fontSize: 12)),
              if (summary.isEmpty && monthly.isEmpty) ...[
                const SizedBox(height: 60),
                EmptyState(message: l10n.noRevenue, icon: Icons.attach_money),
              ],
              for (final s in summary) ...[
                SectionTitle(asStr(s['currency']) ?? ''),
                TCard(
                  child: Column(
                    children: [
                      InfoRow(label: l10n.gross, value: MoneyFormatter.format(s['gross'], asStr(s['currency']))),
                      InfoRow(label: l10n.commission, value: MoneyFormatter.format(s['commission'], asStr(s['currency']))),
                      InfoRow(
                        label: l10n.netRevenue,
                        value: MoneyFormatter.format(s['net_revenue'], asStr(s['currency'])),
                        valueColor: AppColors.success,
                      ),
                      InfoRow(label: l10n.completedBookings, value: '${asInt(s['bookings_count'])}'),
                    ],
                  ),
                ),
              ],
              if (monthly.isNotEmpty) ...[
                SectionTitle(l10n.monthlyBreakdown),
                for (final m in monthly) _MonthRow(row: m, net: m['net'], gross: m['revenue']),
              ],
            ],
          ),
        );
      },
    );
  }
}

class _MonthRow extends StatelessWidget {
  const _MonthRow({required this.row, required this.net, required this.gross});

  final Map<String, dynamic> row;
  final Object? net;
  final Object? gross;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final currency = asStr(row['currency']);
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: TCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(DateFormatter.month(row['month'] ?? row['period']),
                      style: const TextStyle(fontWeight: FontWeight.bold)),
                ),
                Text(l10n.bookingsCount(asInt(row['bookings_count'])),
                    style: const TextStyle(color: AppColors.textSecondary, fontSize: 12)),
              ],
            ),
            const SizedBox(height: 6),
            InfoRow(label: l10n.gross, value: MoneyFormatter.format(gross, currency)),
            InfoRow(label: l10n.commission, value: MoneyFormatter.format(row['commission'], currency)),
            InfoRow(label: l10n.net, value: MoneyFormatter.format(net, currency), valueColor: AppColors.success),
          ],
        ),
      ),
    );
  }
}

class _PayoutsTab extends ConsumerWidget {
  const _PayoutsTab();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(payoutsProvider);
    final l10n = context.l10n;
    Future<void> refresh() => ref.refresh(payoutsProvider.future);

    return async.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (e, _) => ErrorView(error: e, onRetry: refresh),
      data: (rows) => RefreshableList(
        onRefresh: refresh,
        isEmpty: rows.isEmpty,
        emptyMessage: l10n.noPayouts,
        emptyIcon: Icons.payments_outlined,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(16),
          children: [
            Text(l10n.payoutsHint, style: const TextStyle(color: AppColors.textSecondary, fontSize: 12)),
            const SizedBox(height: 8),
            for (final r in rows) _MonthRow(row: r, net: r['net_payout'], gross: r['gross']),
          ],
        ),
      ),
    );
  }
}

class _SalesReportTab extends ConsumerWidget {
  const _SalesReportTab();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = ref.watch(salesReportProvider);
    final notifier = ref.read(salesReportProvider.notifier);
    final l10n = context.l10n;

    return PagedListView<Map<String, dynamic>>(
      state: state,
      notifier: notifier,
      emptyMessage: l10n.noSales,
      emptyIcon: Icons.receipt_long_outlined,
      header: PeriodLabel(from: state.extra['date_from'], to: state.extra['date_to']),
      itemBuilder: (context, b) {
        final currency = asStr(b['currency']);
        return TCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(child: Text('${b['booking_number'] ?? '-'}', style: const TextStyle(fontWeight: FontWeight.bold))),
                  if (b['status'] != null) StatusChip(status: '${b['status']}'),
                ],
              ),
              const SizedBox(height: 4),
              Text('${b['package_title'] ?? '-'}', style: const TextStyle(fontSize: 13)),
              Text(
                '${DateFormatter.date(b['date'])} · ${l10n.travelersCount(asInt(b['travelers_count']))}',
                style: const TextStyle(color: AppColors.textSecondary, fontSize: 12),
              ),
              const SizedBox(height: 6),
              InfoRow(label: l10n.total, value: MoneyFormatter.format(b['total_price'], currency)),
              InfoRow(label: l10n.commission, value: MoneyFormatter.format(b['commission'], currency)),
              InfoRow(label: l10n.net, value: MoneyFormatter.format(b['net'], currency), valueColor: AppColors.success),
            ],
          ),
        );
      },
    );
  }
}
