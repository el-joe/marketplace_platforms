import 'package:flutter/material.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../api/api_exception.dart';
import '../i18n/locale_controller.dart';
import '../theme/app_theme.dart';
import 'nawy_button.dart';

/// Illustrations shipped by P3 (assets/images/illustrations/, ASSETS.md §4).
abstract final class Illustrations {
  static const _d = 'assets/images/illustrations';
  static const emptyCart = '$_d/empty_cart.webp';
  static const emptyWishlist = '$_d/empty_wishlist.webp';
  static const emptyOrders = '$_d/empty_orders.webp';
  static const emptySearch = '$_d/empty_search.webp';
  static const emptyOffline = '$_d/empty_offline.webp';
  static const emptyNotifications = '$_d/empty_notifications.webp';
  static const emptyAddresses = '$_d/empty_addresses.webp';
  static const emptyReturns = '$_d/empty_returns.webp';
  static const emptyClassifieds = '$_d/empty_classifieds.webp';
  static const emptyBookings = '$_d/empty_bookings.webp';
  static const errorGeneric = '$_d/error_generic.webp';
  static const successOrder = '$_d/success_order.webp';
  static const onboardWelcome = '$_d/onboard_welcome.webp';
  static const onboardDelivery = '$_d/onboard_delivery.webp';
  static const onboardDeals = '$_d/onboard_deals.webp';
  static const giftcardDefault = '$_d/giftcard_default.webp';
  static const tileShop = '$_d/tile_shop.webp';
  static const tileClassifieds = '$_d/tile_classifieds.webp';
  static const tileTravel = '$_d/tile_travel.webp';
  static const tileMarketers = '$_d/tile_marketers.webp';
  static const tileLive = '$_d/tile_live.webp';
}

/// Empty state (Figma 9:460): 160 illustration → 16 → title/md → 8 →
/// body/md secondary → 24 → CTA.
class EmptyState extends StatelessWidget {
  const EmptyState({
    super.key,
    required this.illustration,
    required this.title,
    this.body,
    this.ctaLabel,
    this.onCta,
    this.ctaId,
    this.size = 160,
  });

  final String illustration;
  final String title;
  final String? body;
  final String? ctaLabel;
  final VoidCallback? onCta;
  final String? ctaId;
  final double size;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.symmetric(horizontal: NawySpace.s32, vertical: NawySpace.s24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Image.asset(illustration, width: size, height: size, excludeFromSemantics: true),
            const SizedBox(height: NawySpace.s16),
            Text(title, textAlign: TextAlign.center, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
            if (body != null) ...[
              const SizedBox(height: NawySpace.s8),
              Text(body!, textAlign: TextAlign.center, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
            ],
            if (ctaLabel != null && onCta != null) ...[
              const SizedBox(height: NawySpace.s24),
              NawyButton(label: ctaLabel!, onPressed: onCta, size: NawyButtonSize.medium, id: ctaId),
            ],
          ],
        ),
      ),
    );
  }
}

/// Error state for a failed load: offline illustration for network errors,
/// generic otherwise, with Retry.
class ErrorState extends StatelessWidget {
  const ErrorState({super.key, required this.error, this.onRetry});

  final Object error;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final offline = error is ApiException && (error as ApiException).isNetwork;
    return EmptyState(
      illustration: offline ? Illustrations.emptyOffline : Illustrations.errorGeneric,
      title: offline ? l10n.errorNetworkTitle : l10n.errorGenericTitle,
      body: apiErrorText(l10n, error),
      ctaLabel: onRetry == null ? null : l10n.retry,
      onCta: onRetry,
      ctaId: 'error.retry',
    );
  }
}

/// Shimmer (1.2s, bg/skeleton → bg/surface-alt). Wrap skeleton boxes in one [Shimmer].
class Shimmer extends StatefulWidget {
  const Shimmer({super.key, required this.child});

  final Widget child;

  @override
  State<Shimmer> createState() => _ShimmerState();
}

class _ShimmerState extends State<Shimmer> with SingleTickerProviderStateMixin {
  late final AnimationController _c = AnimationController(vsync: this, duration: const Duration(milliseconds: 1200))
    ..repeat(reverse: true);

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final colors = context.colors;
    return Semantics(
      label: context.l10n.loadingLabel,
      child: AnimatedBuilder(
        animation: _c,
        builder: (context, child) => _ShimmerColor(
          color: Color.lerp(colors.bgSkeleton, colors.bgSurfaceAlt, _c.value)!,
          child: child!,
        ),
        child: widget.child,
      ),
    );
  }
}

class _ShimmerColor extends InheritedWidget {
  const _ShimmerColor({required this.color, required super.child});

  final Color color;

  @override
  bool updateShouldNotify(_ShimmerColor old) => old.color != color;
}

