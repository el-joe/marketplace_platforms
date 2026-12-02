import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/json.dart';
import '../../shared/widgets/paged_list_view.dart';
import '../../shared/widgets/status_chip.dart';
import '../../shared/widgets/status_filter_bar.dart';
import '../../shared/widgets/t_card.dart';
import 'inquiries_repository.dart';

const inquiryStatuses = ['new', 'contacted', 'converted', 'closed'];

class InquiriesScreen extends ConsumerWidget {
  const InquiriesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final status = ref.watch(inquiriesStatusProvider);
    final state = ref.watch(inquiriesProvider(status));
    final notifier = ref.read(inquiriesProvider(status).notifier);

    return Scaffold(
      appBar: AppBar(title: Text(context.l10n.inquiries)),
      body: Column(
        children: [
          StatusFilterBar(
            statuses: inquiryStatuses,
            selected: status,
            onSelected: (s) => ref.read(inquiriesStatusProvider.notifier).state = s,
          ),
          Expanded(
            child: PagedListView<Map<String, dynamic>>(
              state: state,
              notifier: notifier,
              emptyMessage: context.l10n.noInquiries,
              emptyIcon: Icons.mail_outline,
              itemBuilder: (context, i) => _InquiryCard(inquiry: i, status: status),
            ),
          ),
        ],
      ),
    );
  }
}

class _InquiryCard extends ConsumerStatefulWidget {
  const _InquiryCard({required this.inquiry, required this.status});

  final Map<String, dynamic> inquiry;
  final String? status;

  @override
  ConsumerState<_InquiryCard> createState() => _InquiryCardState();
}

class _InquiryCardState extends ConsumerState<_InquiryCard> {
  bool _busy = false;

  Future<void> _markContacted() async {
    final messenger = ScaffoldMessenger.of(context);
    final l10n = context.l10n;
    setState(() => _busy = true);
    try {
      final updated = await ref.read(inquiriesRepositoryProvider).markContacted('${widget.inquiry['id']}');
      ref.read(inquiriesProvider(widget.status).notifier).updateItems(
            (items) => [
              for (final i in items)
                if (i['id'] == widget.inquiry['id']) {...i, ...updated, 'package': i['package']} else i,
            ],
          );
      messenger.showSnackBar(SnackBar(content: Text(l10n.markedContacted)));
    } catch (e) {
      messenger.showSnackBar(SnackBar(content: Text(errorMessage(e))));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final i = widget.inquiry;
    final l10n = context.l10n;
    final package = asMap(i['package']);
    final contact = [i['phone'], i['email']].where((e) => e != null && '$e'.isNotEmpty).join(' · ');
    return TCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(child: Text('${i['name'] ?? '-'}', style: const TextStyle(fontWeight: FontWeight.bold))),
              if (i['status'] != null) StatusChip(status: '${i['status']}', type: StatusChipType.inquiry),
            ],
          ),
          const SizedBox(height: 4),
          Text(context.field(package, 'title') ?? '-', style: const TextStyle(fontSize: 13)),
          if (contact.isNotEmpty) ...[
            const SizedBox(height: 2),
            Text(contact, style: const TextStyle(color: AppColors.textSecondary, fontSize: 12)),
          ],
          if (i['message'] != null && '${i['message']}'.isNotEmpty) ...[
            const SizedBox(height: 8),
            Text('${i['message']}', style: const TextStyle(color: AppColors.textSecondary)),
          ],
          if (i['close_reason'] != null) ...[
            const SizedBox(height: 6),
            Text(l10n.closeReason('${i['close_reason']}'), style: const TextStyle(color: AppColors.textSecondary, fontSize: 12)),
          ],
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(
                child: Text(
                  '${l10n.travelersCount(asInt(i['travelers_count']))} · ${DateFormatter.relative(i['created_at'])}',
                  style: const TextStyle(color: AppColors.textSecondary, fontSize: 12),
                ),
              ),
              if (i['status'] == 'new')
                TextButton.icon(
                  onPressed: _busy ? null : _markContacted,
                  icon: _busy
                      ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2))
                      : const Icon(Icons.check, size: 18),
                  label: Text(l10n.markContacted),
                ),
            ],
          ),
        ],
      ),
    );
  }
}
