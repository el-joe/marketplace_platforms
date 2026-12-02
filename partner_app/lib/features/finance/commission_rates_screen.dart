import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/status_labels.dart';
import '../../core/theme/app_theme.dart';
import '../../shared/widgets/empty_state.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/loading_view.dart';
import '../../shared/widgets/p_card.dart';
import 'finance_provider.dart';
import '../../core/i18n/locale_controller.dart';

class CommissionRatesScreen extends ConsumerWidget {
  const CommissionRatesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final ratesAsync = ref.watch(commissionRatesProvider);

    return Scaffold(
      appBar: AppBar(title: Text(context.l10n.commissionRates)),
      body: ratesAsync.when(
        loading: () => const LoadingView(),
        error: (e, _) => ErrorView(
          message: e is ApiException ? e.message : context.l10n.commissionRatesLoadFailed,
          onRetry: () => ref.invalidate(commissionRatesProvider),
        ),
        data: (rates) => RefreshIndicator(
          onRefresh: () async => ref.invalidate(commissionRatesProvider),
          child: rates.isEmpty
              ? ListView(children: [
                  const SizedBox(height: 120),
                  EmptyState(message: context.l10n.noCommissionRules, icon: Icons.percent_outlined),
                ])
              : ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: rates.length,
                  separatorBuilder: (_, __) => const SizedBox(height: 10),
                  itemBuilder: (context, index) {
                    final r = rates[index];
                    return PCard(
                      child: Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text('${r['category_name'] ?? context.l10n.allCategories}', style: const TextStyle(fontWeight: FontWeight.w600)),
                                const SizedBox(height: 4),
                                Text(context.l10n.scopeValue(r['scope'] != null ? statusLabel(context.l10n, '${r['scope']}') : '-'), style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                              ],
                            ),
                          ),
                          Text('${r['rate_pct'] ?? '-'}%', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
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
