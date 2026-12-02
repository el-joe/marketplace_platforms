import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/json.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/net_image.dart';
import '../../shared/widgets/notification_bell.dart';
import '../../shared/widgets/paged_list_view.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/widgets/status_filter_bar.dart';
import '../../shared/widgets/t_card.dart';
import 'packages_repository.dart';

const packageStatuses = ['draft', 'pending_review', 'active', 'sold_out', 'expired'];

/// First image of a package (`media[].url`), if any.
String? packageImage(Map<String, dynamic> p) {
  for (final m in asMapList(p['media'])) {
    if (m['media_type'] == null || m['media_type'] == 'image') return asStr(m['url']);
  }
  return asStr(p['thumbnail']);
}

class PackagesListScreen extends ConsumerWidget {
  const PackagesListScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final status = ref.watch(packagesStatusProvider);
    final state = ref.watch(packagesProvider(status));
    final notifier = ref.read(packagesProvider(status).notifier);

    return Scaffold(
      appBar: AppBar(title: Text(context.l10n.navPackages), actions: const [NotificationBell()]),
      body: Column(
        children: [
          StatusFilterBar(
            statuses: packageStatuses,
            selected: status,
            onSelected: (s) => ref.read(packagesStatusProvider.notifier).state = s,
          ),
          Expanded(
            child: PagedListView<Map<String, dynamic>>(
              state: state,
              notifier: notifier,
              emptyMessage: context.l10n.noPackages,
              emptyIcon: Icons.flight_takeoff,
              itemBuilder: (context, p) => PackageCard(package: p),
            ),
          ),
        ],
      ),
    );
  }
}

class PackageCard extends StatelessWidget {
  const PackageCard({super.key, required this.package});

  final Map<String, dynamic> package;

  @override
  Widget build(BuildContext context) {
    final p = package;
    final l10n = context.l10n;
    final city = asMap(p['destination_city'])['name'];
    final country = asMap(p['destination_country'])['name'];
    final destination = [city, country].where((e) => e != null && '$e'.isNotEmpty).join(', ');
    return TCard(
      padding: EdgeInsets.zero,
      onTap: () => context.push('/packages/${p['id']}'),
      child: Row(
        children: [
          ClipRRect(
            borderRadius: const BorderRadiusDirectional.horizontal(start: Radius.circular(14)).resolve(Directionality.of(context)),
            child: NetImage(packageImage(p), width: 96, height: 108),
          ),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          context.field(p, 'title') ?? '-',
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(fontWeight: FontWeight.bold),
                        ),
                      ),
                      if (p['status'] != null) StatusChip(status: '${p['status']}', type: StatusChipType.package),
                    ],
                  ),
                  if (destination.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Text(destination, style: const TextStyle(color: AppColors.textSecondary, fontSize: 12)),
                  ],
                  const SizedBox(height: 4),
                  Text(
                    '${DateFormatter.date(p['departure_date'])} · ${l10n.daysNights(asInt(p['duration_days']), asInt(p['duration_nights']))}',
                    style: const TextStyle(color: AppColors.textSecondary, fontSize: 12),
                  ),
                  const SizedBox(height: 6),
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          MoneyFormatter.format(p['price'], asStr(p['currency'])),
                          style: const TextStyle(fontWeight: FontWeight.w600, color: AppColors.primary),
                        ),
                      ),
                      Text(
                        l10n.seatsLeft(asInt(p['seats_remaining'])),
                        style: const TextStyle(color: AppColors.textSecondary, fontSize: 12),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
