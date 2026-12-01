import 'dart:async';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/api/api_client.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/html_text.dart';
import '../../../core/utils/translated.dart';
import '../../../core/widgets/widgets.dart';
import '../../checkout/ui/commerce_widgets.dart';
import '../data/account_models.dart';
import '../data/account_repository.dart';
import '../providers/account_providers.dart';
import 'account_widgets.dart';

/// Localized label for account statuses not covered by [statusLabel].
String accountStatusLabel(AppLocalizations l10n, String? s) => switch (s) {
  'submitted' => l10n.statusSubmitted,
  'active' => l10n.statusActive,
  'expired' => l10n.statusExpired,
  'pending_documents' => l10n.statusPendingDocuments,
  'in_progress' || 'under_review' => l10n.statusOpen,
  _ => statusLabel(l10n, s),
};

String issueLabel(AppLocalizations l10n, String? t) => switch (t) {
  'defective' => l10n.claimIssueDefective,
  'not_working' => l10n.claimIssueNotWorking,
  'physical_damage' => l10n.claimIssuePhysical,
  'missing_parts' => l10n.claimIssueMissing,
  'software_issue' => l10n.claimIssueSoftware,
  _ => l10n.claimIssueOther,
};

/// A white card row: leading thumb/icon, title + subtitle, trailing pill.
class _ItemCard extends StatelessWidget {
  const _ItemCard({required this.id, required this.title, this.subtitle, this.leading, this.status, this.onTap});
  final String id;
  final String title;
  final String? subtitle;
  final Widget? leading;
  final Widget? status;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Padding(
      padding: const EdgeInsets.only(bottom: NawySpace.s12),
      child: TestId(
        id: id,
        child: Material(
          color: c.bgSurface,
          borderRadius: BorderRadius.circular(NawyRadius.xl),
          child: InkWell(
            borderRadius: BorderRadius.circular(NawyRadius.xl),
            onTap: onTap,
            child: Padding(
              padding: const EdgeInsets.all(NawySpace.s16),
              child: Row(
                children: [
                  if (leading != null) ...[leading!, const SizedBox(width: NawySpace.s12)],
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          title,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: NawyText.titleSm.copyWith(color: c.textPrimary),
                        ),
                        if (subtitle != null && subtitle!.isNotEmpty)
                          Text(
                            subtitle!,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: NawyText.bodySm.copyWith(color: c.textSecondary),
                          ),
                      ],
                    ),
                  ),
                  if (status != null) ...[const SizedBox(width: NawySpace.s8), status!],
                  if (onTap != null) ...[const SizedBox(width: NawySpace.s4), Icon(LucideIcons.chevronRightDir, size: NawySize.iconMd, color: c.iconSecondary)],
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

Widget _thumb(BuildContext context, String? url, IconData fallback) => ClipRRect(
  borderRadius: BorderRadius.circular(NawyRadius.md),
  child: SizedBox(
    width: 48,
    height: 48,
    child: url == null
        ? ColoredBox(
            color: context.colors.bgSurfaceAlt,
            child: Icon(fallback, color: context.colors.iconSecondary),
          )
        : NawyNetworkImage(url: url, fit: BoxFit.cover),
  ),
);

// ───────────────────────── Warranties & claims ─────────────────────────

/// Account › Warranties & claims: two tabs, warranty purchases and claims.
class WarrantiesScreen extends ConsumerStatefulWidget {
  const WarrantiesScreen({super.key});

  @override
  ConsumerState<WarrantiesScreen> createState() => _WarrantiesScreenState();
}

class _WarrantiesScreenState extends ConsumerState<WarrantiesScreen> {
  int _tab = 0;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return AccountPage(
      title: l10n.acctWarranties,
      bottom: PreferredSize(
        preferredSize: const Size.fromHeight(60),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(NawySpace.gutter, 0, NawySpace.gutter, NawySpace.s12),
          child: NawySegmentedControl(
            id: 'warranties.tab',
            labels: [l10n.warrantiesMine, l10n.warrantiesClaims],
            selectedIndex: _tab,
            onChanged: (i) => setState(() => _tab = i),
          ),
        ),
      ),
      body: _tab == 0 ? const _WarrantyList() : const _ClaimList(),
    );
  }
}

class _WarrantyList extends ConsumerWidget {
  const _WarrantyList();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    return AsyncList<Paginated<Warranty>>(
      value: ref.watch(warrantiesProvider),
      onRetry: () => ref.invalidate(warrantiesProvider),
      isEmpty: (p) => p.items.isEmpty,
      empty: EmptyState(illustration: Illustrations.emptyOrders, title: l10n.warrantiesEmpty, body: l10n.warrantiesEmptyBody),
      builder: (p) => ListView(
        padding: const EdgeInsets.all(NawySpace.gutter),
        children: [
          for (final w in p.items)
            _ItemCard(
              id: 'warranties.item.${w.id}',
              leading: _thumb(context, w.productImage, LucideIcons.shieldCheck),
              title: context.tr(w.productName ?? Translated.empty),
              subtitle: [
                context.tr(w.planName ?? Translated.empty),
                if (w.endsAt != null) l10n.warrantyCoverage(dayLabel(context, w.endsAt)),
              ].where((s) => s.isNotEmpty).join(' · '),
              status: w.status == null ? null : StatusPill(status: w.status == 'active' ? 'delivered' : w.status!, label: accountStatusLabel(l10n, w.status)),
              onTap: () => context.push(Routes.warranty(w.id)),
            ),
        ],
      ),
    );
  }
}

class _ClaimList extends ConsumerWidget {
  const _ClaimList();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    return AsyncList<Paginated<WarrantyClaim>>(
      value: ref.watch(claimsProvider),
      onRetry: () => ref.invalidate(claimsProvider),
      isEmpty: (p) => p.items.isEmpty,
      empty: EmptyState(illustration: Illustrations.emptyReturns, title: l10n.claimsEmpty, body: l10n.warrantyFileClaim),
      builder: (p) => ListView(
        padding: const EdgeInsets.all(NawySpace.gutter),
        children: [
          for (final cl in p.items)
            _ItemCard(
              id: 'claims.item.${cl.number}',
              leading: _thumb(context, cl.productImage, LucideIcons.wrench),
              title: cl.productName ?? cl.number,
              subtitle: '${cl.number} · ${issueLabel(l10n, cl.issueType)}',
              status: cl.status == null ? null : StatusPill(status: cl.status!, label: accountStatusLabel(l10n, cl.status)),
              onTap: () => context.push(Routes.warrantyClaim(cl.number)),
            ),
        ],
      ),
    );
  }
}

