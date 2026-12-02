import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/json.dart';
import '../../../core/widgets/widgets.dart';
import '../../loyalty/data/loyalty_models.dart';
import '../../loyalty/providers/loyalty_providers.dart';
import '../../loyalty/ui/nawy_card_screen.dart' show pointsStr;
import '../data/checkout_models.dart';
import '../data/checkout_repository.dart';
import '../providers/checkout_controller.dart';
import '../providers/preview_providers.dart';
import 'checkout_address_screen.dart';
import 'commerce_widgets.dart';

IconData gatewayIcon(PaymentGateway g) => switch (g.code) {
      'cod' => LucideIcons.banknote,
      'wallet' => LucideIcons.wallet,
      'bank_transfer' => LucideIcons.landmark,
      _ when g.isBnpl => LucideIcons.calendarClock,
      _ => LucideIcons.creditCard,
    };

/// Points redemption for [p]: the redeem rules come from `/loyalty/summary`
/// (what the Nawy card screen shows), falling back to `prepare.loyalty`; the
/// balance is the one `prepare` reports for this order. Null when the
/// program is off for this order.
PointsRedemption? pointsRedemption(CheckoutPreview p, LoyaltySummary? rules) {
  final l = p.loyalty;
  if (l == null || !l.enabled) return null;
  final r = rules != null && rules.enabled ? rules : null;
  final base = (asNum(p.summary['subtotal']) ?? 0) - (asNum(p.summary['discount']) ?? 0);
  return PointsRedemption(
    balance: l.balance,
    minRedeem: r?.minRedeem ?? l.minRedeem,
    maxPct: r?.maxRedeemPct ?? l.maxRedeemPct,
    pointValue: (r != null && r.pointValue > 0) ? r.pointValue : l.redeemRate,
    base: base < 0 ? 0 : base,
  );
}

String? pointsErrorText(AppLocalizations l10n, PointsRedemption plan, PointsError? e) => switch (e) {
      null => null,
      PointsError.belowMin => l10n.checkoutPointsMin(pointsStr(plan.minRedeem)),
      PointsError.aboveBalance => l10n.checkoutPointsMaxBalance,
      PointsError.aboveCap => l10n.checkoutPointsMaxOrder(pointsStr(plan.maxPoints)),
    };

String gatewayHint(AppLocalizations l10n, PaymentGateway g) => switch (g.code) {
      'cod' => l10n.checkoutCodHint,
      'wallet' => l10n.checkoutWalletHint,
      'bank_transfer' => l10n.checkoutBankHint,
      _ => l10n.checkoutCardHint,
    };

/// Step 3 — payment (Figma 09d `19:3733`): wallet credit toggle, gateways the
/// server offers for this cart (`prepare.available_payment_gateways`, which
/// already drops unconfigured gateways and COD for cross-border lines), BNPL
/// only when `payment-options` returns any (PLAN §5 G8), gift-card redeem.
class CheckoutPaymentScreen extends ConsumerWidget {
  const CheckoutPaymentScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final st = ref.watch(checkoutProvider);
    final country = ref.watch(countryGatewaysProvider);
    final provisional = st.gateway ?? provisionalGateway(country.value ?? const []);
    final addressId = st.addressId;

