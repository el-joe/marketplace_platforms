import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/utils/json.dart';
import '../../shared/widgets/empty_state.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/info_row.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/widgets/t_card.dart';
import 'profile_repository.dart';

class BankAccountsScreen extends ConsumerWidget {
  const BankAccountsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(bankAccountsProvider);
    final l10n = context.l10n;
    Future<void> refresh() => ref.refresh(bankAccountsProvider.future);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.bankAccounts)),
      body: async.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => ErrorView(error: e, onRetry: refresh),
        data: (accounts) => RefreshableList(
          onRefresh: refresh,
          isEmpty: accounts.isEmpty,
          emptyMessage: l10n.noBankAccounts,
          emptyIcon: Icons.account_balance_outlined,
          child: ListView.separated(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(16),
            itemCount: accounts.length,
            separatorBuilder: (_, _) => const SizedBox(height: 8),
            itemBuilder: (context, i) {
              final a = accounts[i];
              return TCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(child: Text('${a['bank_name'] ?? '-'}', style: const TextStyle(fontWeight: FontWeight.bold))),
                        if (a['is_primary'] == true || a['is_primary'] == 1) ...[
                          Chip(label: Text(l10n.primary), visualDensity: VisualDensity.compact),
                          const SizedBox(width: 6),
                        ],
                        if (a['verification_status'] != null)
                          StatusChip(status: '${a['verification_status']}', type: StatusChipType.bankAccount),
                      ],
                    ),
                    const SizedBox(height: 6),
                    InfoRow(label: l10n.accountHolder, value: asStr(a['account_holder_name'])),
                    InfoRow(label: l10n.iban, value: asStr(a['iban_masked'])),
                    InfoRow(label: l10n.swift, value: asStr(a['swift_code'])),
                    InfoRow(label: l10n.branch, value: asStr(a['branch'])),
                    InfoRow(label: l10n.currency, value: asStr(a['currency'])),
                  ],
                ),
              );
            },
          ),
        ),
      ),
    );
  }
}
