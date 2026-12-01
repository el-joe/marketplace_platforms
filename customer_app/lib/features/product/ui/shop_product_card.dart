import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/ad_tracking.dart';
import '../../../core/models/product_summary.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../wishlist/data/wishlist_repository.dart';
import 'product_actions.dart';

/// [ProductCard] wired to the app: open PDP, wishlist heart (optimistic),
/// quick add, sponsored impression tracking.
class ShopProductCard extends ConsumerWidget {
  const ShopProductCard({
    super.key,
    required this.product,
    this.layout = ProductCardLayout.grid,
    this.width,
    this.countdown,
    this.showQuickAdd = true,
    this.showRating = true,
    this.showDiscount = true,
  });

  final ProductSummary product;
  final ProductCardLayout layout;
  final double? width;
  final Duration? countdown;
  final bool showQuickAdd;
  final bool showRating;
  final bool showDiscount;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final override = ref.watch(wishlistOverridesProvider.select((m) => m[product.listingId]));
    final wish = override ?? product.isWishlisted;
    if (product.isSponsored) ref.read(adTrackerProvider).impression(product.adId, product.adSig);
    return ProductCard(
      product: product,
      layout: layout,
      width: width,
      countdown: countdown,
      wishlisted: wish,
      showRating: showRating,
      showQuickAdd: showQuickAdd,
      onTap: () => ProductActions.open(context, ref, product),
      onWishlistToggle: () => ProductActions.toggleWishlist(context, ref, product, current: wish),
      onQuickAdd: showQuickAdd ? () => ProductActions.quickAdd(context, ref, product) : null,
    );
  }
}

/// Section header + horizontal rail of rail cards (Figma "Bestsellers for you").
class ProductRail extends StatelessWidget {
  const ProductRail({
    super.key,
    required this.products,
    this.title,
    this.onViewAll,
    this.countdown,
    this.id,
    this.header,
  });

  final List<ProductSummary> products;
  final String? title;
  final VoidCallback? onViewAll;
  final Duration? countdown;
  final String? id;

  /// Replaces the plain [SectionHeader] (deal headers).
  final Widget? header;

  @override
  Widget build(BuildContext context) {
    if (products.isEmpty) return const SizedBox.shrink();
    return TestId(
      id: id,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        mainAxisSize: MainAxisSize.min,
        children: [
          if (header != null)
            header!
          else if (title != null && title!.isNotEmpty)
            SectionHeader(title: title!, onAction: onViewAll, id: id),
          const SizedBox(height: NawySpace.s8),
          ProductRailList(products: products, countdown: countdown),
        ],
      ),
    );
  }
}

/// The scrolling part of a rail. Height adapts to the tallest card (cards
/// differ: countdown strip, rating, discount line), so nothing is clipped.
class ProductRailList extends StatelessWidget {
  const ProductRailList({super.key, required this.products, this.countdown});

  final List<ProductSummary> products;
  final Duration? countdown;

  @override
  Widget build(BuildContext context) {
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
      child: IntrinsicHeight(
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            for (var i = 0; i < products.length; i++) ...[
              if (i > 0) const SizedBox(width: NawySpace.gridGap),
              ShopProductCard(product: products[i], layout: ProductCardLayout.rail, countdown: countdown),
            ],
          ],
        ),
      ),
    );
  }
}

/// 2-column product grid as a sliver (listing, deals, wishlist, home grids).
/// Rows size to their tallest card.
class ProductGridSliver extends StatelessWidget {
  const ProductGridSliver({super.key, required this.products, this.cardBuilder});

  final List<ProductSummary> products;
  final Widget Function(BuildContext, ProductSummary)? cardBuilder;

  @override
  Widget build(BuildContext context) {
    final rows = (products.length / 2).ceil();
    return SliverPadding(
      padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
      sliver: SliverList.separated(
        itemCount: rows,
        separatorBuilder: (_, _) => const SizedBox(height: NawySpace.gridGap),
        itemBuilder: (context, r) {
          Widget cell(int i) => i < products.length
              ? (cardBuilder?.call(context, products[i]) ?? ShopProductCard(product: products[i], width: double.infinity))
              : const SizedBox.shrink();
          return IntrinsicHeight(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Expanded(child: cell(r * 2)),
                const SizedBox(width: NawySpace.gridGap),
                Expanded(child: cell(r * 2 + 1)),
              ],
            ),
          );
        },
      ),
    );
  }
}
