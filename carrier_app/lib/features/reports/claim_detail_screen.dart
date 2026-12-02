import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/locale_controller.dart';
import '../../core/i18n/status_labels.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/models/claim.dart';
import '../../shared/widgets/d_card.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/loading_view.dart';
import '../../shared/widgets/status_chip.dart';
import 'reports_provider.dart';

class ClaimDetailScreen extends ConsumerWidget {
  final String claimId;

  const ClaimDetailScreen({super.key, required this.claimId});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final claimAsync = ref.watch(claimDetailProvider(claimId));
    final l10n = context.l10n;

    return Scaffold(
      appBar: AppBar(title: Text(l10n.claimDetails)),
      body: claimAsync.when(
        loading: () => const LoadingView(),
        error: (e, _) => ErrorView(
          message: e is ApiException ? e.message : l10n.claimLoadFailed,
          onRetry: () => ref.invalidate(claimDetailProvider(claimId)),
        ),
        data: (payload) {
          final claim = CarrierClaim.fromJson(payload['claim'] as Map<String, dynamic>);
          final currency = payload['currency'] as String? ?? '';

          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              DCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(claim.claimNumber ?? '-',
                              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                        ),
                        StatusChip(status: claim.status),
                      ],
                    ),
                    const SizedBox(height: 8),
                    if (claim.claimType != null) Text(l10n.claimTypeLabel(claimTypeLabel(l10n, claim.claimType!))),
                    if (claim.deliveryAgent != null) Text(l10n.agentLabel(claim.deliveryAgent!.name ?? '-')),
                    if (claim.shipment?.trackingNumber != null) Text(l10n.trackingLabel(claim.shipment!.trackingNumber!)),
                    Text(l10n.createdLabel(DateFormatter.dateTime(claim.createdAt))),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              DCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l10n.amounts, style: const TextStyle(fontWeight: FontWeight.w600)),
                    const SizedBox(height: 8),
                    Text(l10n.claimedLabel(MoneyFormatter.format(claim.claimedAmount ?? 0, currency))),
                    Text(l10n.compensatedLabel(MoneyFormatter.format(claim.compensatedAmount ?? 0, currency))),
                  ],
                ),
              ),
              if (claim.description != null) ...[
                const SizedBox(height: 16),
                DCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(l10n.description, style: const TextStyle(fontWeight: FontWeight.w600)),
                      const SizedBox(height: 8),
                      Text(claim.description!, style: const TextStyle(color: AppTheme.textSecondary)),
                    ],
                  ),
                ),
              ],
              if (claim.resolutionNotes != null) ...[
                const SizedBox(height: 16),
                DCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(l10n.resolution, style: const TextStyle(fontWeight: FontWeight.w600)),
                      const SizedBox(height: 8),
                      Text(claim.resolutionNotes!, style: const TextStyle(color: AppTheme.textSecondary)),
                      if (claim.resolvedAt != null) ...[
                        const SizedBox(height: 4),
                        Text(l10n.resolvedLabel(DateFormatter.dateTime(claim.resolvedAt)),
                            style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                      ],
                    ],
                  ),
                ),
              ],
            ],
          );
        },
      ),
    );
  }
}
