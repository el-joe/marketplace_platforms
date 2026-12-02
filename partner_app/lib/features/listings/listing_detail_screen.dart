import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/status_labels.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/loading_view.dart';
import '../../shared/widgets/p_card.dart';
import '../../shared/widgets/status_chip.dart';
import 'listings_provider.dart';
import '../../core/i18n/locale_controller.dart';

class ListingDetailScreen extends ConsumerWidget {
  final String id;

  const ListingDetailScreen({super.key, required this.id});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final listingAsync = ref.watch(listingDetailProvider(id));
    final l10n = context.l10n;

    return Scaffold(
      appBar: AppBar(title: Text(l10n.listing)),
      body: listingAsync.when(
        loading: () => const LoadingView(),
        error: (e, _) => ErrorView(
          message: e is ApiException ? e.message : l10n.listingLoadFailed,
          onRetry: () => ref.invalidate(listingDetailProvider(id)),
        ),
        data: (l) {
          final currency = l['currency'] as String?;
          return RefreshIndicator(
            onRefresh: () async => ref.invalidate(listingDetailProvider(id)),
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                if (l['thumbnail'] != null)
                  ClipRRect(
                    borderRadius: BorderRadius.circular(16),
                    child: CachedNetworkImage(
                      imageUrl: '${l['thumbnail']}',
                      height: 200,
                      width: double.infinity,
                      fit: BoxFit.cover,
                      errorWidget: (_, __, ___) => const SizedBox.shrink(),
                    ),
                  ),
                const SizedBox(height: 16),
                PCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Expanded(
                              child: Text(context.field(l, 'product_name') ?? '${l['vendor_sku'] ?? l10n.listing}',
                                  style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 16))),
                          if (l['status'] != null) StatusChip(status: '${l['status']}'),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Text(l10n.skuValue('${l['sku'] ?? l['vendor_sku'] ?? '-'}'), style: const TextStyle(color: AppTheme.textSecondary)),
                      Text(l10n.conditionValue(l['condition'] != null ? statusLabel(l10n, '${l['condition']}') : '-'), style: const TextStyle(color: AppTheme.textSecondary)),
                      const SizedBox(height: 12),
                      Row(
                        children: [
                          Text(MoneyFormatter.format(l['price'] as num?, currency),
                              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: AppTheme.success)),
                          if (l['compare_at_price'] != null) ...[
                            const SizedBox(width: 8),
                            Text(MoneyFormatter.format(l['compare_at_price'] as num?, currency),
                                style: const TextStyle(decoration: TextDecoration.lineThrough, color: AppTheme.textSecondary)),
                          ],
                        ],
                      ),
                      const SizedBox(height: 12),
                      Row(
                        children: [
                          const Icon(Icons.star, color: AppTheme.rating, size: 16),
                          const SizedBox(width: 4),
                          Text('${l['rating_avg'] ?? '-'}'),
                          const SizedBox(width: 16),
                          const Icon(Icons.sell_outlined, color: AppTheme.textSecondary, size: 16),
                          const SizedBox(width: 4),
                          Text(l10n.soldCount(l['total_sold'] ?? 0)),
                        ],
                      ),
                      if (l['rejection_reason'] != null) ...[
                        const SizedBox(height: 12),
                        Text(l10n.rejectionReason('${l['rejection_reason']}'), style: const TextStyle(color: AppTheme.error)),
                      ],
                    ],
                  ),
                ),
                if (l['product_qr_code_url'] != null) ...[
                  const SizedBox(height: 16),
                  PCard(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(l10n.productQrCode, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
                        const SizedBox(height: 12),
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            ClipRRect(
                              borderRadius: BorderRadius.circular(10),
                              child: CachedNetworkImage(
                                imageUrl: '${l['product_qr_code_url']}',
                                width: 90,
                                height: 90,
                                fit: BoxFit.contain,
                                errorWidget: (_, __, ___) => const Icon(Icons.qr_code_2, size: 70, color: AppTheme.textSecondary),
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(l10n.productQrHint, style: const TextStyle(fontSize: 12, color: AppTheme.textSecondary)),
                                  const SizedBox(height: 8),
                                  SizedBox(
                                    width: double.infinity,
                                    child: OutlinedButton.icon(
                                      icon: const Icon(Icons.copy, size: 14),
                                      label: Text(l10n.copyProductLink, style: const TextStyle(fontSize: 12)),
                                      style: OutlinedButton.styleFrom(padding: const EdgeInsets.symmetric(vertical: 8)),
                                      onPressed: () {
                                        final slug = l['product_slug'] ?? '';
                                        final link = 'https://app.nawi.com/products/$slug';
                                        Clipboard.setData(ClipboardData(text: link));
                                        ScaffoldMessenger.of(context).showSnackBar(
                                          SnackBar(content: Text(l10n.linkCopied), duration: const Duration(seconds: 2)),
                                        );
                                      },
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 16),
                PCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(l10n.fulfillment, style: Theme.of(context).textTheme.titleMedium),
                      const SizedBox(height: 8),
                      Text(l10n.fulfillmentModel(l['fulfillment_model'] != null ? statusLabel(l10n, '${l['fulfillment_model']}') : '-')),
                      Text(l10n.vendorCoversDelivery(l['vendor_covers_delivery'] == true ? l10n.yes : l10n.no)),
                    ],
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}
