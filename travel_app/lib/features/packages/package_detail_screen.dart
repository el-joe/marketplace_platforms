import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/json.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/info_row.dart';
import '../../shared/widgets/net_image.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/widgets/t_card.dart';
import 'packages_repository.dart';

class PackageDetailScreen extends ConsumerWidget {
  const PackageDetailScreen({super.key, required this.id});

  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(packageDetailProvider(id));
    final l10n = context.l10n;
    Future<void> refresh() => ref.refresh(packageDetailProvider(id).future);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.packageDetails)),
      body: async.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => ErrorView(error: e, onRetry: refresh),
        data: (p) {
          final currency = asStr(p['currency']);
          final images = asMapList(p['media']).where((m) => m['media_type'] == null || m['media_type'] == 'image').toList();
          final tiers = asMapList(p['price_tiers']);
          final inclusions = asMapList(p['inclusions']);
          final destination = [asMap(p['destination_city'])['name'], asMap(p['destination_country'])['name']]
              .where((e) => e != null && '$e'.isNotEmpty)
              .join(', ');
          final description = context.field(p, 'description');
          return RefreshIndicator(
            onRefresh: refresh,
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                ClipRRect(
                  borderRadius: BorderRadius.circular(14),
                  child: SizedBox(
                    height: 190,
                    child: images.isEmpty
                        ? const NetImage(null, height: 190)
                        : PageView(
                            children: [for (final m in images) NetImage(asStr(m['url']), height: 190)],
                          ),
                  ),
                ),
                const SizedBox(height: 14),
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Text(
                        context.field(p, 'title') ?? '-',
                        style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                      ),
                    ),
                    if (p['status'] != null) StatusChip(status: '${p['status']}', type: StatusChipType.package),
                  ],
                ),
                if (p['rejection_reason'] != null) ...[
                  const SizedBox(height: 10),
                  TCard(
                    child: Text(
                      l10n.rejectionReason('${p['rejection_reason']}'),
                      style: const TextStyle(color: AppColors.error),
                    ),
                  ),
                ],
                if (description != null && description.isNotEmpty) ...[
                  const SizedBox(height: 10),
                  Text(description, style: const TextStyle(color: AppColors.textSecondary, height: 1.4)),
                ],
                SectionTitle(l10n.tripDetails),
                TCard(
                  child: Column(
                    children: [
                      InfoRow(label: l10n.destination, value: destination),
                      InfoRow(label: l10n.duration, value: l10n.daysNights(asInt(p['duration_days']), asInt(p['duration_nights']))),
                      InfoRow(label: l10n.departureDate, value: DateFormatter.date(p['departure_date'])),
                      InfoRow(label: l10n.returnDate, value: DateFormatter.date(p['return_date'])),
                      InfoRow(label: l10n.price, value: MoneyFormatter.format(p['price'], currency), valueColor: AppColors.primary),
                    ],
                  ),
                ),
                SectionTitle(l10n.seats),
                TCard(
                  child: Column(
                    children: [
                      InfoRow(label: l10n.seatsAvailable, value: '${asInt(p['available_seats'])}'),
                      InfoRow(label: l10n.seatsBooked, value: '${asInt(p['seats_booked'])}'),
                      InfoRow(label: l10n.seatsRemaining, value: '${asInt(p['seats_remaining'])}'),
                    ],
                  ),
                ),
                if (p['pricing_tiers_enabled'] == true && tiers.isNotEmpty) ...[
                  SectionTitle(l10n.pricingTiers),
                  TCard(
                    child: Column(
                      children: [
                        for (final t in tiers)
                          InfoRow(label: l10n.travelersCount(asInt(t['travelers_count'])), value: MoneyFormatter.format(t['price'], currency)),
                      ],
                    ),
                  ),
                ],
                if (inclusions.isNotEmpty) ...[
                  SectionTitle(l10n.inclusions),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [for (final i in inclusions) Chip(label: Text('${i['name'] ?? ''}'))],
                  ),
                ],
                SectionTitle(l10n.status),
                TCard(
                  child: Column(
                    children: [
                      InfoRow(label: l10n.contract, value: p['contract_uploaded'] == true ? l10n.uploaded : l10n.notUploaded),
                      InfoRow(label: l10n.approvedAt, value: DateFormatter.date(p['approved_at'])),
                      InfoRow(label: l10n.createdAt, value: DateFormatter.date(p['created_at'])),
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
