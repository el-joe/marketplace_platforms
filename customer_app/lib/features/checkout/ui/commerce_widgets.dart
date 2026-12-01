import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/money.dart';
import '../../../core/widgets/widgets.dart';
import '../data/price_breakdown.dart';

/// White card on the grey canvas (radius 16, padding 16) — DESIGN §5.
class SurfaceCard extends StatelessWidget {
  const SurfaceCard({super.key, required this.child, this.padding = const EdgeInsets.all(NawySpace.s16), this.border, this.color, this.id});

  final Widget child;
  final EdgeInsetsGeometry padding;
  final Color? border;
  final Color? color;
  final String? id;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return TestId(
      id: id,
      child: Container(
        width: double.infinity,
        padding: padding,
        decoration: BoxDecoration(
          color: color ?? c.bgSurface,
          borderRadius: BorderRadius.circular(NawyRadius.xl),
          border: border == null ? null : Border.all(color: border!, width: 1.5),
        ),
        child: child,
      ),
    );
  }
}

/// Short date in the app language with Western digits ("Tue, 27 Nov").
String shortDate(BuildContext context, DateTime d, {bool weekday = true, bool year = false}) {
  final pattern = '${weekday ? 'EEE, ' : ''}d MMM${year ? ' y' : ''}';
  return westernDigits(DateFormat(pattern, context.lang).format(d.toLocal()));
}

String dateTime(BuildContext context, DateTime d) =>
    westernDigits(DateFormat('EEE, d MMM · h:mm a', context.lang).format(d.toLocal()));

String breakdownLabel(AppLocalizations l10n, BreakdownLine l, {int? itemCount}) => switch (l.kind) {
      BreakdownKind.subtotal => itemCount == null ? l10n.subtotal : l10n.cartSubtotalItems(itemCount),
      BreakdownKind.shipping => l10n.cartShippingFee,
      BreakdownKind.subsidy => l10n.checkoutSubsidy,
      BreakdownKind.codFee => l10n.checkoutCodFeeRow,
      BreakdownKind.gatewayFee => l10n.checkoutGatewayFeeRow,
      BreakdownKind.tax => l10n.cartTax,
      BreakdownKind.warranty => l10n.cartWarranty,
      BreakdownKind.customs => l10n.checkoutCustoms,
      BreakdownKind.coupon => l10n.checkoutCouponRow(l.code ?? ''),
      BreakdownKind.discount => l10n.cartDiscount,
      BreakdownKind.loyalty => l10n.checkoutLoyalty,
      BreakdownKind.giftCard => l10n.checkoutGiftCard,
      BreakdownKind.wallet => l10n.cartWalletCredit,
    };

/// "Order summary" card (Figma 08 summary / 09e): label rows, divider, total.
class PriceBreakdownCard extends StatelessWidget {
  const PriceBreakdownCard({super.key, required this.breakdown, required this.title, this.totalLabel, this.itemCount, this.id});

  final PriceBreakdown breakdown;
  final String title;
  final String? totalLabel;
  final int? itemCount;
  final String? id;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final cur = breakdown.currency;
    Widget row(String label, Widget value, {String? rowId}) => TestId(
          id: rowId,
          child: Padding(
            padding: const EdgeInsets.only(bottom: NawySpace.s12),
            child: Row(children: [
              Expanded(child: Text(label, style: NawyText.bodyMd.copyWith(color: c.textSecondary))),
              value,
            ]),
          ),
        );
    return SurfaceCard(
      id: id,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(title, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
          const SizedBox(height: NawySpace.s12),
          for (final l in breakdown.lines)
            row(
              breakdownLabel(l10n, l, itemCount: itemCount),
              l.free
                  ? Text(l10n.free, style: NawyText.bodyMdStrong.copyWith(color: c.textPositive))
                  : MoneyText(
                      l.amount.abs(),
                      currency: cur,
                      keepFraction: true,
                      prefix: l.isCredit ? '− ' : null,
                      style: NawyText.bodyMdStrong.copyWith(color: l.isCredit ? c.textPositive : c.textPrimary),
                    ),
              rowId: id == null ? null : '$id.${l.kind.name}',
            ),
          const Divider(height: 1),
          const SizedBox(height: NawySpace.s12),
          Row(children: [
            Expanded(child: Text(totalLabel ?? l10n.cartTotalLabel, style: NawyText.titleSm.copyWith(color: c.textPrimary))),
            TestId(
              id: id == null ? null : '$id.total',
              child: MoneyText(breakdown.total, currency: cur, keepFraction: true, style: NawyText.priceMd.copyWith(color: c.textPrimary)),
            ),
          ]),
        ],
      ),
    );
  }
}

