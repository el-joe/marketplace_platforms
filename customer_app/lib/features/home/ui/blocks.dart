import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/api/ad_tracking.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/app_links.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/image_size/image_size.dart';
import '../../../core/widgets/widgets.dart';
import '../../product/ui/shop_product_card.dart';
import '../data/page_builder.dart';

/// Renders a page-builder page (sections in order). Used by Home and Deals.
class PageBuilderView extends StatelessWidget {
  const PageBuilderView({super.key, required this.page, this.after});

  final PageBuilder page;

  /// Extra content after section `i` (`-1` = before every section), e.g. the
  /// home placement banners.
  final Widget? Function(int index)? after;

  @override
  Widget build(BuildContext context) => Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          ?after?.call(-1),
          for (var i = 0; i < page.sections.length; i++) ...[
            PbSectionView(section: page.sections[i]),
            ?after?.call(i),
          ],
        ],
      );
}

/// One section: optional background band; columns side by side when they
/// hold banner-like blocks, else stacked (a phone can't fit a rail at 1/3 width).
class PbSectionView extends StatelessWidget {
  const PbSectionView({super.key, required this.section});

  final PbSection section;

  static bool _sideBySide(PbBlock b) => b is FullBannerBlock || b is AdImagesBlock;

  @override
  Widget build(BuildContext context) {
    final bg = colorFromHex(section.backgroundColor);
    final Widget body;
    if (section.isColumns && section.columns.every((c) => c.every(_sideBySide))) {
      body = Padding(
        padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            for (var i = 0; i < section.columns.length; i++) ...[
              if (i > 0) const SizedBox(width: NawySpace.gridGap),
              Expanded(
                flex: ((section.widths.length > i ? section.widths[i] : 1) * 100).round().clamp(1, 1000),
                child: Column(children: [for (final b in section.columns[i]) PbBlockView(block: b, inColumn: true)]),
              ),
            ],
          ],
        ),
      );
    } else {
      body = Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          for (final b in section.allBlocks) Padding(padding: const EdgeInsets.only(bottom: NawySpace.s16), child: PbBlockView(block: b)),
        ],
      );
    }
    final content = TestId(id: 'home.section.${section.id}', child: body);
    if (bg == null) return Padding(padding: const EdgeInsets.only(top: NawySpace.s16), child: content);
    return Container(
      margin: const EdgeInsets.only(top: NawySpace.s16),
      padding: const EdgeInsets.only(top: NawySpace.s16),
      color: bg,
      child: content,
    );
  }
}

/// Dispatches a block to its widget.
class PbBlockView extends StatelessWidget {
  const PbBlockView({super.key, required this.block, this.inColumn = false});

  final PbBlock block;
  final bool inColumn;

  @override
  Widget build(BuildContext context) {
    final b = block;
    final Widget child = switch (b) {
      HeroSliderBlock() => HeroSliderView(block: b),
      ImageSliderBlock() => ImageSliderView(block: b),
      ProductRowBlock() => ProductRowView(block: b),
      MegaDealsBlock() => MegaDealsView(block: b),
      PromoTilesBlock() => PromoTilesView(block: b),
      CategoryPillsBlock() => CategoryPillsView(block: b),
      FullBannerBlock() => FullBannerView(block: b, padded: !inColumn),
      AdImagesBlock() => AdImagesView(block: b, padded: !inColumn),
      BrandStripBlock() => BrandStripView(block: b),
      SearchTrendsBlock() => SearchTrendsView(block: b),
      QuickEntriesBlock() => QuickEntriesView(block: b),
    };
    final bg = colorFromHex(b.backgroundColor);
    final keyed = TestId(id: 'home.block.${b.type}', child: child);
    if (bg == null || b is MegaDealsBlock) return keyed;
    return ColoredBox(color: bg, child: Padding(padding: const EdgeInsets.symmetric(vertical: NawySpace.s12), child: keyed));
  }
}

void _openLink(BuildContext context, WidgetRef ref, String blockId, PbLink link, {String targetType = 'url'}) {
  if (link.isEmpty) return;
  ref.read(adTrackerProvider).blockClick(blockId, target: link.url ?? link.referenceId ?? '', targetType: targetType);
  AppLinks.open(context, link.url, linkType: link.type, referenceId: link.referenceId);
}

