import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../checkout/data/price_breakdown.dart';
import '../../checkout/ui/commerce_widgets.dart';
import '../../checkout/ui/order_success_screen.dart';
import '../data/order_models.dart';
import '../data/orders_repository.dart';

/// Order detail (Figma 12b `21:3759`): status card + Track shipment, one card
/// per sub-order (seller) with items and Return / Review actions, delivery
/// code note, address, payment summary, then invoice / return / dispute /
/// cancel rows.
class OrderDetailScreen extends ConsumerWidget {
  const OrderDetailScreen({super.key, required this.orderNumber});
  final String orderNumber;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final async = ref.watch(orderDetailProvider(orderNumber));
    final o = async.value;

    Widget body;
    if (o == null && async.hasError) {
      body = ErrorState(error: async.error!, onRetry: () => ref.invalidate(orderDetailProvider(orderNumber)));
    } else if (o == null) {
      body = const Center(child: CircularProgressIndicator());
    } else {
      final headline = o.status == 'cancelled'
          ? l10n.statusCancelled
          : o.deliveredAt != null
              ? l10n.ordersDeliveredOn(shortDate(context, o.deliveredAt!, weekday: false))
              : o.estimatedDate != null
                  ? l10n.ordersArriving(shortDate(context, o.estimatedDate!))
                  : statusLabel(l10n, o.status, serverLabel: context.tr(o.statusLabel));
      body = RefreshIndicator(
        color: c.brandPrimary,
        onRefresh: () => ref.refresh(orderDetailProvider(orderNumber).future),
        child: ListView(
          padding: const EdgeInsets.all(NawySpace.gutter),
          children: [
            SurfaceCard(
              id: 'order.status',
              child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                Row(children: [
                  Expanded(child: Text(headline, style: NawyText.titleMd.copyWith(color: c.textPrimary))),
                  StatusPill(status: o.status, label: statusLabel(l10n, o.status, serverLabel: context.tr(o.statusLabel))),
                ]),
                const SizedBox(height: NawySpace.s4),
                Text(
                  [if (o.placedAt != null) dateTime(context, o.placedAt!), paymentMethodLabel(context, o.paymentMethod)].where((s) => s.isNotEmpty).join(' · '),
                  style: NawyText.bodySm.copyWith(color: c.textSecondary),
                ),
                if (o.status != 'cancelled') ...[
                  const SizedBox(height: NawySpace.s12),
                  NawyButton(
                    id: 'order.track',
                    label: l10n.orderTrackShipment,
                    size: NawyButtonSize.medium,
                    onPressed: () => context.push(Routes.orderTracking(o.number)),
                  ),
                ],
              ]),
            ),
            for (final (i, s) in o.subOrders.indexed) ...[
              const SizedBox(height: NawySpace.s12),
              _SubOrderCard(order: o, sub: s, index: i),
            ],
            const SizedBox(height: NawySpace.s12),
            SurfaceCard(
              id: 'order.address',
              child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Icon(LucideIcons.mapPin, color: c.iconBrand),
                const SizedBox(width: NawySpace.s12),
                Expanded(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text('${o.address['recipient_name'] ?? ''}', style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                    Text(o.addressLine(context.lang), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                  ]),
                ),
              ]),
            ),
            if (o.bankTransfer != null) ...[
              const SizedBox(height: NawySpace.s12),
              SurfaceCard(
                id: 'order.bank',
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(l10n.orderBankTransfer, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                  for (final e in o.bankTransfer!.entries)
                    if (e.value != null && e.value is! Map && e.value is! List)
                      Text('${e.key.replaceAll('_', ' ')}: ${e.value}', style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                ]),
              ),
            ],
            const SizedBox(height: NawySpace.s12),
            PriceBreakdownCard(
              id: 'order.summary',
              title: l10n.orderPaymentSummary,
              breakdown: PriceBreakdown.fromOrderSummary(o.summary, currency: o.currency),
            ),
            const SizedBox(height: NawySpace.s12),
            ListGroup(children: [
              ListRow(id: 'order.invoice', icon: LucideIcons.fileText, title: l10n.orderInvoice, onTap: () => context.push(Routes.orderInvoice(o.number))),
              if (o.canReturn)
                ListRow(id: 'order.return', icon: LucideIcons.rotateCcw, title: l10n.orderRequestReturn, onTap: () => context.push(Routes.orderReturn(o.number))),
              if (o.status != 'cancelled')
                ListRow(id: 'order.dispute', icon: LucideIcons.messageSquareWarning, title: l10n.orderOpenDispute, onTap: () => context.push(Routes.orderDispute(o.number))),
              if (o.canCancel)
                ListRow(
                  id: 'order.cancel',
                  icon: LucideIcons.x,
                  type: ListRowType.destructive,
                  title: l10n.orderCancel,
                  divider: false,
                  onTap: () => context.push(Routes.orderCancel(o.number)),
                ),
            ]),
          ],
        ),
      );
    }

    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(
        backgroundColor: c.bgSurface,
        leading: BackButton(onPressed: () => context.canPop() ? context.pop() : context.go(Routes.orders)),
        title: Text(l10n.orderDetailTitle(orderNumber), style: NawyText.titleSm.copyWith(color: c.textPrimary)),
      ),
      body: body,
    );
  }
}

