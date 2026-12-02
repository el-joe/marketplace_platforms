import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/api/api_exception.dart';
import '../../../core/api/paginated.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/html_text.dart';
import '../../../core/widgets/widgets.dart';
import '../../auth/providers/auth_controller.dart';
import '../../home/ui/home_header.dart';
import '../data/vertical_models.dart';
import '../data/verticals_repository.dart';
import 'classifieds_map_view.dart';
import 'vertical_auth.dart';
import 'vertical_widgets.dart';

bool _matches(BuildContext context, String q, Iterable<String?> fields) {
  if (q.trim().isEmpty) return true;
  final needle = q.trim().toLowerCase();
  return fields.any((f) => f != null && f.toLowerCase().contains(needle));
}

// ───────────────────────── Landing (Figma 17 `22:3951`) ─────────────────────────

class ClassifiedsScreen extends ConsumerStatefulWidget {
  const ClassifiedsScreen({super.key});

  @override
  ConsumerState<ClassifiedsScreen> createState() => _ClassifiedsScreenState();
}

class _ClassifiedsScreenState extends ConsumerState<ClassifiedsScreen> {
  final _q = TextEditingController();

  @override
  void dispose() {
    _q.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final sections = ref.watch(classifiedSectionsProvider);
    final latest = ref.watch(latestAdsProvider);
    final q = _q.text;

    Widget body;
    if (sections.hasError && !sections.hasValue) {
      body = ErrorState(error: sections.error!, onRetry: () => ref.invalidate(classifiedSectionsProvider));
    } else if (!sections.hasValue) {
      body = const Padding(padding: EdgeInsets.all(16), child: Skeleton(type: SkeletonType.tilesRow));
    } else {
      final all = sections.value!;
      final tiles = [
        for (final s in all) ...[
          s,
          ...s.children,
        ],
      ].where((s) => _matches(context, q, [s.name.en, s.name.ar])).toList();
      final rails = all.where((s) => s.listings.isNotEmpty).toList();
      final latestAds = (latest.value?.items ?? const <ClassifiedAd>[]).where((a) => _matches(context, q, [a.title.en, a.title.ar, a.location])).toList();
      body = Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (tiles.isNotEmpty) ...[
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
              child: Text(l10n.clsBrowseSections, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
            ),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              child: LayoutBuilder(builder: (context, box) {
                final w = (box.maxWidth - 16) / 3;
                return Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [for (final s in tiles) _SectionTile(section: s, width: w)],
                );
              }),
            ),
          ],
          for (final s in rails)
            if (q.isEmpty) _AdRail(title: l10n.clsNewestIn(context.tr(s.name)), ads: s.listings, onAll: () => context.push(Routes.classifiedSection(s.slug)), id: 'classifieds.rail.${s.slug}'),
          if (latestAds.isNotEmpty)
            _AdRail(title: l10n.clsLatestAds, ads: latestAds.take(10).toList(), onAll: () => context.push(Routes.classifiedSection('all')), id: 'classifieds.rail.latest'),
          if (tiles.isEmpty && latestAds.isEmpty && latest.hasValue)
            Padding(
              padding: const EdgeInsets.only(top: 24),
              child: EmptyState(illustration: Illustrations.emptyClassifieds, title: l10n.clsNoAds, body: l10n.clsNoAdsBody),
            ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
            child: NawyButton(
              id: 'classifieds.post',
              label: l10n.clsPostAd,
              style: NawyButtonStyle.accent,
              expand: true,
              onPressed: () {
                if (ensureLoggedIn(context, ref)) context.go(Routes.myAdNew);
              },
            ),
          ),
          Center(
            child: TestId(
              id: 'classifieds.myads',
              child: TextButton(
                onPressed: () => context.go(Routes.myAds),
                child: Text(l10n.acctMyAds, style: NawyText.labelMd.copyWith(color: c.textLink)),
              ),
            ),
          ),
          const SizedBox(height: 24),
        ],
      );
    }

    return Scaffold(
      backgroundColor: c.bgCanvas,
      body: RefreshIndicator(
        color: c.brandPrimary,
        onRefresh: () async {
          ref.invalidate(classifiedSectionsProvider);
          ref.invalidate(latestAdsProvider);
        },
        child: ListView(
          padding: EdgeInsets.zero,
          children: [
            VerticalHeader(
              service: HomeService.classifieds,
              hint: l10n.clsSearchHint,
              controller: _q,
              onChanged: (_) => setState(() {}),
              idPrefix: 'classifieds',
            ),
            body,
          ],
        ),
      ),
    );
  }
}

