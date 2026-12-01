import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../checkout/ui/commerce_widgets.dart';
import '../data/order_models.dart';
import '../data/orders_repository.dart';
import '../data/timeline.dart';

/// Track shipment (Figma 12c `21:3896`): per sub-order header (ETA, carrier ·
/// AWB, copy), the 5-step timeline, courier + delivery-code note, carrier
/// updates, "Need help" → dispute.
class OrderTrackingScreen extends ConsumerWidget {
  const OrderTrackingScreen({super.key, required this.orderNumber});
  final String orderNumber;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final async = ref.watch(orderDetailProvider(orderNumber));
    final o = async.value;
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(
        backgroundColor: c.bgSurface,
        title: Text(l10n.trackingTitle, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
      ),
      body: o == null
          ? (async.hasError
              ? ErrorState(error: async.error!, onRetry: () => ref.invalidate(orderDetailProvider(orderNumber)))
              : const Center(child: CircularProgressIndicator()))
          : ListView(
              padding: const EdgeInsets.all(NawySpace.gutter),
              children: [
                for (final s in o.subOrders) ...[
                  _SubOrderTracking(order: o, number: s.number, fallback: s),
                  const SizedBox(height: NawySpace.s16),
                ],
                TestId(
                  id: 'tracking.help',
                  child: OutlinedButton(
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size.fromHeight(NawySize.buttonLg),
                      side: BorderSide(color: c.brandPrimary, width: 1.5),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(NawyRadius.lg)),
                    ),
                    onPressed: () => context.push(Routes.orderDispute(orderNumber)),
                    child: Text(l10n.trackingHelp, style: NawyText.labelLg.copyWith(color: c.textBrand)),
                  ),
                ),
              ],
            ),
    );
  }
}

class _SubOrderTracking extends ConsumerWidget {
  const _SubOrderTracking({required this.order, required this.number, required this.fallback});
  final Order order;
  final String number;
  final SubOrder fallback;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final s = ref.watch(subOrderTrackingProvider(number)).value ?? fallback;
    final steps = buildTimeline(s, placedAt: order.placedAt);
    final headline = s.deliveredAt != null
        ? l10n.ordersDeliveredOn(shortDate(context, s.deliveredAt!))
        : s.estimatedDate != null
            ? l10n.ordersArriving(shortDate(context, s.estimatedDate!))
            : statusLabel(l10n, s.status);
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      SurfaceCard(
        id: 'tracking.$number',
        child: Row(children: [
          Container(
            width: 56,
            height: 56,
            decoration: BoxDecoration(color: c.brandPrimarySubtle, borderRadius: BorderRadius.circular(NawyRadius.lg)),
            child: Icon(LucideIcons.truck, color: c.iconBrand),
          ),
          const SizedBox(width: NawySpace.s12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(headline, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
              Text(
                s.trackingNumber != null
                    ? l10n.trackingAwb(s.carrier ?? s.vendorName ?? '', s.trackingNumber!)
                    : [number, if (s.vendorName != null) s.vendorName!].join(' · '),
                style: NawyText.bodySm.copyWith(color: c.textSecondary),
              ),
            ]),
          ),
          if (s.trackingNumber != null)
            NawyIconButton(
              id: 'tracking.$number.copy',
              icon: LucideIcons.copy,
              tooltip: l10n.trackingCopied,
              size: 36,
              iconSize: 18,
              background: Colors.transparent,
              onPressed: () {
                Clipboard.setData(ClipboardData(text: s.trackingNumber!));
                NawyToast.show(context, l10n.trackingCopied, type: ToastType.success);
              },
            ),
        ]),
      ),
      const SizedBox(height: NawySpace.s12),
      SurfaceCard(
        id: 'tracking.$number.timeline',
        child: Column(children: [
          for (final (i, st) in steps.indexed) _StepRow(step: st, last: i == steps.length - 1),
          if (s.agentName != null)
            Padding(
              padding: const EdgeInsets.only(top: NawySpace.s8),
              child: Row(children: [
                Icon(LucideIcons.user, size: NawySize.iconSm, color: c.iconSecondary),
                const SizedBox(width: NawySpace.s6),
                Text(l10n.orderCourier(s.agentName!), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
              ]),
            ),
          if (s.otpRequired)
            Container(
              margin: const EdgeInsets.only(top: NawySpace.s12),
              padding: const EdgeInsets.all(NawySpace.s12),
              decoration: BoxDecoration(color: c.brandPrimarySubtle, borderRadius: BorderRadius.circular(NawyRadius.lg)),
              child: Row(children: [
                Icon(s.otpVerified ? LucideIcons.badgeCheck : LucideIcons.keyRound, color: c.iconBrand),
                const SizedBox(width: NawySpace.s8),
                Expanded(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text(l10n.orderDeliveryOtp, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                    Text(s.otpVerified ? l10n.orderDeliveryOtpVerified : l10n.orderDeliveryOtpBody,
                        style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                  ]),
                ),
              ]),
            ),
          if (s.events.isEmpty && s.status != 'cancelled')
            Padding(
              padding: const EdgeInsets.only(top: NawySpace.s8),
              child: Text(l10n.trackingNoEvents, style: NawyText.bodySm.copyWith(color: c.textTertiary)),
            ),
        ]),
      ),
    ]);
  }
}

class _StepRow extends StatelessWidget {
  const _StepRow({required this.step, required this.last});
  final TimelineStep step;
  final bool last;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final cancelled = step.status == 'cancelled';
    final color = cancelled ? c.statusError : c.brandPrimary;
    final sub = step.at != null
        ? [dateTime(context, step.at!), ?step.location].join(' · ')
        : step.expected != null
            ? l10n.trackingExpected(shortDate(context, step.expected!))
            : null;
    return TestId(
      id: 'tracking.step.${step.status}',
      child: Semantics(
        label: '${statusLabel(l10n, step.status)}${step.done ? ' ✓' : ''}',
        child: IntrinsicHeight(
          child: Row(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            Column(children: [
              Container(
                width: 24,
                height: 24,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: step.done ? color : c.bgSurface,
                  border: step.done ? null : Border.all(color: c.borderStrong, width: 2),
                ),
                child: step.done ? Icon(cancelled ? Icons.close_rounded : Icons.check_rounded, size: 16, color: c.textOnBrand) : null,
              ),
              if (!last) Expanded(child: Container(width: 2, color: step.done ? color : c.borderDefault)),
            ]),
            const SizedBox(width: NawySpace.s12),
            Expanded(
              child: Padding(
                padding: const EdgeInsets.only(bottom: NawySpace.s20),
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(statusLabel(l10n, step.status),
                      style: (step.current ? NawyText.bodyMdStrong : NawyText.bodyMd).copyWith(color: step.done ? c.textPrimary : c.textTertiary)),
                  if (sub != null) Text(sub, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                ]),
              ),
            ),
          ]),
        ),
      ),
    );
  }
}
