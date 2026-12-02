import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/json.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/notification_bell.dart';
import '../../shared/widgets/paged_list_view.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/widgets/status_filter_bar.dart';
import '../../shared/widgets/t_card.dart';
import '../../shared/widgets/ui_kit.dart';
import 'bookings_repository.dart';

const bookingStatuses = ['pending_documents', 'confirmed', 'completed', 'cancelled'];

class BookingsListScreen extends ConsumerWidget {
  const BookingsListScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final status = ref.watch(bookingsStatusProvider);
    final state = ref.watch(bookingsProvider(status));
    final notifier = ref.read(bookingsProvider(status).notifier);

    return Scaffold(
      appBar: AppBar(title: Text(context.l10n.navBookings), actions: const [NotificationBell()]),
      body: Column(
        children: [
          StatusFilterBar(
            statuses: bookingStatuses,
            selected: status,
            onSelected: (s) => ref.read(bookingsStatusProvider.notifier).state = s,
          ),
          Expanded(
            child: PagedListView<Map<String, dynamic>>(
              state: state,
              notifier: notifier,
              emptyMessage: context.l10n.noBookings,
              emptyIcon: Icons.book_online_outlined,
              itemBuilder: (context, b) => BookingCard(booking: b),
            ),
          ),
        ],
      ),
    );
  }
}

class BookingCard extends StatelessWidget {
  const BookingCard({super.key, required this.booking});

  final Map<String, dynamic> booking;

  @override
  Widget build(BuildContext context) {
    final b = booking;
    final l10n = context.l10n;
    final package = asMap(b['package']);
    final customer = asMap(b['customer']);
    return TCard(
      onTap: () => context.push('/bookings/${b['id']}'),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const IconTile(icon: Icons.book_online_outlined, size: 36),
              const SizedBox(width: 12),
              Expanded(
                child: Align(
                  alignment: AlignmentDirectional.centerStart,
                  child: LtrText('${b['booking_number'] ?? '-'}', style: const TextStyle(fontWeight: FontWeight.bold)),
                ),
              ),
              if (b['status'] != null) StatusChip(status: '${b['status']}'),
            ],
          ),
          const SizedBox(height: 4),
          const SizedBox(height: 6),
          Text(
            context.field(package, 'title') ?? '-',
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600),
          ),
          const SizedBox(height: 2),
          Text(
            '${customer['name'] ?? '-'} · ${l10n.travelersCount(asInt(b['travelers_count']))}',
            style: const TextStyle(color: AppColors.textSecondary, fontSize: 12),
          ),
          const Padding(
            padding: EdgeInsetsDirectional.symmetric(vertical: 8),
            child: Divider(height: 1),
          ),
          Row(
            children: [
              const Icon(Icons.event_outlined, size: 14, color: AppColors.textSecondary),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  DateFormatter.date(b['created_at']),
                  style: const TextStyle(color: AppColors.textSecondary, fontSize: 12),
                ),
              ),
              Text(
                MoneyFormatter.format(b['total_price'], asStr(b['currency'])),
                style: const TextStyle(fontWeight: FontWeight.w700, color: AppColors.textPrimary),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
