import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/loading_view.dart';
import '../../shared/widgets/p_card.dart';
import 'campaign_proposal_strings.dart';
import 'campaign_proposals_list_screen.dart';
import 'campaign_proposals_provider.dart';

String _pct(num? v) => v == null ? '-' : (v == v.roundToDouble() ? v.toInt().toString() : v.toStringAsFixed(2));

/// Product name in the device language, falling back to the other one.
String proposalProductName(Map<String, dynamic> m, bool isAr) {
  final ar = m['name_ar'] as String?;
  final en = m['name_en'] as String?;
  final name = (isAr ? (ar?.isNotEmpty == true ? ar : en) : (en?.isNotEmpty == true ? en : ar)) ?? '—';
  final sku = m['sku'] as String?;
  return sku == null || sku.isEmpty ? name : '$name ($sku)';
}

/// Proposal detail: status, Nawy's reply, summary, products, fees and the
/// conversation with Nawy (reply), plus edit/resubmit and withdraw.
class CampaignProposalDetailScreen extends ConsumerStatefulWidget {
  final String id;

  const CampaignProposalDetailScreen({super.key, required this.id});

  @override
  ConsumerState<CampaignProposalDetailScreen> createState() => _CampaignProposalDetailScreenState();
}

class _CampaignProposalDetailScreenState extends ConsumerState<CampaignProposalDetailScreen> {
  final _reply = TextEditingController();
  bool _sending = false;
  bool _withdrawing = false;

  @override
  void dispose() {
    _reply.dispose();
    super.dispose();
  }

