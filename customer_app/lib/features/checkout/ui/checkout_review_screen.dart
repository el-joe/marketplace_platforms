import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/api/api_exception.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../cart/providers/cart_controller.dart';
import '../data/checkout_models.dart';
import '../data/checkout_repository.dart';
import '../data/price_breakdown.dart';
import '../../loyalty/providers/loyalty_providers.dart';
import '../../loyalty/ui/nawy_card_screen.dart' show pointsStr;
import '../providers/checkout_controller.dart';
import '../providers/preview_providers.dart';
import 'checkout_address_screen.dart';
import 'checkout_payment_screen.dart';
import 'commerce_widgets.dart';
import 'marketer_contract_sheet.dart';

/// Step 4 — review & place order (Figma 09e `19:3838`): address, payment,
/// items/shipments, full price breakdown from `prepare`, notes, terms, sticky
/// total + Place order. Failures show a banner with Retry; a network failure
/// retries with the same idempotency key.
class CheckoutReviewScreen extends ConsumerStatefulWidget {
  const CheckoutReviewScreen({super.key});

  @override
  ConsumerState<CheckoutReviewScreen> createState() => _CheckoutReviewScreenState();
}

class _CheckoutReviewScreenState extends ConsumerState<CheckoutReviewScreen> {
  bool _placing = false;
  String? _error;
  late final _notes = TextEditingController(text: ref.read(checkoutProvider).notes);

  /// Gates already accepted earlier (unused acceptance on the server) whose
  /// acceptance id is being fetched.
  final Set<String> _resolving = {};
  bool _reviewing = false;

  @override
  void dispose() {
    _notes.dispose();
    super.dispose();
  }

  /// Required marketer contracts without an acceptance id yet.
  List<ContractGate> _pending(CheckoutPreview p) {
    final acc = ref.read(checkoutProvider).contractAcceptances;
    return [for (final g in p.contractGates) if (g.isRequired && !acc.containsKey(g.marketerId)) g];
  }

  /// A contract accepted before (not used by an order yet): the accept call
  /// returns that same acceptance, so the customer isn't asked again.
  void _resolveAccepted(List<ContractGate> pending) {
    for (final g in pending) {
      if (!g.accepted || !_resolving.add(g.marketerId)) continue;
      () async {
        final repo = ref.read(checkoutRepositoryProvider);
        try {
          final contract = await repo.marketerContract(g.marketerId);
          if (contract == null) return;
          final id = await repo.acceptMarketerContract(g.marketerId, contract.versionId);
          if (id.isNotEmpty) ref.read(checkoutProvider.notifier).acceptContract(g.marketerId, id);
        } catch (_) {
          // Falls back to the review sheet.
        }
      }();
    }
  }

  /// Opens the contract sheet for each pending marketer in turn.
  Future<void> _reviewContracts(CheckoutPreview p) async {
    if (_reviewing) return;
    _reviewing = true;
    try {
      for (final g in _pending(p)) {
        if (!mounted) return;
        final id = await MarketerContractSheet.show(context, g.marketerId);
        if (id == null || id.isEmpty) return;
        ref.read(checkoutProvider.notifier).acceptContract(g.marketerId, id);
      }
    } finally {
      _reviewing = false;
    }
  }

