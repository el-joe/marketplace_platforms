import 'package:flutter/material.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/money.dart';
import '../../../core/widgets/widgets.dart';
import '../data/listing_models.dart';

String sortLabel(AppLocalizations l, ListingSort s) => switch (s) {
      ListingSort.relevance => l.sortRecommended,
      ListingSort.priceAsc => l.sortPriceAsc,
      ListingSort.priceDesc => l.sortPriceDesc,
      ListingSort.rating => l.sortTopRated,
      ListingSort.newest => l.sortNewest,
      ListingSort.bestSelling => l.sortBestSelling,
    };

/// Sort sheet (Figma 06c `14:2718`): radio list; picking applies and closes.
class SortSheet extends StatelessWidget {
  const SortSheet({super.key, required this.current});

  final ListingSort current;

  static Future<ListingSort?> show(BuildContext context, ListingSort current) =>
      NawyBottomSheet.show<ListingSort>(context, title: context.l10n.sortBy, id: 'sort.sheet', child: SortSheet(current: current));

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        for (final s in ListingSort.values)
          TestId(
            id: 'sort.${s.api}',
            child: Semantics(
              selected: s == current,
              button: true,
              child: InkWell(
                onTap: () => Navigator.of(context).pop(s),
                child: SizedBox(
                  height: 48,
                  child: Row(children: [
                    Expanded(
                      child: Text(sortLabel(l10n, s),
                          style: (s == current ? NawyText.bodyMdStrong : NawyText.bodyMd).copyWith(color: s == current ? c.textBrand : c.textPrimary)),
                    ),
                    NawyRadio(selected: s == current),
                  ]),
                ),
              ),
            ),
          ),
      ],
    );
  }
}

/// Filter sheet (Figma 06b `14:2208`) built from the listing `facets`:
/// delivery (fulfilment), price range, rating, and each attribute facet.
/// Returns the new query on Apply.
class FilterSheet extends StatefulWidget {
  const FilterSheet({super.key, required this.query, required this.facets, required this.currency, this.onlyAttribute});

  final ListingQuery query;
  final Facets facets;
  final String currency;

  /// Opened from an attribute chip: show only that facet.
  final String? onlyAttribute;

  static Future<ListingQuery?> show(BuildContext context,
      {required ListingQuery query, required Facets facets, required String currency, String? onlyAttribute, String? title}) {
    final key = GlobalKey<_FilterSheetState>();
    final l10n = context.l10n;
    return NawyBottomSheet.show<ListingQuery>(
      context,
      title: title ?? l10n.filters,
      id: 'filter.sheet',
      child: FilterSheet(key: key, query: query, facets: facets, currency: currency, onlyAttribute: onlyAttribute),
      footer: Builder(
        builder: (ctx) => Row(children: [
          Expanded(
            child: NawyButton(
              id: 'filter.clear',
              label: l10n.clearAll,
              style: NawyButtonStyle.secondary,
              expand: true,
              onPressed: () => key.currentState?.clear(),
            ),
          ),
          const SizedBox(width: NawySpace.s12),
          Expanded(
            flex: 2,
            child: NawyButton(
              id: 'filter.apply',
              label: l10n.apply,
              expand: true,
              onPressed: () => Navigator.of(ctx).pop(key.currentState?.draft ?? query),
            ),
          ),
        ]),
      ),
    );
  }

  @override
  State<FilterSheet> createState() => _FilterSheetState();
}

class _FilterSheetState extends State<FilterSheet> {
  late ListingQuery draft = widget.query;
  RangeValues? _range;

  @override
  void initState() {
    super.initState();
    final f = widget.facets;
    if (f.hasPriceRange) {
      final lo = (draft.priceMin ?? f.priceMin!).toDouble().clamp(f.priceMin!.toDouble(), f.priceMax!.toDouble());
      final hi = (draft.priceMax ?? f.priceMax!).toDouble().clamp(lo, f.priceMax!.toDouble());
      _range = RangeValues(lo, hi);
    }
  }

  void clear() => setState(() {
        draft = widget.onlyAttribute != null
            ? draft.copyWith(attributes: {...draft.attributes}..remove(widget.onlyAttribute))
            : draft.clearFilters();
        final f = widget.facets;
        if (f.hasPriceRange) _range = RangeValues(f.priceMin!.toDouble(), f.priceMax!.toDouble());
      });

  void _toggleAttr(String code, String value) {
    final m = {for (final e in draft.attributes.entries) e.key: {...e.value}};
    final set = m.putIfAbsent(code, () => <String>{});
    set.contains(value) ? set.remove(value) : set.add(value);
    if (set.isEmpty) m.remove(code);
    setState(() => draft = draft.copyWith(attributes: m));
  }

