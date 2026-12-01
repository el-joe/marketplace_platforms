import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/config/site_controller.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/models/product_summary.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../categories/data/categories_repository.dart';
import '../../home/data/home_repository.dart';
import '../../home/data/page_builder.dart';
import '../../home/ui/blocks.dart';
import '../../listing/data/listing_models.dart';
import '../../product/ui/shop_product_card.dart';

/// Deals products for a category filter (null = all), per PLAN §5 G5:
/// the "deals" category + the catalogue by best-selling, split into
/// discounted items (sorted by discount %) and the rest.
class DealsProducts {
  const DealsProducts({required this.discounted, required this.popular});
  final List<ProductSummary> discounted;
  final List<ProductSummary> popular;
}

final dealsProductsProvider = FutureProvider.autoDispose.family<DealsProducts, String?>((ref, category) async {
  ref.watch(siteProvider.select((s) => s?.siteCode));
  final repo = ref.watch(listingRepositoryProvider);
  final pages = await Future.wait([
    if (category == null) repo.fetch(const ListingQuery(category: 'deals')).catchError((_) => const ListingPage(items: [], page: 1, lastPage: 1, total: 0)),
    repo.fetchMany(ListingQuery(category: category, sort: ListingSort.bestSelling)),
  ]);
  final seen = <String>{};
  final all = [for (final p in pages) ...p.items].where((p) => seen.add(p.listingId)).toList();
  final discounted = all.where((p) => p.discountPct != null).toList()..sort((a, b) => b.discountPct!.compareTo(a.discountPct!));
  final popular = all.where((p) => p.discountPct == null).take(20).toList();
  return DealsProducts(discounted: discounted, popular: popular);
});

/// Deals tab (Figma 21 `23:4904`): teal header with the mega-deal timer and a
/// search entry, category chips, the home's mega_deals / flash-sale rails,
/// "Biggest discounts" grid, then popular products.
class DealsScreen extends ConsumerStatefulWidget {
  const DealsScreen({super.key});

  @override
  ConsumerState<DealsScreen> createState() => _DealsScreenState();
}

