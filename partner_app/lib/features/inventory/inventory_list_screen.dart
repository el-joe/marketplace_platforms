import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../shared/widgets/empty_state.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/notification_bell.dart';
import '../../shared/widgets/p_card.dart';
import '../../shared/widgets/ui_kit.dart';
import 'inventory_provider.dart';
import '../../core/i18n/locale_controller.dart';

class InventoryListScreen extends ConsumerWidget {
  const InventoryListScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final inventoryAsync = ref.watch(inventoryProvider);
    final lowStockOnly = ref.watch(lowStockOnlyProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(context.l10n.navInventory),
        actions: const [NotificationBell(), SizedBox(width: 8)],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsetsDirectional.symmetric(horizontal: 16, vertical: 8),
            child: Row(
              children: [
                FilterChip(
                  label: Text(context.l10n.lowStockOnly),
                  selected: lowStockOnly,
                  onSelected: (v) => ref.read(lowStockOnlyProvider.notifier).state = v,
                ),
                const Spacer(),
                OutlinedButton.icon(
                  onPressed: () => context.push('/inventory/transfers'),
                  icon: const Icon(Icons.swap_horiz, size: 18),
                  label: Text(context.l10n.transfers),
                ),
              ],
            ),
          ),
          Expanded(
            child: inventoryAsync.when(
              loading: () => const SkeletonList(leading: true),
              error: (e, _) => ErrorView(
                message: e is ApiException ? e.message : context.l10n.inventoryLoadFailed,
                onRetry: () => ref.read(inventoryProvider.notifier).refresh(),
              ),
              data: (paginated) => RefreshIndicator(
                onRefresh: () => ref.read(inventoryProvider.notifier).refresh(),
                child: paginated.items.isEmpty
                    ? ListView(children: [
                        const SizedBox(height: 120),
                        EmptyState(message: context.l10n.noInventoryRecords, icon: Icons.inventory_2_outlined),
                      ])
                    : ListView.separated(
                        padding: const EdgeInsetsDirectional.fromSTEB(16, 0, 16, 16),
                        itemCount: paginated.items.length,
                        separatorBuilder: (_, __) => const SizedBox(height: 10),
                        itemBuilder: (context, index) {
                          final inv = paginated.items[index];
                          final warehouse = (inv['warehouse'] as Map?)?.cast<String, dynamic>() ?? {};
                          final listing = (inv['listing'] as Map?)?.cast<String, dynamic>() ?? {};
                          final variant = (listing['product_variant'] as Map?)?.cast<String, dynamic>() ?? {};
                          final available = (inv['quantity_available'] as num?)?.toInt() ?? 0;
                          final reorder = (inv['reorder_point'] as num?)?.toInt();
                          final isLow = reorder != null && available <= reorder;

                          return PCard(
                            onTap: () => context.push('/inventory/${inv['id']}/movements'),
                            child: Row(
                              children: [
                                IconTile(
                                  icon: isLow ? Icons.warning_amber_outlined : Icons.inventory_2_outlined,
                                  color: isLow ? AppTheme.error : AppTheme.primary,
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text('${variant['variant_name'] ?? variant['sku'] ?? context.l10n.itemNumber('${inv['id']}')}',
                                          style: const TextStyle(fontWeight: FontWeight.w600)),
                                      const SizedBox(height: 4),
                                      Text(context.l10n.binValue('${warehouse['name'] ?? '-'}', '${inv['bin_location'] ?? '-'}'),
                                          style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                                    ],
                                  ),
                                ),
                                Column(
                                  crossAxisAlignment: CrossAxisAlignment.end,
                                  children: [
                                    TagPill(
                                      label: context.l10n.availableCount(available),
                                      color: isLow ? AppTheme.error : AppTheme.success,
                                    ),
                                    const SizedBox(height: 4),
                                    Text(context.l10n.reservedCount(inv['quantity_reserved'] ?? 0),
                                        style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                                  ],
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