class WarrantyDetailScreen extends ConsumerWidget {
  const WarrantyDetailScreen({super.key, required this.id});
  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    return AccountPage(
      title: l10n.acctWarranties,
      body: AsyncList<Warranty>(
        value: ref.watch(warrantyProvider(id)),
        onRetry: () => ref.invalidate(warrantyProvider(id)),
        isEmpty: (_) => false,
        empty: const SizedBox.shrink(),
        builder: (w) => ListView(
          padding: const EdgeInsets.all(NawySpace.gutter),
          children: [
            SurfaceCard(
              id: 'warranty.header',
              child: Row(
                children: [
                  _thumb(context, w.productImage, LucideIcons.shieldCheck),
                  const SizedBox(width: NawySpace.s12),
                  Expanded(
                    child: Text(context.tr(w.productName ?? Translated.empty), style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                  ),
                  if (w.status != null) StatusPill(status: w.status == 'active' ? 'delivered' : w.status!, label: accountStatusLabel(l10n, w.status)),
                ],
              ),
            ),
            const SizedBox(height: NawySpace.s12),
            ListGroup(
              children: [
                ListRow(
                  title: l10n.warrantyPlan,
                  type: ListRowType.value,
                  value: context.tr(w.planName ?? Translated.empty),
                  trailing: _val(context, context.tr(w.planName ?? Translated.empty)),
                ),
                if (w.startsAt != null) ListRow(title: l10n.warrantyStarted(''), trailing: _val(context, dayLabel(context, w.startsAt))),
                if (w.endsAt != null) ListRow(title: l10n.warrantyCoverage(''), trailing: _val(context, dayLabel(context, w.endsAt))),
                ListRow(title: l10n.warrantyPaid, divider: false, trailing: _val(context, moneyStr(context, w.pricePaid, w.currency))),
              ],
            ),
            if (w.features.isNotEmpty) ...[
              const SizedBox(height: NawySpace.s12),
              SurfaceCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l10n.warrantyFeatures, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                    const SizedBox(height: NawySpace.s8),
                    for (final f in w.features)
                      Padding(
                        padding: const EdgeInsets.only(bottom: NawySpace.s4),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Icon(LucideIcons.check, size: NawySize.iconSm, color: c.statusSuccess),
                            const SizedBox(width: NawySpace.s8),
                            Expanded(
                              child: Text(f, style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
                            ),
                          ],
                        ),
                      ),
                  ],
                ),
              ),
            ],
            const SizedBox(height: NawySpace.s24),
            if (w.claimable && w.orderItemId != null)
              NawyButton(
                id: 'warranty.claim',
                label: l10n.warrantyFileClaim,
                expand: true,
                onPressed: () => context.push(Routes.warrantyClaimNew(w.orderItemId!, warrantyId: w.id)),
              ),
          ],
        ),
      ),
    );
  }

  Widget _val(BuildContext context, String v) => Text(v, style: NawyText.bodyMd.copyWith(color: context.colors.textSecondary));
}