class _SectionTile extends StatelessWidget {
  const _SectionTile({required this.section, required this.width});
  final ClassifiedSection section;
  final double width;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final count = section.total;
    return TestId(
      id: 'classifieds.section.${section.slug}',
      child: SizedBox(
        width: width,
        child: Material(
          color: c.bgSurface,
          borderRadius: BorderRadius.circular(NawyRadius.lg),
          clipBehavior: Clip.antiAlias,
          child: InkWell(
            onTap: () => context.push(Routes.classifiedSection(section.slug)),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(
                  height: 80,
                  width: double.infinity,
                  child: section.imageUrl != null
                      ? NawyNetworkImage(url: section.imageUrl, fit: BoxFit.cover)
                      : section.listings.isNotEmpty && section.listings.first.thumbnail != null
                          ? NawyNetworkImage(url: section.listings.first.thumbnail, fit: BoxFit.cover)
                          : Container(
                              color: c.brandPrimarySubtle,
                              alignment: Alignment.center,
                              child: section.icon != null && section.icon!.runes.length <= 2
                                  ? Text(section.icon!, style: const TextStyle(fontSize: 34))
                                  : Image.asset(Illustrations.tileClassifieds, width: 48, height: 48),
                            ),
                ),
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(context.tr(section.name), maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.labelSm.copyWith(color: c.textPrimary)),
                      if (count != null) Text(context.l10n.clsAdsCount(count), style: NawyText.caption.copyWith(color: c.textTertiary)),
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

class _AdRail extends StatelessWidget {
  const _AdRail({required this.title, required this.ads, required this.onAll, required this.id});
  final String title;
  final List<ClassifiedAd> ads;
  final VoidCallback onAll;
  final String id;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(top: 12),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionHeader(title: title, actionLabel: context.l10n.viewAll, onAction: onAll, id: '$id.all'),
        SizedBox(
          height: 222,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16),
            itemCount: ads.length,
            separatorBuilder: (_, _) => const SizedBox(width: 8),
            itemBuilder: (context, i) => AdCard(ad: ads[i], width: 220, id: '$id.${ads[i].number}', onTap: () => context.push(Routes.classified(ads[i].number))),
          ),
        ),
      ],
    ),
  );
}

// ───────────────────────── List (Figma 17b `22:4160`) ─────────────────────────

class ClassifiedListScreen extends ConsumerStatefulWidget {
  const ClassifiedListScreen({super.key, required this.section});

  /// Section slug/id, or `all`.
  final String section;

  @override
  ConsumerState<ClassifiedListScreen> createState() => _ClassifiedListScreenState();
}

class _ClassifiedListScreenState extends ConsumerState<ClassifiedListScreen> {
  late AdQuery _query = AdQuery(section: widget.section == 'all' ? null : widget.section);
  final _items = <ClassifiedAd>[];
  Paginated<ClassifiedAd>? _last;
  Object? _error;
  bool _loading = false;
  final _scroll = ScrollController();
  final _search = TextEditingController();

