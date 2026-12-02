import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../auth/providers/auth_controller.dart';
import '../../orders/data/orders_repository.dart';
import 'bank_transfer_card.dart';
import 'commerce_widgets.dart';

String paymentMethodLabel(BuildContext context, String? code) {
  final l10n = context.l10n;
  return switch (code) {
    'cod' => l10n.payCod,
    'wallet' => l10n.payWallet,
    'bank_transfer' => l10n.payBank,
    null || '' => '',
    _ => l10n.payCard,
  };
}

/// Order placed (Figma 09f `19:3956`): success art, order number, expected
/// delivery, payment, total, thumbnails; Track order / Continue shopping.
class OrderSuccessScreen extends ConsumerWidget {
  const OrderSuccessScreen({super.key, required this.orderNumber});
  final String orderNumber;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final async = ref.watch(orderConfirmationProvider(orderNumber));
    final o = async.value;
    final name = ref.watch(authProvider).customer?.name.split(' ').first ?? '';

    Widget row(String label, Widget value, {bool strong = false, String? id}) => TestId(
          id: id,
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: NawySpace.s6),
            child: Row(children: [
              Expanded(child: Text(label, style: (strong ? NawyText.bodyMdStrong : NawyText.bodyMd).copyWith(color: c.textSecondary))),
              value,
            ]),
          ),
        );

    return Scaffold(
      backgroundColor: c.bgSurface,
      body: SafeArea(
        child: Column(children: [
          Expanded(
            child: ListView(
              padding: const EdgeInsets.all(NawySpace.s24),
              children: [
                const SizedBox(height: NawySpace.s24),
                Center(child: Image.asset(Illustrations.successOrder, width: 140, height: 140, excludeFromSemantics: true)),
                const SizedBox(height: NawySpace.s16),
                TestId(
                  id: 'success.title',
                  child: Text(l10n.orderSuccessTitle, textAlign: TextAlign.center, style: NawyText.titleLg.copyWith(color: c.textPrimary)),
                ),
                const SizedBox(height: NawySpace.s8),
                Text(l10n.orderSuccessBody(name), textAlign: TextAlign.center, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
                const SizedBox(height: NawySpace.s16),
                Container(
                  padding: const EdgeInsets.all(NawySpace.s16),
                  decoration: BoxDecoration(color: c.bgSurfaceAlt, borderRadius: BorderRadius.circular(NawyRadius.xl)),
                  child: Column(children: [
                    row(l10n.orderNumber, Text(orderNumber, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)), id: 'success.number'),
                    if (o?.estimatedDate != null)
                      row(l10n.orderExpected, Text(shortDate(context, o!.estimatedDate!), style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary))),
                    if (o?.paymentMethod != null)
                      row(l10n.orderPayment, Text(paymentMethodLabel(context, o!.paymentMethod), style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary))),
                    if (o != null)
                      row(l10n.orderTotal, MoneyText(o.total, currency: o.currency, keepFraction: true, style: NawyText.priceMd.copyWith(color: c.textPrimary)),
                          strong: true, id: 'success.total'),
                    if (o == null && async.isLoading) const Padding(padding: EdgeInsets.all(NawySpace.s8), child: CircularProgressIndicator()),
                  ]),
                ),
                if (o != null) ...[
                  const SizedBox(height: NawySpace.s16),
                  Wrap(
                    alignment: WrapAlignment.center,
                    spacing: NawySpace.s8,
                    runSpacing: NawySpace.s8,
                    children: [for (final i in o.items.take(6)) ThumbImage(url: i.imageUrl)],
                  ),
                  if (o.paymentMethod == 'bank_transfer') ...[
                    const SizedBox(height: NawySpace.s16),
                    BankTransferCard(orderNumber: orderNumber),
                  ],
                ],
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(NawySpace.s16),
            child: Column(children: [
              NawyButton(id: 'success.track', label: l10n.orderTrack, expand: true, onPressed: () => context.go(Routes.order(orderNumber))),
              const SizedBox(height: NawySpace.s12),
              NawyButton(
                id: 'success.continue',
                label: l10n.continueShopping,
                style: NawyButtonStyle.secondary,
                expand: true,
                onPressed: () => context.go(Routes.home),
              ),
            ]),
          ),
        ]),
      ),
    );
  }
}