    Widget body;
    AsyncValue<CheckoutPreview>? preview;
    if (addressId == null) {
      body = Center(child: Text(l10n.checkoutNoAddress));
    } else if (country.hasError && provisional == null) {
      body = ErrorState(error: country.error!, onRetry: () => ref.invalidate(countryGatewaysProvider));
    } else if (provisional == null) {
      body = country.isLoading
          ? const Center(child: CircularProgressIndicator())
          : EmptyState(illustration: Illustrations.errorGeneric, title: l10n.checkoutNoGateways);
    } else {
      final key = (addressId: addressId, gatewayId: provisional.id, receiverId: st.receiverId);
      final pv = ref.watch(checkoutPreviewProvider(key));
      preview = pv;
      final p = pv.value;
      if (p == null && pv.hasError) {
        body = ErrorState(error: pv.error!, onRetry: () => ref.invalidate(checkoutPreviewProvider(key)));
      } else if (p == null) {
        body = const Center(child: CircularProgressIndicator());
      } else {
        // `payment-options` lists the gateways with their fee for this total
        // (and BNPL gateways when the country has any, PLAN §5 G8).
        final options = ref.watch(paymentOptionsProvider(p.total)).value ?? const [];
        final bnplCodes = {for (final o in options) if (PaymentGateway.fromJson(o).isBnpl && o['is_available'] != false) o['gateway_code']};
        final gateways = [for (final g in p.gateways) if (!g.isBnpl || bnplCodes.contains(g.code)) g];
        // Keep the selection valid for this cart.
        if (gateways.isNotEmpty && (st.gateway == null || !gateways.any((g) => g.id == st.gateway!.id))) {
          WidgetsBinding.instance.addPostFrameCallback((_) => ref.read(checkoutProvider.notifier).setGateway(provisionalGateway(gateways)!));
        }
        body = ListView(
          padding: const EdgeInsets.all(NawySpace.gutter),
          children: [
            if (p.walletBalance > 0 && st.gateway?.isWallet != true) ...[
              SurfaceCard(
                id: 'checkout.wallet',
                padding: const EdgeInsets.symmetric(horizontal: NawySpace.s16, vertical: NawySpace.s12),
                child: Row(children: [
                  Icon(LucideIcons.wallet, color: c.iconBrand),
                  const SizedBox(width: NawySpace.s12),
                  Expanded(
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Text(l10n.cartUseWallet, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                      Text(l10n.cartWalletBalance(moneyStr(context, p.walletBalance, p.currency)),
                          style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                    ]),
                  ),
                  NawySwitch(
                    id: 'checkout.wallet.toggle',
                    value: st.useWallet,
                    onChanged: (v) => ref.read(checkoutProvider.notifier).setUseWallet(v),
                  ),
                ]),
              ),
              const SizedBox(height: NawySpace.s16),
            ],
            if (pointsRedemption(p, ref.watch(loyaltySummaryProvider).value) case final plan?) ...[
              _PointsCard(plan: plan, currency: p.currency, previewKey: key),
              const SizedBox(height: NawySpace.s16),
            ],
            Text(l10n.checkoutPayWith, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
            const SizedBox(height: NawySpace.s8),
            if (gateways.isEmpty)
              Text(l10n.checkoutNoGateways, style: NawyText.bodyMd.copyWith(color: c.statusError))
            else
              Material(
                color: c.bgSurface,
                borderRadius: BorderRadius.circular(NawyRadius.xl),
                clipBehavior: Clip.antiAlias,
                child: Column(children: [
                  for (final (i, g) in gateways.indexed) ...[
                    if (i > 0) const Divider(height: 1, indent: NawySpace.s16, endIndent: NawySpace.s16),
                    _GatewayRow(
                      gateway: g,
                      selected: st.gateway?.id == g.id,
                      currency: p.currency,
                      onTap: () => ref.read(checkoutProvider.notifier).setGateway(g),
                    ),
                  ],
                ]),
              ),
            if (bnplCodes.isNotEmpty) ...[
              const SizedBox(height: NawySpace.s12),
              SurfaceCard(
                id: 'checkout.installments',
                child: Row(children: [
                  Icon(LucideIcons.calendarClock, color: c.iconBrand),
                  const SizedBox(width: NawySpace.s12),
                  Expanded(child: Text(l10n.cartInstallments, style: NawyText.bodyMd.copyWith(color: c.textPrimary))),
                ]),
              ),
            ],
            const SizedBox(height: NawySpace.s12),
            ListGroup(children: [
              ListRow(
                id: 'checkout.giftcard',
                icon: LucideIcons.gift,
                title: l10n.checkoutRedeemGiftCard,
                divider: false,
                onTap: () => _redeemGiftCard(context, ref, key),
              ),
            ]),
          ],
        );
      }
    }

    return CheckoutScaffold(
      step: 2,
      body: body,
      bar: StickyActionBar(
        id: 'checkout.payment.continue',
        label: l10n.checkoutReviewOrder,
        onPressed: st.gateway == null || preview?.value == null || !_pointsValid(ref, preview!.value!, st.loyaltyPoints)
            ? null
            : () => context.push(Routes.checkoutReview),
      ),
    );
  }