  Widget _section(String title, Widget child) {
    final c = context.colors;
    return Padding(
      padding: const EdgeInsets.only(bottom: NawySpace.s20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
          const SizedBox(height: NawySpace.s12),
          child,
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final f = widget.facets;
    final attrs = widget.onlyAttribute == null ? f.attributes : f.attributes.where((a) => a.code == widget.onlyAttribute).toList();
    final showAll = widget.onlyAttribute == null;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      mainAxisSize: MainAxisSize.min,
      children: [
        if (showAll)
          _section(
            l10n.delivery,
            Wrap(spacing: 8, runSpacing: 8, children: [
              NawyChip(
                id: 'filter.fulfillment.fbn',
                label: l10n.fastDelivery,
                type: NawyChipType.choice,
                selected: draft.fulfillment == 'fbn',
                onTap: () => setState(() => draft = draft.copyWith(fulfillment: () => draft.fulfillment == 'fbn' ? null : 'fbn')),
              ),
            ]),
          ),
        if (showAll && _range != null && f.hasPriceRange)
          _section(
            l10n.priceWithCurrency(Money.label(widget.currency, context.lang)),
            Column(children: [
              TestId(
                id: 'filter.price',
                child: RangeSlider(
                  values: _range!,
                  min: f.priceMin!.toDouble(),
                  max: f.priceMax!.toDouble(),
                  activeColor: c.brandPrimary,
                  inactiveColor: c.borderDefault,
                  onChanged: (v) => setState(() {
                    _range = v;
                    final atMin = v.start <= f.priceMin!.toDouble();
                    final atMax = v.end >= f.priceMax!.toDouble();
                    draft = draft.copyWith(
                      priceMin: () => atMin ? null : v.start.floor(),
                      priceMax: () => atMax ? null : v.end.ceil(),
                    );
                  }),
                ),
              ),
              Row(children: [
                MoneyText(_range!.start.floor(), currency: widget.currency, style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
                const Spacer(),
                MoneyText(_range!.end.ceil(), currency: widget.currency, style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
              ]),
            ]),
          ),
        if (showAll)
          _section(
            l10n.rating,
            Wrap(spacing: 8, runSpacing: 8, children: [
              for (final r in const [4, 3])
                NawyChip(
                  id: 'filter.rating.$r',
                  label: l10n.starsAndUp(r),
                  type: NawyChipType.choice,
                  selected: draft.ratingMin == r,
                  onTap: () => setState(() => draft = draft.copyWith(ratingMin: () => draft.ratingMin == r ? null : r)),
                ),
            ]),
          ),
        for (final a in attrs)
          _section(
            context.tr(a.name),
            Wrap(spacing: 8, runSpacing: 8, children: [
              for (final v in a.values)
                _ValueChip(
                  id: 'filter.attr.${a.code}.${v.apiValue}',
                  label: context.tr(v.label),
                  colorHex: a.isColor ? v.colorHex : null,
                  selected: draft.attributes[a.code]?.contains(v.apiValue) ?? false,
                  onTap: () => _toggleAttr(a.code, v.apiValue),
                ),
            ]),
          ),
      ],
    );
  }
}

class _ValueChip extends StatelessWidget {
  const _ValueChip({required this.id, required this.label, required this.selected, required this.onTap, this.colorHex});

  final String id;
  final String label;
  final bool selected;
  final VoidCallback onTap;
  final String? colorHex;

  @override
  Widget build(BuildContext context) {
    final swatch = colorFromHex(colorHex);
    if (swatch == null) return NawyChip(id: id, label: label, type: NawyChipType.choice, selected: selected, onTap: onTap);
    final c = context.colors;
    return TestId(
      id: id,
      child: Semantics(
        button: true,
        selected: selected,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(NawyRadius.md),
          child: Container(
            height: 36,
            padding: const EdgeInsetsDirectional.fromSTEB(8, 0, 12, 0),
            decoration: BoxDecoration(
              color: selected ? c.brandPrimarySubtle : c.bgSurface,
              borderRadius: BorderRadius.circular(NawyRadius.md),
              border: Border.all(color: selected ? c.borderSelected : c.borderStrong, width: selected ? 1.5 : 1),
            ),
            child: Row(mainAxisSize: MainAxisSize.min, children: [
              Container(width: 18, height: 18, decoration: BoxDecoration(color: swatch, shape: BoxShape.circle, border: Border.all(color: c.borderDefault))),
              const SizedBox(width: 6),
              Text(label, style: NawyText.bodyMdStrong.copyWith(color: selected ? c.textBrand : c.textPrimary)),
            ]),
          ),
        ),
      ),
    );
  }
}
