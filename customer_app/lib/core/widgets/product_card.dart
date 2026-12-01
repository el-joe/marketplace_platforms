import 'package:flutter/material.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../i18n/locale_controller.dart';
import '../models/product_summary.dart';
import '../theme/app_theme.dart';
import 'badges.dart';
import 'network_image.dart';
import 'price_rating.dart';
import 'test_id.dart';

enum ProductCardLayout {
  /// 175w, 200h image well — 2-col listing grid.
  grid,

  /// 150w, 150h image well — horizontal rails.
  rail,
}

/// Product card (Figma 6:181).
///
/// Anatomy: image well (radius 12; top-start Best seller, top-end heart,
/// bottom-end quick add, bottom-start Ad) → optional countdown strip → body
/// (8 padding): name (2 lines) → rating → price → delivery tag.
///
/// Each boolean toggle defaults to what the data says and can be forced off
/// (e.g. `showQuickAdd: false` on PDP rails). Test ids: `product.<listingId>`
/// plus `.wishlist` / `.quickadd`.
class ProductCard extends StatelessWidget {
  const ProductCard({
    super.key,
    required this.product,
    this.layout = ProductCardLayout.grid,
    this.onTap,
    this.onQuickAdd,
    this.onWishlistToggle,
    this.wishlisted,
    this.countdown,
    this.showBestSeller = true,
    this.showAd = true,
    this.showRating = true,
    this.showDeliveryTag = true,
    this.showWishlist = true,
    this.showQuickAdd = true,
    this.deliveryDayLabel,
    this.width,
  });

  final ProductSummary product;
  final ProductCardLayout layout;
  final VoidCallback? onTap;
  final VoidCallback? onQuickAdd;
  final VoidCallback? onWishlistToggle;

  /// Overrides `product.isWishlisted` (optimistic UI).
  final bool? wishlisted;

  /// Remaining time for flash sale / mega deal; strip hidden when null or <= 0.
  final Duration? countdown;
  final bool showBestSeller;
  final bool showAd;
  final bool showRating;
  final bool showDeliveryTag;
  final bool showWishlist;
  final bool showQuickAdd;
  final String? deliveryDayLabel;

  /// Defaults to 175 (grid) / 150 (rail). Pass `double.infinity` inside a grid cell.
  final double? width;

  static const double gridWidth = 175;
  static const double railWidth = 150;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final isGrid = layout == ProductCardLayout.grid;
    final w = width ?? (isGrid ? gridWidth : railWidth);
    final imageH = isGrid ? 200.0 : 150.0;
    final name = context.tr(product.name);
    final isWish = wishlisted ?? product.isWishlisted;
    final idBase = 'product.${product.listingId}';

    final image = SizedBox(
      height: imageH,
      width: double.infinity,
      child: Stack(
        children: [
          Positioned.fill(
            child: NawyNetworkImage(
              url: product.imageUrl,
              fit: BoxFit.contain,
              borderRadius: BorderRadius.circular(NawyRadius.md),
              semanticLabel: name,
            ),
          ),
          if (showBestSeller && product.isBestSeller)
            const PositionedDirectional(top: 0, start: 0, child: BestSellerBadge()),
          if (showWishlist && product.canWishlist)
            PositionedDirectional(
              top: 6,
              end: 6,
              child: TestId(
                id: '$idBase.wishlist',
                child: Semantics(
                  button: true,
                  toggled: isWish,
                  label: isWish ? l10n.removeFromWishlist : l10n.addToWishlist,
                  excludeSemantics: true,
                  child: Material(
                    color: c.bgSurface,
                    shape: const CircleBorder(),
                    child: InkWell(
                      customBorder: const CircleBorder(),
                      onTap: onWishlistToggle,
                      child: SizedBox.square(
                        dimension: 32,
                        child: Icon(
                          isWish ? Icons.favorite_rounded : LucideIcons.heart,
                          size: 18,
                          color: isWish ? c.statusError : c.iconPrimary,
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            ),
          if (showQuickAdd && onQuickAdd != null)
            PositionedDirectional(
              bottom: 6,
              end: 6,
              child: TestId(
                id: '$idBase.quickadd',
                child: Semantics(
                  button: true,
                  label: l10n.quickAdd,
                  excludeSemantics: true,
                  child: Container(
                    decoration: BoxDecoration(
                      color: c.bgSurface,
                      borderRadius: BorderRadius.circular(NawyRadius.md),
                      border: Border.all(color: c.borderDefault),
                      boxShadow: NawyShadows.e2,
                    ),
                    child: Material(
                      color: Colors.transparent,
                      child: InkWell(
                        borderRadius: BorderRadius.circular(NawyRadius.md),
                        onTap: onQuickAdd,
                        child: SizedBox.square(
                          dimension: 34,
                          child: Icon(LucideIcons.plus, size: NawySize.iconMd, color: c.iconPrimary),
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            ),
          if (showAd && product.isSponsored) const PositionedDirectional(bottom: 6, start: 6, child: AdBadge()),
        ],
      ),
    );

    final hasCountdown = countdown != null && countdown! > Duration.zero;

    return TestId(
      id: idBase,
      child: SizedBox(
        width: w,
        child: Material(
          color: c.bgSurface,
          borderRadius: BorderRadius.circular(NawyRadius.lg),
          clipBehavior: Clip.antiAlias,
          child: InkWell(
            onTap: onTap,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                image,
                if (hasCountdown)
                  Container(
                    width: double.infinity,
                    color: c.badgeCountdownSubtle,
                    padding: const EdgeInsets.symmetric(horizontal: NawySpace.s8, vertical: NawySpace.s4),
                    child: Row(
                      children: [
                        BoltIcon(size: 12, color: c.badgeCountdown),
                        const SizedBox(width: NawySpace.s4),
                        Flexible(
                          child: Text(
                            l10n.endsIn(formatCountdown(countdown!)),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: NawyText.caption.copyWith(color: c.textNegative),
                          ),
                        ),
                      ],
                    ),
                  ),
                Padding(
                  padding: const EdgeInsetsDirectional.fromSTEB(NawySpace.s8, NawySpace.s8, NawySpace.s8, 10),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        name,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: NawyText.bodyMd.copyWith(color: c.textPrimary),
                      ),
                      if (showRating && product.ratingCount > 0) ...[
                        const SizedBox(height: NawySpace.s4),
                        RatingView(value: product.ratingAvg ?? 0, count: product.ratingCount),
                      ],
                      const SizedBox(height: NawySpace.s4),
                      PriceView(
                        price: product.price,
                        compareAtPrice: product.compareAtPrice,
                        currency: product.currency,
                        size: isGrid ? PriceSize.medium : PriceSize.small,
                      ),
                      if (showDeliveryTag) ...[
                        const SizedBox(height: NawySpace.s4),
                        DeliveryTag(badge: product.shippingBadge, dayLabel: deliveryDayLabel),
                      ],
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