  /// Points pass the redeem rules (the review step prices them with
  /// `prepare` and shows any server rejection).
  bool _pointsValid(WidgetRef ref, CheckoutPreview p, num points) {
    if (points <= 0) return true;
    final plan = pointsRedemption(p, ref.watch(loyaltySummaryProvider).value);
    return plan != null && plan.usable && plan.check(points) == null;
  }

  Future<void> _redeemGiftCard(BuildContext context, WidgetRef ref, PreviewKey key) async {
    final l10n = context.l10n;
    final ctrl = TextEditingController();
    final code = await NawyBottomSheet.show<String>(
      context,
      id: 'giftcard.sheet',
      title: l10n.checkoutRedeemGiftCard,
      child: Padding(
        padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
        child: NawyTextField(id: 'giftcard.code', label: l10n.checkoutGiftCardCode, controller: ctrl),
      ),
      footer: Builder(
        builder: (ctx) => NawyButton(
          id: 'giftcard.redeem',
          label: l10n.cartCouponApply,
          expand: true,
          onPressed: () => Navigator.of(ctx).pop(ctrl.text.trim()),
        ),
      ),
    );
    if (code == null || code.isEmpty || !context.mounted) return;
    try {
      await ref.read(checkoutRepositoryProvider).redeemGiftCard(code);
      ref.invalidate(checkoutPreviewProvider(key));
      if (context.mounted) NawyToast.show(context, l10n.checkoutGiftCardRedeemed, type: ToastType.success);
    } catch (e) {
      if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    }
  }
}

class _GatewayRow extends StatelessWidget {
  const _GatewayRow({required this.gateway, required this.selected, required this.currency, required this.onTap});
  final PaymentGateway gateway;
  final bool selected;
  final String currency;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final g = gateway;
    final fee = g.feeFixed > 0 ? l10n.checkoutGatewayFee(moneyStr(context, g.feeFixed, currency)) : null;
    return TestId(
      id: 'checkout.gateway.${g.code}',
      child: Semantics(
        selected: selected,
        button: true,
        child: InkWell(
          onTap: onTap,
          child: Container(
            color: selected ? c.brandPrimarySubtle : null,
            padding: const EdgeInsets.symmetric(horizontal: NawySpace.s16, vertical: NawySpace.s12),
            child: Row(children: [
              Icon(gatewayIcon(g), color: c.iconBrand),
              const SizedBox(width: NawySpace.s12),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(context.tr(g.name), style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                  Text(fee ?? gatewayHint(l10n, g), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                ]),
              ),
              NawyRadio(selected: selected),
            ]),
          ),
        ),
      ),
    );
  }
}

/// "Use Nawy points" (M1-02): switch + points field, shown when the program
/// is on for this order. Validates against the API's redeem rules, then
/// shows the exact discount `prepare` returns for those points (the same
/// calculation place-order applies).
class _PointsCard extends ConsumerStatefulWidget {
  const _PointsCard({required this.plan, required this.currency, required this.previewKey});
  final PointsRedemption plan;
  final String currency;
  final PreviewKey previewKey;

  @override
  ConsumerState<_PointsCard> createState() => _PointsCardState();
}

class _PointsCardState extends ConsumerState<_PointsCard> {
  late final _points = TextEditingController(text: _initial());
  late bool _on = ref.read(checkoutProvider).loyaltyPoints > 0;

  /// Points last sent to `prepare` (debounced while typing).
  late num _quoted = ref.read(checkoutProvider).loyaltyPoints;
  Timer? _debounce;

  void _setPoints(num n, {bool now = false}) {
    ref.read(checkoutProvider.notifier).setLoyaltyPoints(n);
    _debounce?.cancel();
    if (now) {
      setState(() => _quoted = n);
    } else {
      _debounce = Timer(const Duration(milliseconds: 450), () {
        if (mounted) setState(() => _quoted = n);
      });
    }
  }

