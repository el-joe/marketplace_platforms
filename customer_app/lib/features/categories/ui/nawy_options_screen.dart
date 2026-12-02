import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../data/categories_repository.dart';
import 'categories_screen.dart';

/// `/nawy-options` (web `/nawy-options`): the categories the admin placed in
/// Nawy Options — the platform's own listings (client decision 2026-12-01).
/// Side list ("Just for you" + top-level categories) and the selected
/// category's sub-categories as tiles; deeper levels expand inline.
class NawyOptionsScreen extends ConsumerStatefulWidget {
  const NawyOptionsScreen({super.key});

  @override
  ConsumerState<NawyOptionsScreen> createState() => _NawyOptionsScreenState();
}

class _NawyOptionsScreenState extends ConsumerState<NawyOptionsScreen> {
  static const _key = (CategoryScope.nawyOptions, CategorySort.byDefault);
  String? _selected;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final cats = ref.watch(scopedCategoriesProvider(_key));
    return Scaffold(
      backgroundColor: c.bgSurface,
      appBar: AppBar(
        backgroundColor: c.bgSurface,
        title: Text(l10n.discNawyOptions, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
      ),
      body: cats.when(
        skipLoadingOnRefresh: true,
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => ErrorState(error: e, onRetry: () => ref.invalidate(scopedCategoriesProvider(_key))),
        data: (list) {
          if (list.isEmpty) return EmptyState(illustration: Illustrations.emptySearch, title: l10n.discCategoriesEmpty);
          final selected = list.where((x) => x.id == _selected).firstOrNull;
          return TestId(
            id: 'nawyOptions.page',
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(
                  width: 104,
                  child: ColoredBox(
                    color: c.bgCanvas,
                    child: ListView(
                      children: [
                        _SideItem(id: 'nawyOptions.side.all', label: l10n.discJustForYou, selected: selected == null, onTap: () => setState(() => _selected = null)),
                        for (final cat in list)
                          _SideItem(
                            id: 'nawyOptions.side.${cat.slug}',
                            label: context.tr(cat.name),
                            selected: selected?.id == cat.id,
                            onTap: () => setState(() => _selected = cat.id),
                          ),
                      ],
                    ),
                  ),
                ),
                Expanded(
                  child: ListView(
                    key: ValueKey(selected?.id),
                    padding: const EdgeInsets.all(NawySpace.s12),
                    children: selected == null ? _topPicks(context, list) : _category(context, selected),
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }

  List<Widget> _topPicks(BuildContext context, List<Category> list) => [
        Text(context.l10n.discNawyTopPicks, style: NawyText.titleSm.copyWith(color: context.colors.textPrimary)),
        const SizedBox(height: NawySpace.s8),
        _TileGrid(categories: list),
      ];

  List<Widget> _category(BuildContext context, Category cat) {
    final c = context.colors;
    final leaves = cat.children.where((x) => x.children.isEmpty).toList();
    final parents = cat.children.where((x) => x.children.isNotEmpty).toList();
    return [
      Text(context.tr(cat.name), style: NawyText.titleSm.copyWith(color: c.textPrimary)),
      const SizedBox(height: NawySpace.s8),
      if (cat.imageUrl != null) ...[
        Align(
          alignment: AlignmentDirectional.centerStart,
          child: NawyNetworkImage(url: cat.imageUrl, width: 96, height: 96, fit: BoxFit.cover, borderRadius: BorderRadius.circular(NawyRadius.xl)),
        ),
        const SizedBox(height: NawySpace.s12),
      ],
      if (leaves.isNotEmpty) _TileGrid(categories: leaves, parent: cat),
      if (cat.children.isEmpty)
        // A category without sub-categories: open its listing.
        _TileGrid(categories: [cat]),
      for (final p in parents)
        Theme(
          data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
          child: ExpansionTile(
            key: PageStorageKey('nawyOptions.${p.id}'),
            tilePadding: EdgeInsets.zero,
            title: Text(context.tr(p.name), style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
            children: [_TileGrid(categories: p.children, parent: p), const SizedBox(height: NawySpace.s8)],
          ),
        ),
    ];
  }
}

class _SideItem extends StatelessWidget {
  const _SideItem({required this.id, required this.label, required this.selected, required this.onTap});

  final String id;
  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return TestId(
      id: id,
      child: Semantics(
        selected: selected,
        button: true,
        child: InkWell(
          onTap: onTap,
          child: Container(
            constraints: const BoxConstraints(minHeight: 56),
            padding: const EdgeInsets.symmetric(horizontal: NawySpace.s8, vertical: NawySpace.s8),
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: selected ? c.bgSurface : null,
              border: BorderDirectional(start: BorderSide(color: selected ? c.brandPrimary : Colors.transparent, width: 3)),
            ),
            child: Text(
              label,
              textAlign: TextAlign.center,
              maxLines: 3,
              overflow: TextOverflow.ellipsis,
              style: (selected ? NawyText.bodySmStrong : NawyText.bodySm).copyWith(color: selected ? c.textBrand : c.textPrimary),
            ),
          ),
        ),
      ),
    );
  }
}

/// 3-column image tiles → listing (web `CategoryItem`).
class _TileGrid extends StatelessWidget {
  const _TileGrid({required this.categories, this.parent});

  final List<Category> categories;
  final Category? parent;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return LayoutBuilder(builder: (context, cons) {
      final w = (cons.maxWidth - 2 * NawySpace.s8) / 3;
      return Wrap(
        spacing: NawySpace.s8,
        runSpacing: NawySpace.s12,
        children: [
          for (final cat in categories)
            TestId(
              id: 'nawyOptions.tile.${cat.slug}',
              child: GestureDetector(
                behavior: HitTestBehavior.opaque,
                onTap: () => openCategory(context, cat, parent: parent),
                child: SizedBox(
                  width: w,
                  child: Column(children: [
                    Container(
                      width: w,
                      height: w,
                      decoration: BoxDecoration(color: c.bgSurfaceAlt, borderRadius: BorderRadius.circular(NawyRadius.xl)),
                      clipBehavior: Clip.antiAlias,
                      child: cat.imageUrl != null
                          ? NawyNetworkImage(url: cat.imageUrl, fit: BoxFit.cover)
                          : Icon(LucideIcons.layoutGrid, size: 28, color: c.iconBrand),
                    ),
                    const SizedBox(height: 4),
                    Text(context.tr(cat.name),
                        maxLines: 2, overflow: TextOverflow.ellipsis, textAlign: TextAlign.center, style: NawyText.bodySm.copyWith(color: c.textPrimary)),
                  ]),
                ),
              ),
            ),
        ],
      );
    });
  }
}