  @override
  void initState() {
    super.initState();
    _scroll.addListener(() {
      if (_scroll.position.extentAfter < 400) _load(more: true);
    });
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  @override
  void dispose() {
    _scroll.dispose();
    _search.dispose();
    super.dispose();
  }

  /// Search inside this section (`/search?source_type=classified`).
  void _runSearch(String text, String? sectionId) {
    final t = text.trim();
    _setQuery(t.isEmpty ? _query.copyWith(clearSearch: true) : _query.copyWith(q: t, sectionId: sectionId));
  }

  Future<void> _load({bool more = false}) async {
    if (_loading) return;
    if (more && !(_last?.hasMore ?? false)) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final page = await ref.read(verticalsRepositoryProvider).ads(_query, page: more ? _last!.nextPage : 1);
      if (!mounted) return;
      setState(() {
        if (!more) _items.clear();
        _items.addAll(page.items);
        _last = page;
      });
    } catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _setQuery(AdQuery q) {
    setState(() => _query = q);
    _load();
  }

  Future<void> _pickCity() async {
    final l10n = context.l10n;
    final cities = await ref.read(adCitiesProvider.future).catchError((_) => const <(String, String)>[]);
    if (!mounted) return;
    final picked = await NawyBottomSheet.show<String>(
      context,
      title: l10n.clsCity,
      id: 'classifieds.city.sheet',
      child: Builder(
        builder: (sheet) => Column(mainAxisSize: MainAxisSize.min, children: [
          ListRow(id: 'classifieds.city.all', title: l10n.clsAllCities, type: ListRowType.radio, toggled: _query.cityId == null, onTap: () => Navigator.pop(sheet, '')),
          for (final (id, name) in cities)
            ListRow(id: 'classifieds.city.$id', title: name, type: ListRowType.radio, toggled: _query.cityId == id, onTap: () => Navigator.pop(sheet, id)),
        ]),
      ),
    );
    if (picked == null) return;
    _setQuery(picked.isEmpty ? _query.copyWith(clearCity: true) : _query.copyWith(cityId: picked));
  }

  Future<void> _pickPrice() async {
    final l10n = context.l10n;
    final min = TextEditingController(text: _query.minPrice?.toString() ?? '');
    final max = TextEditingController(text: _query.maxPrice?.toString() ?? '');
    final ok = await NawyBottomSheet.show<bool>(
      context,
      title: l10n.clsPriceRange,
      id: 'classifieds.price.sheet',
      footer: Builder(
        builder: (sheet) => Row(children: [
          Expanded(child: NawyButton(id: 'classifieds.price.clear', label: l10n.clsClearFilters, style: NawyButtonStyle.secondary, onPressed: () => Navigator.pop(sheet, false))),
          const SizedBox(width: 12),
          Expanded(child: NawyButton(id: 'classifieds.price.apply', label: l10n.clsApply, onPressed: () => Navigator.pop(sheet, true))),
        ]),
      ),
      child: Row(children: [
        Expanded(child: NawyTextField(id: 'classifieds.price.min', label: l10n.clsMinPrice, controller: min, keyboardType: TextInputType.number)),
        const SizedBox(width: 12),
        Expanded(child: NawyTextField(id: 'classifieds.price.max', label: l10n.clsMaxPrice, controller: max, keyboardType: TextInputType.number)),
      ]),
    );
    if (ok == null) return;
    if (!ok) {
      _setQuery(_query.copyWith(clearPrice: true));
    } else {
      _setQuery(AdQuery(
        section: _query.section,
        purpose: _query.purpose,
        cityId: _query.cityId,
        minPrice: num.tryParse(min.text),
        maxPrice: num.tryParse(max.text),
        q: _query.q,
        sectionId: _query.sectionId,
      ));
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final sections = ref.watch(classifiedSectionsProvider).value ?? const <ClassifiedSection>[];
    ClassifiedSection? current;
    for (final s in [for (final s in sections) ...[s, ...s.children]]) {
      if (s.slug == widget.section || s.id == widget.section) current = s;
    }
    final title = current == null ? l10n.clsLatestAds : context.tr(current.name);
    final cityName = _query.cityId == null
        ? l10n.clsCity
        : (ref.watch(adCitiesProvider).value ?? const <(String, String)>[]).where((x) => x.$1 == _query.cityId).map((x) => x.$2).firstOrNull ?? l10n.clsCity;

    return Scaffold(
      backgroundColor: c.bgCanvas,
      body: Column(children: [
        Container(
          color: c.bgSurface,
          padding: EdgeInsets.only(top: MediaQuery.paddingOf(context).top + 8, bottom: 4),
          child: Column(children: [
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              child: NawySearchBar(
                id: 'classifieds.list.title',
                // The search endpoint matches one section id exactly, so a
                // section with sub-sections searches all classifieds.
                hint: current == null || current.children.isNotEmpty ? l10n.clsSearchHint : l10n.clsSearchIn(title),
                controller: _search,
                showClear: _search.text.isNotEmpty,
                onChanged: (v) {
                  setState(() {});
                  if (v.isEmpty && _query.isSearch) _runSearch('', null);
                },
                onSubmitted: (v) => _runSearch(v, current == null || current.children.isNotEmpty ? null : current.id),
                onBack: () => verticalBack(context),
              ),
            ),
            const SizedBox(height: 4),
            ChipStrip(children: [
              NawyChip(
                id: 'classifieds.filter.rent',
                label: l10n.clsRent,
                type: NawyChipType.choice,
                selected: _query.purpose == 'rent',
                onTap: () => _setQuery(_query.purpose == 'rent' ? _query.copyWith(clearPurpose: true) : _query.copyWith(purpose: 'rent')),
              ),
              NawyChip(
                id: 'classifieds.filter.sale',
                label: l10n.clsSale,
                type: NawyChipType.choice,
                selected: _query.purpose == 'sale',
                onTap: () => _setQuery(_query.purpose == 'sale' ? _query.copyWith(clearPurpose: true) : _query.copyWith(purpose: 'sale')),
              ),
              // The search endpoint has no city filter.
              if (!_query.isSearch)
                NawyChip(id: 'classifieds.filter.city', label: cityName, type: NawyChipType.dropdown, selected: _query.cityId != null, onTap: _pickCity),
              NawyChip(id: 'classifieds.filter.price', label: l10n.clsPrice, type: NawyChipType.dropdown, selected: _query.minPrice != null || _query.maxPrice != null, onTap: _pickPrice),
              NawyChip(id: 'classifieds.filter.map', label: l10n.clsMap, onTap: () => context.push(Routes.classifiedsMapFor(current?.slug))),
              for (final child in current?.children ?? const <ClassifiedSection>[])
                NawyChip(id: 'classifieds.sub.${child.slug}', label: context.tr(child.name), onTap: () => context.push(Routes.classifiedSection(child.slug))),
            ]),
          ]),
        ),
        Expanded(child: _list(context)),
      ]),
    );
  }

  Widget _list(BuildContext context) {
    final l10n = context.l10n;
    // The search endpoint ignores rent/sale; filter those results here.
    final items = _query.isSearch && _query.purpose != null ? _items.where((a) => a.purpose == _query.purpose).toList() : _items;
    if (_items.isEmpty && _loading) {
      return ListView(padding: const EdgeInsets.all(16), children: const [Skeleton(type: SkeletonType.banner), SizedBox(height: 12), Skeleton(type: SkeletonType.banner)]);
    }
    if (_items.isEmpty && _error != null) return ErrorState(error: _error!, onRetry: _load);
    if (items.isEmpty && !(_last?.hasMore ?? false)) {
      final filtered = _query.purpose != null || _query.cityId != null || _query.minPrice != null || _query.maxPrice != null || _query.isSearch;
      return ListView(children: [
        const SizedBox(height: 32),
        EmptyState(
          illustration: Illustrations.emptyClassifieds,
          title: l10n.clsNoAds,
          body: l10n.clsNoAdsBody,
          ctaLabel: filtered ? l10n.clsClearFilters : null,
          ctaId: 'classifieds.empty.clear',
          onCta: filtered
              ? () {
                  _search.clear();
                  _setQuery(AdQuery(section: _query.section));
                }
              : null,
        ),
      ]);
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        controller: _scroll,
        padding: const EdgeInsets.all(16),
        itemCount: items.length + (_last?.hasMore ?? false ? 1 : 0),
        separatorBuilder: (_, _) => const SizedBox(height: 12),
        itemBuilder: (context, i) {
          if (i >= items.length) return const Center(child: Padding(padding: EdgeInsets.all(12), child: CircularProgressIndicator()));
          final ad = items[i];
          return AdCard(ad: ad, imageHeight: 170, onTap: () => context.push(Routes.classified(ad.number)));
        },
      ),
    );
  }
}