// ---------------------------------------------------------------- hero_slider

class HeroSliderView extends ConsumerStatefulWidget {
  const HeroSliderView({super.key, required this.block});

  final HeroSliderBlock block;

  @override
  ConsumerState<HeroSliderView> createState() => _HeroSliderViewState();
}

class _HeroSliderViewState extends ConsumerState<HeroSliderView> {
  PageController? _pc;
  double? _fraction;
  Timer? _auto;
  int _index = 0;
  double? _aspect;

  HeroSliderBlock get b => widget.block;

  @override
  void initState() {
    super.initState();
    _resolveAspect();
    if (b.slides.length > 1 && b.autoplaySeconds > 0) {
      _auto = Timer.periodic(Duration(seconds: b.autoplaySeconds.clamp(2, 30)), (_) {
        final pc = _pc;
        if (!mounted || pc == null || !pc.hasClients) return;
        var next = _index + 1;
        if (next >= b.slides.length) {
          if (!b.loop) return;
          next = 0;
        }
        pc.animateToPage(next, duration: const Duration(milliseconds: 350), curve: Curves.easeOutCubic);
      });
    }
  }

  /// Slides carry no size; use the first image's (mobile art differs: 0.8 portrait vs 2.9 strips).
  Future<void> _resolveAspect() async {
    final url = b.slides.first.imageUrl.en ?? b.slides.first.imageUrl.ar;
    if (url == null) return;
    final a = await ImageSizes.aspect(url);
    if (mounted && a != null) setState(() => _aspect = a.clamp(0.5, 4.0));
  }

  @override
  void dispose() {
    _auto?.cancel();
    _pc?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final single = b.slides.length == 1;
    return LayoutBuilder(builder: (context, cons) {
      final w = cons.maxWidth;
      // Peek the next slide (Figma 11:86): slide = width - gutter - 42.
      final slideW = single ? w - 2 * NawySpace.gutter : (w - NawySpace.gutter - 42).clamp(200.0, w);
      // Every page = gutter + slide, so the current slide always starts at the gutter.
      final fraction = ((NawySpace.gutter + slideW) / w).clamp(0.1, 1.0);
      if (_pc == null || _fraction != fraction) {
        _pc?.dispose();
        _pc = PageController(viewportFraction: fraction, initialPage: _index);
        _fraction = fraction;
      }
      final aspect = _aspect ?? 0.8;
      final h = slideW / aspect;
      return Column(
        children: [
          SizedBox(
            height: h,
            child: PageView.builder(
              controller: _pc,
              padEnds: false,
              itemCount: b.slides.length,
              onPageChanged: (i) => setState(() => _index = i),
              itemBuilder: (context, i) {
                final s = b.slides[i];
                return Padding(
                  padding: const EdgeInsetsDirectional.only(start: NawySpace.gutter),
                  child: SizedBox(
                    width: slideW,
                    child: TestId(
                      id: 'home.hero.$i',
                      child: GestureDetector(
                        onTap: () => _openLink(context, ref, b.id, s.link, targetType: 'cta'),
                        child: Stack(
                          fit: StackFit.expand,
                          children: [
                            NawyNetworkImage(
                              url: context.tr(s.imageUrl),
                              fit: BoxFit.cover,
                              borderRadius: BorderRadius.circular(NawyRadius.xl),
                              semanticLabel: context.tr(s.title),
                            ),
                            if (s.isPaid) const PositionedDirectional(top: 8, end: 8, child: AdBadge()),
                            if (s.title.isNotEmpty)
                              PositionedDirectional(
                                start: 16,
                                end: 16,
                                bottom: 16,
                                child: Text(context.tr(s.title),
                                    maxLines: 2, style: NawyText.titleLg.copyWith(color: c.textOnBrand, shadows: const [Shadow(blurRadius: 8)])),
                              ),
                          ],
                        ),
                      ),
                    ),
                  ),
                );
              },
            ),
          ),
          if (b.showDots && !single) ...[
            const SizedBox(height: NawySpace.s8),
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                for (var i = 0; i < b.slides.length; i++)
                  AnimatedContainer(
                    duration: const Duration(milliseconds: 200),
                    margin: const EdgeInsets.symmetric(horizontal: 3),
                    width: i == _index ? 18 : 6,
                    height: 6,
                    decoration: BoxDecoration(
                      color: i == _index ? c.brandPrimary : c.borderStrong,
                      borderRadius: BorderRadius.circular(3),
                    ),
                  ),
              ],
            ),
          ],
        ],
      );
    });
  }
}