/// Sticky action bar (Figma 9:541): top radius 20, elevation 2, 12/16 padding.
/// Type Cart/PDP when [total] is set (total + saved line, then a flexible CTA),
/// Single otherwise (full-width CTA).
class StickyActionBar extends StatelessWidget {
  const StickyActionBar({
    super.key,
    required this.label,
    required this.onPressed,
    this.total,
    this.currency,
    this.subline,
    this.loading = false,
    this.id,
    this.safeArea = true,
  });

  final String label;
  final VoidCallback? onPressed;
  final num? total;
  final String? currency;
  final String? subline;
  final bool loading;
  final String? id;
  final bool safeArea;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final button = NawyButton(label: label, onPressed: onPressed, loading: loading, expand: true, id: id);
    return Container(
      decoration: BoxDecoration(
        color: c.bgSurface,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(20)),
        boxShadow: NawyShadows.e2,
      ),
      child: SafeArea(
        top: false,
        bottom: safeArea,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: NawySpace.s16, vertical: NawySpace.s12),
          child: total == null
              ? button
              : Row(children: [
                  Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      TestId(
                        id: id == null ? null : '$id.total',
                        child: MoneyText(total, currency: currency, keepFraction: true, style: NawyText.priceLg.copyWith(color: c.textPrimary)),
                      ),
                      if (subline != null) Text(subline!, style: NawyText.bodySmStrong.copyWith(color: c.textPositive)),
                    ],
                  ),
                  const SizedBox(width: NawySpace.s12),
                  Expanded(child: button),
                ]),
        ),
      ),
    );
  }
}

/// Checkout stepper (Figma 09–09e): numbered/checked circles joined by lines.
class CheckoutSteps extends StatelessWidget {
  const CheckoutSteps({super.key, required this.current});

  /// 0 address · 1 shipping · 2 payment · 3 review.
  final int current;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final labels = [l10n.checkoutStepAddress, l10n.checkoutStepShipping, l10n.checkoutStepPayment, l10n.checkoutStepReview];
    final children = <Widget>[];
    for (var i = 0; i < labels.length; i++) {
      final done = i < current;
      final active = i == current;
      // Labels shrink (ellipsis) before anything overflows on narrow phones / big fonts.
      children.add(Flexible(flex: 3, child: Row(mainAxisSize: MainAxisSize.min, children: [
        Container(
          width: 24,
          height: 24,
          alignment: Alignment.center,
          decoration: BoxDecoration(shape: BoxShape.circle, color: done || active ? c.brandPrimary : c.bgSkeleton),
          child: done
              ? Icon(Icons.check_rounded, size: 16, color: c.textOnBrand)
              : Text('${i + 1}', style: NawyText.labelSm.copyWith(color: active ? c.textOnBrand : c.textTertiary)),
        ),
        const SizedBox(width: NawySpace.s4),
        Flexible(
          child: Text(labels[i],
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: NawyText.bodySm.copyWith(color: done || active ? c.textPrimary : c.textTertiary)),
        ),
      ])));
      if (i < labels.length - 1) {
        children.add(Expanded(
          child: Container(
            constraints: const BoxConstraints(minWidth: 8),
            height: 2,
            margin: const EdgeInsets.symmetric(horizontal: NawySpace.s4),
            color: i < current ? c.brandPrimary : c.borderDefault,
          ),
        ));
      }
    }
    return Semantics(
      label: '${labels[current]} ${current + 1}/4',
      child: Container(
        color: c.bgSurface,
        padding: const EdgeInsets.fromLTRB(NawySpace.s16, 0, NawySpace.s16, NawySpace.s12),
        child: Row(children: children),
      ),
    );
  }
}

