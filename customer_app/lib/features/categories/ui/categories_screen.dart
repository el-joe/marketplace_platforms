import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../data/categories_repository.dart';

/// Categories tab (Figma 04 `14:1175`, expanded `14:1380`): search entry, 3-column
/// tile grid; tapping a tile with children expands its subcategories inline
/// under its row, ending with "View all {name}" → listing.
///
/// M1-11: section tabs (All / Nawy Options / General / Global) and a sort menu,
/// like the web `/category?scope=&sort=`; [initialScope] / [initialSort] come
/// from deep links.
class CategoriesScreen extends ConsumerStatefulWidget {
  const CategoriesScreen({super.key, this.initialScope, this.initialSort});

  final String? initialScope;
  final String? initialSort;

  @override
  ConsumerState<CategoriesScreen> createState() => _CategoriesScreenState();
}

class _CategoriesScreenState extends ConsumerState<CategoriesScreen> {
  String? _expanded;
  late CategoryScope _scope = CategoryScope.parse(widget.initialScope);
  late CategorySort _sort = CategorySort.parse(widget.initialSort);

  static const _cols = 3;

  @override
  void didUpdateWidget(CategoriesScreen old) {
    super.didUpdateWidget(old);
    // A deep link (`/categories?scope=...`) re-targets the existing tab.
    if (widget.initialScope != old.initialScope && widget.initialScope != null) _scope = CategoryScope.parse(widget.initialScope);
    if (widget.initialSort != old.initialSort && widget.initialSort != null) _sort = CategorySort.parse(widget.initialSort);
  }

  void _tap(Category cat) {
    if (cat.children.isEmpty) {
      openCategory(context, cat);
      return;
    }
    setState(() => _expanded = _expanded == cat.id ? null : cat.id);
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final key = (_scope, _sort);
    final cats = ref.watch(scopedCategoriesProvider(key));
    return Scaffold(
      backgroundColor: c.bgSurface,
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s8, NawySpace.gutter, NawySpace.s8),
              child: NawySearchBar(id: 'categories.search', onTap: () => context.push(Routes.search())),
            ),
            Expanded(
              child: cats.when(
                skipLoadingOnRefresh: true,
                loading: () => const _GridSkeleton(),
                error: (e, _) => ErrorState(error: e, onRetry: () => ref.invalidate(scopedCategoriesProvider(key))),
                data: (list) {
                  if (list.isEmpty && _scope == CategoryScope.all) {
                    return EmptyState(illustration: Illustrations.emptySearch, title: l10n.noCategories);
                  }
                  final rows = <List<Category>>[];
                  for (var i = 0; i < list.length; i += _cols) {
                    rows.add(list.sublist(i, (i + _cols).clamp(0, list.length)));
                  }
                  return RefreshIndicator(
                    color: c.brandPrimary,
                    onRefresh: () async {
                      ref.invalidate(scopedCategoriesProvider(key));
                      await ref.read(scopedCategoriesProvider(key).future).catchError((_) => const <Category>[]);
                    },
                    child: ListView(
                      key: const PageStorageKey('categories.list'),
                      padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s8, NawySpace.gutter, NawySpace.s24),
                      children: [
                        const _ServicesStrip(),
                        const SizedBox(height: NawySpace.s16),
                        Row(children: [
                          Expanded(child: Text(l10n.tabCategories, style: NawyText.titleMd.copyWith(color: c.textPrimary))),
                          _SortMenu(value: _sort, onChanged: (v) => setState(() => _sort = v)),
                        ]),
                        const SizedBox(height: NawySpace.s8),
                        _ScopeTabs(
                          value: _scope,
                          onChanged: (v) => setState(() {
                            _scope = v;
                            _expanded = null;
                          }),
                        ),
                        const SizedBox(height: NawySpace.s12),
                        if (list.isEmpty)
                          Padding(
                            padding: const EdgeInsets.symmetric(vertical: NawySpace.s24),
                            child: Text(l10n.discCategoriesEmpty, textAlign: TextAlign.center, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
                          ),
                        for (final row in rows) ...[
                          Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              for (var i = 0; i < _cols; i++) ...[
                                if (i > 0) const SizedBox(width: 14),
                                Expanded(
                                  child: i < row.length
                                      ? _CategoryTile(category: row[i], expanded: _expanded == row[i].id, onTap: () => _tap(row[i]))
                                      : const SizedBox.shrink(),
                                ),
                              ],
                            ],
                          ),
                          AnimatedSize(
                            duration: const Duration(milliseconds: 200),
                            curve: Curves.easeOut,
                            alignment: Alignment.topCenter,
                            child: row.any((x) => x.id == _expanded)
                                ? _Subcategories(category: row.firstWhere((x) => x.id == _expanded))
                                : const SizedBox(width: double.infinity),
                          ),
                          const SizedBox(height: NawySpace.s16),
                        ],
                      ],
                    ),
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// P8 entry points: the verticals, the gift-card store and Deals, as a
/// noon-style strip of illustrated tiles above the category grid.
class _ServicesStrip extends StatelessWidget {
  const _ServicesStrip();

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final items = <(String, String, String, String)>[
      ('classifieds', Illustrations.tileClassifieds, l10n.serviceClassifieds, Routes.classifieds),
      ('travel', Illustrations.tileTravel, l10n.serviceTravel, Routes.travel),
      ('marketers', Illustrations.tileMarketers, l10n.serviceMarketers, Routes.marketers),
      ('live', Illustrations.tileLive, l10n.serviceLive, Routes.live),
      ('giftcards', Illustrations.giftcardDefault, l10n.acctGiftCards, Routes.giftCardStore),
      ('deals', Illustrations.onboardDeals, l10n.tabDeals, Routes.deals),
      ('nawy-options', Illustrations.tileShop, l10n.discNawyOptions, Routes.nawyOptions),
    ];
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Text(l10n.categoriesServices, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
      const SizedBox(height: NawySpace.s12),
      SizedBox(
        height: 96,
        child: ListView.separated(
          scrollDirection: Axis.horizontal,
          itemCount: items.length,
          separatorBuilder: (_, _) => const SizedBox(width: NawySpace.s8),
          itemBuilder: (context, i) {
            final (id, art, label, route) = items[i];
            return TestId(
              id: 'categories.service.$id',
              child: Material(
                color: c.bgSurfaceAlt,
                borderRadius: BorderRadius.circular(NawyRadius.lg),
                child: InkWell(
                  borderRadius: BorderRadius.circular(NawyRadius.lg),
                  onTap: () => route == Routes.deals ? context.go(route) : context.push(route),
                  child: SizedBox(
                    width: 84,
                    child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
                      ClipRRect(borderRadius: BorderRadius.circular(8), child: Image.asset(art, width: 48, height: 48, fit: BoxFit.cover)),
                      const SizedBox(height: 6),
                      Text(label, maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodySmStrong.copyWith(color: c.textPrimary)),
                    ]),
                  ),
                ),
              ),
            );
          },
        ),
      ),
    ]);
  }
}