  void _toast(String message, {bool error = false}) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(message), backgroundColor: error ? AppTheme.error : null));
  }

  Future<void> _send() async {
    final s = CpStrings.of(context);
    final body = _reply.text.trim();
    if (body.isEmpty || _sending) return;
    setState(() => _sending = true);
    try {
      await ref.read(campaignProposalsRepositoryProvider).sendMessage(widget.id, body);
      _reply.clear();
      ref.invalidate(campaignProposalDetailProvider(widget.id));
      if (mounted) _toast(s.messageSent);
    } on ApiException catch (e) {
      if (mounted) _toast(e.message, error: true);
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  Future<void> _withdraw() async {
    final s = CpStrings.of(context);
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => CpDirectionality(
        child: AlertDialog(
          content: Text(s.withdrawConfirm),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(s.cancel)),
            TextButton(
              onPressed: () => Navigator.pop(ctx, true),
              child: Text(s.withdraw, style: const TextStyle(color: AppTheme.error)),
            ),
          ],
        ),
      ),
    );
    if (ok != true) return;
    setState(() => _withdrawing = true);
    try {
      await ref.read(campaignProposalsRepositoryProvider).withdraw(widget.id);
      ref.invalidate(campaignProposalDetailProvider(widget.id));
      if (mounted) _toast(s.withdrawn);
    } on ApiException catch (e) {
      if (mounted) _toast(e.message, error: true);
    } finally {
      if (mounted) setState(() => _withdrawing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = CpStrings.of(context);
    final detail = ref.watch(campaignProposalDetailProvider(widget.id));

    return CpDirectionality(
      child: Scaffold(
        appBar: AppBar(title: Text(detail.valueOrNull?['title'] as String? ?? s.title)),
        body: detail.when(
          loading: () => const LoadingView(),
          error: (e, _) => ErrorView(
            message: e is ApiException ? e.message : s.loadFailed,
            onRetry: () => ref.invalidate(campaignProposalDetailProvider(widget.id)),
          ),
          data: (p) => Column(
            children: [
              Expanded(
                child: RefreshIndicator(
                  onRefresh: () async => ref.invalidate(campaignProposalDetailProvider(widget.id)),
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      _header(context, s, p),
                      if ((p['admin_reply'] as String?)?.isNotEmpty == true) ...[
                        const SizedBox(height: 12),
                        Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: AppTheme.warning.withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: AppTheme.warning.withValues(alpha: 0.4)),
                          ),
                          child: Text.rich(
                            TextSpan(
                              children: [
                                TextSpan(
                                  text: '${s.adminReply}: ',
                                  style: const TextStyle(fontWeight: FontWeight.w700),
                                ),
                                TextSpan(text: '${p['admin_reply']}'),
                              ],
                            ),
                          ),
                        ),
                      ],
                      _actions(context, s, p),
                      const SizedBox(height: 12),
                      _summary(context, s, p),
                      const SizedBox(height: 16),
                      Text(s.fieldProducts, style: Theme.of(context).textTheme.titleMedium),
                      const SizedBox(height: 8),
                      ..._items(context, s, p),
                      ..._fees(context, s, p),
                      const SizedBox(height: 16),
                      Text(s.messages, style: Theme.of(context).textTheme.titleMedium),
                      const SizedBox(height: 8),
                      ..._messages(context, s, p),
                    ],
                  ),
                ),
              ),
              _composer(s),
            ],
          ),
        ),
      ),
    );
  }

  Widget _header(BuildContext context, CpStrings s, Map<String, dynamic> p) {
    return PCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text('${p['title'] ?? '-'}', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
              ),
              const SizedBox(width: 8),
              ProposalStatusPill(status: p['status'] as String?),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            '${s.createdAt}: ${DateFormatter.dateTime(DateFormatter.parse(p['created_at'] as String?))}',
            style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12),
          ),
        ],
      ),
    );
  }

  Widget _actions(BuildContext context, CpStrings s, Map<String, dynamic> p) {
    final editable = p['is_editable'] == true;
    final canWithdraw = p['can_withdraw'] == true;
    final sale = (p['flash_sale'] as Map?)?.cast<String, dynamic>();
    if (!editable && !canWithdraw && sale == null) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.only(top: 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (editable)
            ElevatedButton.icon(
              onPressed: () async {
                await context.push('/campaign-proposals/${widget.id}/edit');
                ref.invalidate(campaignProposalDetailProvider(widget.id));
              },
              icon: const Icon(Icons.edit_outlined, size: 18),
              label: Text(p['status'] == 'changes_requested' ? s.resubmit : s.editProposal),
            ),
          if (editable && canWithdraw) const SizedBox(height: 8),
          if (canWithdraw)
            OutlinedButton(
              onPressed: _withdrawing ? null : _withdraw,
              style: OutlinedButton.styleFrom(foregroundColor: AppTheme.error),
              child: Text(s.withdraw),
            ),
          if (sale != null)
            PCard(
              padding: const EdgeInsets.all(12),
              child: Row(
                children: [
                  const Icon(Icons.campaign_outlined, size: 20, color: AppTheme.success),
                  const SizedBox(width: 8),
                  Expanded(child: Text('${s.campaignCreated}: ${(s.isAr ? sale['name_ar'] : sale['name_en']) ?? ''}')),
                ],
              ),
            ),
        ],
      ),
    );
  }

  Widget _summary(BuildContext context, CpStrings s, Map<String, dynamic> p) {
    final currency = p['currency'] as String?;
    final feeParts = <String>[
      if (p['fee_model'] != 'percent_of_sales' && (p['fee_fixed_amount'] as num? ?? 0) > 0)
        MoneyFormatter.format(p['fee_fixed_amount'] as num?, currency),
      if (p['fee_model'] != 'fixed' && (p['fee_percent'] as num? ?? 0) > 0) '${_pct(p['fee_percent'] as num?)}% ${s.feeKind('percent')}',
    ];
    final slot = (p['ad_slot'] as Map?)?.cast<String, dynamic>();
    final banner = p['needs_banner'] == true
        ? [
            s.bannerPricing(p['banner_pricing_model'] as String?),
            if (p['banner_period'] != null) s.bannerPeriod(p['banner_period'] as String?),
            if (slot != null) ((s.isAr ? slot['name_ar'] : null) ?? slot['name'] ?? '').toString(),
            if ((p['banner_placement'] as String?)?.isNotEmpty == true) '${p['banner_placement']}',
          ].where((e) => e.isNotEmpty).join(' · ')
        : null;
    return PCard(
      child: Column(
        children: [
          _row(s.fieldType, s.campaignType(p['campaign_type'] as String?)),
          _row(s.fieldStart, DateFormatter.dateTime(DateFormatter.parse(p['proposed_start_at'] as String?))),
          _row(s.fieldDays, '${p['proposed_days'] ?? '-'}'),
          _row(s.fieldFeeModel, feeParts.isEmpty ? '-' : feeParts.join(' + ')),
          if (banner != null) _row(s.fieldNeedsBanner, banner),
          if ((p['notes'] as String?)?.isNotEmpty == true) _row(s.fieldNotes, '${p['notes']}'),
        ],
      ),
    );
  }

  Widget _row(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 130,
            child: Text(label, style: const TextStyle(color: AppTheme.textSecondary)),
          ),
          const SizedBox(width: 8),
          Expanded(child: Text(value, textAlign: TextAlign.end)),
        ],
      ),
    );
  }

  List<Widget> _items(BuildContext context, CpStrings s, Map<String, dynamic> p) {
    final items = (p['items'] as List? ?? []).cast<Map<String, dynamic>>();
    if (items.isEmpty) return [const Text('—', style: TextStyle(color: AppTheme.textSecondary))];
    return [
      for (final item in items)
        Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: PCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(proposalProductName(item, s.isAr), style: const TextStyle(fontWeight: FontWeight.w600)),
                const SizedBox(height: 4),
                if (item['proposed_price'] != null)
                  Text.rich(
                    TextSpan(
                      children: [
                        TextSpan(
                          text: MoneyFormatter.format(item['regular_price'] as num?, item['currency'] as String?),
                          style: const TextStyle(color: AppTheme.textSecondary, decoration: TextDecoration.lineThrough),
                        ),
                        const TextSpan(text: '  →  '),
                        TextSpan(
                          text: MoneyFormatter.format(item['proposed_price'] as num?, item['currency'] as String?),
                          style: const TextStyle(fontWeight: FontWeight.w700, color: AppTheme.primary),
                        ),
                      ],
                    ),
                  )
                else
                  Text(
                    MoneyFormatter.format(item['regular_price'] as num?, item['currency'] as String?),
                    style: const TextStyle(color: AppTheme.textSecondary),
                  ),
                if (item['max_quantity'] != null)
                  Text('${s.fieldMaxQty}: ${item['max_quantity']}', style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                if ((item['quantity_offer_labels'] as List?)?.isNotEmpty == true)
                  Text((item['quantity_offer_labels'] as List).join(' · '), style: const TextStyle(color: AppTheme.success, fontSize: 12)),
              ],
            ),
          ),
        ),
    ];
  }

  List<Widget> _fees(BuildContext context, CpStrings s, Map<String, dynamic> p) {
    final fees = (p['fees'] as List? ?? []).cast<Map<String, dynamic>>();
    if (fees.isEmpty) return const [];
    return [
      const SizedBox(height: 8),
      Text(s.fees, style: Theme.of(context).textTheme.titleMedium),
      const SizedBox(height: 8),
      PCard(
        child: Column(
          children: [
            for (final fee in fees)
              _row(
                s.feeKind(fee['kind'] as String?),
                '${MoneyFormatter.format(fee['amount'] as num?, fee['currency'] as String?)} — ${s.feeStatus(fee['status'] as String?)}',
              ),
          ],
        ),
      ),
    ];
  }

  List<Widget> _messages(BuildContext context, CpStrings s, Map<String, dynamic> p) {
    final messages = (p['messages'] as List? ?? []).cast<Map<String, dynamic>>();
    if (messages.isEmpty) return [Text(s.noMessages, style: const TextStyle(color: AppTheme.textSecondary))];
    return [
      for (final m in messages)
        Align(
          alignment: m['author_type'] == 'admin' ? AlignmentDirectional.centerStart : AlignmentDirectional.centerEnd,
          child: Container(
            constraints: BoxConstraints(maxWidth: MediaQuery.sizeOf(context).width * 0.8),
            margin: const EdgeInsets.only(bottom: 8),
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            decoration: BoxDecoration(
              color: m['author_type'] == 'admin' ? AppTheme.primary.withValues(alpha: 0.14) : AppTheme.card,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '${m['author_type'] == 'admin' ? s.nawy : s.you} · ${DateFormatter.dateTime(DateFormatter.parse(m['created_at'] as String?))}',
                  style: const TextStyle(color: AppTheme.textSecondary, fontSize: 11),
                ),
                const SizedBox(height: 4),
                Text('${m['body'] ?? ''}'),
              ],
            ),
          ),
        ),
    ];
  }

  Widget _composer(CpStrings s) {
    return SafeArea(
      top: false,
      child: Container(
        padding: const EdgeInsets.fromLTRB(12, 8, 12, 8),
        color: AppTheme.card,
        child: Row(
          children: [
            Expanded(
              child: TextField(
                controller: _reply,
                maxLength: 2000,
                minLines: 1,
                maxLines: 4,
                textInputAction: TextInputAction.newline,
                decoration: InputDecoration(hintText: s.reply, counterText: '', isDense: true),
              ),
            ),
            const SizedBox(width: 8),
            IconButton.filled(
              onPressed: _sending ? null : _send,
              tooltip: s.send,
              icon: _sending
                  ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
                  : const Icon(Icons.send),
            ),
          ],
        ),
      ),
    );
  }
}