/// Square product thumb used in shipments/summaries.
class ThumbImage extends StatelessWidget {
  const ThumbImage({super.key, this.url, this.size = 56});
  final String? url;
  final double size;

  @override
  Widget build(BuildContext context) => ClipRRect(
        borderRadius: BorderRadius.circular(NawyRadius.md),
        child: SizedBox(width: size, height: size, child: NawyNetworkImage(url: url, fit: BoxFit.cover)),
      );
}

/// Status pill (Figma 12: Shipped teal, Delivered green, Cancelled red, Return orange).
class StatusPill extends StatelessWidget {
  const StatusPill({super.key, required this.status, required this.label});
  final String status;
  final String label;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final (Color bg, Color fg) = switch (status) {
      'delivered' || 'completed' || 'approved' || 'resolved' || 'refunded' => (c.statusSuccessSubtle, c.statusSuccess),
      'cancelled' || 'rejected' || 'failed' => (c.statusErrorSubtle, c.statusError),
      'disputed' || 'return_requested' || 'pending' || 'requested' || 'open' => (c.statusWarningSubtle, c.statusWarning),
      _ => (c.brandPrimarySubtle, c.textBrand),
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: NawySpace.s8, vertical: NawySpace.s2),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(NawyRadius.full)),
      child: Text(label, style: NawyText.bodySmStrong.copyWith(color: fg)),
    );
  }
}

/// Localized label for an order / sub-order / timeline status.
String statusLabel(AppLocalizations l10n, String? status, {String? serverLabel}) {
  switch (status) {
    case 'placed':
    case 'pending_payment':
      return l10n.statusPlaced;
    case 'confirmed':
    case 'accepted':
      return l10n.statusConfirmed;
    case 'processing':
    case 'assigned':
      return l10n.statusProcessing;
    case 'packed':
    case 'ready_to_ship':
      return l10n.statusPacked;
    case 'shipped':
    case 'picked_up':
    case 'in_transit':
      return l10n.statusShipped;
    case 'out_for_delivery':
      return l10n.statusOutForDelivery;
    case 'delivered':
      return l10n.statusDelivered;
    case 'completed':
      return l10n.statusCompleted;
    case 'cancelled':
      return l10n.statusCancelled;
    case 'refunded':
      return l10n.statusRefunded;
    case 'disputed':
      return l10n.statusDisputed;
    case 'partially_shipped':
      return l10n.statusPartiallyShipped;
    case 'partially_delivered':
      return l10n.statusPartiallyDelivered;
    case 'return_requested':
      return l10n.statusReturnRequested;
    case 'pending':
      return l10n.statusPending;
    case 'open':
    case 'under_review':
      return l10n.statusOpen;
    case 'resolved':
    case 'closed':
      return l10n.statusResolved;
    case 'requested':
      return l10n.statusReturnRequested;
    case 'approved':
      return l10n.statusApproved;
    case 'rejected':
      return l10n.statusRejected;
  }
  if (serverLabel != null && serverLabel.isNotEmpty) return serverLabel;
  return (status ?? '').replaceAll('_', ' ');
}

/// Money formatting for plain strings (toasts, sublines).
String moneyStr(BuildContext context, Object? v, String? cur) => Money.format(v, cur, lang: context.lang, keepFraction: true);