// --------------------------------------------------------------- image_slider

class ImageSliderView extends ConsumerWidget {
  const ImageSliderView({super.key, required this.block});

  final ImageSliderBlock block;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final b = block;
    final title = context.tr(b.title);
    Widget tile(ImageSliderItem it, int i, double size) {
      final radius = b.circle ? BorderRadius.circular(size) : BorderRadius.circular(NawyRadius.xl);
      final label = context.tr(it.title);
      final badge = context.tr(it.badge);
      return TestId(
        id: 'home.tile.$i',
        child: Semantics(
          button: !it.link.isEmpty,
          label: label.isEmpty ? null : label,
          child: GestureDetector(
            onTap: () => _openLink(context, ref, b.id, it.link, targetType: 'category'),
            child: SizedBox(
              width: size,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Stack(
                    clipBehavior: Clip.none,
                    alignment: Alignment.bottomCenter,
                    children: [
                      NawyNetworkImage(url: context.tr(it.imageUrl), width: size, height: size, fit: BoxFit.cover, borderRadius: radius),
                      if (b.showBadge && badge.isNotEmpty)
                        Positioned(
                          bottom: -6,
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                            decoration: BoxDecoration(color: c.statusErrorSubtle, borderRadius: BorderRadius.circular(NawyRadius.xs)),
                            child: Text(badge, style: NawyText.caption.copyWith(color: c.textNegative)),
                          ),
                        ),
                    ],
                  ),
                  if (b.showLabel && label.isNotEmpty) ...[
                    SizedBox(height: b.showBadge && badge.isNotEmpty ? 10 : 6),
                    Text(label, maxLines: 2, textAlign: TextAlign.center, overflow: TextOverflow.ellipsis, style: NawyText.bodySmStrong.copyWith(color: c.textPrimary)),
                  ],
                ],
              ),
            ),
          ),
        ),
      );
    }

    return LayoutBuilder(builder: (context, cons) {
      final w = cons.maxWidth;
      final Widget grid;
      if (b.scrollable) {
        // Horizontal rail, `rows` rows high; tiles sized by the preset.
        final size = b.tileSize;
        final perRow = (b.items.length / b.rows).ceil();
        grid = SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              for (var r = 0; r < b.rows; r++)
                Padding(
                  padding: EdgeInsets.only(top: r == 0 ? 0 : NawySpace.s12),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      for (var i = r * perRow; i < (r + 1) * perRow && i < b.items.length; i++) ...[
                        if (i > r * perRow) const SizedBox(width: NawySpace.s12),
                        tile(b.items[i], i, size),
                      ],
                    ],
                  ),
                ),
            ],
          ),
        );
      } else {
        // Wrapped grid, at most 4 across on a phone (Figma "Shop by category").
        final cols = b.columns.clamp(1, 4);
        final size = (w - 2 * NawySpace.gutter - (cols - 1) * NawySpace.s12) / cols;
        grid = Padding(
          padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
          child: Wrap(
            spacing: NawySpace.s12,
            runSpacing: NawySpace.s12,
            children: [for (var i = 0; i < b.items.length; i++) tile(b.items[i], i, size)],
          ),
        );
      }
      return Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (title.isNotEmpty) ...[SectionHeader(title: title), const SizedBox(height: NawySpace.s8)],
          grid,
        ],
      );
    });
  }
}

// ----------------------------------------------------------- product rows

String? _sourceSort(String? source) => switch (source) {
      'best_sellers' => 'best_selling',
      'new_arrivals' => 'newest',
      'top_rated' => 'rating',
      _ => null,
    };

