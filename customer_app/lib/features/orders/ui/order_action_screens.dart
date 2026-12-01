import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../checkout/ui/commerce_widgets.dart';
import '../data/order_models.dart';
import '../data/orders_repository.dart';

String reasonLabel(AppLocalizations l10n, String r) => switch (r) {
      'changed_mind' => l10n.reasonChangedMind,
      'wrong_item' => l10n.reasonWrongItem,
      'defective' => l10n.reasonDefective,
      'damaged' || 'item_damaged' => l10n.reasonDamaged,
      'not_as_described' || 'item_not_as_described' => l10n.reasonNotAsDescribed,
      'size_issue' => l10n.reasonSizeIssue,
      'quality_issue' => l10n.reasonQualityIssue,
      'arrived_late' => l10n.reasonArrivedLate,
      'item_not_received' => l10n.reasonItemNotReceived,
      'counterfeit' => l10n.reasonCounterfeit,
      'seller_unresponsive' => l10n.reasonSellerUnresponsive,
      'refund_not_received' => l10n.reasonRefundNotReceived,
      _ => l10n.reasonOther,
    };

/// Common frame for the order action forms.
class _FormScaffold extends StatelessWidget {
  const _FormScaffold({required this.title, required this.children, required this.cta, this.ctaId, this.onCta, this.loading = false});
  final String title;
  final List<Widget> children;
  final String cta;
  final String? ctaId;
  final VoidCallback? onCta;
  final bool loading;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(backgroundColor: c.bgSurface, title: Text(title, style: NawyText.titleSm.copyWith(color: c.textPrimary))),
      body: ListView(padding: const EdgeInsets.all(NawySpace.gutter), children: children),
      bottomNavigationBar: StickyActionBar(id: ctaId, label: cta, loading: loading, onPressed: onCta),
    );
  }
}

Widget _sectionTitle(BuildContext context, String t) => Padding(
      padding: const EdgeInsets.only(top: NawySpace.s8, bottom: NawySpace.s8),
      child: Text(t, style: NawyText.titleSm.copyWith(color: context.colors.textPrimary)),
    );

// ───────────────────────── Cancel ─────────────────────────

/// Cancel order with a reason (`POST /orders/{n}/cancel {reason}`). The API
/// cancels the whole order; sub-order cancel isn't offered to customers.
class CancelOrderScreen extends ConsumerStatefulWidget {
  const CancelOrderScreen({super.key, required this.orderNumber});
  final String orderNumber;

  @override
  ConsumerState<CancelOrderScreen> createState() => _CancelOrderScreenState();
}

class _CancelOrderScreenState extends ConsumerState<CancelOrderScreen> {
  int? _reason;
  final _details = TextEditingController();
  bool _saving = false;

  @override
  void dispose() {
    _details.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final c = context.colors;
    final reasons = [l10n.cancelReasonChangedMind, l10n.cancelReasonBetterPrice, l10n.cancelReasonDelivery, l10n.cancelReasonWrongItem, l10n.cancelReasonOther];
    return _FormScaffold(
      title: l10n.cancelTitle,
      cta: l10n.cancelConfirm,
      ctaId: 'cancel.submit',
      loading: _saving,
      onCta: _reason == null
          ? null
          : () async {
              final reason = [reasons[_reason!], if (_details.text.trim().isNotEmpty) _details.text.trim()].join(' — ');
              setState(() => _saving = true);
              try {
                await ref.read(ordersRepositoryProvider).cancel(widget.orderNumber, reason);
                ref.invalidate(orderDetailProvider(widget.orderNumber));
                if (!context.mounted) return;
                NawyToast.show(context, l10n.cancelDone, type: ToastType.success);
                context.pop();
              } catch (e) {
                if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
                if (mounted) setState(() => _saving = false);
              }
            },
      children: [
        _sectionTitle(context, l10n.cancelWhy),
        ListGroup(children: [
          for (final (i, r) in reasons.indexed)
            ListRow(
              id: 'cancel.reason.$i',
              type: ListRowType.radio,
              title: r,
              toggled: _reason == i,
              divider: i < reasons.length - 1,
              onTap: () => setState(() => _reason = i),
            ),
        ]),
        const SizedBox(height: NawySpace.s16),
        NawyTextField(id: 'cancel.details', label: l10n.cancelDetails, controller: _details),
        const SizedBox(height: NawySpace.s12),
        Text(l10n.cancelSubOrderNote, style: NawyText.bodySm.copyWith(color: c.textTertiary)),
      ],
    );
  }
}