/// New warranty claim (`POST /warranty/claims`, multipart with ≤5 photos).
class NewClaimScreen extends ConsumerStatefulWidget {
  const NewClaimScreen({super.key, required this.orderItemId, this.warrantyId});
  final String orderItemId;
  final String? warrantyId;

  @override
  ConsumerState<NewClaimScreen> createState() => _NewClaimScreenState();
}

class _NewClaimScreenState extends ConsumerState<NewClaimScreen> {
  static const _types = ['defective', 'not_working', 'physical_damage', 'missing_parts', 'software_issue', 'other'];
  String _type = 'defective';
  final _desc = TextEditingController();
  final List<UploadFile> _photos = [];
  String? _descErr;
  bool _busy = false;

  @override
  void dispose() {
    _desc.dispose();
    super.dispose();
  }

  Future<void> _addPhoto() async {
    final picked = await ImagePicker().pickMultiImage(imageQuality: 80, maxWidth: 1600, limit: 5 - _photos.length);
    for (final x in picked.take(5 - _photos.length)) {
      _photos.add((bytes: await x.readAsBytes(), name: x.name));
    }
    if (mounted) setState(() {});
  }

  Future<void> _submit() async {
    final l10n = context.l10n;
    setState(() => _descErr = _desc.text.trim().length < 10 ? l10n.claimDescriptionShort : null);
    if (_descErr != null) return;
    setState(() => _busy = true);
    try {
      final claim = await ref
          .read(accountRepositoryProvider)
          .createClaim(orderItemId: widget.orderItemId, issueType: _type, description: _desc.text.trim(), photos: _photos);
      ref.invalidate(claimsProvider);
      if (!mounted) return;
      NawyToast.show(context, l10n.claimSubmitted, type: ToastType.success);
      context.pushReplacement(Routes.warrantyClaim(claim.number));
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _descErr = e is ApiException ? e.fieldError('issue_description') : null;
      });
      NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return AccountPage(
      title: l10n.claimTitle,
      body: ListView(
        padding: const EdgeInsets.all(NawySpace.gutter),
        children: [
          GroupTitle(l10n.claimIssueType),
          ListGroup(
            children: [
              for (final (i, t) in _types.indexed)
                ListRow(
                  id: 'claim.type.$t',
                  title: issueLabel(l10n, t),
                  type: ListRowType.radio,
                  toggled: _type == t,
                  divider: i < _types.length - 1,
                  onTap: () => setState(() => _type = t),
                ),
            ],
          ),
          const SizedBox(height: NawySpace.s16),
          SurfaceCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(l10n.claimDescription, style: NawyText.bodySmStrong.copyWith(color: c.textSecondary)),
                const SizedBox(height: NawySpace.s6),
                TestId(
                  id: 'claim.description',
                  child: TextField(
                    controller: _desc,
                    minLines: 4,
                    maxLines: 8,
                    maxLength: 2000,
                    decoration: InputDecoration(errorText: _descErr),
                  ),
                ),
                const SizedBox(height: NawySpace.s12),
                Text(l10n.claimEvidence, style: NawyText.bodySmStrong.copyWith(color: c.textSecondary)),
                const SizedBox(height: NawySpace.s6),
                Wrap(
                  spacing: NawySpace.s8,
                  runSpacing: NawySpace.s8,
                  children: [
                    for (final (i, p) in _photos.indexed)
                      Stack(
                        children: [
                          ClipRRect(
                            borderRadius: BorderRadius.circular(NawyRadius.md),
                            child: Image.memory(Uint8List.fromList(p.bytes), width: 64, height: 64, fit: BoxFit.cover),
                          ),
                          PositionedDirectional(
                            top: 0,
                            end: 0,
                            child: InkWell(
                              onTap: () => setState(() => _photos.removeAt(i)),
                              child: CircleAvatar(
                                radius: 10,
                                backgroundColor: c.bgInverse,
                                child: Icon(LucideIcons.x, size: 12, color: c.iconOnBrand),
                              ),
                            ),
                          ),
                        ],
                      ),
                    if (_photos.length < 5)
                      TestId(
                        id: 'claim.photos',
                        child: InkWell(
                          borderRadius: BorderRadius.circular(NawyRadius.md),
                          onTap: _addPhoto,
                          child: Container(
                            width: 64,
                            height: 64,
                            decoration: BoxDecoration(
                              border: Border.all(color: c.borderStrong),
                              borderRadius: BorderRadius.circular(NawyRadius.md),
                            ),
                            child: Icon(LucideIcons.imagePlus, color: c.iconSecondary),
                          ),
                        ),
                      ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: NawySpace.s24),
          NawyButton(id: 'claim.submit', label: l10n.claimSubmit, expand: true, loading: _busy, onPressed: _submit),
        ],
      ),
    );
  }
}

class ClaimDetailScreen extends ConsumerWidget {
  const ClaimDetailScreen({super.key, required this.number});
  final String number;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    return AccountPage(
      title: number,
      body: AsyncList<WarrantyClaim>(
        value: ref.watch(claimProvider(number)),
        onRetry: () => ref.invalidate(claimProvider(number)),
        isEmpty: (_) => false,
        empty: const SizedBox.shrink(),
        builder: (cl) => ThreadView(
          idPrefix: 'claim',
          theirName: cl.vendorName,
          messages: cl.messages,
          header: Padding(
            padding: const EdgeInsets.only(bottom: NawySpace.s12),
            child: SurfaceCard(
              id: 'claim.header',
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      _thumb(context, cl.productImage, LucideIcons.wrench),
                      const SizedBox(width: NawySpace.s12),
                      Expanded(
                        child: Text(cl.productName ?? '', style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                      ),
                      if (cl.status != null) StatusPill(status: cl.status!, label: accountStatusLabel(l10n, cl.status)),
                    ],
                  ),
                  const SizedBox(height: NawySpace.s8),
                  Text(issueLabel(l10n, cl.issueType), style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                  if (cl.description != null) Text(cl.description!, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
                  const SizedBox(height: NawySpace.s8),
                  Text(
                    [
                      cl.coveredByPlatform ? l10n.claimCoveredPlatform : l10n.claimCoveredBrand,
                      if (cl.expiresAt != null) l10n.warrantyCoverage(dayLabel(context, cl.expiresAt)),
                    ].join(' · '),
                    style: NawyText.bodySm.copyWith(color: c.textTertiary),
                  ),
                ],
              ),
            ),
          ),
          onSend: (text) async {
            try {
              await ref.read(accountRepositoryProvider).sendClaimMessage(number, text);
              ref.invalidate(claimProvider(number));
              return true;
            } catch (e) {
              if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
              return false;
            }
          },
        ),
      ),
    );
  }
}