// ───────────────────────── Map (Google map when a key is set, else list) ─────────────────────────

class ClassifiedsMapScreen extends ConsumerWidget {
  const ClassifiedsMapScreen({super.key, this.section});
  final String? section;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final pins = ref.watch(adPinsProvider(section));
    // A failed settings call just means no map: the list still works.
    final key = ClassifiedsMapView.supported ? ref.watch(mapsKeyProvider).value : null;
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: verticalAppBar(context, l10n.clsMap, backId: 'classifieds.map.back'),
      body: AsyncValueView<List<ClassifiedPin>>(
        value: pins,
        onRetry: () => ref.invalidate(adPinsProvider(section)),
        builder: (list) {
          final tiles = [for (final p in list) _PinTile(pin: p)];
          if (key != null && list.isNotEmpty) {
            return Column(children: [
              Expanded(
                flex: 3,
                child: TestId(
                  id: 'classifieds.map.view',
                  child: ClassifiedsMapView(
                    apiKey: key,
                    pins: list,
                    language: context.lang,
                    onOpen: (n) => context.push(Routes.classified(n)),
                  ),
                ),
              ),
              Expanded(flex: 2, child: ListView(padding: const EdgeInsets.all(16), children: tiles)),
            ]);
          }
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              TestId(
                id: 'classifieds.map.soon',
                child: Container(
                  height: 180,
                  decoration: BoxDecoration(color: c.brandPrimarySubtle, borderRadius: BorderRadius.circular(NawyRadius.xl)),
                  padding: const EdgeInsets.all(16),
                  child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
                    Icon(LucideIcons.map, size: 40, color: c.iconBrand),
                    const SizedBox(height: 8),
                    Text(l10n.clsMapSoonTitle, style: NawyText.titleSm.copyWith(color: c.textPrimary), textAlign: TextAlign.center),
                    const SizedBox(height: 4),
                    Text(l10n.clsMapSoonBody(list.length), style: NawyText.bodySm.copyWith(color: c.textSecondary), textAlign: TextAlign.center),
                  ]),
                ),
              ),
              const SizedBox(height: 12),
              ...tiles,
            ],
          );
        },
      ),
    );
  }
}