// ───────────────────────── Photos ─────────────────────────

class _PhotoPicker extends StatelessWidget {
  const _PhotoPicker({required this.photos, required this.onChanged, this.id});
  final List<PickedPhoto> photos;
  final ValueChanged<List<PickedPhoto>> onChanged;
  static const max = 5;
  final String? id;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Wrap(spacing: NawySpace.s8, runSpacing: NawySpace.s8, children: [
      for (final (i, p) in photos.indexed)
        Stack(children: [
          ClipRRect(
            borderRadius: BorderRadius.circular(NawyRadius.md),
            child: Image.memory(p.bytes, width: 72, height: 72, fit: BoxFit.cover),
          ),
          PositionedDirectional(
            top: 0,
            end: 0,
            child: InkWell(
              onTap: () => onChanged([...photos]..removeAt(i)),
              child: Container(color: c.bgInverse, child: Icon(Icons.close, size: 16, color: c.textOnBrand)),
            ),
          ),
        ]),
      if (photos.length < max)
        TestId(
          id: id,
          child: InkWell(
            onTap: () async {
              final picked = await ImagePicker().pickMultiImage(limit: max - photos.length, imageQuality: 80, maxWidth: 1600);
              final add = <PickedPhoto>[for (final x in picked) PickedPhoto(x.name, await x.readAsBytes())];
              onChanged([...photos, ...add].take(max).toList());
            },
            borderRadius: BorderRadius.circular(NawyRadius.md),
            child: Container(
              width: 72,
              height: 72,
              decoration: BoxDecoration(
                color: c.bgSurface,
                borderRadius: BorderRadius.circular(NawyRadius.md),
                border: Border.all(color: c.borderStrong),
              ),
              child: Icon(LucideIcons.imagePlus, color: c.iconSecondary),
            ),
          ),
        ),
    ]);
  }
}

// ───────────────────────── Return ─────────────────────────

/// Return request (`POST /orders/{n}/returns`): items (only `can_return`),
/// reason, type, comments, photos (sent as return messages after creation).
class ReturnRequestScreen extends ConsumerStatefulWidget {
  const ReturnRequestScreen({super.key, required this.orderNumber});
  final String orderNumber;

  @override
  ConsumerState<ReturnRequestScreen> createState() => _ReturnRequestScreenState();
}

class _ReturnRequestScreenState extends ConsumerState<ReturnRequestScreen> {
  final Set<String> _items = {};
  String? _reason;
  String _type = 'refund';
  final _comments = TextEditingController();
  List<PickedPhoto> _photos = [];
  bool _saving = false;