// ───────────────────────── Support tickets ─────────────────────────

String ticketCategoryLabel(AppLocalizations l10n, String? c) => switch (c) {
  'order_issue' => l10n.ticketCatOrder,
  'payment_issue' => l10n.ticketCatPayment,
  'account' => l10n.ticketCatAccount,
  'technical' => l10n.ticketCatTechnical,
  'product_inquiry' => l10n.ticketCatProduct,
  'policy' => l10n.ticketCatPolicy,
  _ => l10n.ticketCatOther,
};

class TicketsScreen extends ConsumerWidget {
  const TicketsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    return AccountPage(
      title: l10n.acctTickets,
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(ticketsProvider.future),
        child: AsyncList<Paginated<SupportTicket>>(
          value: ref.watch(ticketsProvider),
          onRetry: () => ref.invalidate(ticketsProvider),
          isEmpty: (p) => p.items.isEmpty,
          empty: EmptyState(
            illustration: Illustrations.emptyNotifications,
            title: l10n.ticketsEmpty,
            body: l10n.ticketsEmptyBody,
            ctaLabel: l10n.ticketNew,
            ctaId: 'tickets.empty.cta',
            onCta: () => context.push(Routes.ticketNew),
          ),
          builder: (p) => ListView(
            padding: const EdgeInsets.all(NawySpace.gutter),
            children: [
              for (final t in p.items)
                _ItemCard(
                  id: 'tickets.item.${t.number}',
                  leading: CircleAvatar(
                    backgroundColor: context.colors.brandPrimarySubtle,
                    child: Icon(LucideIcons.messageSquare, color: context.colors.iconBrand),
                  ),
                  title: t.subject ?? t.number,
                  subtitle: [t.number, ticketCategoryLabel(l10n, t.category), if (t.createdAt != null) dayLabel(context, t.createdAt)].join(' · '),
                  status: t.status == null ? null : StatusPill(status: t.status!, label: statusLabel(l10n, t.status)),
                  onTap: () => context.push(Routes.ticket(t.number), extra: t),
                ),
            ],
          ),
        ),
      ),
      bottomBar: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.all(NawySpace.s12),
          child: NawyButton(id: 'tickets.new', label: '+ ${l10n.ticketNew}', expand: true, onPressed: () => context.push(Routes.ticketNew)),
        ),
      ),
    );
  }
}

/// New support ticket. `POST /support/tickets` currently 500s on the backend
/// (G43); the form shows a friendly error and keeps what the user typed.
class NewTicketScreen extends ConsumerStatefulWidget {
  const NewTicketScreen({super.key, this.orderNumber});
  final String? orderNumber;

  @override
  ConsumerState<NewTicketScreen> createState() => _NewTicketScreenState();
}

class _NewTicketScreenState extends ConsumerState<NewTicketScreen> {
  static const _cats = ['order_issue', 'payment_issue', 'account', 'technical', 'product_inquiry', 'policy', 'other'];
  String _cat = 'order_issue';
  final _subject = TextEditingController();
  final _message = TextEditingController();
  late final _order = TextEditingController(text: widget.orderNumber ?? '');
  final Map<String, String> _errs = {};
  bool _busy = false;
  String? _banner;