  String _initial() {
    final v = ref.read(checkoutProvider).loyaltyPoints;
    return v > 0 ? pointsStr(v).replaceAll(',', '') : '';
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _points.dispose();
    super.dispose();
  }

  void _toggle(bool on) {
    final plan = widget.plan;
    setState(() => _on = on);
    if (!on) {
      _setPoints(0, now: true);
      _points.clear();
      return;
    }
    final n = plan.maxPoints;
    _points.text = '$n';
    _setPoints(n, now: true);
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final plan = widget.plan;
    final cur = widget.currency;
    final points = ref.watch(checkoutProvider.select((s) => s.loyaltyPoints));
    final on = _on;
    final error = on ? pointsErrorText(l10n, plan, plan.check(points)) : null;
    final worth = (plan.balance * plan.pointValue * 100).floor() / 100;
    final String? blocked = !plan.usable
        ? (plan.balance < plan.minRedeem ? l10n.checkoutPointsNeedMin(pointsStr(plan.minRedeem)) : l10n.checkoutPointsOrderTooSmall)
        : null;

    return SurfaceCard(
      id: 'checkout.points',
      padding: const EdgeInsets.symmetric(horizontal: NawySpace.s16, vertical: NawySpace.s12),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          Icon(LucideIcons.gift, color: c.iconBrand),
          const SizedBox(width: NawySpace.s12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(l10n.checkoutUsePoints, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
              Text(l10n.checkoutPointsBalance(pointsStr(plan.balance), moneyStr(context, worth, cur)),
                  style: NawyText.bodySm.copyWith(color: c.textSecondary)),
            ]),
          ),
          NawySwitch(id: 'checkout.points.toggle', value: on && blocked == null, onChanged: blocked != null ? null : _toggle),
        ]),
        if (blocked != null) ...[
          const SizedBox(height: NawySpace.s8),
          Text(blocked, style: NawyText.bodySm.copyWith(color: c.textTertiary)),
        ] else if (on) ...[
          const SizedBox(height: NawySpace.s12),
          NawyTextField(
            id: 'checkout.points.amount',
            label: l10n.checkoutPointsToUse,
            controller: _points,
            keyboardType: TextInputType.number,
            inputFormatters: [FilteringTextInputFormatter.digitsOnly],
            clearable: false,
            errorText: error,
            onChanged: (v) => _setPoints(int.tryParse(v) ?? 0),
          ),
          const SizedBox(height: NawySpace.s4),
          Text(
            l10n.ncRedeemRule(moneyStr(context, plan.pointValue * 100, cur), pointsStr(plan.minRedeem), pointsStr(plan.maxPct)),
            style: NawyText.bodySm.copyWith(color: c.textTertiary),
          ),
          if (error == null && points > 0) ...[
            const SizedBox(height: NawySpace.s8),
            _quote(context, points),
          ],
        ],
      ]),
    );
  }

  /// The server's discount for [points] (`prepare` with the points).
  Widget _quote(BuildContext context, num points) {
    final c = context.colors;
    final l10n = context.l10n;
    if (_quoted != points) {
      return Text(l10n.checkoutPointsChecking, style: NawyText.bodySm.copyWith(color: c.textTertiary));
    }
    final q = ref.watch(checkoutPointsPreviewProvider((base: widget.previewKey, points: points)));
    return switch (q) {
      AsyncData(:final value) => TestId(
          id: 'checkout.points.saving',
          child: Text(l10n.checkoutPointsSave(moneyStr(context, value.loyaltyDiscount, widget.currency)),
              style: NawyText.bodyMdStrong.copyWith(color: c.textPositive)),
        ),
      AsyncError(:final error) => Text(apiErrorText(l10n, error), style: NawyText.bodySm.copyWith(color: c.statusError)),
      _ => Text(l10n.checkoutPointsChecking, style: NawyText.bodySm.copyWith(color: c.textTertiary)),
    };
  }
}