  @override
  void dispose() {
    _comments.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final l10n = context.l10n;
    setState(() => _saving = true);
    try {
      final repo = ref.read(ordersRepositoryProvider);
      final r = await repo.requestReturn(widget.orderNumber, itemIds: _items.toList(), reason: _reason!, type: _type, comments: _comments.text);
      for (final p in _photos) {
        await repo.returnMessage(r.number, _comments.text.trim().isEmpty ? reasonLabel(l10n, _reason!) : _comments.text.trim(), photo: p);
      }
      ref.invalidate(orderDetailProvider(widget.orderNumber));
      ref.invalidate(returnsProvider);
      if (!mounted) return;
      NawyToast.show(context, l10n.returnDone(r.number), type: ToastType.success);
      context.pop();
    } catch (e) {
      if (mounted) {
        NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
        setState(() => _saving = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final c = context.colors;
    final o = ref.watch(orderDetailProvider(widget.orderNumber)).value;
    final items = [for (final i in o?.items ?? const <OrderItem>[]) if (i.canReturn) i];
    return _FormScaffold(
      title: l10n.returnTitle,
      cta: l10n.returnSubmit,
      ctaId: 'return.submit',
      loading: _saving,
      onCta: _items.isEmpty || _reason == null ? null : _submit,
      children: [
        if (o == null) const Center(child: CircularProgressIndicator()),
        if (o != null && items.isEmpty) Text(l10n.returnNoneEligible, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
        if (items.isNotEmpty) ...[
          _sectionTitle(context, l10n.returnPickItems),
          SurfaceCard(
            padding: const EdgeInsets.all(NawySpace.s8),
            child: Column(children: [
              for (final i in items)
                TestId(
                  id: 'return.item.${i.id}',
                  child: CheckboxListTile(
                    value: _items.contains(i.id),
                    onChanged: (v) => setState(() => v == true ? _items.add(i.id) : _items.remove(i.id)),
                    secondary: ThumbImage(url: i.imageUrl, size: 48),
                    title: Text(context.tr(i.name), maxLines: 2, overflow: TextOverflow.ellipsis, style: NawyText.bodyMd),
                    controlAffinity: ListTileControlAffinity.trailing,
                  ),
                ),
            ]),
          ),
          _sectionTitle(context, l10n.returnReason),
          Wrap(spacing: NawySpace.s8, runSpacing: NawySpace.s8, children: [
            for (final r in returnReasons)
              NawyChip(id: 'return.reason.$r', label: reasonLabel(l10n, r), type: NawyChipType.choice, selected: _reason == r, onTap: () => setState(() => _reason = r)),
          ]),
          _sectionTitle(context, l10n.returnType),
          Wrap(spacing: NawySpace.s8, children: [
            for (final (t, label) in [('refund', l10n.returnTypeRefund), ('exchange', l10n.returnTypeExchange), ('store_credit', l10n.returnTypeCredit)])
              NawyChip(id: 'return.type.$t', label: label, type: NawyChipType.choice, selected: _type == t, onTap: () => setState(() => _type = t)),
          ]),
          const SizedBox(height: NawySpace.s16),
          NawyTextField(id: 'return.comments', label: l10n.returnComments, controller: _comments),
          _sectionTitle(context, l10n.returnPhotos),
          _PhotoPicker(id: 'return.photos', photos: _photos, onChanged: (p) => setState(() => _photos = p)),
        ],
      ],
    );
  }
}

// ───────────────────────── Review ─────────────────────────

/// Write a review after delivery (`POST /orders/{n}/reviews`, multipart).
class WriteReviewScreen extends ConsumerStatefulWidget {
  const WriteReviewScreen({super.key, required this.orderNumber});
  final String orderNumber;

  @override
  ConsumerState<WriteReviewScreen> createState() => _WriteReviewScreenState();
}

class _WriteReviewScreenState extends ConsumerState<WriteReviewScreen> {
  String? _itemId;
  int _rating = 0;
  final _comment = TextEditingController();
  List<PickedPhoto> _photos = [];
  bool _saving = false;

  @override
  void dispose() {
    _comment.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final c = context.colors;
    final o = ref.watch(orderDetailProvider(widget.orderNumber)).value;
    final items = [for (final i in o?.items ?? const <OrderItem>[]) if (i.canReview) i];
    if (_itemId == null && items.isNotEmpty) _itemId = items.first.id;
    return _FormScaffold(
      title: l10n.reviewTitle,
      cta: l10n.reviewSubmit,
      ctaId: 'review.submit',
      loading: _saving,
      onCta: _itemId == null || _rating == 0
          ? null
          : () async {
              setState(() => _saving = true);
              try {
                await ref.read(ordersRepositoryProvider).review(widget.orderNumber, orderItemId: _itemId!, rating: _rating, comment: _comment.text, photos: _photos);
                ref.invalidate(orderDetailProvider(widget.orderNumber));
                if (!context.mounted) return;
                NawyToast.show(context, l10n.reviewDone, type: ToastType.success);
                context.pop();
              } catch (e) {
                if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
                if (mounted) setState(() => _saving = false);
              }
            },
      children: [
        if (o == null) const Center(child: CircularProgressIndicator()),
        if (o != null && items.isEmpty) Text(l10n.reviewNoneEligible, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
        if (items.length > 1)
          for (final i in items)
            ListRow(id: 'review.item.${i.id}', type: ListRowType.radio, title: context.tr(i.name), toggled: _itemId == i.id, onTap: () => setState(() => _itemId = i.id)),
        if (items.isNotEmpty) ...[
          _sectionTitle(context, l10n.reviewRate),
          Row(children: [
            for (var s = 1; s <= 5; s++)
              TestId(
                id: 'review.star.$s',
                child: IconButton(
                  iconSize: 36,
                  onPressed: () => setState(() => _rating = s),
                  icon: Icon(s <= _rating ? Icons.star_rounded : Icons.star_outline_rounded, color: c.brandAccent),
                ),
              ),
          ]),
          const SizedBox(height: NawySpace.s12),
          NawyTextField(id: 'review.comment', label: l10n.reviewComment, controller: _comment),
          _sectionTitle(context, l10n.reviewPhotos),
          _PhotoPicker(id: 'review.photos', photos: _photos, onChanged: (p) => setState(() => _photos = p)),
        ],
      ],
    );
  }
}

// ───────────────────────── Dispute ─────────────────────────

/// Open a dispute on an order (`POST /orders/{n}/disputes`), then go to it.
class OpenDisputeScreen extends ConsumerStatefulWidget {
  const OpenDisputeScreen({super.key, required this.orderNumber});
  final String orderNumber;

  @override
  ConsumerState<OpenDisputeScreen> createState() => _OpenDisputeScreenState();
}

class _OpenDisputeScreenState extends ConsumerState<OpenDisputeScreen> {
  String? _reason;
  final _desc = TextEditingController();
  bool _saving = false;

  @override
  void dispose() {
    _desc.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return _FormScaffold(
      title: l10n.disputeTitle,
      cta: l10n.disputeSubmit,
      ctaId: 'dispute.submit',
      loading: _saving,
      onCta: _reason == null || _desc.text.trim().length < 5
          ? null
          : () async {
              setState(() => _saving = true);
              try {
                final d = await ref.read(ordersRepositoryProvider).openDispute(widget.orderNumber, reason: _reason!, description: _desc.text);
                ref.invalidate(disputesProvider);
                if (!context.mounted) return;
                NawyToast.show(context, l10n.disputeDone(d.number), type: ToastType.success);
                if (d.number.isNotEmpty) {
                  context.pushReplacement(Routes.dispute(d.number));
                } else {
                  context.pop();
                }
              } catch (e) {
                if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
                if (mounted) setState(() => _saving = false);
              }
            },
      children: [
        _sectionTitle(context, l10n.returnReason),
        Wrap(spacing: NawySpace.s8, runSpacing: NawySpace.s8, children: [
          for (final r in disputeReasons)
            NawyChip(id: 'dispute.reason.$r', label: reasonLabel(l10n, r), type: NawyChipType.choice, selected: _reason == r, onTap: () => setState(() => _reason = r)),
        ]),
        const SizedBox(height: NawySpace.s16),
        NawyTextField(id: 'dispute.description', label: l10n.disputeDescription, controller: _desc, onChanged: (_) => setState(() {})),
      ],
    );
  }
}

/// Dispute detail with messages (`GET /disputes/{n}`, `POST .../messages`).
class DisputeScreen extends ConsumerStatefulWidget {
  const DisputeScreen({super.key, required this.disputeNumber});
  final String disputeNumber;

  @override
  ConsumerState<DisputeScreen> createState() => _DisputeScreenState();
}

class _DisputeScreenState extends ConsumerState<DisputeScreen> {
  final _msg = TextEditingController();
  bool _sending = false;

  @override
  void dispose() {
    _msg.dispose();
    super.dispose();
  }

  Future<void> _send() async {
    final l10n = context.l10n;
    if (_msg.text.trim().isEmpty) return;
    setState(() => _sending = true);
    try {
      await ref.read(ordersRepositoryProvider).disputeMessage(widget.disputeNumber, _msg.text);
      _msg.clear();
      ref.invalidate(disputeProvider(widget.disputeNumber));
    } catch (e) {
      if (mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final async = ref.watch(disputeProvider(widget.disputeNumber));
    final d = async.value;
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(backgroundColor: c.bgSurface, title: Text(widget.disputeNumber, style: NawyText.titleSm.copyWith(color: c.textPrimary))),
      body: d == null
          ? (async.hasError
              ? ErrorState(error: async.error!, onRetry: () => ref.invalidate(disputeProvider(widget.disputeNumber)))
              : const Center(child: CircularProgressIndicator()))
          : ListView(padding: const EdgeInsets.all(NawySpace.gutter), children: [
              SurfaceCard(
                id: 'dispute.header',
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Row(children: [
                    Expanded(child: Text(reasonLabel(l10n, d.reason ?? ''), style: NawyText.titleSm.copyWith(color: c.textPrimary))),
                    if (d.status != null) StatusPill(status: d.status!, label: statusLabel(l10n, d.status)),
                  ]),
                  if (d.orderNumber != null) Text(d.orderNumber!, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                  if (d.description != null) ...[
                    const SizedBox(height: NawySpace.s8),
                    Text(d.description!, style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
                  ],
                ]),
              ),
              _sectionTitle(context, l10n.disputeMessages),
              for (final m in d.messages)
                Align(
                  alignment: m.fromCustomer ? AlignmentDirectional.centerEnd : AlignmentDirectional.centerStart,
                  child: Container(
                    margin: const EdgeInsets.only(bottom: NawySpace.s8),
                    padding: const EdgeInsets.all(NawySpace.s12),
                    constraints: const BoxConstraints(maxWidth: 300),
                    decoration: BoxDecoration(
                      color: m.fromCustomer ? c.brandPrimarySubtle : c.bgSurface,
                      borderRadius: BorderRadius.circular(NawyRadius.lg),
                    ),
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      if (m.author != null) Text(m.author!, style: NawyText.bodySmStrong.copyWith(color: c.textSecondary)),
                      Text(m.body, style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
                      if (m.at != null) Text(dateTime(context, m.at!), style: NawyText.caption.copyWith(color: c.textTertiary)),
                    ]),
                  ),
                ),
            ]),
      bottomNavigationBar: d == null
          ? null
          : SafeArea(
              child: Container(
                color: c.bgSurface,
                padding: const EdgeInsets.all(NawySpace.s12),
                child: Row(children: [
                  Expanded(
                    child: TestId(
                      id: 'dispute.message',
                      child: TextField(
                        controller: _msg,
                        decoration: InputDecoration(hintText: l10n.disputeMessageHint),
                        onSubmitted: (_) => _send(),
                      ),
                    ),
                  ),
                  const SizedBox(width: NawySpace.s8),
                  NawyButton(id: 'dispute.send', label: l10n.disputeSend, size: NawyButtonSize.medium, loading: _sending, onPressed: _send),
                ]),
              ),
            ),
    );
  }
}

// ───────────────────────── Lists ─────────────────────────

/// Returns list (`GET /returns`) and detail.
class ReturnsScreen extends ConsumerWidget {
  const ReturnsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final async = ref.watch(returnsProvider);
    final list = async.value?.items;
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(backgroundColor: c.bgSurface, title: Text(l10n.returnsTitle, style: NawyText.titleMd.copyWith(color: c.textPrimary))),
      body: list == null
          ? (async.hasError ? ErrorState(error: async.error!, onRetry: () => ref.invalidate(returnsProvider)) : const Center(child: CircularProgressIndicator()))
          : list.isEmpty
              ? EmptyState(illustration: Illustrations.emptyReturns, title: l10n.returnsEmptyTitle, body: l10n.returnsEmptyBody)
              : ListView.separated(
                  padding: const EdgeInsets.all(NawySpace.gutter),
                  itemCount: list.length,
                  separatorBuilder: (_, _) => const SizedBox(height: NawySpace.s12),
                  itemBuilder: (context, i) => ReturnCard(r: list[i], onTap: () => context.push(Routes.returnDetail(list[i].number))),
                ),
    );
  }
}

class ReturnCard extends StatelessWidget {
  const ReturnCard({super.key, required this.r, this.onTap});
  final ReturnRequest r;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return TestId(
      id: 'returns.item.${r.number}',
      child: InkWell(
        onTap: onTap,
        child: SurfaceCard(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(children: [
              Expanded(child: Text(r.number, style: NawyText.titleSm.copyWith(color: c.textPrimary))),
              if (r.status != null) StatusPill(status: r.status!, label: statusLabel(l10n, r.status)),
            ]),
            if (r.orderNumber != null) Text(r.orderNumber!, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
            if (r.reason != null) Text(reasonLabel(l10n, r.reason!), style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
            if (r.refundAmount != null && r.refundAmount! > 0)
              Text(l10n.returnRefundAmount(moneyStr(context, r.refundAmount, null)), style: NawyText.bodySmStrong.copyWith(color: c.textPositive)),
            if (r.rejection != null) Text(r.rejection!, style: NawyText.bodySm.copyWith(color: c.statusError)),
          ]),
        ),
      ),
    );
  }
}

class ReturnDetailScreen extends ConsumerWidget {
  const ReturnDetailScreen({super.key, required this.returnNumber});
  final String returnNumber;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final r = ref.watch(returnDetailProvider(returnNumber));
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(backgroundColor: c.bgSurface, title: Text(returnNumber, style: NawyText.titleSm.copyWith(color: c.textPrimary))),
      body: r.when(
        data: (x) => ListView(padding: const EdgeInsets.all(NawySpace.gutter), children: [ReturnCard(r: x)]),
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => ErrorState(error: e),
      ),
    );
  }
}

