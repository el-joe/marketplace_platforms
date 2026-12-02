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
import '../../shared/widgets/loading_view.dart';
import 'wallet_provider.dart';

class WalletScreen extends ConsumerWidget {
  const WalletScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final walletAsync = ref.watch(walletProvider);
    final transactionsAsync = ref.watch(walletTransactionsProvider);
    final l10n = context.l10n;
    // Transactions carry no currency of their own; they are in the wallet's.
    final currency = walletAsync.valueOrNull?.currency;

    return Scaffold(
      appBar: AppBar(title: Text(l10n.wallet)),
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(walletProvider);
          ref.invalidate(walletTransactionsProvider);
        },
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            walletAsync.when(
              loading: () => const LoadingView(),
              error: (e, _) => ErrorView(message: e is ApiException ? e.message : l10n.walletLoadFailed),
              data: (wallet) => DCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l10n.balance, style: TextStyle(color: Colors.grey.shade600)),
                    const SizedBox(height: 4),
                    Text(
                      MoneyFormatter.format(wallet.balance, wallet.currency),
                      style: const TextStyle(fontSize: 28, fontWeight: FontWeight.bold),
                    ),
                    if (wallet.pendingBalance != 0) ...[
                      const SizedBox(height: 4),
                      Text(l10n.pendingAmount(MoneyFormatter.format(wallet.pendingBalance, wallet.currency)),
                          style: TextStyle(color: Colors.grey.shade600)),
                    ],
                    if (wallet.isFrozen) ...[
                      const SizedBox(height: 8),
                      Text(l10n.walletFrozen, style: const TextStyle(color: AppTheme.danger)),
                    ],
                    const SizedBox(height: 16),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton(
                        onPressed: wallet.isFrozen ? null : () => context.push('/wallet/withdraw'),
                        child: Text(l10n.requestWithdrawal),
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 24),
            Text(l10n.transactions, style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 12),
            transactionsAsync.when(
              loading: () => const LoadingView(),
              error: (e, _) => ErrorView(message: e is ApiException ? e.message : l10n.transactionsLoadFailed),
              data: (paginated) => paginated.items.isEmpty
                  ? EmptyView(message: l10n.noTransactions, icon: Icons.receipt_long_outlined)
                  : Column(
                      children: paginated.items
                          .map((t) => DCard(
                                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                                child: Row(
                                  children: [
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text(t.description ?? (t.type == null ? '-' : statusLabel(l10n, t.type!))),
                                          Text(DateFormatter.dateTime(t.createdAt),
                                              style: TextStyle(color: Colors.grey.shade500, fontSize: 12)),
                                        ],
                                      ),
                                    ),
                                    Text(
                                      MoneyFormatter.formatSigned(t.amount, currency),
                                      style: TextStyle(
                                        fontWeight: FontWeight.w600,
                                        color: t.amount >= 0 ? AppTheme.success : AppTheme.danger,
                                      ),
                                    ),
                                  ],
                                ),
                              ))
                          .map((w) => Padding(padding: const EdgeInsetsDirectional.only(bottom: 8), child: w))
                          .toList(),
                    ),
            ),
          ],
        ),
      ),
    );
  }
}