  Future<void> _place(CheckoutPreview p, PriceBreakdown b, num points) async {
    final st = ref.read(checkoutProvider);
    final ctl = ref.read(checkoutProvider.notifier);
    final l10n = context.l10n;
    final gateway = st.gateway;
    final addressId = st.addressId;
    if (gateway == null || addressId == null) return;
    setState(() {
      _placing = true;
      _error = null;
    });
    ctl.setNotes(_notes.text);
    final key = ctl.attemptKey();
    try {
      // `p` was priced with the points, so its total already subtracts them.
      final due = p.total;
      final wallet = st.useWallet ? (p.walletBalance < due ? p.walletBalance : due) : 0;
      final r = await ref.read(checkoutRepositoryProvider).placeOrder(
            addressId: addressId,
            gatewayId: gateway.id,
            idempotencyKey: key,
            receiverId: st.receiverId,
            walletAmount: wallet,
            loyaltyPoints: points,
            deliveryInstruction: st.deliveryInstruction,
            notes: _notes.text,
            contractAcceptanceIds: [
              for (final g in p.contractGates) ?st.contractAcceptances[g.marketerId],
            ],
          );
      ctl.reset();
      ref.invalidate(cartProvider);
      if (!mounted) return;
      if (r.needsPayment) {
        context.go(Routes.checkoutPayFor(r.orderNumber, r.redirectUrl!));
      } else {
        context.go(Routes.orderSuccess(r.orderNumber));
      }
    } catch (e) {
      // A definite rejection starts a new attempt next time; a network error
      // or 5xx keeps the key so a retry can't create a second order.
      final transient = e is ApiException && (e.isNetwork || (e.statusCode ?? 0) >= 500);
      if (!transient) ctl.newAttempt();
      if (mounted) {
        setState(() {
          _placing = false;
          _error = apiErrorText(l10n, e);
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final st = ref.watch(checkoutProvider);
    final gateway = st.gateway;
    final addressId = st.addressId;
    if (gateway == null || addressId == null) {
      return CheckoutScaffold(step: 3, body: Center(child: Text(l10n.checkoutNoAddress)));
    }
    final key = (addressId: addressId, gatewayId: gateway.id, receiverId: st.receiverId);
    final base = ref.watch(checkoutPreviewProvider(key));
    // Points only count while they pass the redeem rules for this order; then
    // the order is previewed with them (`prepare` + `loyalty_points_to_use`),
    // so the totals and the discount are the server's.
    final basePlan = base.value == null ? null : pointsRedemption(base.value!, ref.watch(loyaltySummaryProvider).value);
    final num points =
        st.loyaltyPoints > 0 && basePlan != null && basePlan.usable && basePlan.check(st.loyaltyPoints) == null ? st.loyaltyPoints : 0;
    final async = points > 0 ? ref.watch(checkoutPointsPreviewProvider((base: key, points: points))) : base;
    void retry() => points > 0 ? ref.invalidate(checkoutPointsPreviewProvider((base: key, points: points))) : ref.invalidate(checkoutPreviewProvider(key));
    final p = async.value;
    final address = ref.watch(addressesProvider).value?.where((a) => a.id == addressId).firstOrNull;
    final receiver = ref.watch(receiversProvider).value?.where((r) => r.id == st.receiverId).firstOrNull;

    PriceBreakdown? b;
    num pointsOff = 0;
    if (p != null) {
      pointsOff = points > 0 ? p.loyaltyDiscount : 0;
      final wallet = st.useWallet || gateway.isWallet ? p.walletBalance : 0;
      final fee = gateway.feeFor(p.total);
      b = PriceBreakdown.fromCheckout(p.summary,
          shipping: p.shipping, couponCode: p.couponCode, walletToUse: gateway.isWallet ? 0 : wallet, gatewayFee: fee);
    }

    final pending = p == null ? const <ContractGate>[] : _pending(p);
    if (pending.isNotEmpty) _resolveAccepted(pending);

    Widget body;
    if (p == null && async.hasError) {
      body = ErrorState(error: async.error!, onRetry: retry);
    } else if (p == null || b == null) {
      body = const Center(child: CircularProgressIndicator());
    } else {
      final images = [for (final s in p.shipments) ...s.images];
      final shipments = p.shipments.isEmpty ? 1 : p.shipments.length;
      body = ListView(
        padding: const EdgeInsets.all(NawySpace.gutter),
        children: [
          if (_error != null) ...[
            SurfaceCard(
              id: 'checkout.error',
              color: c.statusErrorSubtle,
              child: Row(children: [
                Icon(LucideIcons.circleAlert, color: c.statusError),
                const SizedBox(width: NawySpace.s12),
                Expanded(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text(l10n.checkoutFailedTitle, style: NawyText.bodyMdStrong.copyWith(color: c.statusError)),
                    Text(_error!, style: NawyText.bodySm.copyWith(color: c.textPrimary)),
                  ]),
                ),
                TestId(id: 'checkout.retry', child: TextButton(onPressed: _placing ? null : () => _place(p, b!, points), child: Text(l10n.retry))),
              ]),
            ),
            const SizedBox(height: NawySpace.s12),
          ],
          if (pending.isNotEmpty) ...[
            SurfaceCard(
              id: 'checkout.contract',
              color: c.statusWarningSubtle,
              child: Row(children: [
                Icon(LucideIcons.fileSignature, color: c.statusWarning),
                const SizedBox(width: NawySpace.s12),
                Expanded(child: Text(l10n.checkoutContractRequired, style: NawyText.bodyMd.copyWith(color: c.statusWarning))),
                TestId(
                  id: 'checkout.contract.review',
                  child: TextButton(onPressed: () => _reviewContracts(p), child: Text(l10n.ckContractReview)),
                ),
              ]),
            ),
            const SizedBox(height: NawySpace.s12),
          ] else if (p.contractGates.isNotEmpty) ...[
            SurfaceCard(
              id: 'checkout.contract.accepted',
              color: c.statusSuccessSubtle,
              child: Row(children: [
                Icon(LucideIcons.circleCheck, color: c.statusSuccess),
                const SizedBox(width: NawySpace.s12),
                Expanded(child: Text(l10n.ckContractAccepted, style: NawyText.bodyMd.copyWith(color: c.statusSuccess))),
              ]),
            ),
            const SizedBox(height: NawySpace.s12),
          ],
          _SummaryRow(
            id: 'checkout.review.address',
            icon: LucideIcons.mapPin,
            title: [address?.label ?? '', receiver?.name ?? address?.recipientName ?? ''].where((s) => s.isNotEmpty).join(' · '),
            subtitle: address?.line(context.lang) ?? p.addressLine ?? '',
            onChange: () => context.go(Routes.checkout),
          ),
          const SizedBox(height: NawySpace.s12),
          _SummaryRow(
            id: 'checkout.review.payment',
            icon: gatewayIcon(gateway),
            title: context.tr(gateway.name),
            subtitle: [
              st.useWallet && p.walletBalance > 0 && !gateway.isWallet
                  ? l10n.checkoutWalletApplied(moneyStr(context, p.walletBalance < p.total ? p.walletBalance : p.total, p.currency))
                  : gatewayHint(l10n, gateway),
              if (points > 0) l10n.checkoutPointsApplied(pointsStr(points), moneyStr(context, pointsOff, p.currency)),
            ].join('\n'),
            onChange: () => context.pop(),
          ),
          const SizedBox(height: NawySpace.s12),
          SurfaceCard(
            id: 'checkout.review.items',
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(l10n.checkoutItemsShipments(p.itemsQty, shipments), style: NawyText.titleSm.copyWith(color: c.textPrimary)),
              const SizedBox(height: NawySpace.s12),
              Wrap(spacing: NawySpace.s8, runSpacing: NawySpace.s8, children: [for (final i in images) ThumbImage(url: i, size: 64)]),
            ]),
          ),
          const SizedBox(height: NawySpace.s12),
          PriceBreakdownCard(id: 'checkout.summary', title: l10n.cartOrderSummary, totalLabel: l10n.checkoutTotalToPay, breakdown: b),
          const SizedBox(height: NawySpace.s12),
          NawyTextField(id: 'checkout.notes', label: l10n.checkoutNotes, controller: _notes),
          const SizedBox(height: NawySpace.s12),
          Text(l10n.checkoutTerms, style: NawyText.bodySm.copyWith(color: c.textTertiary)),
        ],
      );
    }

    return CheckoutScaffold(
      step: 3,
      body: body,
      bar: StickyActionBar(
        id: 'checkout.place',
        label: l10n.checkoutPlaceOrder,
        loading: _placing,
        total: b?.total,
        currency: p?.currency,
        subline: (b?.savings ?? 0) > 0 ? l10n.checkoutYouSave(moneyStr(context, b!.savings, p!.currency)) : null,
        onPressed: p == null || b == null || _placing
            ? null
            : (pending.isNotEmpty ? () => _reviewContracts(p) : () => _place(p, b!, points)),
      ),
    );
  }
}

class _SummaryRow extends StatelessWidget {
  const _SummaryRow({required this.icon, required this.title, required this.subtitle, required this.onChange, this.id});
  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback onChange;
  final String? id;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return SurfaceCard(
      id: id,
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Icon(icon, color: c.iconBrand),
        const SizedBox(width: NawySpace.s12),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(title, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
            if (subtitle.isNotEmpty) Text(subtitle, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
          ]),
        ),
        TestId(
          id: id == null ? null : '$id.change',
          child: InkWell(
            onTap: onChange,
            child: Text(context.l10n.checkoutChange, style: NawyText.labelMd.copyWith(color: c.textLink)),
          ),
        ),
      ]),
    );
  }
}