/// A skeleton block; animates when inside a [Shimmer].
class SkeletonBox extends StatelessWidget {
  const SkeletonBox({super.key, this.width, this.height = 12, this.radius = NawyRadius.xs});

  final double? width;
  final double height;
  final double radius;

  @override
  Widget build(BuildContext context) {
    final color = context.dependOnInheritedWidgetOfExactType<_ShimmerColor>()?.color ?? context.colors.bgSkeleton;
    return Container(
      width: width,
      height: height,
      decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(radius)),
    );
  }
}

enum SkeletonType { productCard, listRow, banner, tilesRow }

/// Skeleton presets (Figma 9:496).
class Skeleton extends StatelessWidget {
  const Skeleton({super.key, required this.type, this.rail = false});

  final SkeletonType type;
  final bool rail;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Shimmer(
      child: switch (type) {
        SkeletonType.productCard => Container(
            width: rail ? 150 : 175,
            decoration: BoxDecoration(color: c.bgSurface, borderRadius: BorderRadius.circular(NawyRadius.lg)),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SkeletonBox(height: rail ? 150 : 200, radius: NawyRadius.md),
                const Padding(
                  padding: EdgeInsets.all(NawySpace.s8),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      SkeletonBox(),
                      SizedBox(height: 6),
                      SkeletonBox(width: 90),
                      SizedBox(height: 8),
                      SkeletonBox(width: 70, height: 16),
                      SizedBox(height: 6),
                      SkeletonBox(width: 80, height: 14),
                    ],
                  ),
                ),
              ],
            ),
          ),
        SkeletonType.listRow => const SizedBox(
            height: 52,
            child: Padding(
              padding: EdgeInsets.symmetric(horizontal: NawySpace.gutter),
              child: Row(children: [
                SkeletonBox(width: 22, height: 22, radius: 11),
                SizedBox(width: 12),
                Expanded(child: SkeletonBox(height: 14)),
                SizedBox(width: 48),
              ]),
            ),
          ),
        SkeletonType.banner => const AspectRatio(aspectRatio: 2, child: SkeletonBox(height: double.infinity, radius: NawyRadius.xl)),
        SkeletonType.tilesRow => Row(
            children: [
              for (var i = 0; i < 4; i++) ...[
                if (i > 0) const SizedBox(width: NawySpace.s8),
                const Expanded(
                  child: Column(children: [
                    AspectRatio(aspectRatio: 1, child: SkeletonBox(height: double.infinity, radius: NawyRadius.xl)),
                    SizedBox(height: 6),
                    SkeletonBox(width: 48, height: 10),
                  ]),
                ),
              ],
            ],
          ),
      },
    );
  }
}

enum ToastType { success, error, info }

/// Toast (Figma 9:517): inverse bg, radius 12, elevation/4, yellow action;
/// 3 s (errors 5 s).
abstract final class NawyToast {
  static void show(
    BuildContext context,
    String message, {
    ToastType type = ToastType.info,
    String? actionLabel,
    VoidCallback? onAction,
  }) {
    final messenger = ScaffoldMessenger.maybeOf(context);
    if (messenger == null) return;
    final c = context.colors;
    final icon = switch (type) {
      ToastType.success => LucideIcons.circleCheck,
      ToastType.error => LucideIcons.circleAlert,
      ToastType.info => LucideIcons.info,
    };
    final iconColor = switch (type) {
      ToastType.success => const Color(0xFF4ADE80),
      ToastType.error => const Color(0xFFFF8A80),
      ToastType.info => c.textOnBrand,
    };
    messenger
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          elevation: 0,
          backgroundColor: Colors.transparent,
          padding: EdgeInsets.zero,
          duration: Duration(seconds: type == ToastType.error ? 5 : 3),
          content: Semantics(
            liveRegion: true,
            identifier: 'toast',
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: NawySpace.s16, vertical: NawySpace.s12),
              decoration: BoxDecoration(
                color: c.bgInverse,
                borderRadius: BorderRadius.circular(NawyRadius.lg),
                boxShadow: NawyShadows.e4,
              ),
              child: Row(
                children: [
                  Icon(icon, size: NawySize.iconMd, color: iconColor),
                  const SizedBox(width: NawySpace.s12),
                  Expanded(child: Text(message, style: NawyText.bodyMd.copyWith(color: c.textOnBrand))),
                  if (actionLabel != null)
                    TextButton(
                      onPressed: () {
                        messenger.hideCurrentSnackBar();
                        onAction?.call();
                      },
                      child: Text(actionLabel, style: NawyText.labelMd.copyWith(color: c.brandAccent)),
                    ),
                ],
              ),
            ),
          ),
        ),
      );
  }
}
