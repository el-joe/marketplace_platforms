import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

import '../i18n/locale_controller.dart';
import '../models/product_summary.dart';
import '../theme/app_theme.dart';
import 'test_id.dart';

/// Bolt glyph (assets/icons/bolt.svg, ASSETS.md §5), recoloured.
class BoltIcon extends StatelessWidget {
  const BoltIcon({super.key, this.size = 12, required this.color});

  final double size;
  final Color color;

  @override
  Widget build(BuildContext context) => SvgPicture.asset(
        'assets/icons/bolt.svg',
        width: size,
        height: size,
        colorFilter: ColorFilter.mode(color, BlendMode.srcIn),
        excludeFromSemantics: true,
      );
}

/// Delivery tag (PLAN §7, ASSETS §5). With an API [badge] its label and
/// colours are used exactly; without one, the neutral yellow "Fast delivery"
/// tag. Never "Nawy Now". Optional black [dayLabel] segment ("Tomorrow").
class DeliveryTag extends StatelessWidget {
  const DeliveryTag({super.key, this.badge, this.dayLabel});

  final ShippingBadge? badge;
  final String? dayLabel;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final bg = colorFromHex(badge?.colorHex) ?? c.badgeExpress;
    final fg = colorFromHex(badge?.textColorHex) ?? c.textOnAccent;
    final iconColor = colorFromHex(badge?.iconColorHex) ?? fg;
    final label = badge != null ? context.tr(badge!.label) : context.l10n.fastDelivery;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: NawySpace.s6, vertical: NawySpace.s2),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(NawyRadius.xs)),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          BoltIcon(size: 10, color: iconColor),
          const SizedBox(width: NawySpace.s2),
          Flexible(
            child: Text(label, maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.micro.copyWith(color: fg)),
          ),
          if (dayLabel != null) ...[
            const SizedBox(width: NawySpace.s4),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: NawySpace.s6),
              decoration: BoxDecoration(color: c.bgInverse, borderRadius: BorderRadius.circular(2)),
              child: Text(dayLabel!, style: NawyText.micro.copyWith(color: c.textOnBrand)),
            ),
          ],
        ],
      ),
    );
  }
}

/// Generic small rounded tag used by the badge family.
class NawyTag extends StatelessWidget {
  const NawyTag({
    super.key,
    required this.label,
    required this.background,
    required this.foreground,
    this.icon,
    this.borderRadius = const BorderRadius.all(Radius.circular(NawyRadius.xs)),
    this.style = NawyText.caption,
  });

  final String label;
  final Color background;
  final Color foreground;
  final Widget? icon;
  final BorderRadiusGeometry borderRadius;
  final TextStyle style;

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: NawySpace.s6, vertical: NawySpace.s2),
        decoration: BoxDecoration(color: background, borderRadius: borderRadius),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (icon != null) ...[icon!, const SizedBox(width: NawySpace.s4)],
            Text(label, style: style.copyWith(color: foreground)),
          ],
        ),
      );
}

/// Best seller: badgeBestseller, white caption, radius top-start 12 / bottom-end 4.
class BestSellerBadge extends StatelessWidget {
  const BestSellerBadge({super.key});

  @override
  Widget build(BuildContext context) => NawyTag(
        label: context.l10n.bestSeller,
        background: context.colors.badgeBestseller,
        foreground: context.colors.textOnBrand,
        borderRadius: const BorderRadiusDirectional.only(
          topStart: Radius.circular(NawyRadius.lg),
          topEnd: Radius.circular(NawyRadius.xs),
          bottomStart: Radius.circular(NawyRadius.xs),
          bottomEnd: Radius.circular(NawyRadius.xs),
        ),
      );
}

/// Ad (sponsored): badgeAd bg, tertiary caption "Ad" / "إعلان".
class AdBadge extends StatelessWidget {
  const AdBadge({super.key});

  @override
  Widget build(BuildContext context) => NawyTag(
        label: context.l10n.ad,
        background: context.colors.badgeAd,
        foreground: context.colors.textTertiary,
      );
}

/// Discount "45% off" in green on success-subtle.
class DiscountBadge extends StatelessWidget {
  const DiscountBadge({super.key, required this.pct});

  final int pct;

  @override
  Widget build(BuildContext context) => NawyTag(
        label: context.l10n.off(pct),
        background: context.colors.statusSuccessSubtle,
        foreground: context.colors.textPositive,
      );
}

/// Formats a remaining duration as `17h 11m`, `11m 05s` or `2d 3h`.
String formatCountdown(Duration d) {
  if (d.isNegative) return '0s';
  final days = d.inDays;
  final h = d.inHours % 24;
  final m = d.inMinutes % 60;
  final s = d.inSeconds % 60;
  if (days > 0) return '${days}d ${h}h';
  if (d.inHours > 0) return '${d.inHours}h ${m}m';
  return '${m}m ${s.toString().padLeft(2, '0')}s';
}

/// Countdown pill "Ends in 17h 11m" (red on red-subtle, bolt).
class CountdownPill extends StatelessWidget {
  const CountdownPill({super.key, required this.remaining});

  final Duration remaining;

  @override
  Widget build(BuildContext context) => NawyTag(
        label: context.l10n.endsIn(formatCountdown(remaining)),
        background: context.colors.badgeCountdownSubtle,
        foreground: context.colors.textNegative,
        icon: BoltIcon(size: 12, color: context.colors.badgeCountdown),
      );
}

class LowStockBadge extends StatelessWidget {
  const LowStockBadge({super.key, required this.count});

  final int count;

  @override
  Widget build(BuildContext context) => NawyTag(
        label: context.l10n.lowStock(count),
        background: context.colors.statusWarningSubtle,
        foreground: context.colors.statusWarning,
      );
}

class SoldOutBadge extends StatelessWidget {
  const SoldOutBadge({super.key});

  @override
  Widget build(BuildContext context) => NawyTag(
        label: context.l10n.soldOut,
        background: context.colors.bgInverse,
        foreground: context.colors.textOnBrand,
      );
}

class FreeDeliveryBadge extends StatelessWidget {
  const FreeDeliveryBadge({super.key});

  @override
  Widget build(BuildContext context) => NawyTag(
        label: context.l10n.freeDelivery,
        background: context.colors.statusSuccessSubtle,
        foreground: context.colors.textPositive,
      );
}

class LiveBadge extends StatelessWidget {
  const LiveBadge({super.key});

  @override
  Widget build(BuildContext context) => NawyTag(
        label: context.l10n.live,
        background: context.colors.statusError,
        foreground: context.colors.textOnBrand,
        style: NawyText.micro,
        icon: Container(
          width: 6,
          height: 6,
          decoration: BoxDecoration(color: context.colors.textOnBrand, shape: BoxShape.circle),
        ),
      );
}

/// Red count pill (cart tab, notifications). Hidden at 0; `99+` above 99.
class CountBadge extends StatelessWidget {
  const CountBadge({super.key, required this.count});

  final int count;

  @override
  Widget build(BuildContext context) {
    if (count <= 0) return const SizedBox.shrink();
    return Container(
      constraints: const BoxConstraints(minWidth: 18),
      padding: const EdgeInsets.symmetric(horizontal: 5, vertical: NawySpace.s2),
      decoration: BoxDecoration(color: context.colors.statusError, borderRadius: BorderRadius.circular(NawyRadius.full)),
      child: Text(
        count > 99 ? '99+' : '$count',
        textAlign: TextAlign.center,
        style: NawyText.caption.copyWith(color: context.colors.textOnBrand),
      ),
    );
  }
}
