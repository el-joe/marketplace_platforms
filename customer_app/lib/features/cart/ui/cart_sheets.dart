import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_exception.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../checkout/ui/commerce_widgets.dart';
import '../data/cart_models.dart';
import '../providers/cart_controller.dart';

/// Coupon sheet: code field + Apply, server error inline, and the cart's
/// applicable offers as tap-to-apply rows. Platform and vendor coupons use
/// the same `/cart/coupon` call; the server checks the rules.
Future<void> showCouponSheet(BuildContext context, WidgetRef ref, Cart cart) {
  return NawyBottomSheet.show<void>(
    context,
    id: 'coupon.sheet',
    title: context.l10n.cartCouponTitle,
    child: _CouponSheet(cart: cart),
  );
}

class _CouponSheet extends ConsumerStatefulWidget {
  const _CouponSheet({required this.cart});
  final Cart cart;

  @override
  ConsumerState<_CouponSheet> createState() => _CouponSheetState();
}

class _CouponSheetState extends ConsumerState<_CouponSheet> {
  final _ctrl = TextEditingController();
  String? _error;
  bool _loading = false;

  Future<void> _apply(String code) async {
    final l10n = context.l10n;
    code = code.trim().toUpperCase();
    if (code.isEmpty) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      await ref.read(cartProvider.notifier).applyCoupon(code);
      // The coupon card then reads "Coupon CODE applied".
      if (mounted) Navigator.of(context).pop();
    } catch (e) {
      if (mounted) {
        setState(() {
          _loading = false;
          _error = e is ApiException ? (e.fieldError('code') ?? apiErrorText(l10n, e)) : apiErrorText(l10n, e);
        });
      }
    }
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Expanded(
              child: NawyTextField(
                id: 'coupon.input',
                label: l10n.cartCouponHint,
                controller: _ctrl,
                errorText: _error,
                textInputAction: TextInputAction.done,
                onSubmitted: _apply,
              ),
            ),
            const SizedBox(width: NawySpace.s8),
            Padding(
              padding: const EdgeInsets.only(top: 22),
              child: NawyButton(
                id: 'coupon.apply',
                label: l10n.cartCouponApply,
                size: NawyButtonSize.medium,
                loading: _loading,
                onPressed: () => _apply(_ctrl.text),
              ),
            ),
          ]),
          if (widget.cart.offers.isNotEmpty) ...[
            const SizedBox(height: NawySpace.s16),
            Text(l10n.cartOffersAvailable, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
            for (final o in widget.cart.offers)
              TestId(
                id: 'coupon.offer.${o.code}',
                child: ListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(o.code, style: NawyText.labelMd.copyWith(color: c.textBrand)),
                  subtitle: Text(context.tr(o.title), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                  trailing: TextButton(onPressed: _loading ? null : () => _apply(o.code), child: Text(l10n.cartCouponApply)),
                ),
              ),
          ],
        ],
      ),
    );
  }
}

/// Warranty picker for a cart line (`PATCH /cart/items/{id}/warranty`).
Future<void> showWarrantySheet(BuildContext context, WidgetRef ref, Cart cart, CartItem item) {
  final plans = cart.warrantyPlans[item.id] ?? const <WarrantyPlan>[];
  final l10n = context.l10n;
  Future<void> pick(String? id) async {
    Navigator.of(context, rootNavigator: true).pop();
    try {
      await ref.read(cartProvider.notifier).setWarranty(item, id);
    } catch (e) {
      if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    }
  }

  return NawyBottomSheet.show<void>(
    context,
    id: 'warranty.sheet',
    title: l10n.cartWarrantyAdd,
    child: Column(mainAxisSize: MainAxisSize.min, children: [
      ListRow(
        id: 'warranty.none',
        type: ListRowType.radio,
        title: l10n.cartWarrantyNone,
        toggled: item.warrantyPlanId == null,
        onTap: () => pick(null),
      ),
      for (final p in plans)
        ListRow(
          id: 'warranty.${p.id}',
          type: ListRowType.radio,
          title: '${context.tr(p.name)} · ${moneyStr(context, p.price, p.currency ?? cart.currency)}',
          toggled: item.warrantyPlanId == p.id,
          onTap: () => pick(p.id),
        ),
    ]),
  );
}
