import 'package:flutter/material.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import 'money_text.dart';

import '../i18n/locale_controller.dart';
import '../theme/app_theme.dart';
import '../utils/money.dart';

enum PriceSize { small, medium, large }

/// Price block (Figma 5:165): currency + amount (price/*), then was-price
/// strikethrough (tertiary) + discount % (positive) when compareAt > price.
class PriceView extends StatelessWidget {
  const PriceView({
    super.key,
    required this.price,
    required this.currency,
    this.compareAtPrice,
    this.size = PriceSize.medium,
    this.showDiscount = true,
    this.discountLabel,
  });

  final num price;
  final num? compareAtPrice;
  final String currency;
  final PriceSize size;
  final bool showDiscount;

  /// Discount text builder (PDP uses "43% OFF"); default `43%`.
  final String Function(int pct)? discountLabel;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final lang = context.lang;
    final (TextStyle cur, TextStyle amt) = switch (size) {
      PriceSize.small => (NawyText.bodySmStrong, NawyText.priceSm),
      PriceSize.medium => (NawyText.labelMd, NawyText.priceMd),
      PriceSize.large => (NawyText.titleSm, NawyText.priceLg),
    };
    final pct = showDiscount ? Money.discountPct(price, compareAtPrice) : null;
    final semantic = Money.format(price, currency, lang: lang);
    return Semantics(
      label: pct == null ? semantic : '$semantic, ${context.l10n.off(pct)}',
      excludeSemantics: true,
      child: Wrap(
        crossAxisAlignment: WrapCrossAlignment.end,
        spacing: NawySpace.s4,
        children: [
          MoneyText(price, currency: currency, style: amt.copyWith(color: c.textPrimary), currencyStyle: cur.copyWith(color: c.textPrimary)),
          if (pct != null) ...[
            Padding(
              padding: const EdgeInsets.only(bottom: 1),
              child: Text(
                Money.amount(compareAtPrice, currency),
                style: NawyText.bodySm.copyWith(
                  color: c.textTertiary,
                  decoration: TextDecoration.lineThrough,
                  decorationColor: c.textTertiary,
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.only(bottom: 1),
              child: Text(discountLabel?.call(pct) ?? '$pct%', style: NawyText.bodySmStrong.copyWith(color: c.textPositive)),
            ),
          ],
        ],
      ),
    );
  }
}

/// Rating (Figma 5:140): yellow star + value (1 decimal) + compact count.
/// Renders nothing when count is 0.
class RatingView extends StatelessWidget {
  const RatingView({super.key, required this.value, required this.count, this.medium = false});

  final double value;
  final int count;
  final bool medium;

  @override
  Widget build(BuildContext context) {
    if (count <= 0) return const SizedBox.shrink();
    final c = context.colors;
    final v = value.toStringAsFixed(1);
    return Semantics(
      label: context.l10n.ratingLabel(v, count),
      excludeSemantics: true,
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(Icons.star_rounded, size: medium ? 16 : 12, color: c.brandAccent),
          const SizedBox(width: NawySpace.s4),
          Text(v, style: (medium ? NawyText.bodyMdStrong : NawyText.bodySmStrong).copyWith(color: c.textPrimary)),
          const SizedBox(width: NawySpace.s4),
          Text('(${Money.compactCount(count)})', style: (medium ? NawyText.bodyMd : NawyText.bodySm).copyWith(color: c.textTertiary)),
        ],
      ),
    );
  }
}

enum StepperStyle { cart, pdp }

/// Quantity stepper (Figma 5:185). Cart style: qty 1 shows a trash button
/// instead of minus. Plus is disabled at [max] (`max_order_quantity`).
class QuantityStepper extends StatelessWidget {
  const QuantityStepper({
    super.key,
    required this.value,
    required this.onChanged,
    this.min = 1,
    this.max = 999,
    this.style = StepperStyle.cart,
    this.onRemove,
    this.id,
  });

  final int value;
  final int min;
  final int max;
  final ValueChanged<int> onChanged;
  final StepperStyle style;

  /// Cart style: called by the trash button at qty 1.
  final VoidCallback? onRemove;
  final String? id;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final showTrash = style == StepperStyle.cart && value <= min && onRemove != null;
    final h = style == StepperStyle.pdp ? NawySize.buttonMd : 36.0;

    Widget btn(IconData icon, String label, VoidCallback? onTap, String suffix) => Semantics(
          button: true,
          label: label,
          enabled: onTap != null,
          identifier: id == null ? null : '$id.$suffix',
          child: InkResponse(
            onTap: onTap,
            radius: 20,
            child: SizedBox(
              width: h,
              height: h,
              child: Icon(icon, size: NawySize.iconMd, color: onTap == null ? c.textDisabled : c.iconPrimary),
            ),
          ),
        );

    return Container(
      height: h,
      decoration: BoxDecoration(
        color: c.bgSurface,
        borderRadius: BorderRadius.circular(NawyRadius.full),
        border: Border.all(color: c.borderStrong),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          showTrash
              ? btn(LucideIcons.trash2, l10n.remove, onRemove, 'remove')
              : btn(LucideIcons.minus, l10n.decrease, value > min ? () => onChanged(value - 1) : null, 'dec'),
          ConstrainedBox(
            constraints: const BoxConstraints(minWidth: 28),
            child: Semantics(
              label: '${l10n.quantity} $value',
              excludeSemantics: true,
              child: Text('$value', textAlign: TextAlign.center, style: NawyText.labelMd.copyWith(color: c.textPrimary)),
            ),
          ),
          btn(LucideIcons.plus, l10n.increase, value < max ? () => onChanged(value + 1) : null, 'inc'),
        ],
      ),
    );
  }
}
