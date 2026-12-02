import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/empty_state.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/notification_bell.dart';
import '../../shared/widgets/p_card.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/widgets/ui_kit.dart';
import 'listings_provider.dart';
import '../../core/i18n/locale_controller.dart';

class ListingsListScreen extends ConsumerWidget {
  const ListingsListScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final listingsAsync = ref.watch(listingsProvider);
    final filter = ref.watch(listingsFilterProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(context.l10n.listings),
        actions: const [NotificationBell(), SizedBox(width: 8)],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsetsDirectional.fromSTEB(16, 8, 16, 10),
            child: TextField(
              style: const TextStyle(color: AppTheme.textPrimary),
              decoration: InputDecoration(hintText: context.l10n.searchListings, prefixIcon: const Icon(Icons.search), isDense: true),
              onSubmitted: (v) =>
                  ref.read(listingsFilterProvider.notifier).state = ListingsFilter(status: filter.status, search: v),
            ),
          ),
          Expanded(
            child: listingsAsync.when(
              loading: () => const SkeletonList(leading: true),
              error: (e, _) => ErrorView(
                message: e is ApiException ? e.message : context.l10n.listingsLoadFailed,
                onRetry: () => ref.read(listingsProvider.notifier).refresh(),
              ),
              data: (paginated) => RefreshIndicator(
                onRefresh: () => ref.read(listingsProvider.notifier).refresh(),
                child: paginated.items.isEmpty
                    ? ListView(children: [
                        const SizedBox(height: 120),
                        EmptyState(message: context.l10n.noListingsFound, icon: Icons.inventory_2_outlined),
                      ])
                    : ListView.separated(
                        padding: const EdgeInsetsDirectional.fromSTEB(16, 0, 16, 16),
                        itemCount: paginated.items.length,
                        separatorBuilder: (_, __) => const SizedBox(height: 10),
                        itemBuilder: (context, index) {
                          final l = paginated.items[index];
                          return PCard(
                            onTap: () => context.push('/listings/${l['id']}'),
                            child: Row(
                              children: [
                                ClipRRect(
                                  borderRadius: BorderRadius.circular(AppTheme.radiusControl),
                                  child: l['thumbnail'] != null
                                      ? CachedNetworkImage(
                                          imageUrl: '${l['thumbnail']}',
                                          width: 56,
                                          height: 56,
                                          fit: BoxFit.cover,
                                          errorWidget: (_, __, ___) => const Icon(Icons.image_not_supported_outlined),
                                        )
                                      : Container(
                                          width: 56,
                                          height: 56,
                                          color: AppTheme.primary.withValues(alpha: 0.12),
                                          child: const Icon(Icons.image_outlined, color: AppTheme.primary),
                                        ),
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(context.field(l, 'product_name') ?? '${l['vendor_sku'] ?? context.l10n.listing}',
                                          maxLines: 1, overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(fontWeight: FontWeight.w600)),
                                      const SizedBox(height: 4),
                                      Text(MoneyFormatter.format(l['price'] as num?, l['currency'] as String?),
                                          style: const TextStyle(fontWeight: FontWeight.w600, color: AppTheme.textPrimary)),
                                      const SizedBox(height: 2),
                                      Text(context.l10n.soldCount(l['total_sold'] ?? 0), style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                                    ],
                                  ),
                                ),
                                if (l['status'] != null) ...[const SizedBox(width: 8), StatusChip(status: '${l['status']}')],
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