class _PinTile extends StatelessWidget {
  const _PinTile({required this.pin});
  final ClassifiedPin pin;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final p = pin;
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: TestId(
        id: 'classifieds.pin.${p.number}',
        child: Material(
          color: c.bgSurface,
          borderRadius: BorderRadius.circular(NawyRadius.lg),
          clipBehavior: Clip.antiAlias,
          child: ListTile(
            onTap: () => context.push(Routes.classified(p.number)),
            leading: ClipRRect(borderRadius: BorderRadius.circular(8), child: NawyNetworkImage(url: p.thumbnail, width: 56, height: 56, fit: BoxFit.cover)),
            title: Text(p.title, maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodyMdStrong),
            subtitle: Row(children: [
              VPrice(p.price, p.currency, style: NawyText.bodySmStrong),
              Text('  ${p.lat.toStringAsFixed(3)}, ${p.lng.toStringAsFixed(3)}', style: NawyText.caption.copyWith(color: c.textTertiary)),
            ]),
            trailing: Icon(LucideIcons.mapPin, color: c.iconBrand),
          ),
        ),
      ),
    );
  }
}

/// Loading / error / data for a single async value.
class AsyncValueView<T> extends StatelessWidget {
  const AsyncValueView({super.key, required this.value, required this.onRetry, required this.builder});
  final AsyncValue<T> value;
  final VoidCallback onRetry;
  final Widget Function(T) builder;

