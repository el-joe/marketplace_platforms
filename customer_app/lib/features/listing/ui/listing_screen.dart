import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/config/site_controller.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/models/product_summary.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/translated.dart';
import '../../../core/widgets/widgets.dart';
import '../../product/ui/shop_product_card.dart';
import '../data/listing_models.dart';
import 'listing_sheets.dart';

/// Category listing and search results (Figma 06 `14:1869`): search bar,
/// filter chips (Filter · N, Sort, Price, attribute facets), result count,
/// 2-column grid with infinite scroll. Sponsored items come inside the
/// results (`is_sponsored`) and carry the Ad badge. Empty → empty state.
class ListingScreen extends ConsumerStatefulWidget {
  const ListingScreen({super.key, this.category, this.q, this.brand, this.sort, this.title});

  final String? category;
  final String? q;
  final String? brand;
  final String? sort;
  final String? title;

  @override
  ConsumerState<ListingScreen> createState() => _ListingScreenState();
}

class _ListingScreenState extends ConsumerState<ListingScreen> {
  late ListingQuery _query = ListingQuery(
    q: widget.q,
    category: widget.category,
    brand: widget.brand,
    sort: ListingSort.fromApi(widget.sort),
  );

  final _scroll = ScrollController();
  final List<ProductSummary> _items = [];
  int _page = 0;
  int _lastPage = 1;
  int _total = 0;
  Facets _facets = Facets.empty;

  /// Facets of the unfiltered first load: keeps the price slider bounds and the
  /// attribute chips stable while filters narrow the results.
  Facets? _baseFacets;
  Translated _categoryName = Translated.empty;
  bool _loading = false;
  Object? _error;
  Object? _moreError;
  int _gen = 0;

  bool get _hasMore => _page < _lastPage;

  @override
  void initState() {
    super.initState();
    _scroll.addListener(_onScroll);
    _reload();
  }

  @override
  void dispose() {
    _scroll.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scroll.hasClients) return;
    if (_scroll.position.extentAfter < 800 && _hasMore && !_loading && _moreError == null) _loadMore();
  }

  Future<void> _reload() async {
    final gen = ++_gen;
    setState(() {
      _items.clear();
      _page = 0;
      _lastPage = 1;
      _error = null;
      _moreError = null;
      _loading = true;
    });
    try {
      final p = await ref.read(listingRepositoryProvider).fetch(_query);
      if (!mounted || gen != _gen) return;
      setState(() {
        _items.addAll(p.items);
        _page = p.page;
        _lastPage = p.lastPage;
        _total = p.total;
        _facets = p.facets;
        if (_query.filterCount == 0 || _baseFacets == null) _baseFacets = p.facets;
        if (p.categoryName.isNotEmpty) _categoryName = p.categoryName;
        _loading = false;
      });
    } catch (e) {
      if (!mounted || gen != _gen) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  Future<void> _loadMore() async {
    final gen = _gen;
    setState(() => _loading = true);
    try {
      final p = await ref.read(listingRepositoryProvider).fetch(_query, page: _page + 1);
      if (!mounted || gen != _gen) return;
      final seen = _items.map((e) => e.listingId).toSet();
      setState(() {
        _items.addAll(p.items.where((e) => seen.add(e.listingId)));
        _page = p.page;
        _lastPage = p.lastPage;
        _loading = false;
      });
    } catch (e) {
      if (!mounted || gen != _gen) return;
      setState(() {
        _moreError = e;
        _loading = false;
      });
    }
  }

  void _apply(ListingQuery q) {
    if (q == _query) return;
    _query = q;
    if (_scroll.hasClients) _scroll.jumpTo(0);
    _reload();
  }

  String get _currency => _items.isNotEmpty ? _items.first.currency : (ref.read(siteProvider)?.currency ?? '');

  Facets get _sheetFacets {
    final base = _baseFacets ?? _facets;
    return Facets(priceMin: base.priceMin, priceMax: base.priceMax, attributes: base.attributes.isNotEmpty ? base.attributes : _facets.attributes);
  }

  Future<void> _openFilters({String? attribute, String? title}) async {
    final r = await FilterSheet.show(context, query: _query, facets: _sheetFacets, currency: _currency, onlyAttribute: attribute, title: title);
    if (r != null) _apply(r);
  }

  Future<void> _openSort() async {
    final r = await SortSheet.show(context, _query.sort);
    if (r != null) _apply(_query.copyWith(sort: r));
  }

  String _heading(AppLocalizations l10n) {
    if (_query.isSearch) return _query.q!;
    if (_categoryName.isNotEmpty) return context.tr(_categoryName);
    if (widget.title != null && widget.title!.isNotEmpty) return widget.title!;
    return l10n.products;
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final heading = _heading(l10n);
    return Scaffold(
      backgroundColor: c.bgCanvas,
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            Container(
              color: c.bgSurface,
              padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s8, NawySpace.gutter, NawySpace.s8),
              child: NawySearchBar(
                id: 'listing.search',
                hint: heading,
                onBack: () => context.pop(),
                onTap: () => context.push(Routes.search(q: _query.q)),
              ),
            ),
            _filterBar(context),
            Expanded(child: _body(context)),
          ],
        ),
      ),
    );
  }

  Widget _filterBar(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final f = _sheetFacets;
    final n = _query.filterCount;
    final priceOn = _query.priceMin != null || _query.priceMax != null;
    return Container(
      color: c.bgSurface,
      height: 48,
      child: ListView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.fromLTRB(NawySpace.gutter, 4, NawySpace.gutter, 12),
        children: [
          _BarChip(
            id: 'listing.filter',
            icon: LucideIcons.slidersHorizontal,
            label: n > 0 ? l10n.filterCount(n) : l10n.filter,
            selected: n > 0,
            onTap: _openFilters,
          ),
          _BarChip(
            id: 'listing.sort',
            icon: LucideIcons.arrowUpDown,
            label: _query.sort == ListingSort.relevance ? l10n.sort : sortLabel(l10n, _query.sort),
            selected: _query.sort != ListingSort.relevance,
            onTap: _openSort,
          ),
          if (f.hasPriceRange)
            _BarChip(id: 'listing.price', label: l10n.price, dropdown: true, selected: priceOn, onTap: _openFilters),
          for (final a in f.attributes.take(5))
            _BarChip(
              id: 'listing.attr.${a.code}',
              label: context.tr(a.name),
              dropdown: true,
              selected: (_query.attributes[a.code]?.isNotEmpty ?? false),
              onTap: () => _openFilters(attribute: a.code, title: context.tr(a.name)),
            ),
        ],
      ),
    );
  }

  Widget _body(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    if (_error != null && _items.isEmpty) return ErrorState(error: _error!, onRetry: _reload);
    if (_loading && _items.isEmpty) return const _GridSkeleton();
    if (_items.isEmpty) {
      final filtered = _query.filterCount > 0;
      return EmptyState(
        illustration: Illustrations.emptySearch,
        title: _query.isSearch || filtered ? l10n.noResultsTitle : l10n.noProductsTitle,
        body: _query.isSearch || filtered ? l10n.noResultsBody : l10n.noProductsBody,
        ctaLabel: filtered ? l10n.clearAll : l10n.exploreCategories,
        ctaId: 'listing.empty.cta',
        onCta: filtered ? () => _apply(_query.clearFilters()) : () => context.go(Routes.categories),
      );
    }
    return RefreshIndicator(
      color: c.brandPrimary,
      onRefresh: _reload,
      child: CustomScrollView(
        controller: _scroll,
        physics: const AlwaysScrollableScrollPhysics(),
        slivers: [
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s12, NawySpace.gutter, NawySpace.s8),
              child: Text(
                _query.isSearch ? l10n.resultsFor(_total, _query.q!) : l10n.resultsCount(_total),
                style: NawyText.bodySm.copyWith(color: c.textSecondary),
              ),
            ),
          ),
          ProductGridSliver(products: _items),
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.symmetric(vertical: NawySpace.s16),
              child: _moreError != null
                  ? Column(children: [
                      Text(l10n.loadMoreFailed, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                      NawyButton(
                        id: 'listing.more.retry',
                        label: l10n.retry,
                        size: NawyButtonSize.small,
                        style: NawyButtonStyle.secondary,
                        onPressed: () {
                          setState(() => _moreError = null);
                          _loadMore();
                        },
                      ),
                    ])
                  : _hasMore
                      ? Center(child: SizedBox.square(dimension: 24, child: CircularProgressIndicator(strokeWidth: 2.5, color: c.brandPrimary)))
                      : const SizedBox(height: NawySpace.s16),
            ),
          ),
        ],
      ),
    );
  }
}

