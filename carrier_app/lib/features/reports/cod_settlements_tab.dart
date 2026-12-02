import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/locale_controller.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/empty_view.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/loading_view.dart';
import '../../shared/widgets/status_chip.dart';
import 'reports_provider.dart';
import 'widgets/horizontal_data_table.dart';
import 'widgets/report_stat_row.dart';

class CodSettlementsTab extends ConsumerWidget {
  const CodSettlementsTab({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final codAsync = ref.watch(codSettlementsReportProvider);
    final l10n = context.l10n;

    return codAsync.when(
      loading: () => const LoadingView(),
      error: (e, _) => ErrorView(
        message: e is ApiException ? e.message : l10n.codReportLoadFailed,
        onRetry: () => ref.invalidate(codSettlementsReportProvider),
      ),
      data: (data) {
        final stats = (data['stats'] as Map?)?.cast<String, dynamic>() ?? {};
        final currency = data['currency'] as String? ?? '';
        final items = (data['items'] as List? ?? []).cast<Map<String, dynamic>>();

        return RefreshIndicator(
          onRefresh: () async => ref.invalidate(codSettlementsReportProvider),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              ReportStatRow(stats: [
                ReportStat(label: l10n.pendingCash, value: MoneyFormatter.formatCompact((stats['pending_cash'] as num?) ?? 0, currency)),
                ReportStat(label: l10n.settledMonth, value: MoneyFormatter.formatCompact((stats['settled_month'] as num?) ?? 0, currency)),
                ReportStat(label: l10n.disputed, value: '${stats['disputed'] ?? 0}'),
                ReportStat(label: l10n.discrepancies, value: '${stats['discrepancies'] ?? 0}'),
              ]),
              const SizedBox(height: 20),
              if (items.isEmpty)
                EmptyView(message: l10n.noCodSettlements)
              else
                HorizontalDataTable(
                  columns: [
                    DataColumn(label: Text(l10n.colAgent)),
                    DataColumn(label: Text(l10n.colPeriod)),
                    DataColumn(label: Text(l10n.colCollected)),
                    DataColumn(label: Text(l10n.colNetToRemit)),
                    DataColumn(label: Text(l10n.colStatus)),
                  ],
                  rows: items
                      .map((row) => DataRow(cells: [
                            DataCell(Text(row['agent_name']?.toString() ?? '-')),
                            DataCell(Text(
                                '${DateFormatter.date(DateTime.tryParse(row['period_start']?.toString() ?? ''))} ${context.arrow} ${DateFormatter.date(DateTime.tryParse(row['period_end']?.toString() ?? ''))}')),
                            DataCell(Text(MoneyFormatter.format((row['total_cod_collected'] as num?) ?? 0, currency))),
                            DataCell(Text(MoneyFormatter.format((row['net_to_remit'] as num?) ?? 0, currency))),
                            DataCell(StatusChip(status: row['status']?.toString() ?? '')),
                          ]))
                      .toList(),
                ),
            ],
          ),
        );
      },
    );
  }
}