  @override
  Widget build(BuildContext context) {
    if (value.hasValue) return builder(value.value as T);
    if (value.hasError) return ErrorState(error: value.error!, onRetry: onRetry);
    return const Center(child: CircularProgressIndicator());
  }
}

// ───────────────────────── Detail (Figma 17c `22:4268`) ─────────────────────────

class ClassifiedDetailScreen extends ConsumerWidget {
  const ClassifiedDetailScreen({super.key, required this.number});
  final String number;

  Future<void> _inquire(BuildContext context, WidgetRef ref, ClassifiedDetail ad) async {
    if (!ensureLoggedIn(context, ref)) return;
    final l10n = context.l10n;
    AdContractStatus status;
    try {
      status = await ref.read(verticalsRepositoryProvider).adContract(ad.number);
    } catch (e) {
      if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
      return;
    }
    if (!context.mounted) return;
    if (!status.canProceed) {
      final signed = await context.push<bool>(Routes.classifiedContract(ad.number));
      if (signed != true || !context.mounted) return;
    }
    await showInquirySheet(context, ref, ad.number);
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final v = ref.watch(adDetailProvider(number));
    return Scaffold(
      backgroundColor: c.bgCanvas,
      body: AsyncValueView<ClassifiedDetail>(
        value: v,
        onRetry: () => ref.invalidate(adDetailProvider(number)),
        builder: (ad) {
          final rent = ad.purpose == 'rent';
          final city = context.tr(ad.city);
          final pills = <String>[
            if (ad.categoryName.isNotEmpty) context.tr(ad.categoryName),
            rent ? l10n.clsForRent : l10n.clsForSale,
            if (ad.negotiable) l10n.clsNegotiable,
            for (final (k, val) in ad.attributes) '${context.tr(k)}: $val',
          ];
          return ListView(
            padding: EdgeInsets.zero,
            children: [
              VerticalGallery(images: ad.images, idPrefix: 'classified.gallery'),
              Container(
                color: c.bgSurface,
                padding: const EdgeInsets.all(16),
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  TestId(id: 'classified.price', child: VPrice(ad.price, ad.currency, style: NawyText.priceLg, suffix: rent ? l10n.clsForRent : null)),
                  const SizedBox(height: 4),
                  Text(context.tr(ad.title), style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                  const SizedBox(height: 4),
                  Row(children: [
                    Icon(LucideIcons.mapPin, size: 14, color: c.iconSecondary),
                    const SizedBox(width: 4),
                    Expanded(
                      child: Text(
                        [if (city.isNotEmpty) city, if (ad.createdAt != null) l10n.clsPosted(agoLabel(context, ad.createdAt)), if (ad.views != null) l10n.clsViews(ad.views!)].join(' · '),
                        style: NawyText.bodySm.copyWith(color: c.textSecondary),
                      ),
                    ),
                  ]),
                  const SizedBox(height: 12),
                  Wrap(spacing: 8, runSpacing: 8, children: [for (final p in pills) InfoPill(p)]),
                ]),
              ),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 0),
                child: Column(children: [
                  if (ad.description.isNotEmpty)
                    VCard(
                      id: 'classified.description',
                      title: l10n.clsDescription,
                      child: Text(htmlToPlainText(context.tr(ad.description)), style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
                    ),
                  if (ad.seller != null) _SellerCard(seller: ad.seller!),
                ]),
              ),
              _SimilarAds(slug: ad.slug),
              const SizedBox(height: 16),
            ],
          );
        },
      ),
      bottomNavigationBar: v.hasValue
          ? VBottomBar(
              secondary: NawyButton(
                id: 'classifieds.ad.chat',
                label: l10n.clsChat,
                style: NawyButtonStyle.secondary,
                onPressed: () => NawyToast.show(context, l10n.clsChatSoon),
              ),
              primary: NawyButton(id: 'classifieds.ad.inquire', label: l10n.clsSendInquiry, onPressed: () => _inquire(context, ref, v.value!)),
            )
          : null,
    );
  }
}

