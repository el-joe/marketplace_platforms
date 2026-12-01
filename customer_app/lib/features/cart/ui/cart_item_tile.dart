import 'package:flutter/material.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/money.dart';
import '../../../core/widgets/widgets.dart';
import '../data/cart_models.dart';

/// One cart line (Figma 08 "Cart item" 19:2584): 96px image with the cart
/// stepper under it; name (2 lines), variant pill, price, stock/price notes,
/// warranty and custom attributes.
class CartItemTile extends StatelessWidget {
  const CartItemTile({
    super.key,
    required this.item,
    required this.currency,
    required this.onQuantity,
    required this.onRemove,
    this.onTap,
    this.onWarranty,
    this.busy = false,
  });

  final CartItem item;
  final String currency;
  final ValueChanged<int> onQuantity;
  final VoidCallback onRemove;
  final VoidCallback? onTap;

  /// Shown when the line has warranty plans available.
  final VoidCallback? onWarranty;
  final bool busy;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final lang = context.lang;
    final variant = item.variantLine(lang);
    final max = item.maxQuantity ?? 999;
    final id = 'cart.item.${item.id}';
    return TestId(
      id: id,
      child: Opacity(
        opacity: item.inStock ? 1 : 0.6,
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Column(children: [
              InkWell(
                onTap: onTap,
                borderRadius: BorderRadius.circular(NawyRadius.lg),
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(NawyRadius.lg),
                  child: SizedBox(width: 96, height: 96, child: NawyNetworkImage(url: item.imageUrl, fit: BoxFit.cover)),
                ),
              ),
              const SizedBox(height: NawySpace.s8),
              QuantityStepper(
                id: '$id.qty',
                value: item.quantity,
                max: max,
                onChanged: busy || !item.inStock ? (_) {} : onQuantity,
                onRemove: onRemove,
              ),
            ]),
            const SizedBox(width: NawySpace.s12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  InkWell(
                    onTap: onTap,
                    child: Text(item.title(lang),
                        maxLines: 2, overflow: TextOverflow.ellipsis, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                  ),
                  if (variant.isNotEmpty) ...[
                    const SizedBox(height: NawySpace.s6),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: NawySpace.s8, vertical: NawySpace.s2),
                      decoration: BoxDecoration(color: c.bgSurfaceAlt, borderRadius: BorderRadius.circular(NawyRadius.sm)),
                      child: Text(variant, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                    ),
                  ],
                  for (final a in item.customAttributes)
                    Padding(
                      padding: const EdgeInsets.only(top: NawySpace.s4),
                      child: Text(a, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                    ),
                  const SizedBox(height: NawySpace.s6),
                  TestId(
                    id: '$id.price',
                    child: MoneyText(item.unitPrice,
                        currency: currency,
                        keepFraction: true,
                        style: NawyText.priceMd.copyWith(color: c.textPrimary),
                        currencyStyle: NawyText.labelMd.copyWith(color: c.textPrimary)),
                  ),
                  if (item.quantity > 1)
                    Text('× ${item.quantity} = ${moneyText(context, item.lineTotal, currency)}',
                        style: NawyText.bodySm.copyWith(color: c.textTertiary)),
                  if (!item.inStock) _note(context, l10n.cartOutOfStock, c.statusErrorSubtle, c.statusError, '$id.oos'),
                  if (item.inStock && item.priceChanged)
                    _note(context, l10n.cartPriceChanged, c.statusWarningSubtle, c.statusWarning, '$id.pricechanged'),
                  if (item.inStock && item.maxQuantity != null && item.maxQuantity! <= 5)
                    _note(context, l10n.cartOnlyLeft(item.maxQuantity!), c.statusWarningSubtle, c.statusWarning, '$id.low'),
                  if (item.warrantyPlanId != null || onWarranty != null) ...[
                    const SizedBox(height: NawySpace.s6),
                    TestId(
                      id: '$id.warranty',
                      child: InkWell(
                        onTap: onWarranty,
                        child: Row(mainAxisSize: MainAxisSize.min, children: [
                          Icon(LucideIcons.shieldCheck, size: NawySize.iconSm, color: c.iconBrand),
                          const SizedBox(width: NawySpace.s4),
                          Flexible(
                            child: Text(
                              item.warrantyPlanId != null ? context.tr(item.warrantyName) : l10n.cartWarrantyAdd,
                              style: NawyText.bodySmStrong.copyWith(color: c.textBrand),
                            ),
                          ),
                          if (item.warrantyPrice != null) ...[
                            const SizedBox(width: NawySpace.s4),
                            MoneyText(item.warrantyPrice, currency: currency, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                          ],
                        ]),
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  static String moneyText(BuildContext context, num v, String cur) => Money.format(v, cur, lang: context.lang, keepFraction: true);

  Widget _note(BuildContext context, String text, Color bg, Color fg, String id) => Padding(
        padding: const EdgeInsets.only(top: NawySpace.s6),
        child: TestId(
          id: id,
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: NawySpace.s6, vertical: NawySpace.s2),
            decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(NawyRadius.xs)),
            child: Text(text, style: NawyText.bodySmStrong.copyWith(color: fg)),
          ),
        ),
      );
}