  @override
  void dispose() {
    _subject.dispose();
    _message.dispose();
    _order.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final l10n = context.l10n;
    setState(() {
      _banner = null;
      _errs
        ..clear()
        ..addAll({if (_subject.text.trim().isEmpty) 'subject': l10n.fieldRequired, if (_message.text.trim().isEmpty) 'message': l10n.fieldRequired});
    });
    if (_errs.isNotEmpty) return;
    setState(() => _busy = true);
    try {
      final t = await ref
          .read(accountRepositoryProvider)
          .createTicket(category: _cat, subject: _subject.text.trim(), message: _message.text.trim(), orderNumber: _order.text.trim());
      ref.invalidate(ticketsProvider);
      if (!mounted) return;
      NawyToast.show(context, l10n.ticketCreated, type: ToastType.success);
      context.pushReplacement(Routes.ticket(t.number), extra: t);
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        if (e is ApiException && e.errors.isNotEmpty) {
          for (final f in ['subject', 'message', 'order_number', 'category']) {
            final m = e.fieldError(f);
            if (m != null) _errs[f] = m;
          }
        } else {
          _banner = e is ApiException && e.kind == ApiErrorKind.server ? l10n.ticketCreateFailed : apiErrorText(l10n, e);
        }
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return AccountPage(
      title: l10n.ticketNew,
      body: ListView(
        padding: const EdgeInsets.all(NawySpace.gutter),
        children: [
          if (_banner != null) ...[
            SurfaceCard(
              id: 'ticket.error',
              color: c.statusErrorSubtle,
              child: Text(_banner!, style: NawyText.bodyMd.copyWith(color: c.statusError)),
            ),
            const SizedBox(height: NawySpace.s12),
          ],
          GroupTitle(l10n.ticketCategory),
          Wrap(
            spacing: NawySpace.s8,
            runSpacing: NawySpace.s8,
            children: [
              for (final cat in _cats)
                NawyChip(
                  id: 'ticket.category.$cat',
                  label: ticketCategoryLabel(l10n, cat),
                  type: NawyChipType.choice,
                  selected: _cat == cat,
                  onTap: () => setState(() => _cat = cat),
                ),
            ],
          ),
          const SizedBox(height: NawySpace.s16),
          SurfaceCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                NawyTextField(id: 'ticket.subject', label: l10n.ticketSubject, controller: _subject, errorText: _errs['subject']),
                const SizedBox(height: NawySpace.s12),
                Text(l10n.ticketMessage, style: NawyText.bodySmStrong.copyWith(color: c.textSecondary)),
                const SizedBox(height: NawySpace.s6),
                TestId(
                  id: 'ticket.message',
                  child: TextField(
                    controller: _message,
                    minLines: 4,
                    maxLines: 8,
                    decoration: InputDecoration(errorText: _errs['message']),
                  ),
                ),
                const SizedBox(height: NawySpace.s12),
                NawyTextField(id: 'ticket.order', label: l10n.ticketOrder, controller: _order, errorText: _errs['order_number']),
              ],
            ),
          ),
          const SizedBox(height: NawySpace.s24),
          NawyButton(id: 'ticket.submit', label: l10n.send, expand: true, loading: _busy, onPressed: _submit),
        ],
      ),
    );
  }
}

/// Ticket thread. `GET /support/tickets/{n}` and replies 500 on the backend
/// (G43); the screen then shows the ticket header (from the list) and a clean
/// "can't show this conversation" note instead of an error page.
class TicketScreen extends ConsumerWidget {
  const TicketScreen({super.key, required this.number, this.fromList});
  final String number;
  final SupportTicket? fromList;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final async = ref.watch(ticketProvider(number));
    final t = async.value ?? fromList;
    Widget header(SupportTicket? t) => Padding(
      padding: const EdgeInsets.only(bottom: NawySpace.s12),
      child: SurfaceCard(
        id: 'ticket.header',
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(t?.subject ?? number, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                ),
                if (t?.status != null) StatusPill(status: t!.status!, label: statusLabel(l10n, t.status)),
              ],
            ),
            Text(
              [number, if (t != null) ticketCategoryLabel(l10n, t.category), if (t?.createdAt != null) dayLabel(context, t!.createdAt)].join(' · '),
              style: NawyText.bodySm.copyWith(color: c.textSecondary),
            ),
          ],
        ),
      ),
    );

    if (async.isLoading && t == null) {
      return AccountPage(title: number, body: const Center(child: CircularProgressIndicator()));
    }
    if (async.hasError || async.value?.messages == null) {
      return AccountPage(
        title: number,
        body: ListView(
          padding: const EdgeInsets.all(NawySpace.gutter),
          children: [
            header(t),
            if (!async.isLoading)
              SurfaceCard(
                id: 'ticket.unavailable',
                color: c.statusInfoSubtle,
                child: Row(
                  children: [
                    Icon(LucideIcons.mail, color: c.statusInfo),
                    const SizedBox(width: NawySpace.s8),
                    Expanded(
                      child: Text(l10n.ticketThreadUnavailable, style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
                    ),
                  ],
                ),
              ),
            const SizedBox(height: NawySpace.s12),
            Center(
              child: TextButton(key: const ValueKey('ticket.retry'), onPressed: () => ref.invalidate(ticketProvider(number)), child: Text(l10n.retry)),
            ),
          ],
        ),
      );
    }
    return AccountPage(
      title: number,
      body: ThreadView(
        idPrefix: 'ticket',
        theirName: l10n.ticketSupport,
        header: header(t),
        messages: t!.messages!,
        enabled: t.status != 'closed',
        onSend: (text) async {
          try {
            await ref.read(accountRepositoryProvider).sendTicketMessage(number, text);
            ref.invalidate(ticketProvider(number));
            return true;
          } catch (e) {
            if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
            return false;
          }
        },
      ),
    );
  }
}