class _CategoryTile extends StatelessWidget {
  const _CategoryTile({required this.category, required this.expanded, required this.onTap});

  final Category category;
  final bool expanded;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final name = context.tr(category.name);
    return TestId(
      id: 'category.${category.slug}',
      child: Semantics(
        button: true,
        expanded: category.children.isEmpty ? null : expanded,
        label: name,
        excludeSemantics: true,
        child: GestureDetector(
          onTap: onTap,
          behavior: HitTestBehavior.opaque,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              AspectRatio(
                aspectRatio: 1,
                child: AnimatedContainer(
                  duration: const Duration(milliseconds: 150),
                  decoration: BoxDecoration(
                    color: c.bgSurfaceAlt,
                    borderRadius: BorderRadius.circular(NawyRadius.xl),
                    border: Border.all(color: expanded ? c.borderSelected : c.bgSurfaceAlt, width: expanded ? 1.5 : 1),
                  ),
                  clipBehavior: Clip.antiAlias,
                  child: category.imageUrl != null
                      ? NawyNetworkImage(url: category.imageUrl, fit: BoxFit.cover)
                      : Center(child: Icon(LucideIcons.layoutGrid, size: 32, color: c.iconBrand)),
                ),
              ),
              const SizedBox(height: 6),
              Text(name, maxLines: 2, overflow: TextOverflow.ellipsis, style: NawyText.bodySm.copyWith(color: c.textPrimary)),
            ],
          ),
        ),
      ),
    );
  }
}

class _Subcategories extends StatelessWidget {
  const _Subcategories({required this.category});

