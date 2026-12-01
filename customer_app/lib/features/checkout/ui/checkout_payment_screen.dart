import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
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
        onPressed: st.gateway == null || preview?.value == null ? null : () => context.push(Routes.checkoutReview),
      ),
    );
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