// ───────────────────────── Chats ─────────────────────────

class ChatsScreen extends ConsumerWidget {
  const ChatsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    return AccountPage(
      title: l10n.acctChats,
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(chatsProvider.future),
        child: AsyncList<Paginated<ChatConversation>>(
          value: ref.watch(chatsProvider),
          onRetry: () => ref.invalidate(chatsProvider),
          isEmpty: (p) => p.items.isEmpty,
          empty: EmptyState(illustration: Illustrations.emptyNotifications, title: l10n.chatsEmpty, body: l10n.chatsEmptyBody),
          builder: (p) => ListView(
            padding: const EdgeInsets.all(NawySpace.gutter),
            children: [
              ListGroup(
                children: [
                  for (final (i, ch) in p.items.indexed)
                    TestId(
                      id: 'chats.item.${ch.id}',
                      child: InkWell(
                        onTap: () async {
                          await context.push(Routes.chat(ch.id));
                          ref.invalidate(chatsProvider);
                          ref.invalidate(unreadChatsProvider);
                        },
                        child: Column(
                          children: [
                            Padding(
                              padding: const EdgeInsets.all(NawySpace.s12),
                              child: Row(
                                children: [
                                  CircleAvatar(
                                    radius: 22,
                                    backgroundColor: c.brandAccentSubtle,
                                    backgroundImage: ch.avatarUrl == null ? null : NetworkImage(ch.avatarUrl!),
                                    child: ch.avatarUrl == null
                                        ? Text(
                                            ch.marketerName.isEmpty ? '?' : ch.marketerName.characters.first,
                                            style: NawyText.titleSm.copyWith(color: c.textPrimary),
                                          )
                                        : null,
                                  ),
                                  const SizedBox(width: NawySpace.s12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(ch.marketerName, style: (ch.unread ? NawyText.titleSm : NawyText.bodyLg).copyWith(color: c.textPrimary)),
                                        if (ch.lastMessage != null)
                                          Text(
                                            ch.lastMessage!,
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: NawyText.bodySm.copyWith(color: c.textSecondary),
                                          ),
                                      ],
                                    ),
                                  ),
                                  Column(
                                    crossAxisAlignment: CrossAxisAlignment.end,
                                    children: [
                                      if (ch.lastMessageAt != null)
                                        Text(dayLabel(context, ch.lastMessageAt), style: NawyText.caption.copyWith(color: c.textTertiary)),
                                      if (ch.unread) ...[const SizedBox(height: NawySpace.s4), CircleAvatar(radius: 5, backgroundColor: c.statusError)],
                                    ],
                                  ),
                                ],
                              ),
                            ),
                            if (i < p.items.length - 1) const Divider(indent: 68, endIndent: NawySpace.gutter),
                          ],
                        ),
                      ),
                    ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Marketer chat thread. Realtime is Reverb (websocket) on the server; the
/// app polls every [pollEvery] while the screen is open (PLAN: keep it simple).
class ChatThreadScreen extends ConsumerStatefulWidget {
  const ChatThreadScreen({super.key, required this.id, this.pollEvery = const Duration(seconds: 8)});
  final String id;
  final Duration pollEvery;

  @override
  ConsumerState<ChatThreadScreen> createState() => _ChatThreadScreenState();
}

class _ChatThreadScreenState extends ConsumerState<ChatThreadScreen> {
  ChatConversation? _conv;
  Object? _error;
  Timer? _timer;
  final _scroll = ScrollController();

  @override
  void initState() {
    super.initState();
    _load();
    _timer = Timer.periodic(widget.pollEvery, (_) => _load(quiet: true));
  }

  @override
  void dispose() {
    _timer?.cancel();
    _scroll.dispose();
    super.dispose();
  }

  Future<void> _load({bool quiet = false}) async {
    try {
      final c = await ref.read(accountRepositoryProvider).chat(widget.id);
      if (!mounted) return;
      final grew = (c.messages.length) != (_conv?.messages.length ?? -1);
      setState(() {
        _conv = c;
        _error = null;
      });
      if (grew) _toBottom();
    } catch (e) {
      if (mounted && !quiet) setState(() => _error = e);
    }
  }

  void _toBottom() => WidgetsBinding.instance.addPostFrameCallback((_) {
    if (_scroll.hasClients) _scroll.jumpTo(_scroll.position.maxScrollExtent);
  });

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final conv = _conv;
    return AccountPage(
      title: conv?.marketerName ?? l10n.acctChats,
      body: conv == null
          ? (_error != null ? ErrorState(error: _error!, onRetry: _load) : const Center(child: CircularProgressIndicator()))
          : ThreadView(
              idPrefix: 'chat',
              controller: _scroll,
              theirName: conv.marketerName,
              messages: conv.messages,
              onSend: (text) async {
                try {
                  final m = await ref.read(accountRepositoryProvider).sendChat(widget.id, text);
                  if (!mounted) return true;
                  setState(
                    () => _conv = ChatConversation(
                      id: conv.id,
                      marketerName: conv.marketerName,
                      marketerSlug: conv.marketerSlug,
                      avatarUrl: conv.avatarUrl,
                      messages: [...conv.messages, m],
                    ),
                  );
                  _toBottom();
                  return true;
                } catch (e) {
                  if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
                  return false;
                }
              },
            ),
    );
  }
}

// ───────────────────────── Contracts & bookings ─────────────────────────

class ContractsScreen extends ConsumerWidget {
  const ContractsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    return AccountPage(
      title: l10n.acctContracts,
      body: AsyncList<Paginated<CustomerContract>>(
        value: ref.watch(contractsProvider),
        onRetry: () => ref.invalidate(contractsProvider),
        isEmpty: (p) => p.items.isEmpty,
        empty: EmptyState(illustration: Illustrations.emptyClassifieds, title: l10n.contractsEmpty, body: l10n.contractsEmptyBody),
        builder: (p) => ListView(
          padding: const EdgeInsets.all(NawySpace.gutter),
          children: [
            for (final k in p.items)
              _ItemCard(
                id: 'contracts.item.${k.id}',
                leading: CircleAvatar(
                  backgroundColor: context.colors.brandPrimarySubtle,
                  child: Icon(LucideIcons.fileSignature, color: context.colors.iconBrand),
                ),
                title: k.listingTitle ?? k.name ?? k.id,
                subtitle: [k.name, if (k.signedAt != null) l10n.contractSignedOn(dayLabel(context, k.signedAt))].whereType<String>().join(' · '),
                status: k.status == null ? null : StatusPill(status: k.status == 'active' ? 'delivered' : k.status!, label: accountStatusLabel(l10n, k.status)),
                onTap: () => context.push(Routes.contract(k.id)),
              ),
          ],
        ),
      ),
    );
  }
}

class ContractDetailScreen extends ConsumerWidget {
  const ContractDetailScreen({super.key, required this.id});
  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    return AccountPage(
      title: l10n.acctContracts,
      body: AsyncList<CustomerContract>(
        value: ref.watch(contractProvider(id)),
        onRetry: () => ref.invalidate(contractProvider(id)),
        isEmpty: (_) => false,
        empty: const SizedBox.shrink(),
        builder: (k) => ListView(
          padding: const EdgeInsets.all(NawySpace.gutter),
          children: [
            ListGroup(
              children: [
                if (k.listingTitle != null)
                  ListRow(
                    title: l10n.contractListing,
                    trailing: Flexible(child: Text(k.listingTitle!, textAlign: TextAlign.end)),
                  ),
                if (k.signerName != null) ListRow(title: l10n.contractSigner, trailing: Text(k.signerName!)),
                if (k.signedAt != null) ListRow(title: l10n.contractSignedOn(''), divider: false, trailing: Text(dayLabel(context, k.signedAt))),
              ],
            ),
            if ((k.content ?? '').isNotEmpty) ...[
              const SizedBox(height: NawySpace.s12),
              SurfaceCard(
                id: 'contract.content',
                child: Text(htmlToPlainText(k.content), style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class BookingsScreen extends ConsumerWidget {
  const BookingsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    return AccountPage(
      title: l10n.acctBookings,
      body: AsyncList<Paginated<TravelBooking>>(
        value: ref.watch(bookingsProvider),
        onRetry: () => ref.invalidate(bookingsProvider),
        isEmpty: (p) => p.items.isEmpty,
        empty: EmptyState(illustration: Illustrations.emptyBookings, title: l10n.bookingsEmpty, body: l10n.bookingsEmptyBody),
        builder: (p) => ListView(
          padding: const EdgeInsets.all(NawySpace.gutter),
          children: [
            for (final b in p.items)
              _ItemCard(
                id: 'bookings.item.${b.id}',
                leading: _thumb(context, b.cover, LucideIcons.plane),
                title: context.tr(b.packageTitle).isEmpty ? (b.number ?? b.id) : context.tr(b.packageTitle),
                subtitle: [b.number, if (b.departure != null) dayLabel(context, b.departure)].whereType<String>().join(' · '),
                status: b.status == null ? null : StatusPill(status: b.status!, label: accountStatusLabel(l10n, b.status)),
                onTap: () => context.push(Routes.booking(b.id)),
              ),
          ],
        ),
      ),
    );
  }
}

class BookingDetailScreen extends ConsumerWidget {
  const BookingDetailScreen({super.key, required this.id});
  final String id;

  Future<void> _cancel(BuildContext context, WidgetRef ref) async {
    final l10n = context.l10n;
    final reason = TextEditingController();
    final ok = await NawyBottomSheet.show<bool>(
      context,
      title: l10n.bookingCancel,
      id: 'booking.cancel.sheet',
      child: NawyTextField(id: 'booking.cancel.reason', label: l10n.bookingCancelReason, controller: reason),
      footer: Builder(
        builder: (ctx) => NawyButton(
          id: 'booking.cancel.confirm',
          label: l10n.bookingCancel,
          expand: true,
          onPressed: () => Navigator.of(ctx).pop(reason.text.trim().isNotEmpty),
        ),
      ),
    );
    if (ok != true || !context.mounted) return;
    try {
      await ref.read(accountRepositoryProvider).cancelBooking(id, reason.text.trim());
      ref.invalidate(bookingProvider(id));
      ref.invalidate(bookingsProvider);
      if (context.mounted) NawyToast.show(context, l10n.bookingCancelled, type: ToastType.success);
    } catch (e) {
      if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    }
  }

  /// P8: the booking confirmation sends the traveller here to upload it.
  Future<void> _uploadPassport(BuildContext context, WidgetRef ref) async {
    final l10n = context.l10n;
    final x = await ImagePicker().pickImage(source: ImageSource.gallery, imageQuality: 85, maxWidth: 2000);
    if (x == null || !context.mounted) return;
    try {
      await ref.read(accountRepositoryProvider).uploadPassport(id, (bytes: await x.readAsBytes(), name: x.name));
      ref.invalidate(bookingProvider(id));
      ref.invalidate(bookingsProvider);
      if (context.mounted) NawyToast.show(context, l10n.bookingPassportSent, type: ToastType.success);
    } catch (e) {
      if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    return AccountPage(
      title: l10n.acctBookings,
      body: AsyncList<TravelBooking>(
        value: ref.watch(bookingProvider(id)),
        onRetry: () => ref.invalidate(bookingProvider(id)),
        isEmpty: (_) => false,
        empty: const SizedBox.shrink(),
        builder: (b) => ListView(
          padding: const EdgeInsets.all(NawySpace.gutter),
          children: [
            _ItemCard(
              id: 'booking.header',
              leading: _thumb(context, b.cover, LucideIcons.plane),
              title: context.tr(b.packageTitle),
              subtitle: b.number,
              status: b.status == null ? null : StatusPill(status: b.status!, label: accountStatusLabel(l10n, b.status)),
            ),
            ListGroup(
              children: [
                if (b.departure != null)
                  ListRow(
                    title: l10n.bookingDates,
                    trailing: Text([dayLabel(context, b.departure), if (b.returnDate != null) dayLabel(context, b.returnDate)].join(' – ')),
                  ),
                if (b.travelers != null) ListRow(title: l10n.bookingTravelers(b.travelers!), trailing: const SizedBox.shrink()),
                if (b.agency != null) ListRow(title: l10n.bookingAgency, trailing: Text(b.agency!)),
                ListRow(title: l10n.bookingPassport, trailing: Text(b.passportUploaded ? l10n.bookingPassportUploaded : l10n.bookingPassportMissing)),
                ListRow(
                  title: l10n.orderTotal,
                  divider: false,
                  trailing: Text(moneyStr(context, b.total, b.currency), style: NawyText.priceSm),
                ),
              ],
            ),
            // The server accepts it only while documents are pending.
            if (b.status == 'pending_documents') ...[
              const SizedBox(height: NawySpace.s24),
              NawyButton(id: 'booking.passport', label: l10n.bookingUploadPassport, expand: true, onPressed: () => _uploadPassport(context, ref)),
            ],
            if (b.cancellable) ...[
              const SizedBox(height: NawySpace.s24),
              NawyButton(
                id: 'booking.cancel',
                label: l10n.bookingCancel,
                style: NawyButtonStyle.secondary,
                expand: true,
                onPressed: () => _cancel(context, ref),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