class ProductRowView extends ConsumerWidget {
  const ProductRowView({super.key, required this.block});

  final ProductRowBlock block;

  VoidCallback? _viewAll(BuildContext context, String title) {
    final b = block;
    if (!b.showViewAll) return null;
    if (b.viewAllUrl != null && b.viewAllUrl!.isNotEmpty) return () => AppLinks.open(context, b.viewAllUrl);
    if (b.categoryId != null) return () => context.push(Routes.listing(category: b.categoryId, title: title));
    final sort = _sourceSort(b.source);
    if (sort != null) return () => context.push(Routes.listing(sort: sort, title: title));
    return null;
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final b = block;
    final title = context.tr(b.title);
    if (!b.scrollable) {
      return Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (title.isNotEmpty) ...[SectionHeader(title: title, onAction: _viewAll(context, title)), const SizedBox(height: NawySpace.s8)],
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
            child: Column(children: [
              for (var r = 0; r < (b.products.length / 2).ceil(); r++)
                Padding(
                  padding: EdgeInsets.only(top: r == 0 ? 0 : NawySpace.gridGap),
                  child: IntrinsicHeight(
                    child: Row(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                      Expanded(child: ShopProductCard(product: b.products[r * 2], width: double.infinity, showRating: b.showRatings)),
                      const SizedBox(width: NawySpace.gridGap),
                      Expanded(
                        child: r * 2 + 1 < b.products.length
                            ? ShopProductCard(product: b.products[r * 2 + 1], width: double.infinity, showRating: b.showRatings)
                            : const SizedBox.shrink(),
                      ),
                    ]),
                  ),
                ),
            ]),
          ),
        ],
      );
    }
    return ProductRail(products: b.products, title: title, onViewAll: _viewAll(context, title), id: 'home.row.${b.id}');
  }
}

/// Deal section header (Figma 7:541): uppercase tag + optional HH MM SS boxes + "Shop deals".
class DealHeader extends StatelessWidget {
  const DealHeader({super.key, required this.title, this.remaining, this.onShop, this.accent = false});

  final String title;
  final Duration? remaining;
  final VoidCallback? onShop;

  /// Yellow tag (no timer) instead of the red countdown / teal brand tag.
  final bool accent;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final hasTimer = remaining != null && remaining! > Duration.zero;
    final tagBg = hasTimer ? c.badgeCountdown : (accent ? c.brandAccent : c.brandPrimary);
    final tagFg = accent && !hasTimer ? c.textOnAccent : c.textOnBrand;
    Widget box(String s) => Container(
          margin: const EdgeInsetsDirectional.only(end: 4),
          padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
          decoration: BoxDecoration(color: c.bgInverse, borderRadius: BorderRadius.circular(NawyRadius.xs)),
          child: Text(s, style: NawyText.labelSm.copyWith(color: c.textOnBrand, fontFeatures: const [FontFeature.tabularFigures()])),
        );
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                  decoration: BoxDecoration(color: tagBg, borderRadius: BorderRadius.circular(NawyRadius.xs)),
                  child: Text(context.lang == 'ar' ? title : title.toUpperCase(),
                      maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.dealTitle.copyWith(color: tagFg)),
                ),
                if (hasTimer) ...[
                  const SizedBox(height: 6),
                  Semantics(
                    label: context.l10n.endsIn(formatCountdown(remaining!)),
                    excludeSemantics: true,
                    child: Directionality(
                      textDirection: TextDirection.ltr,
                      child: Row(mainAxisSize: MainAxisSize.min, children: [
                        if (remaining!.inDays > 0) box('${remaining!.inDays}d'),
                        box((remaining!.inHours % 24).toString().padLeft(2, '0')),
                        box((remaining!.inMinutes % 60).toString().padLeft(2, '0')),
                        box((remaining!.inSeconds % 60).toString().padLeft(2, '0')),
                      ]),
                    ),
                  ),
                ],
              ],
            ),
          ),
          if (onShop != null)
            NawyButton(label: context.l10n.shopDeals, size: NawyButtonSize.small, onPressed: onShop, id: 'deal.shop'),
        ],
      ),
    );
  }
}

