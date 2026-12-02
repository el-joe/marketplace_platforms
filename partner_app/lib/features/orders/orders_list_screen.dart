import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/status_labels.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/empty_state.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/notification_bell.dart';
import '../../shared/widgets/p_card.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/widgets/ui_kit.dart';
import 'orders_provider.dart';
import '../../core/i18n/locale_controller.dart';

const _statusOptions = [
  'placed', 'confirmed', 'processing', 'packed', 'shipped', 'out_for_delivery',
  'delivered', 'completed', 'cancelled', 'returned', 'refunded',
];

class OrdersListScreen extends ConsumerWidget {
  const OrdersListScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final ordersAsync = ref.watch(ordersProvider);
    final filter = ref.watch(ordersFilterProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(context.l10n.navOrders),
        actions: const [NotificationBell(), SizedBox(width: 8)],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsetsDirectional.fromSTEB(16, 8, 12, 10),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    style: const TextStyle(color: AppTheme.textPrimary),
                    decoration: InputDecoration(
                      hintText: context.l10n.searchSubOrder,
                      prefixIcon: const Icon(Icons.search),
                      isDense: true,
                    ),
                    onSubmitted: (v) => ref.read(ordersFilterProvider.notifier).state =
                        OrdersFilter(status: filter.status, search: v, issuesOnly: filter.issuesOnly),
                  ),
                ),
                const SizedBox(width: 8),
                PopupMenuButton<String?>(
                  icon: Icon(Icons.filter_list, color: filter.status != null ? AppTheme.primary : null),
                  onSelected: (status) => ref.read(ordersFilterProvider.notifier).state =
                      OrdersFilter(status: status, search: filter.search, issuesOnly: filter.issuesOnly),
                  itemBuilder: (context) => [
                    PopupMenuItem(value: null, child: Text(context.l10n.allStatuses)),
                    ..._statusOptions.map((s) => PopupMenuItem(value: s, child: Text(statusLabel(context.l10n, s)))),
                  ],
                ),
                IconButton(
                  isSelected: filter.issuesOnly,
                  style: IconButton.styleFrom(
                    backgroundColor: filter.issuesOnly ? AppTheme.error.withValues(alpha: 0.16) : Colors.transparent,
                  ),
                  icon: Icon(Icons.report_problem_outlined,
                      color: filter.issuesOnly ? AppTheme.error : AppTheme.textSecondary),
                  tooltip: context.l10n.issuesOnly,
                  onPressed: () => ref.read(ordersFilterProvider.notifier).state =
                      OrdersFilter(status: filter.status, search: filter.search, issuesOnly: !filter.issuesOnly),
                ),
              ],
            ),
          ),
          Expanded(
            child: ordersAsync.when(
              loading: () => const SkeletonList(),
              error: (e, _) => ErrorView(
                message: e is ApiException ? e.message : context.l10n.ordersLoadFailed,
                onRetry: () => ref.read(ordersProvider.notifier).refresh(),
              ),
              data: (paginated) => RefreshIndicator(
                onRefresh: () => ref.read(ordersProvider.notifier).refresh(),
                child: paginated.items.isEmpty
                    ? ListView(children: [
                        const SizedBox(height: 120),
                        EmptyState(message: context.l10n.noOrdersFound, icon: Icons.receipt_long_outlined),
                      ])
                    : ListView.separated(
                        padding: const EdgeInsetsDirectional.fromSTEB(16, 0, 16, 16),
                        itemCount: paginated.items.length,
                        separatorBuilder: (_, __) => const SizedBox(height: 10),
                        itemBuilder: (context, index) {
                          final o = paginated.items[index];
                          return PCard(
                            onTap: () => context.push('/orders/${o['sub_order_number']}'),
                            child: Row(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const IconTile(icon: Icons.receipt_long_outlined),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        children: [
                                          Expanded(
                                            child: LtrText('${o['sub_order_number'] ?? '-'}',
                                                style: const TextStyle(fontWeight: FontWeight.w600)),
                                          ),
                                          if (o['status'] != null) StatusChip(status: '${o['status']}'),
                                        ],
                                      ),
                                      const SizedBox(height: 4),
                                      Text(context.l10n.itemsCity(o['item_count'] ?? 0, '${o['customer_city'] ?? '-'}'),
                                          style: const TextStyle(color: AppTheme.textSecondary, fontSize: 13)),
                                      const SizedBox(height: 8),
                                      Row(
                                        children: [
                                          if (o['sla_breached'] == true)
                                            TagPill(
                                              label: context.l10n.slaBreached,
                                              color: AppTheme.error,
                                              icon: Icons.timer_off_outlined,
                                            ),
                                          const Spacer(),
                                          Text(
                                            MoneyFormatter.format(o['vendor_payout'] as num?, o['currency'] as String?),
                                            style: const TextStyle(fontWeight: FontWeight.w700, color: AppTheme.textPrimary),
                                          ),
                                        ],
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                          );
                        },
                      ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