class _SubOrderCard extends StatelessWidget {
  const _SubOrderCard({required this.order, required this.sub, required this.index});
  final Order order;
  final SubOrder sub;
  final int index;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final qty = sub.items.fold(0, (s, i) => s + i.quantity);
    return SurfaceCard(
      id: 'order.sub.${sub.number}',
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          if (sub.fulfillmentModel == 'fbn') ...[const DeliveryTag(), const SizedBox(width: NawySpace.s8)],
          Expanded(
            child: Text(
              [l10n.orderShipment(index + 1, qty), if (sub.vendorName != null) l10n.cartSoldBy(sub.vendorName!)].join(' · '),
              style: NawyText.bodySm.copyWith(color: c.textSecondary),
            ),
          ),
          StatusPill(status: sub.status, label: statusLabel(l10n, sub.status)),
        ]),
        for (final i in sub.items)
          Padding(
            padding: const EdgeInsets.only(top: NawySpace.s12),
            child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
              ThumbImage(url: i.imageUrl, size: 64),
              const SizedBox(width: NawySpace.s12),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(context.tr(i.name), maxLines: 2, overflow: TextOverflow.ellipsis, style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
                  Text(l10n.orderQtyPrice(i.quantity, moneyStr(context, i.unitPrice, order.currency)),
                      style: NawyText.bodySmStrong.copyWith(color: c.textPrimary)),
                ]),
              ),
            ]),
          ),
        if (sub.otpRequired) ...[
          const SizedBox(height: NawySpace.s12),
          Container(
            padding: const EdgeInsets.all(NawySpace.s12),
            decoration: BoxDecoration(color: c.brandPrimarySubtle, borderRadius: BorderRadius.circular(NawyRadius.lg)),
            child: Row(children: [
              Icon(sub.otpVerified ? LucideIcons.badgeCheck : LucideIcons.keyRound, color: c.iconBrand),
              const SizedBox(width: NawySpace.s8),
              Expanded(
                child: Text(sub.otpVerified ? l10n.orderDeliveryOtpVerified : l10n.orderDeliveryOtpBody,
                    style: NawyText.bodySm.copyWith(color: c.textPrimary)),
              ),
            ]),
          ),
        ],
        if (sub.items.any((i) => i.canReturn || i.canReview)) ...[
          const SizedBox(height: NawySpace.s12),
          Wrap(spacing: NawySpace.s8, children: [
            if (sub.items.any((i) => i.canReturn))
              NawyButton(
                id: 'order.sub.${sub.number}.return',
                label: l10n.orderReturnItem,
                style: NawyButtonStyle.secondary,
                size: NawyButtonSize.small,
                onPressed: () => context.push(Routes.orderReturn(order.number)),
              ),
            if (sub.items.any((i) => i.canReview))
              NawyButton(
                id: 'order.sub.${sub.number}.review',
                label: l10n.orderWriteReview,
                style: NawyButtonStyle.secondary,
                size: NawyButtonSize.small,
                onPressed: () => context.push(Routes.orderReview(order.number)),
              ),
          ]),
        ],
      ]),
    );
  }
}