/// Filter-bar chip: pill with optional leading icon or trailing chevron.
class _BarChip extends StatelessWidget {
  const _BarChip({required this.id, required this.label, required this.onTap, this.icon, this.dropdown = false, this.selected = false});

  final String id;
  final String label;
  final VoidCallback onTap;
  final IconData? icon;
  final bool dropdown;
  final bool selected;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final fg = selected ? c.textBrand : c.textPrimary;
    return Padding(
      padding: const EdgeInsetsDirectional.only(end: NawySpace.s8),
      child: TestId(
        id: id,
        child: Semantics(
          button: true,
          selected: selected,
          child: Material(
            color: selected ? c.brandPrimarySubtle : c.bgSurface,
            shape: StadiumBorder(side: BorderSide(color: selected ? c.borderSelected : c.borderStrong, width: selected ? 1.5 : 1)),
            child: InkWell(
              customBorder: const StadiumBorder(),
              onTap: onTap,
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 12),
                child: Row(mainAxisSize: MainAxisSize.min, children: [
                  if (icon != null) ...[Icon(icon, size: NawySize.iconSm, color: fg), const SizedBox(width: 6)],
                  Text(label, style: NawyText.bodyMdStrong.copyWith(color: fg)),
                  if (dropdown) ...[const SizedBox(width: 4), Icon(LucideIcons.chevronDown, size: NawySize.iconSm, color: fg)],
                ]),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _GridSkeleton extends StatelessWidget {
  const _GridSkeleton();

  @override
  Widget build(BuildContext context) => SingleChildScrollView(
        physics: const NeverScrollableScrollPhysics(),
        padding: const EdgeInsets.all(NawySpace.gutter),
        child: Column(children: [
          for (var r = 0; r < 3; r++)
            const Padding(
              padding: EdgeInsets.only(bottom: NawySpace.gridGap),
              child: Row(children: [
                Expanded(child: Skeleton(type: SkeletonType.productCard)),
                SizedBox(width: NawySpace.gridGap),
                Expanded(child: Skeleton(type: SkeletonType.productCard)),
              ]),
            ),
        ]),
      );
}