class MegaDealsView extends StatelessWidget {
  const MegaDealsView({super.key, required this.block});

  final MegaDealsBlock block;

  @override
  Widget build(BuildContext context) {
    final b = block;
    final c = context.colors;
    final onShop = b.showViewAll && b.viewAllUrl != null ? () => AppLinks.open(context, b.viewAllUrl) : null;
    Widget content(Duration? left) => Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            DealHeader(title: context.tr(b.title), remaining: left, onShop: onShop, accent: true),
            const SizedBox(height: NawySpace.s12),
            ProductRailList(products: b.products, countdown: left),
          ],
        );
    return Container(
      color: colorFromHex(b.backgroundColor) ?? c.brandPrimarySubtle,
      padding: const EdgeInsets.symmetric(vertical: NawySpace.s16),
      child: b.hasTimer
          ? CountdownBuilder(endsAt: CountdownBuilder.endsIn(b.secondsRemaining!), builder: (context, left) => content(left))
          : content(null),
    );
  }
}

// --------------------------------------------------------------- promo_tiles

class PromoTilesView extends ConsumerWidget {
  const PromoTilesView({super.key, required this.block});

  final PromoTilesBlock block;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final b = block;
    final title = context.tr(b.title);
    final cols = b.columns.clamp(1, 2);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (title.isNotEmpty) ...[SectionHeader(title: title), const SizedBox(height: NawySpace.s8)],
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
          child: LayoutBuilder(builder: (context, cons) {
            final w = (cons.maxWidth - (cols - 1) * NawySpace.gridGap) / cols;
            return Wrap(
              spacing: NawySpace.gridGap,
              runSpacing: NawySpace.gridGap,
              children: [
                for (var i = 0; i < b.tiles.length; i++)
                  TestId(
                    id: 'home.promo.$i',
                    child: GestureDetector(
                      onTap: () => _openLink(context, ref, b.id, b.tiles[i].link),
                      child: Container(
                        width: w,
                        clipBehavior: Clip.antiAlias,
                        decoration: BoxDecoration(color: c.bgSurface, borderRadius: BorderRadius.circular(NawyRadius.lg)),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            if (b.tiles[i].badge.isNotEmpty || b.tiles[i].label.isNotEmpty)
                              Padding(
                                padding: const EdgeInsets.fromLTRB(10, 8, 10, 4),
                                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                                  if (b.tiles[i].badge.isNotEmpty)
                                    Text(context.tr(b.tiles[i].badge), style: NawyText.bodySm.copyWith(color: c.textPositive)),
                                  if (b.tiles[i].label.isNotEmpty)
                                    Text(context.tr(b.tiles[i].label), maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                                ]),
                              ),
                            Stack(children: [
                              NawyNetworkImage(url: context.tr(b.tiles[i].imageUrl), width: w, height: w * 0.75, fit: BoxFit.cover),
                              if (b.tiles[i].isPaid) const PositionedDirectional(top: 6, end: 6, child: AdBadge()),
                            ]),
                          ],
                        ),
                      ),
                    ),
                  ),
              ],
            );
          }),
        ),
      ],
    );
  }
}

// ------------------------------------------------------------ category_pills

class CategoryPillsView extends ConsumerWidget {
  const CategoryPillsView({super.key, required this.block});

  final CategoryPillsBlock block;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final b = block;
    final title = context.tr(b.title);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (title.isNotEmpty) ...[SectionHeader(title: title), const SizedBox(height: NawySpace.s8)],
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
          child: Row(children: [
            for (var i = 0; i < b.categories.length; i++) ...[
              if (i > 0) const SizedBox(width: NawySpace.s8),
              TestId(
                id: 'home.pill.${b.categories[i].slug ?? i}',
                child: Material(
                  color: c.bgSurface,
                  shape: StadiumBorder(side: BorderSide(color: c.borderDefault)),
                  child: InkWell(
                    customBorder: const StadiumBorder(),
                    onTap: () {
                      final cat = b.categories[i];
                      ref.read(adTrackerProvider).blockClick(b.id, target: cat.slug ?? cat.id, targetType: 'category');
                      context.push(Routes.listing(category: cat.slug ?? cat.id));
                    },
                    child: Padding(
                      padding: const EdgeInsetsDirectional.fromSTEB(6, 6, 16, 6),
                      child: Row(mainAxisSize: MainAxisSize.min, children: [
                        ClipOval(child: NawyNetworkImage(url: b.categories[i].imageUrl, width: 32, height: 32, fit: BoxFit.cover)),
                        const SizedBox(width: NawySpace.s8),
                        Text(context.tr(b.categories[i].name), style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
                      ]),
                    ),
                  ),
                ),
              ),
            ],
          ]),
        ),
      ],
    );
  }
}

