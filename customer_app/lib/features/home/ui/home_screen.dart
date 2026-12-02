import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/models/currency.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../categories/data/categories_repository.dart';
import '../../search/data/search_repository.dart';
import '../data/home_repository.dart';
import 'blocks.dart';
import 'home_extras.dart';
import 'home_header.dart';

/// Home tab (Figma 03 `11:86`, collapsed `11:1540`): collapsing teal header +
/// page-builder sections, pull-to-refresh, skeleton, error/offline state, and
/// a fallback page when the site has no page builder (egy).
class HomeScreen extends ConsumerStatefulWidget {
  const HomeScreen({super.key});

  @override
  ConsumerState<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends ConsumerState<HomeScreen> {
  final _scroll = ScrollController();
  bool _showTop = false;

  @override
  void initState() {
    super.initState();
    // Site-wide featured ad popup, once per app session (web SeriousFeaturedPopup).
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) maybeShowFeaturedPopup(context, ref);
    });
    _scroll.addListener(() {
      final show = _scroll.offset > 1400;
      if (show != _showTop) setState(() => _showTop = show);
    });
  }

  @override
  void dispose() {
    _scroll.dispose();
    super.dispose();
  }

  Future<void> _refresh() async {
    ref.invalidate(popularSearchesProvider);
    ref.invalidate(currenciesProvider);
    ref.invalidate(featuredMarketersProvider);
    try {
      ref.invalidate(homeProvider);
      await ref.read(homeProvider.future);
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    // Load currency symbols once (prices fall back to the built-in AED sign meanwhile).
    ref.watch(currenciesProvider);
    final home = ref.watch(homeProvider);
    final top = MediaQuery.paddingOf(context).top;
    final header = HomeHeaderDelegate(topPadding: top);

    final Widget body = home.when(
      skipLoadingOnRefresh: true,
      skipLoadingOnReload: true,
      data: (d) {
        final pb = d.pageBuilder;
        if (pb == null || pb.isEmpty) {
          return SliverToBoxAdapter(
            child: Column(children: [?placementsAfter(d.placements, const [], -1), const _FallbackHome(), const FeaturedMarketersSection()]),
          );
        }
        return SliverToBoxAdapter(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              PageBuilderView(page: pb, after: (i) => placementsAfter(d.placements, pb.sections, i)),
              const FeaturedMarketersSection(),
            ],
          ),
        );
      },
      loading: () => const SliverToBoxAdapter(child: _HomeSkeleton()),
      error: (e, _) => SliverFillRemaining(
        hasScrollBody: false,
        child: ErrorState(error: e, onRetry: () => ref.invalidate(homeProvider)),
      ),
    );

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light,
      child: Scaffold(
        backgroundColor: c.bgCanvas,
        floatingActionButton: _showTop
            ? TestId(
                id: 'home.top',
                child: FloatingActionButton.small(
                  heroTag: 'home.top',
                  tooltip: context.l10n.backToTop,
                  backgroundColor: c.bgInverse,
                  foregroundColor: c.textOnBrand,
                  shape: const CircleBorder(),
                  onPressed: () => _scroll.animateTo(0, duration: const Duration(milliseconds: 400), curve: Curves.easeOutCubic),
                  child: const Icon(LucideIcons.arrowUp),
                ),
              )
            : null,
        body: RefreshIndicator(
          color: c.brandPrimary,
          edgeOffset: header.minExtent,
          onRefresh: _refresh,
          child: CustomScrollView(
            key: const PageStorageKey('home.scroll'),
            controller: _scroll,
            physics: const AlwaysScrollableScrollPhysics(),
            slivers: [
              SliverPersistentHeader(pinned: true, delegate: header),
              body,
              const SliverToBoxAdapter(child: SizedBox(height: NawySpace.s32)),
            ],
          ),
        ),
      ),
    );
  }
}

class _HomeSkeleton extends StatelessWidget {
  const _HomeSkeleton();

  @override
  Widget build(BuildContext context) => const Padding(
        padding: EdgeInsets.all(NawySpace.gutter),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Skeleton(type: SkeletonType.banner),
            SizedBox(height: NawySpace.s16),
            Skeleton(type: SkeletonType.tilesRow),
            SizedBox(height: NawySpace.s24),
            Shimmer(child: SkeletonBox(width: 180, height: 18)),
            SizedBox(height: NawySpace.s12),
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              physics: NeverScrollableScrollPhysics(),
              child: Row(children: [
                Skeleton(type: SkeletonType.productCard, rail: true),
                SizedBox(width: 8),
                Skeleton(type: SkeletonType.productCard, rail: true),
                SizedBox(width: 8),
                Skeleton(type: SkeletonType.productCard, rail: true),
              ]),
            ),
          ],
        ),
      );
}

/// `page_builder: null` (egy today): empty-state art + the category tiles.
class _FallbackHome extends ConsumerWidget {
  const _FallbackHome();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final cats = ref.watch(categoriesProvider).value ?? const <Category>[];
    final withImages = cats.where((x) => x.imageUrl != null).take(8).toList();
    return TestId(
      id: 'home.fallback',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const SizedBox(height: NawySpace.s16),
          Image.asset(Illustrations.onboardDeals, height: 160),
          const SizedBox(height: NawySpace.s16),
          Text(l10n.homeEmptyTitle, textAlign: TextAlign.center, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
          const SizedBox(height: NawySpace.s8),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: NawySpace.s32),
            child: Text(l10n.homeEmptyBody, textAlign: TextAlign.center, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
          ),
          const SizedBox(height: NawySpace.s16),
          Wrap(alignment: WrapAlignment.center, spacing: NawySpace.s8, runSpacing: NawySpace.s8, children: [
            NawyButton(label: l10n.exploreCategories, size: NawyButtonSize.medium, id: 'home.explore', onPressed: () => context.go(Routes.categories)),
            NawyButton(
              label: l10n.browseDeals,
              size: NawyButtonSize.medium,
              style: NawyButtonStyle.secondary,
              id: 'home.deals',
              onPressed: () => context.go(Routes.deals),
            ),
          ]),
          if (withImages.isNotEmpty) ...[
            const SizedBox(height: NawySpace.s24),
            SectionHeader(title: l10n.tabCategories, onAction: () => context.go(Routes.categories)),
            const SizedBox(height: NawySpace.s8),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
              child: LayoutBuilder(builder: (context, cons) {
                final w = (cons.maxWidth - 3 * NawySpace.s12) / 4;
                return Wrap(spacing: NawySpace.s12, runSpacing: NawySpace.s12, children: [
                  for (final cat in withImages)
                    GestureDetector(
                      onTap: () => context.push(Routes.listing(category: cat.slug)),
                      child: SizedBox(
                        width: w,
                        child: Column(children: [
                          NawyNetworkImage(url: cat.imageUrl, width: w, height: w, fit: BoxFit.cover, borderRadius: BorderRadius.circular(NawyRadius.xl)),
                          const SizedBox(height: 4),
                          Text(context.tr(cat.name), maxLines: 2, textAlign: TextAlign.center, style: NawyText.bodySmStrong.copyWith(color: c.textPrimary)),
                        ]),
                      ),
                    ),
                ]);
              }),
            ),
          ],
        ],
      ),
    );
  }
}
