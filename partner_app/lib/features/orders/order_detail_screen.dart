import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/status_labels.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/loading_view.dart';
import '../../shared/widgets/p_card.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/widgets/ui_kit.dart';
import 'orders_provider.dart';
import '../../core/i18n/locale_controller.dart';

class OrderDetailScreen extends ConsumerWidget {
  final String subOrderNumber;

  const OrderDetailScreen({super.key, required this.subOrderNumber});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final orderAsync = ref.watch(orderDetailProvider(subOrderNumber));
    final l10n = context.l10n;

    return Scaffold(
      appBar: AppBar(title: LtrText(subOrderNumber)),
      body: orderAsync.when(
        loading: () => const LoadingView(),
        error: (e, _) => ErrorView(
          message: e is ApiException ? e.message : l10n.orderLoadFailed,
          onRetry: () => ref.invalidate(orderDetailProvider(subOrderNumber)),
        ),
        data: (o) {
          final currency = o['currency'] as String?;
          final financials = (o['financials'] as Map?)?.cast<String, dynamic>() ?? {};
          final customer = (o['customer'] as Map?)?.cast<String, dynamic>() ?? {};
          final address = (customer['address'] as Map?)?.cast<String, dynamic>() ?? {};
          final items = (o['items'] as List? ?? []).cast<Map<String, dynamic>>();
          final trackingEvents = (o['tracking_events'] as List? ?? []).cast<Map<String, dynamic>>();

          return RefreshIndicator(
            onRefresh: () async => ref.invalidate(orderDetailProvider(subOrderNumber)),
            child: ListView(
              padding: const EdgeInsetsDirectional.fromSTEB(16, 8, 16, 24),
              children: [
                PCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Text(l10n.orderNumber('${o['order_number'] ?? '-'}'),
                                style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
                          ),
                          if (o['status'] != null) StatusChip(status: '${o['status']}'),
                        ],
                      ),
                      const SizedBox(height: 10),
                      _iconLine(Icons.schedule_outlined,
                          l10n.placedAt(DateFormatter.dateTime(DateFormatter.parse(o['placed_at'] as String?)))),
                      if (o['tracking_number'] != null)
                        _iconLine(Icons.local_shipping_outlined,
                            l10n.trackingValue('${o['tracking_number']}', '${o['carrier_name'] ?? '-'}')),
                      if (o['sla_breached'] == true)
                        Padding(
                          padding: const EdgeInsetsDirectional.only(top: 8),
                          child: TagPill(label: l10n.slaBreached, color: AppTheme.error, icon: Icons.timer_off_outlined),
                        ),
                    ],
                  ),
                ),
                const SizedBox(height: 8),
                SectionHeader(title: l10n.customer),
                PCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _iconLine(Icons.person_outline, '${customer['name'] ?? '-'}', primary: true),
                      if (customer['phone'] != null) _iconLine(Icons.phone_outlined, '${customer['phone']}', ltr: true, primary: true),
                      _iconLine(Icons.place_outlined,
                          [address['city'], address['country']].where((e) => e != null).join(', '), primary: true),
                    ],
                  ),
                ),
                const SizedBox(height: 8),
                SectionHeader(title: l10n.itemsCount(items.length)),
                if (items.isNotEmpty)
                  GroupedCard(
                    children: items
                        .map((item) => Padding(
                              padding: const EdgeInsetsDirectional.symmetric(horizontal: 16, vertical: 12),
                              child: Row(
                                children: [
                                  const IconTile(icon: Icons.inventory_2_outlined, size: 36),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(context.field(item, 'name') ?? '${item['sku'] ?? l10n.item}',
                                            style: const TextStyle(fontWeight: FontWeight.w600)),
                                        const SizedBox(height: 4),
                                        Text(l10n.qtySku(item['quantity'] ?? 1, '${item['sku'] ?? '-'}'),
                                            style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                                      ],
                                    ),
                                  ),
                                  const SizedBox(width: 8),
                                  Text(MoneyFormatter.format(item['line_total'] as num?, currency),
                                      style: const TextStyle(fontWeight: FontWeight.w600)),
                                ],
                              ),
                            ))
                        .toList(),
                  ),
                const SizedBox(height: 8),
                SectionHeader(title: l10n.financials),
                PCard(
                  child: Column(
                    children: [
                      _row(l10n.subtotal, MoneyFormatter.format(financials['subtotal'] as num?, currency)),
                      _row(l10n.shipping, MoneyFormatter.format(financials['shipping'] as num?, currency)),
                      _row(l10n.tax, MoneyFormatter.format(financials['tax'] as num?, currency)),
                      _row(l10n.platformCommission, MoneyFormatter.format(financials['platform_commission'] as num?, currency)),
                      _row(l10n.gatewayFee, MoneyFormatter.format(financials['gateway_fee'] as num?, currency)),
                      const Divider(height: 20),
                      _row(l10n.yourPayout, MoneyFormatter.format(financials['vendor_payout'] as num?, currency), bold: true),
                    ],
                  ),
                ),
                if (trackingEvents.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  SectionHeader(title: l10n.tracking),
                  PCard(
                    child: Column(
                      children: [
                        for (var i = 0; i < trackingEvents.length; i++)
                          _TimelineEntry(
                            title:
                                '${trackingEvents[i]['status'] != null ? statusLabel(l10n, '${trackingEvents[i]['status']}') : ''} — ${trackingEvents[i]['description'] ?? ''}',
                            time: DateFormatter.dateTime(DateFormatter.parse(trackingEvents[i]['occurred_at'] as String?)),
                            isFirst: i == 0,
                            isLast: i == trackingEvents.length - 1,
                          ),
                      ],
                    ),
                  ),
                ],
              ],
            ),
          );
        },
      ),
    );
  }

  Widget _iconLine(IconData icon, String text, {bool ltr = false, bool primary = false}) {
    final style = TextStyle(color: primary ? AppTheme.textPrimary : AppTheme.textSecondary, fontSize: primary ? 14 : 13);
    return Padding(
      padding: const EdgeInsetsDirectional.symmetric(vertical: 3),
      child: Row(
        children: [
          Icon(icon, size: 16, color: AppTheme.textSecondary),
          const SizedBox(width: 8),
          Expanded(child: ltr ? Align(alignment: AlignmentDirectional.centerStart, child: LtrText(text, style: style)) : Text(text, style: style)),
        ],
      ),
    );
  }

  Widget _row(String label, String value, {bool bold = false}) => DetailRow(label: label, value: value, emphasis: bold);
}

/// One tracking event with a dot and a connecting line (newest first, as the API returns them).
class _TimelineEntry extends StatelessWidget {
  final String title;
  final String time;
  final bool isFirst;
  final bool isLast;

  const _TimelineEntry({required this.title, required this.time, required this.isFirst, required this.isLast});

  @override
  Widget build(BuildContext context) {
    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SizedBox(
            width: 16,
            child: Column(
              children: [
                const SizedBox(height: 5),
                Container(
                  width: 10,
                  height: 10,
                  decoration: BoxDecoration(
                    color: isFirst ? AppTheme.primary : AppTheme.textSecondary,
                    shape: BoxShape.circle,
                  ),
                ),
                if (!isLast) Expanded(child: Container(width: 2, color: AppTheme.border)),
              ],
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Padding(
              padding: EdgeInsetsDirectional.only(bottom: isLast ? 0 : 14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: const TextStyle(fontWeight: FontWeight.w600)),
                  const SizedBox(height: 2),
                  Text(time, style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