// --------------------------------------------------------------- full_banner

class FullBannerView extends ConsumerWidget {
  const FullBannerView({super.key, required this.block, this.padded = true});

  final FullBannerBlock block;
  final bool padded;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final b = block;
    return Padding(
      padding: EdgeInsets.symmetric(horizontal: padded ? NawySpace.gutter : 0),
      child: GestureDetector(
        onTap: b.link.isEmpty
            ? null
            : () {
                ref.read(adTrackerProvider).bannerClick(b.bannerId);
                AppLinks.open(context, b.link.url, linkType: b.link.type, referenceId: b.link.referenceId);
              },
        child: AspectRatio(
          aspectRatio: b.aspectRatio,
          child: NawyNetworkImage(
            url: context.tr(b.imageUrl),
            fit: BoxFit.cover,
            borderRadius: BorderRadius.circular(NawyRadius.xl),
            semanticLabel: context.tr(b.alt),
          ),
        ),
      ),
    );
  }
}

// --------------------------------------------------------------- ad_images_*

class AdImagesView extends ConsumerWidget {
  const AdImagesView({super.key, required this.block, this.padded = true});

  final AdImagesBlock block;
  final bool padded;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final b = block;
    return Padding(
      padding: EdgeInsets.symmetric(horizontal: padded ? NawySpace.gutter : 0),
      child: LayoutBuilder(builder: (context, cons) {
        final w = (cons.maxWidth - (b.columns - 1) * NawySpace.gridGap) / b.columns;
        return Wrap(
          spacing: NawySpace.gridGap,
          runSpacing: NawySpace.gridGap,
          children: [
            for (var i = 0; i < b.images.length; i++)
              TestId(
                id: 'home.ad.$i',
                child: GestureDetector(
                  onTap: () => _openLink(context, ref, b.id, b.images[i].link),
                  child: SizedBox(
                    width: w,
                    height: w / b.aspectRatio,
                    child: Stack(fit: StackFit.expand, children: [
                      NawyNetworkImage(url: context.tr(b.images[i].imageUrl), fit: BoxFit.cover, borderRadius: BorderRadius.circular(NawyRadius.xl)),
                      if (b.images[i].isPaid) const PositionedDirectional(top: 8, end: 8, child: AdBadge()),
                      if (b.images[i].showTitle && b.images[i].title.isNotEmpty)
                        PositionedDirectional(
                          start: 10,
                          bottom: 8,
                          end: 10,
                          child: Text(context.tr(b.images[i].title),
                              maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.labelMd.copyWith(color: c.textOnBrand, shadows: const [Shadow(blurRadius: 6)])),
                        ),
                    ]),
                  ),
                ),
              ),
          ],
        );
      }),
    );
  }
}

// ----------------------------------------------------- brand_strip / trends

class BrandStripView extends StatelessWidget {
  const BrandStripView({super.key, required this.block});

  final BrandStripBlock block;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final title = context.tr(block.title);
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      if (title.isNotEmpty) ...[SectionHeader(title: title), const SizedBox(height: NawySpace.s8)],
      SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
        child: Row(children: [
          for (final br in block.brands)
            Padding(
              padding: const EdgeInsetsDirectional.only(end: NawySpace.s8),
              child: GestureDetector(
                onTap: () => br.url != null ? AppLinks.open(context, br.url) : context.push(Routes.listing(brand: br.id, title: context.tr(br.name))),
                child: Container(
                  width: 88,
                  height: 56,
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(color: c.bgSurface, borderRadius: BorderRadius.circular(NawyRadius.lg)),
                  child: br.logoUrl != null
                      ? NawyNetworkImage(url: br.logoUrl, background: c.bgSurface, semanticLabel: context.tr(br.name))
                      : Center(child: Text(context.tr(br.name), style: NawyText.labelSm)),
                ),
              ),
            ),
        ]),
      ),
    ]);
  }
}