class _SellerCard extends StatelessWidget {
  const _SellerCard({required this.seller});
  final ClassifiedSeller seller;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final sub = [
      seller.type == 'customer' ? l10n.clsSellerIndividual : l10n.clsSellerAgency,
      if (seller.memberSince != null) l10n.clsMemberSince(seller.memberSince!),
      if (seller.activeListings != null) l10n.clsActiveAds(seller.activeListings!),
    ].join(' · ');
    return VCard(
      id: 'classified.seller',
      child: Row(children: [
        CircleAvatar(radius: 22, backgroundColor: c.brandPrimarySubtle, child: Icon(LucideIcons.store, color: c.iconBrand)),
        const SizedBox(width: 12),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(seller.name, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
            Text(sub, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
            if (seller.positiveRating != null) Text(l10n.clsPositive(seller.positiveRating!), style: NawyText.caption.copyWith(color: c.textPositive)),
          ]),
        ),
      ]),
    );
  }
}

class _SimilarAds extends ConsumerWidget {
  const _SimilarAds({required this.slug});
  final String slug;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final ads = ref.watch(similarAdsProvider(slug)).value ?? const <ClassifiedAd>[];
    if (ads.isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.only(top: 12),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        SectionHeader(title: context.l10n.clsSimilar),
        SizedBox(
          height: 222,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16),
            itemCount: ads.length,
            separatorBuilder: (_, _) => const SizedBox(width: 8),
            itemBuilder: (context, i) => AdCard(ad: ads[i], width: 220, id: 'classified.similar.${ads[i].number}', onTap: () => context.pushReplacement(Routes.classified(ads[i].number))),
          ),
        ),
      ]),
    );
  }
}

/// Inquiry form (message + optional phone). Returns true when sent.
Future<bool> showInquirySheet(BuildContext context, WidgetRef ref, String number) async {
  final sent = await NawyBottomSheet.show<bool>(
    context,
    title: context.l10n.clsInquiryTitle,
    id: 'classifieds.inquiry.sheet',
    child: _InquiryForm(number: number, phone: ref.read(authProvider).customer?.phone),
  );
  if (sent == true && context.mounted) NawyToast.show(context, context.l10n.clsInquirySent, type: ToastType.success);
  return sent == true;
}

class _InquiryForm extends ConsumerStatefulWidget {
  const _InquiryForm({required this.number, this.phone});
  final String number;
  final String? phone;

  @override
  ConsumerState<_InquiryForm> createState() => _InquiryFormState();
}

class _InquiryFormState extends ConsumerState<_InquiryForm> {
  late final _msg = TextEditingController(text: '');
  late final _phone = TextEditingController(text: widget.phone ?? '');
  String? _msgError;
  String? _error;
  bool _busy = false;

  Future<void> _send() async {
    final l10n = context.l10n;
    if (_msg.text.trim().isEmpty) {
      setState(() => _msgError = l10n.clsInquiryRequired);
      return;
    }
    setState(() {
      _busy = true;
      _msgError = null;
      _error = null;
    });
    try {
      await ref.read(verticalsRepositoryProvider).sendAdInquiry(widget.number, message: _msg.text.trim(), phone: _phone.text.trim());
      if (mounted) Navigator.pop(context, true);
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _msgError = e is ApiException ? e.fieldError('message') : null;
        _error = _msgError == null ? apiErrorText(l10n, e) : null;
      });
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final c = context.colors;
    return Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      MultiLineField(id: 'classifieds.inquiry.message', label: l10n.clsInquiryMessage, hint: l10n.clsInquiryHint, controller: _msg, errorText: _msgError),
      const SizedBox(height: 12),
      NawyTextField(id: 'classifieds.inquiry.phone', label: l10n.clsInquiryPhone, controller: _phone, keyboardType: TextInputType.phone),
      if (_error != null) ...[
        const SizedBox(height: 8),
        TestId(id: 'classifieds.inquiry.error', child: Text(_error!, style: NawyText.bodySm.copyWith(color: c.statusError))),
      ],
      const SizedBox(height: 16),
      NawyButton(id: 'classifieds.inquiry.send', label: l10n.send, loading: _busy, expand: true, onPressed: _busy ? null : _send),
    ]);
  }
}