/// Disputes list (`GET /disputes`).
class DisputesScreen extends ConsumerWidget {
  const DisputesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final async = ref.watch(disputesProvider);
    final list = async.value?.items;
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(backgroundColor: c.bgSurface, title: Text(l10n.disputesTitle, style: NawyText.titleMd.copyWith(color: c.textPrimary))),
      body: list == null
          ? (async.hasError ? ErrorState(error: async.error!, onRetry: () => ref.invalidate(disputesProvider)) : const Center(child: CircularProgressIndicator()))
          : list.isEmpty
              ? EmptyState(illustration: Illustrations.emptyReturns, title: l10n.disputesEmpty)
              : ListView(padding: const EdgeInsets.all(NawySpace.gutter), children: [
                  for (final d in list)
                    Padding(
                      padding: const EdgeInsets.only(bottom: NawySpace.s12),
                      child: TestId(
                        id: 'disputes.item.${d.number}',
                        child: InkWell(
                          onTap: () => context.push(Routes.dispute(d.number)),
                          child: SurfaceCard(
                            child: Row(children: [
                              Expanded(
                                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                                  Text(d.number, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                                  Text(reasonLabel(l10n, d.reason ?? ''), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                                ]),
                              ),
                              if (d.status != null) StatusPill(status: d.status!, label: statusLabel(l10n, d.status)),
                            ]),
                          ),
                        ),
                      ),
                    ),
                ]),
    );
  }
}