class _DealsScreenState extends ConsumerState<DealsScreen> {
  String? _category;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final home = ref.watch(homeProvider);
    final deals = ref.watch(dealsProductsProvider(_category));
    final cats = (ref.watch(categoriesProvider).value ?? const <Category>[]).where((x) => x.totalProducts > 0).toList();
    final blocks = <PbBlock>[
      for (final s in home.value?.pageBuilder?.sections ?? const <PbSection>[])
        for (final b in s.allBlocks)
          if (b is MegaDealsBlock || (b is ProductRowBlock && const {'flash_sale', 'deal_of_day'}.contains(b.type))) b,
    ];
    final timer = blocks.whereType<MegaDealsBlock>().where((b) => b.hasTimer).firstOrNull;
    final top = MediaQuery.paddingOf(context).top;

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light,
      child: Scaffold(
        backgroundColor: c.bgCanvas,
        body: RefreshIndicator(
          color: c.brandPrimary,
          onRefresh: () async {
            ref.invalidate(dealsProductsProvider(_category));
            ref.invalidate(homeProvider);
          },
          child: CustomScrollView(
            slivers: [
              SliverToBoxAdapter(
                child: Container(
                  padding: EdgeInsets.fromLTRB(NawySpace.gutter, top + NawySpace.s12, NawySpace.gutter, NawySpace.s16),
                  decoration: BoxDecoration(
                    color: c.bgHeader,
                    borderRadius: const BorderRadius.vertical(bottom: Radius.circular(NawyRadius.xxl)),
                  ),
                  child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                    Row(children: [
                      Expanded(child: Text(l10n.tabDeals, style: NawyText.titleLg.copyWith(color: c.textOnBrand))),
                      if (timer != null)
                        CountdownBuilder(
                          endsAt: CountdownBuilder.endsIn(timer.secondsRemaining!),
                          builder: (context, left) => left == Duration.zero
                              ? const SizedBox.shrink()
                              : NawyTag(
                                  label: l10n.endsIn(formatCountdown(left)),
                                  background: c.brandAccent,
                                  foreground: c.textOnAccent,
                                  style: NawyText.labelSm,
                                  icon: BoltIcon(size: 12, color: c.textOnAccent),
                                ),
                        ),
                    ]),
                    const SizedBox(height: NawySpace.s12),
                    NawySearchBar(id: 'deals.search', hint: l10n.searchDeals, onTap: () => context.push(Routes.search())),
                  ]),
                ),
              ),
              if (cats.isNotEmpty)
                SliverToBoxAdapter(
                  child: SizedBox(
                    height: 56,
                    child: ListView(
                      scrollDirection: Axis.horizontal,
                      padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s12, NawySpace.gutter, 4),
                      children: [
                        Padding(
                          padding: const EdgeInsetsDirectional.only(end: 8),
                          child: NawyChip(
                            id: 'deals.cat.all',
                            label: l10n.allDeals,
                            type: NawyChipType.choice,
                            selected: _category == null,
                            onTap: () => setState(() => _category = null),
                          ),
                        ),
                        for (final cat in cats)
                          Padding(
                            padding: const EdgeInsetsDirectional.only(end: 8),
                            child: NawyChip(
                              id: 'deals.cat.${cat.slug}',
                              label: context.tr(cat.name),
                              type: NawyChipType.choice,
                              selected: _category == cat.slug,
                              onTap: () => setState(() => _category = cat.slug),
                            ),
                          ),
                      ],
                    ),
                  ),
                ),
              if (_category == null)
                for (final b in blocks) SliverToBoxAdapter(child: Padding(padding: const EdgeInsets.only(top: NawySpace.s16), child: PbBlockView(block: b))),
              ...deals.when(
                skipLoadingOnRefresh: true,
                loading: () => [
                  const SliverToBoxAdapter(
                    child: Padding(
                      padding: EdgeInsets.all(NawySpace.gutter),
                      child: Row(children: [
                        Expanded(child: Skeleton(type: SkeletonType.productCard)),
                        SizedBox(width: 8),
                        Expanded(child: Skeleton(type: SkeletonType.productCard)),
                      ]),
                    ),
                  ),
                ],
                error: (e, _) => [
                  SliverToBoxAdapter(child: SizedBox(height: 420, child: ErrorState(error: e, onRetry: () => ref.invalidate(dealsProductsProvider(_category))))),
                ],
                data: (d) {
                  if (d.discounted.isEmpty && d.popular.isEmpty && blocks.isEmpty) {
                    return [
                      SliverToBoxAdapter(
                        child: SizedBox(
                          height: 420,
                          child: EmptyState(illustration: Illustrations.onboardDeals, title: l10n.noDealsTitle, body: l10n.noDealsBody),
                        ),
                      ),
                    ];
                  }
                  return [
                    if (d.discounted.isNotEmpty) ...[
                      SliverToBoxAdapter(child: _title(context, l10n.biggestDiscounts)),
                      ProductGridSliver(products: d.discounted),
                    ],
                    if (d.popular.isNotEmpty) ...[
                      SliverToBoxAdapter(child: _title(context, l10n.popularNow)),
                      ProductGridSliver(products: d.popular),
                    ],
                  ];
                },
              ),
              const SliverToBoxAdapter(child: SizedBox(height: NawySpace.s32)),
            ],
          ),
        ),
      ),
    );
  }

  Widget _title(BuildContext context, String t) => Padding(
        padding: const EdgeInsets.fromLTRB(0, NawySpace.s24, 0, NawySpace.s12),
        child: Row(children: [
          Expanded(child: SectionHeader(title: t)),
          if (_category != null)
            Padding(
              padding: const EdgeInsetsDirectional.only(end: NawySpace.gutter),
              child: IconButton(
                tooltip: context.l10n.viewAll,
                icon: Icon(LucideIcons.chevronRightDir, color: context.colors.textLink),
                onPressed: () => context.push(Routes.listing(category: _category)),
              ),
            ),
        ]),
      );
}