// ───────────────────────── Contract sign ─────────────────────────

class ClassifiedContractScreen extends ConsumerStatefulWidget {
  const ClassifiedContractScreen({super.key, required this.number});
  final String number;

  @override
  ConsumerState<ClassifiedContractScreen> createState() => _ClassifiedContractScreenState();
}

class _ClassifiedContractScreenState extends ConsumerState<ClassifiedContractScreen> {
  final _name = TextEditingController();
  bool _accept = false;
  bool _busy = false;
  String? _nameError;
  String? _error;

  @override
  void initState() {
    super.initState();
    _name.text = ref.read(authProvider).customer?.name ?? '';
  }

  Future<void> _sign(AdContractStatus status) async {
    final l10n = context.l10n;
    if (_name.text.trim().length < 2) {
      setState(() => _nameError = l10n.ctrNameRequired);
      return;
    }
    if (!_accept) {
      setState(() => _error = l10n.ctrAcceptRequired);
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
      _nameError = null;
    });
    try {
      await ref.read(verticalsRepositoryProvider).signAdContract(widget.number, contract: status, signerName: _name.text.trim(), lang: context.lang);
      ref.invalidate(adContractProvider(widget.number));
      if (!mounted) return;
      NawyToast.show(context, l10n.ctrSignedToast, type: ToastType.success);
      context.pop(true);
    } catch (e) {
      if (!mounted) return;
      ref.invalidate(adContractProvider(widget.number)); // a changed template (422) is re-read
      setState(() => _error = apiErrorText(l10n, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final v = ref.watch(adContractProvider(widget.number));
    final status = v.value;
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: verticalAppBar(context, status?.name ?? l10n.ctrTitle, backId: 'classifieds.contract.back'),
      body: AsyncValueView<AdContractStatus>(
        value: v,
        onRetry: () => ref.invalidate(adContractProvider(widget.number)),
        builder: (s) => ListView(padding: const EdgeInsets.all(16), children: [
          Text(l10n.ctrIntro, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
          VCard(
            id: 'classifieds.contract.content',
            child: Text(
              s.required ? htmlToPlainText(context.tr(s.content)) : l10n.ctrNotRequired,
              style: NawyText.bodyMd.copyWith(color: c.textPrimary),
            ),
          ),
          if (s.accepted)
            Padding(
              padding: const EdgeInsets.only(top: 12),
              child: TestId(
                id: 'classifieds.contract.signed',
                child: Text(l10n.ctrSigned(s.signerName ?? '', fullDay(context, s.signedAt)), style: NawyText.bodyMdStrong.copyWith(color: c.textPositive)),
              ),
            )
          else if (s.required) ...[
            const SizedBox(height: 16),
            NawyTextField(id: 'classifieds.contract.name', label: l10n.ctrSignerName, controller: _name, errorText: _nameError),
            const SizedBox(height: 8),
            Row(children: [
              NawyCheckbox(id: 'classifieds.contract.accept', value: _accept, onChanged: (b) => setState(() => _accept = b)),
              Expanded(child: Text(l10n.ctrAccept, style: NawyText.bodyMd.copyWith(color: c.textPrimary))),
            ]),
            if (_error != null) TestId(id: 'classifieds.contract.error', child: Text(_error!, style: NawyText.bodySm.copyWith(color: c.statusError))),
          ],
        ]),
      ),
      bottomNavigationBar: status != null && status.required && !status.accepted
          ? VBottomBar(primary: NawyButton(id: 'classifieds.contract.sign', label: l10n.ctrSign, loading: _busy, onPressed: _busy ? null : () => _sign(status)))
          : status != null
              ? VBottomBar(primary: NawyButton(id: 'classifieds.contract.continue', label: l10n.continueLabel, onPressed: () => context.pop(true)))
              : null,
    );
  }
}