  final Category category;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    Widget row({required String id, required String title, String? image, required VoidCallback onTap, bool strong = false}) => Padding(
          padding: const EdgeInsets.only(top: NawySpace.s8),
          child: TestId(
            id: id,
            child: Material(
              color: c.bgSurfaceAlt,
              borderRadius: BorderRadius.circular(NawyRadius.lg),
              child: InkWell(
                borderRadius: BorderRadius.circular(NawyRadius.lg),
                onTap: onTap,
                child: SizedBox(
                  height: 46,
                  child: Row(children: [
                    const SizedBox(width: NawySpace.s8),
                    if (!strong)
                      SizedBox(
                        width: 32,
                        height: 32,
                        child: image != null
                            ? NawyNetworkImage(url: image, borderRadius: BorderRadius.circular(NawyRadius.sm), fit: BoxFit.cover)
                            : Icon(LucideIcons.tag, size: 18, color: c.iconBrand),
                      ),
                    const SizedBox(width: NawySpace.s12),
                    Expanded(
                      child: Text(title,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: (strong ? NawyText.labelMd : NawyText.bodyMd).copyWith(color: c.textPrimary)),
                    ),
                    Icon(LucideIcons.chevronRightDir, size: NawySize.iconMd, color: c.iconSecondary),
                    const SizedBox(width: NawySpace.s12),
                  ]),
                ),
              ),
            ),
          ),
        );
    final name = context.tr(category.name);
    return Padding(
      padding: const EdgeInsets.only(top: NawySpace.s4),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          for (final sub in category.children)
            row(
              id: 'category.${category.slug}.${sub.slug}',
              title: context.tr(sub.name),
              image: sub.imageUrl,
              onTap: () => openCategory(context, sub, parent: category),
            ),
          row(
            id: 'category.${category.slug}.all',
            title: l10n.viewAllIn(name),
            strong: true,
            onTap: () => context.push(Routes.listing(category: category.slug)),
          ),
        ],
      ),
    );
  }
}

/// Where a category tile leads (web `categoryHref`): classified sections and
/// travel open their vertical, everything else the product listing.
void openCategory(BuildContext context, Category cat, {Category? parent}) {
  switch (cat.type ?? parent?.type) {
    case 'classified':
      context.push(Routes.classifiedSection(cat.slug));
    case 'travel':
      context.push(Routes.travel);
    default:
      context.push(Routes.listing(category: cat.slug));
  }
}

/// M1-11 section tabs (All / Nawy Options / General / Global).
class _ScopeTabs extends StatelessWidget {
  const _ScopeTabs({required this.value, required this.onChanged});

  final CategoryScope value;
  final ValueChanged<CategoryScope> onChanged;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    String label(CategoryScope s) => switch (s) {
          CategoryScope.all => l10n.discScopeAll,
          CategoryScope.nawyOptions => l10n.discNawyOptions,
          CategoryScope.general => l10n.discScopeGeneral,
          CategoryScope.global => l10n.discScopeGlobal,
        };
    return Semantics(
      label: l10n.discScopeTabsLabel,
      container: true,
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(children: [
          for (final s in CategoryScope.values) ...[
            if (s != CategoryScope.all) const SizedBox(width: NawySpace.s8),
            NawyChip(id: 'categories.scope.${s.api}', label: label(s), selected: s == value, onTap: () => onChanged(s)),
          ],
        ]),
      ),
    );
  }
}

/// Recommended / A–Z / Newest / Oldest.
class _SortMenu extends StatelessWidget {
  const _SortMenu({required this.value, required this.onChanged});

  final CategorySort value;
  final ValueChanged<CategorySort> onChanged;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    String label(CategorySort s) => switch (s) {
          CategorySort.byDefault => l10n.discSortDefault,
          CategorySort.name => l10n.discSortName,
          CategorySort.newest => l10n.discSortNewest,
          CategorySort.oldest => l10n.discSortOldest,
        };
    return TestId(
      id: 'categories.sort',
      child: PopupMenuButton<CategorySort>(
        tooltip: l10n.discSortLabel,
        initialValue: value,
        onSelected: onChanged,
        itemBuilder: (_) => [
          for (final s in CategorySort.values) CheckedPopupMenuItem(value: s, checked: s == value, child: Text(label(s))),
        ],
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: NawySpace.s4),
          child: Row(mainAxisSize: MainAxisSize.min, children: [
            Icon(LucideIcons.arrowUpDown, size: NawySize.iconSm, color: c.iconBrand),
            const SizedBox(width: NawySpace.s4),
            Text(label(value), style: NawyText.labelMd.copyWith(color: c.textBrand)),
          ]),
        ),
      ),
    );
  }
}

class _GridSkeleton extends StatelessWidget {
  const _GridSkeleton();

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.all(NawySpace.gutter),
        child: Shimmer(
          child: Column(children: [
            for (var r = 0; r < 4; r++)
              Padding(
                padding: const EdgeInsets.only(bottom: NawySpace.s16),
                child: Row(children: [
                  for (var i = 0; i < 3; i++) ...[
                    if (i > 0) const SizedBox(width: 14),
                    const Expanded(child: AspectRatio(aspectRatio: 1, child: SkeletonBox(height: double.infinity, radius: NawyRadius.xl))),
                  ],
                ]),
              ),
          ]),
        ),
      );
}
