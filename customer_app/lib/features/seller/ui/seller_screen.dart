import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/models/product_summary.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/money.dart';
import '../../../core/widgets/widgets.dart';
import '../../checkout/ui/commerce_widgets.dart' show SurfaceCard;
import '../../product/ui/shop_product_card.dart';
import '../data/seller_repository.dart';

/// Seller (store) page, `/vendors/:id`: store header (logo, name, rating,
/// positive ratings, location, seller since, description), the public
/// seller numbers (customers in the last 90 days, item as described, rating
/// breakdown, latest reviews) and the seller's products in this country with
/// infinite scroll. Data: `GET /vendors/{id}` + `GET /api/public/v1/sellers/{id}`.
class SellerScreen extends ConsumerStatefulWidget {
  const SellerScreen({super.key, required this.id});
  final String id;

  @override
  ConsumerState<SellerScreen> createState() => _SellerScreenState();
}

class _SellerScreenState extends ConsumerState<SellerScreen> {
  final _scroll = ScrollController();
  final List<ProductSummary> _items = [];
  SellerStore? _store;
  int _page = 0;
  int _lastPage = 1;
  int _total = 0;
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
      _loading = true;
      _error = null;
      _moreError = null;
    });
    try {
      final p = await ref.read(sellerRepositoryProvider).page(widget.id);
      if (!mounted || gen != _gen) return;
      setState(() {
        _store = p.store;
        _items
          ..clear()
          ..addAll(p.products.items);
        _page = p.products.currentPage;
        _lastPage = p.products.lastPage;
        _total = p.products.total;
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
      final p = await ref.read(sellerRepositoryProvider).page(widget.id, page: _page + 1);
      if (!mounted || gen != _gen) return;
      final seen = _items.map((e) => e.listingId).toSet();
      setState(() {
        _items.addAll(p.products.items.where((e) => seen.add(e.listingId)));
        _page = p.products.currentPage;
        _lastPage = p.products.lastPage;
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

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final store = _store;

    Widget body;
    if (store == null && _error != null) {
      body = ErrorState(error: _error!, onRetry: _reload);
    } else if (store == null) {
      body = const Center(child: CircularProgressIndicator());
    } else {
      body = RefreshIndicator(
        color: c.brandPrimary,
        onRefresh: () async {
          ref.invalidate(sellerRatingsProvider(widget.id));
          await _reload();
        },
        child: CustomScrollView(
          controller: _scroll,
          physics: const AlwaysScrollableScrollPhysics(),
          slivers: [
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.all(NawySpace.gutter),
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  _StoreHeader(store: store),
                  _RatingsCard(id: widget.id, store: store),
                  const SizedBox(height: NawySpace.s16),
                  Text(l10n.sellerProducts(_total), style: NawyText.titleMd.copyWith(color: c.textPrimary)),
                ]),
              ),
            ),
            if (_items.isEmpty)
              SliverToBoxAdapter(
                child: TestId(
                  id: 'seller.products.empty',
                  child: EmptyState(illustration: Illustrations.emptySearch, title: l10n.noProductsTitle, body: l10n.sellerNoProducts, size: 120),
                ),
              )
            else
              ProductGridSliver(products: _items),
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.symmetric(vertical: NawySpace.s16),
                child: _moreError != null
                    ? Column(children: [
                        Text(l10n.loadMoreFailed, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                        NawyButton(
                          id: 'seller.more.retry',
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

    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(
        backgroundColor: c.bgSurface,
        surfaceTintColor: Colors.transparent,
        leading: TestId(id: 'seller.back', child: BackButton(onPressed: () => context.canPop() ? context.pop() : context.go(Routes.home))),
        title: Text(store?.name.isNotEmpty == true ? store!.name : l10n.sellerTitle, style: NawyText.titleSm, maxLines: 1, overflow: TextOverflow.ellipsis),
      ),
      body: body,
    );
  }
}

class _StoreHeader extends StatelessWidget {
  const _StoreHeader({required this.store});
  final SellerStore store;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final s = store;
    final place = [context.tr(s.city), context.tr(s.country)].where((x) => x.isNotEmpty).join(', ');
    final about = context.tr(s.description);
    final specialization = context.tr(s.specialization);
    return SurfaceCard(
      id: 'seller.header',
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          ClipRRect(
            borderRadius: BorderRadius.circular(NawyRadius.md),
            child: SizedBox.square(
              dimension: 56,
              child: s.logoUrl != null && s.logoUrl!.isNotEmpty
                  ? NawyNetworkImage(url: s.logoUrl, fit: BoxFit.cover, semanticLabel: s.name)
                  : ColoredBox(color: c.brandPrimarySubtle, child: Icon(LucideIcons.store, color: c.iconBrand)),
            ),
          ),
          const SizedBox(width: NawySpace.s12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              TestId(id: 'seller.name', child: Text(s.name, style: NawyText.titleMd.copyWith(color: c.textPrimary))),
              if (specialization.isNotEmpty) Text(specialization, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
              const SizedBox(height: NawySpace.s2),
              Wrap(spacing: NawySpace.s8, runSpacing: NawySpace.s2, crossAxisAlignment: WrapCrossAlignment.center, children: [
                if (s.ratingCount > 0) RatingView(value: s.ratingAvg, count: s.ratingCount, medium: true),
                if (s.positivePct != null) Text(l10n.positiveRatings(s.positivePct!.round()), style: NawyText.bodySm.copyWith(color: c.textPositive)),
              ]),
            ]),
          ),
        ]),
        if (place.isNotEmpty || s.since != null) ...[
          const SizedBox(height: NawySpace.s12),
          if (place.isNotEmpty) _iconLine(context, LucideIcons.mapPin, place),
          if (s.since != null) _iconLine(context, LucideIcons.calendar, l10n.sellerSince(westernDigits(DateFormat.yMMM(context.lang).format(s.since!)))),
        ],
        if (about.isNotEmpty) ...[
          const SizedBox(height: NawySpace.s12),
          Text(about, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
        ],
      ]),
    );
  }

  Widget _iconLine(BuildContext context, IconData icon, String text) {
    final c = context.colors;
    return Padding(
      padding: const EdgeInsets.only(top: NawySpace.s4),
      child: Row(children: [
        Icon(icon, size: NawySize.iconSm, color: c.iconSecondary),
        const SizedBox(width: NawySpace.s8),
        Expanded(child: Text(text, style: NawyText.bodySm.copyWith(color: c.textSecondary))),
      ]),
    );
  }
}

/// Public seller numbers; hidden while loading or when the call fails.
class _RatingsCard extends ConsumerWidget {
  const _RatingsCard({required this.id, required this.store});
  final String id;
  final SellerStore store;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final r = ref.watch(sellerRatingsProvider(id)).value;
    if (r == null) return const SizedBox.shrink();
    final c = context.colors;
    final l10n = context.l10n;
    final pills = [
      if (r.customersCount != null && r.customersCount != '0') l10n.sellerCustomers(r.customersCount!),
      if (r.asDescribedPct != null) l10n.itemAsShown(r.asDescribedPct!.round()),
    ];
    final showBreakdown = r.totalRatings > 0 && r.breakdown.isNotEmpty;
    final reviews = r.reviews.where((x) => x.comment.trim().isNotEmpty).take(3).toList();
    if (pills.isEmpty && !showBreakdown && reviews.isEmpty) return const SizedBox.shrink();

    return Padding(
      padding: const EdgeInsets.only(top: NawySpace.s12),
      child: SurfaceCard(
        id: 'seller.ratings',
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          if (pills.isNotEmpty)
            Wrap(spacing: NawySpace.s8, runSpacing: NawySpace.s8, children: [
              for (final p in pills)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(color: c.bgSurfaceAlt, borderRadius: BorderRadius.circular(NawyRadius.full)),
                  child: Text(p, style: NawyText.bodySm.copyWith(color: c.textPrimary)),
                ),
            ]),
          if (showBreakdown) ...[
            if (pills.isNotEmpty) const SizedBox(height: NawySpace.s16),
            Text(l10n.sellerRatingsTitle, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
            Text(l10n.ratingsCount(r.totalRatings), style: NawyText.bodySm.copyWith(color: c.textTertiary)),
            const SizedBox(height: NawySpace.s8),
            for (final (stars, pct) in r.breakdown)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 2),
                child: Row(children: [
                  SizedBox(width: 16, child: Text('$stars', style: NawyText.bodySm.copyWith(color: c.textSecondary))),
                  Icon(Icons.star_rounded, size: 12, color: c.brandAccent),
                  const SizedBox(width: NawySpace.s8),
                  Expanded(
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(NawyRadius.full),
                      child: LinearProgressIndicator(value: pct / 100, minHeight: 6, backgroundColor: c.bgSkeleton, color: c.brandPrimary),
                    ),
                  ),
                  const SizedBox(width: NawySpace.s8),
                  SizedBox(width: 36, child: Text('$pct%', textAlign: TextAlign.end, style: NawyText.bodySm.copyWith(color: c.textSecondary))),
                ]),
              ),
          ],
          for (final rv in reviews) ...[
            const Divider(height: NawySpace.s24),
            Row(children: [
              Expanded(child: Text(rv.name, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary))),
              Icon(Icons.star_rounded, size: 14, color: c.brandAccent),
              const SizedBox(width: 2),
              Text('${rv.rating}', style: NawyText.bodySmStrong.copyWith(color: c.textPrimary)),
            ]),
            if (rv.verified) Text(l10n.verifiedPurchase, style: NawyText.caption.copyWith(color: c.textPositive)),
            const SizedBox(height: NawySpace.s4),
            Text(rv.comment, maxLines: 4, overflow: TextOverflow.ellipsis, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
          ],
        ]),
      ),
    );
  }
}
