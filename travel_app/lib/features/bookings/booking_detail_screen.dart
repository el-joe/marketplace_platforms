import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/json.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/info_row.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/widgets/t_card.dart';
import '../../shared/widgets/ui_kit.dart';
import 'bookings_repository.dart';

class BookingDetailScreen extends ConsumerWidget {
  const BookingDetailScreen({super.key, required this.id});

  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(bookingDetailProvider(id));
    final l10n = context.l10n;
    Future<void> refresh() => ref.refresh(bookingDetailProvider(id).future);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.bookingDetails)),
      body: async.when(
        loading: () => const SkeletonList(count: 4),
        error: (e, _) => ErrorView(error: e, onRetry: refresh),
        data: (b) {
          final package = asMap(b['package']);
          final customer = asMap(b['customer']);
          return RefreshIndicator(
            onRefresh: refresh,
            child: ListView(
              padding: const EdgeInsetsDirectional.fromSTEB(16, 8, 16, 24),
              children: [
                TCard(
                  padding: const EdgeInsetsDirectional.all(20),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Align(
                              alignment: AlignmentDirectional.centerStart,
                              child: LtrText(
                                '${b['booking_number'] ?? '-'}',
                                style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                              ),
                            ),
                          ),
                          if (b['status'] != null) StatusChip(status: '${b['status']}'),
                        ],
                      ),
                      const SizedBox(height: 10),
                      Text(
                        MoneyFormatter.format(b['total_price'], asStr(b['currency'])),
                        style: const TextStyle(fontSize: 26, fontWeight: FontWeight.bold, color: AppColors.primary),
                      ),
                    ],
                  ),
                ),
                SectionTitle(l10n.booking),
                TCard(
                  child: Column(
                    children: [
                      InfoRow(label: l10n.travelers, value: '${asInt(b['travelers_count'])}'),
                      InfoRow(
                        label: l10n.passport,
                        value: b['passport_uploaded'] == true ? l10n.uploaded : l10n.notUploaded,
                        valueColor: b['passport_uploaded'] == true ? AppColors.success : AppColors.warning,
                      ),
                      InfoRow(
                        label: l10n.contractSigned,
                        value: b['contract_signed_at'] == null ? l10n.no : DateFormatter.dateTime(b['contract_signed_at']),
                      ),
                      InfoRow(label: l10n.createdAt, value: DateFormatter.dateTime(b['created_at'])),
                    ],
                  ),
                ),
                if (package.isNotEmpty) ...[
                  SectionTitle(l10n.package),
                  TCard(
                    onTap: () => context.push('/packages/${package['id']}'),
                    child: Row(
                      children: [
                        const IconTile(icon: Icons.flight_takeoff, size: 36),
                        const SizedBox(width: 12),
                        Expanded(child: Text(context.field(package, 'title') ?? '-')),
                        const Icon(Icons.chevron_right, color: AppColors.textSecondary),
                      ],
                    ),
                  ),
                ],
                if (customer.isNotEmpty) ...[
                  SectionTitle(l10n.customer),
                  TCard(
                    child: Column(
                      children: [
                        InfoRow(label: l10n.name, value: asStr(customer['name'])),
                        InfoRow(label: l10n.email, value: asStr(customer['email']), ltrValue: true),
                        InfoRow(label: l10n.phone, value: asStr(customer['phone']), ltrValue: true),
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
}