class SearchTrendsView extends StatelessWidget {
  const SearchTrendsView({super.key, required this.block});

  final SearchTrendsBlock block;

  @override
  Widget build(BuildContext context) {
    final title = context.tr(block.title);
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      if (title.isNotEmpty) ...[SectionHeader(title: title), const SizedBox(height: NawySpace.s8)],
      Padding(
        padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
        child: Wrap(spacing: 8, runSpacing: 8, children: [
          for (final t in block.terms)
            NawyChip(label: t, type: NawyChipType.trending, onTap: () => context.push(Routes.listing(q: t))),
        ]),
      ),
    ]);
  }
}

// ------------------------------------------------------------- quick_entries

/// NW-17: two-up entry cards (image, or the admin's icon on a tinted tile) to celebrity stores, the global
/// store, classifieds and custom links — same tiles and links as the storefront.
class QuickEntriesView extends ConsumerWidget {
  const QuickEntriesView({super.key, required this.block});

  final QuickEntriesBlock block;

  static IconData _icon(QuickEntry e) => switch (e.icon ?? e.key) {
        'store' || 'celebrity_stores' => Icons.storefront_outlined,
        'globe' || 'global_categories' => Icons.public,
        'tag' || 'classifieds' => Icons.sell_outlined,
        'clock' => Icons.schedule,
        'bolt' => Icons.bolt,
        'gift' => Icons.card_giftcard,
        'star' => Icons.star_outline,
        'heart' => Icons.favorite_border,
        _ => Icons.arrow_outward,
      };

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final title = context.tr(block.title);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (title.isNotEmpty) ...[SectionHeader(title: title), const SizedBox(height: NawySpace.s8)],
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
          child: LayoutBuilder(builder: (context, cons) {
            final w = (cons.maxWidth - NawySpace.gridGap) / 2;
            return Wrap(
              spacing: NawySpace.gridGap,
              runSpacing: NawySpace.gridGap,
              children: [
                for (var i = 0; i < block.entries.length; i++)
                  TestId(
                    id: 'home.quick_entry.${block.entries[i].key}',
                    child: Semantics(
                      button: true,
                      label: context.tr(block.entries[i].title),
                      child: GestureDetector(
                        onTap: () => _openLink(context, ref, block.id, PbLink(url: block.entries[i].href)),
                        child: Container(
                          width: w,
                          height: 72,
                          clipBehavior: Clip.antiAlias,
                          decoration: BoxDecoration(
                            color: c.bgSurface,
                            borderRadius: BorderRadius.circular(NawyRadius.lg),
                            border: Border.all(color: c.borderDefault),
                          ),
                          child: Row(children: [
                            if (block.entries[i].imageUrl.isNotEmpty)
                              NawyNetworkImage(url: context.tr(block.entries[i].imageUrl), width: 72, height: 72, fit: BoxFit.cover)
                            else
                              Container(
                                width: 56,
                                height: 72,
                                color: c.brandAccentSubtle,
                                child: Icon(_icon(block.entries[i]), color: c.iconBrand),
                              ),
                            const SizedBox(width: NawySpace.s8),
                            Expanded(
                              child: Column(
                                mainAxisAlignment: MainAxisAlignment.center,
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(context.tr(block.entries[i].title), maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                                  if (block.entries[i].subtitle.isNotEmpty)
                                    Text(context.tr(block.entries[i].subtitle), maxLines: 2, overflow: TextOverflow.ellipsis, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                                ],
                              ),
                            ),
                            const SizedBox(width: NawySpace.s8),
                          ]),
                        ),
                      ),
                    ),
                  ),
              ],
            );
          }),
        ),
      ],
    );
  }
}
