import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/config/site_controller.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/models/product_summary.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/html_text.dart';
import '../../../core/utils/money.dart';
import '../../../core/utils/translated.dart';
import '../../../core/widgets/widgets.dart';
import '../../ai/ui/try_on.dart';
import '../../cart/data/cart_actions.dart';
import '../../wishlist/data/wishlist_repository.dart';
import '../data/pdp.dart';
import '../data/product_repository.dart';
import 'custom_measurements.dart';
import 'pdp_promos.dart';
import 'pdp_sheets.dart';
import 'product_actions.dart';
import 'shop_product_card.dart';

/// Product detail (Figma 07 `16:2321`). Every section renders only when the
/// API returns its data (DESIGN §7): installments, coupons, warranty,
/// bought-together, reviews and more offers hide when empty.
class ProductScreen extends ConsumerStatefulWidget {
  const ProductScreen({super.key, required this.id});

  /// `url_param`, listing UUID or slug.
  final String id;

  @override
  ConsumerState<ProductScreen> createState() => _ProductScreenState();
}

class _ProductScreenState extends ConsumerState<ProductScreen> {
  late String _id = ProductSummary.pdpIdentifier(widget.id, widget.id.startsWith('p-') ? widget.id.substring(2) : '');
  ProductDetail? _last;
  int _qty = 1;
  String? _warrantyId;
  bool _adding = false;

  /// Variant / seller switch: load another listing in place, keeping the page.
  void _switchTo(String? id) {
    if (id == null || id == _id) return;
    setState(() {
      _id = id;
      _qty = 1;
      _warrantyId = null;
    });
  }

  ProductSummary _asSummary(ProductDetail d) => ProductSummary(
        listingId: d.listing.listingId,
        listingType: d.listing.listingType,
        urlParam: _id,
        name: d.title,
        price: d.listing.price,
        currency: d.listing.currency,
        imageUrl: d.product.images.firstOrNull,
        isWishlisted: d.listing.isWishlisted,
        variantId: d.variantId,
        productId: d.product.id,
        raw: const {},
      );

  /// Made-to-measure values (M2-34); one controller per product, kept across
  /// variant switches of the same product.
  MeasurementsController? _measure;

  MeasurementsController? _measureFor(ProductDetail d) {
    if (!d.needsMeasurements) return null;
    if (_measure?.productId != d.product.id) {
      _measure?.dispose();
      _measure = MeasurementsController(productId: d.product.id, attributes: d.customAttributes);
    }
    return _measure;
  }

  @override
  void dispose() {
    _measure?.dispose();
    super.dispose();
  }

  Future<void> _addToCart(ProductDetail d) async {
    var custom = const <Map<String, String>>[];
    final m = _measureFor(d);
    if (m != null) {
      final values = m.collect(context);
      if (values == null) {
        NawyToast.show(context, m.error ?? context.l10n.pdpMeasureTitle, type: ToastType.error);
        return;
      }
      custom = values;
    }
    setState(() => _adding = true);
    await ProductActions.addToCart(
      context,
      ref,
      CartLine(
        listingId: d.listing.listingId,
        listingType: d.listing.listingType,
        quantity: _qty,
        warrantyPlanId: _warrantyId,
        customAttributeValues: custom,
      ),
      fallbackName: d.title,
      fallbackImage: d.product.images.firstOrNull,
    );
    if (mounted) setState(() => _adding = false);
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final async = ref.watch(productDetailProvider(_id));
    final d = async.value ?? _last;
    if (async.hasValue) _last = async.value;

    final Widget body;
    if (d == null) {
      body = async.hasError
          ? ErrorState(error: async.error!, onRetry: () => ref.invalidate(productDetailProvider(_id)))
          : const _PdpSkeleton();
    } else {
      body = Stack(children: [
        _PdpBody(
          key: ValueKey(d.listing.listingId),
          detail: d,
          currentId: _id,
          warrantyId: _warrantyId,
          onWarranty: (w) => setState(() => _warrantyId = w),
          onSwitch: _switchTo,
          measurements: _measureFor(d),
        ),
        if (async.isLoading) const Positioned(top: 0, left: 0, right: 0, child: LinearProgressIndicator(minHeight: 2)),
      ]);
    }

    return Scaffold(
      backgroundColor: c.bgCanvas,
      body: SafeArea(
        bottom: false,
        child: Column(children: [
          _PdpTopBar(detail: d, summary: d == null ? null : _asSummary(d), shareId: _id),
          Expanded(child: body),
        ]),
      ),
      bottomNavigationBar: d == null
          ? null
          : PdpStickyBar(
              qty: _qty,
              maxQty: d.listing.maxQty,
              outOfStock: d.listing.isOutOfStock,
              loading: _adding,
              onQty: (q) => setState(() => _qty = q),
              onAdd: () => _addToCart(d),
            ),
    );
  }
}

/// Top app bar, PDP type (Figma 9:338): round back, search pill, heart, share.
class _PdpTopBar extends ConsumerWidget {
  const _PdpTopBar({required this.detail, required this.summary, required this.shareId});

  final ProductDetail? detail;
  final ProductSummary? summary;
  final String shareId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final s = summary;
    final override = s == null ? null : ref.watch(wishlistOverridesProvider.select((m) => m[s.listingId]));
    final wish = override ?? s?.isWishlisted ?? false;
    final canWish = s != null && s.canWishlist;
    return Container(
      color: c.bgSurface,
      padding: const EdgeInsets.fromLTRB(NawySpace.s8, NawySpace.s8, NawySpace.s8, NawySpace.s8),
      child: Row(children: [
        NawyIconButton(
          id: 'pdp.back',
          icon: LucideIcons.chevronLeftDir,
          tooltip: l10n.back,
          size: 40,
          background: c.bgSurfaceAlt,
          onPressed: () => context.canPop() ? context.pop() : context.go(Routes.home),
        ),
        const SizedBox(width: NawySpace.s8),
        Expanded(
          child: TestId(
            id: 'pdp.search',
            child: GestureDetector(
              onTap: () => context.push(Routes.search()),
              child: Container(
                height: 40,
                padding: const EdgeInsets.symmetric(horizontal: NawySpace.s12),
                decoration: BoxDecoration(color: c.bgSurfaceAlt, borderRadius: BorderRadius.circular(NawyRadius.full)),
                child: Row(children: [
                  Icon(LucideIcons.search, size: NawySize.iconSm, color: c.iconSecondary),
                  const SizedBox(width: NawySpace.s8),
                  Text(l10n.searchHint, style: NawyText.bodyMd.copyWith(color: c.textTertiary)),
                ]),
              ),
            ),
          ),
        ),
        if (canWish) ...[
          const SizedBox(width: NawySpace.s8),
          TestId(
            id: 'pdp.wishlist',
            child: Semantics(
              button: true,
              toggled: wish,
              label: wish ? l10n.removeFromWishlist : l10n.addToWishlist,
              excludeSemantics: true,
              child: Material(
                color: c.bgSurfaceAlt,
                shape: const CircleBorder(),
                child: InkWell(
                  customBorder: const CircleBorder(),
                  onTap: () => ProductActions.toggleWishlist(context, ref, s, current: wish),
                  child: SizedBox.square(
                    dimension: 40,
                    child: Icon(wish ? Icons.favorite_rounded : LucideIcons.heart, size: 20, color: wish ? c.statusError : c.iconPrimary),
                  ),
                ),
              ),
            ),
          ),
        ],
        const SizedBox(width: NawySpace.s8),
        NawyIconButton(
          id: 'pdp.share',
          icon: LucideIcons.share,
          tooltip: l10n.share,
          size: 40,
          background: c.bgSurfaceAlt,
          onPressed: detail == null
              ? null
              : () {
                  Clipboard.setData(ClipboardData(text: 'https://nawyweb.com/${context.lang}/products/$shareId'));
                  NawyToast.show(context, l10n.linkCopied, type: ToastType.success);
                },
        ),
      ]),
    );
  }
}

/// Sticky bar (Figma 9:541 PDP): QTY tile + Add to cart.
class PdpStickyBar extends StatelessWidget {
  const PdpStickyBar({
    super.key,
    required this.qty,
    required this.maxQty,
    required this.onQty,
    required this.onAdd,
    this.outOfStock = false,
    this.loading = false,
  });

  final int qty;
  final int maxQty;
  final ValueChanged<int> onQty;
  final VoidCallback onAdd;
  final bool outOfStock;
  final bool loading;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return Container(
      decoration: BoxDecoration(
        color: c.bgSurface,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(20)),
        boxShadow: NawyShadows.e2,
      ),
      padding: EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s12, NawySpace.gutter, NawySpace.s12 + MediaQuery.paddingOf(context).bottom),
      child: Row(children: [
        TestId(
          id: 'pdp.qty',
          child: Semantics(
            button: true,
            label: '${l10n.quantity} $qty',
            excludeSemantics: true,
            child: Material(
              color: c.bgSurfaceAlt,
              borderRadius: BorderRadius.circular(NawyRadius.lg),
              child: InkWell(
                borderRadius: BorderRadius.circular(NawyRadius.lg),
                onTap: outOfStock
                    ? null
                    : () async {
                        final q = await QtySheet.show(context, current: qty, max: maxQty);
                        if (q != null) onQty(q);
                      },
                child: SizedBox(
                  width: 64,
                  height: NawySize.buttonLg,
                  child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
                    Text(l10n.qty, style: NawyText.micro.copyWith(color: c.textTertiary)),
                    Text('$qty', style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                  ]),
                ),
              ),
            ),
          ),
        ),
        const SizedBox(width: NawySpace.s12),
        Expanded(
          child: NawyButton(
            id: 'pdp.addtocart',
            label: outOfStock ? l10n.outOfStock : l10n.addToCart,
            expand: true,
            loading: loading,
            onPressed: outOfStock ? null : onAdd,
          ),
        ),
      ]),
    );
  }
}

class _PdpBody extends ConsumerStatefulWidget {
  const _PdpBody({
    super.key,
    required this.detail,
    required this.currentId,
    required this.warrantyId,
    required this.onWarranty,
    required this.onSwitch,
    this.measurements,
  });

  final ProductDetail detail;
  final String currentId;
  final String? warrantyId;
  final ValueChanged<String?> onWarranty;
  final ValueChanged<String?> onSwitch;

  /// Set for made-to-measure products (renders the measurements card).
  final MeasurementsController? measurements;

  @override
  ConsumerState<_PdpBody> createState() => _PdpBodyState();
}

class _PdpBodyState extends ConsumerState<_PdpBody> {
  int _image = 0;
  int _tab = 0;
  late final Set<String> _fbt = {for (final i in widget.detail.boughtTogether?.items ?? const <BoughtTogetherItem>[]) i.listingId};
  bool _addingFbt = false;

  ProductDetail get d => widget.detail;

  Widget _card({required Widget child, String? id, EdgeInsets padding = const EdgeInsets.all(NawySpace.gutter)}) => TestId(
        id: id,
        child: Container(
          margin: const EdgeInsets.only(bottom: NawySpace.s8),
          padding: padding,
          color: context.colors.bgSurface,
          child: child,
        ),
      );

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final brand = d.product.brandName;
    return ListView(
      padding: const EdgeInsets.only(bottom: NawySpace.s24),
      children: [
        if (d.crossSellAd != null) CrossSellAdBar(ad: d.crossSellAd!),
        _gallery(context),
        if (d.topBanner != null)
          Padding(
            padding: const EdgeInsets.fromLTRB(NawySpace.gutter, 0, NawySpace.gutter, NawySpace.s8),
            child: PlacementBannerView(banner: d.topBanner!, id: 'pdp.banner.top'),
          ),
        TryOnEntry(listingType: d.listing.listingType, listingId: d.listing.listingId), // WP3: hidden unless available
        _card(id: 'pdp.header', child: _header(context)),
        if (d.primaryDelivery != null || d.listing.lowStock != null || d.listing.isOutOfStock) _card(id: 'pdp.delivery', child: _delivery(context)),
        if (d.paymentOptions.isNotEmpty)
          _card(id: 'pdp.payoffers', child: PaymentOffersCarousel(offers: d.paymentOptions, currency: d.listing.currency)),
        if (d.pickers.isNotEmpty || d.product.hasSizeGuide) _card(id: 'pdp.variants', child: _variants(context)),
        if (widget.measurements != null) _card(id: 'pdp.measurements', child: MeasurementsCard(controller: widget.measurements!, detail: d)),
        if (_assurances(context).isNotEmpty) _card(id: 'pdp.assurance', child: _hassleFree(context)),
        if (d.seller != null) _card(id: 'pdp.seller', child: _seller(context)),
        if (d.warrantyPlans.isNotEmpty) _card(id: 'pdp.warranty', child: _warranty(context)),
        for (final (i, b) in d.inlineBanners.indexed)
          Padding(
            padding: const EdgeInsets.fromLTRB(NawySpace.gutter, 0, NawySpace.gutter, NawySpace.s8),
            child: PlacementBannerView(banner: b, id: 'pdp.banner.inline.$i'),
          ),
        if (_hasOverview) _card(id: 'pdp.overview', child: _overview(context)),
        if (d.boughtTogether != null) _card(id: 'pdp.fbt', child: _boughtTogether(context)),
        if (d.reviews.count > 0) _card(id: 'pdp.reviews', child: _reviews(context)),
        for (final (id, title, list, onAll) in [
          ('pdp.related', l10n.youMayAlsoLike, d.related, null),
          (
            'pdp.brand',
            brand.isEmpty ? l10n.moreFromThisBrand : l10n.moreFrom(context.tr(brand)),
            d.moreFromBrand,
            d.product.brandId == null ? null : () => context.push(Routes.listing(brand: d.product.brandId, title: context.tr(brand)))
          ),
          ('pdp.toppicks', l10n.topPicks, d.topPicks, null),
          ('pdp.recent', l10n.recentlyViewed, d.previouslyBrowsed, null),
        ])
          if (list.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: NawySpace.s8, bottom: NawySpace.s16),
              child: ProductRail(products: list, title: title, onViewAll: onAll, id: id),
            ),
      ],
    );
  }

  // ---------------------------------------------------------------- gallery

  Widget _gallery(BuildContext context) {
    final c = context.colors;
    final imgs = d.product.images.isEmpty ? <String?>[null] : d.product.images;
    return Container(
      color: c.bgSurface,
      margin: const EdgeInsets.only(bottom: 1),
      child: Column(children: [
        AspectRatio(
          aspectRatio: 1,
          child: Stack(children: [
            PageView.builder(
              itemCount: imgs.length,
              onPageChanged: (i) => setState(() => _image = i),
              itemBuilder: (context, i) => TestId(
                id: 'pdp.image.$i',
                child: GestureDetector(
                  onTap: imgs[i] == null ? null : () => GalleryViewer.open(context, d.product.images, i),
                  child: NawyNetworkImage(url: imgs[i], background: c.bgSurface, semanticLabel: context.tr(d.title)),
                ),
              ),
            ),
            if (d.bestSeller != null) const PositionedDirectional(top: 8, start: 16, child: BestSellerBadge()),
          ]),
        ),
        if (imgs.length > 1)
          Padding(
            padding: const EdgeInsets.symmetric(vertical: NawySpace.s8),
            child: Row(mainAxisAlignment: MainAxisAlignment.center, children: [
              for (var i = 0; i < imgs.length; i++)
                Container(
                  margin: const EdgeInsets.symmetric(horizontal: 3),
                  width: i == _image ? 18 : 6,
                  height: 6,
                  decoration: BoxDecoration(color: i == _image ? c.brandPrimary : c.borderStrong, borderRadius: BorderRadius.circular(3)),
                ),
            ]),
          ),
      ]),
    );
  }

  // ----------------------------------------------------------------- header

  Widget _header(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final l = d.listing;
    final brand = context.tr(d.product.brandName);
    final rating = d.reviews.count > 0 ? d.reviews.average : (d.product.ratingAvg ?? l.ratingAvg ?? 0);
    final ratingCount = d.reviews.count > 0 ? d.reviews.count : (d.product.ratingCount > 0 ? d.product.ratingCount : l.ratingCount);
    final pct = l.effectiveDiscountPct;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (brand.isNotEmpty)
          TestId(
            id: 'pdp.brand.link',
            child: InkWell(
              onTap: d.product.brandId == null ? null : () => context.push(Routes.listing(brand: d.product.brandId, title: brand)),
              child: Row(mainAxisSize: MainAxisSize.min, children: [
                Text(brand, style: NawyText.labelMd.copyWith(color: c.textLink)),
                Icon(LucideIcons.chevronRightDir, size: NawySize.iconSm, color: c.textLink),
              ]),
            ),
          ),
        const SizedBox(height: NawySpace.s4),
        Text(context.tr(d.title), style: NawyText.bodyLg.copyWith(color: c.textPrimary)),
        if (ratingCount > 0 || l.totalSold > 0) ...[
          const SizedBox(height: NawySpace.s8),
          Wrap(crossAxisAlignment: WrapCrossAlignment.center, spacing: 8, children: [
            if (ratingCount > 0) RatingView(value: rating, count: ratingCount, medium: true),
            if (l.totalSold > 0) Text('· ${l10n.soldRecently(l.totalSold)}', style: NawyText.bodySm.copyWith(color: c.textSecondary)),
          ]),
        ],
        if (d.bestSeller != null) ...[
          const SizedBox(height: NawySpace.s8),
          NawyTag(
            label: l10n.bestSellerRank(d.bestSeller!.rank, context.tr(d.bestSeller!.category)),
            background: c.brandPrimarySubtle,
            foreground: c.textBrand,
            style: NawyText.bodySmStrong,
            icon: Icon(Icons.star_rounded, size: 14, color: c.iconBrand),
          ),
        ],
        const SizedBox(height: NawySpace.s12),
        TestId(
          id: 'pdp.price',
          child: PriceView(
            price: l.price,
            compareAtPrice: l.compareAtPrice,
            currency: l.currency,
            size: PriceSize.large,
            discountLabel: (p) => l10n.percentOff(pct ?? p),
          ),
        ),
        if (d.product.isFlashSale && d.product.flashSaleEndsAt != null && d.product.flashSaleEndsAt!.isAfter(DateTime.now())) ...[
          const SizedBox(height: NawySpace.s8),
          CountdownBuilder(
            endsAt: d.product.flashSaleEndsAt!,
            builder: (context, left) => left == Duration.zero
                ? const SizedBox.shrink()
                : NawyTag(
                    label: l10n.flashSaleEnds(formatCountdown(left)),
                    background: c.badgeCountdownSubtle,
                    foreground: c.textNegative,
                    icon: BoltIcon(size: 12, color: c.badgeCountdown),
                  ),
          ),
        ],
        if (d.listing.quantityOffers.isNotEmpty || d.listing.campaignName.isNotEmpty) ...[
          const SizedBox(height: NawySpace.s12),
          QuantityOfferChips(listing: d.listing),
        ],
        if (d.coupons.isNotEmpty) ...[
          const SizedBox(height: NawySpace.s12),
          Wrap(spacing: 8, runSpacing: 8, children: [
            for (final cp in d.coupons)
              TestId(
                id: 'pdp.coupon.${cp.code ?? ''}',
                child: InkWell(
                  onTap: cp.code == null
                      ? null
                      : () {
                          Clipboard.setData(ClipboardData(text: cp.code!));
                          NawyToast.show(context, l10n.couponCopied(cp.code!), type: ToastType.success);
                        },
                  child: DottedBox(
                    color: c.borderSelected,
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                      child: Row(mainAxisSize: MainAxisSize.min, children: [
                        Icon(LucideIcons.tag, size: 14, color: c.iconBrand),
                        const SizedBox(width: 6),
                        Text(context.tr(cp.label), style: NawyText.bodySm.copyWith(color: c.textBrand)),
                      ]),
                    ),
                  ),
                ),
              ),
          ]),
        ],
      ],
    );
  }

  // --------------------------------------------------------------- delivery

  String _dayLabel(DateTime date) {
    final l10n = context.l10n;
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final day = DateTime(date.year, date.month, date.day);
    final diff = day.difference(today).inDays;
    final fmt = westernDigits(DateFormat('d MMM', context.lang).format(date));
    if (diff <= 0) return '${l10n.today}, $fmt';
    if (diff == 1) return '${l10n.tomorrow}, $fmt';
    return westernDigits(DateFormat('EEE, d MMM', context.lang).format(date));
  }

  Widget _delivery(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final p = d.primaryDelivery;
    final others = d.deliveryOptions.where((o) => o != p).toList();
    final site = ref.watch(siteProvider);
    String? tagDay;
    if (p?.estimatedDate != null) {
      final diff = DateTime(p!.estimatedDate!.year, p.estimatedDate!.month, p.estimatedDate!.day)
          .difference(DateTime(DateTime.now().year, DateTime.now().month, DateTime.now().day))
          .inDays;
      tagDay = diff <= 0 ? l10n.today : (diff == 1 ? l10n.tomorrow : null);
    }
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (p != null) ...[
          Row(children: [
            DeliveryTag(
              badge: p.badgeLabel.isNotEmpty ? _badgeFor(p) : null,
              dayLabel: tagDay,
            ),
            const SizedBox(width: 8),
            if (p.isFree) Text(l10n.freeDelivery, style: NawyText.bodySmStrong.copyWith(color: c.textPositive)),
          ]),
          if (p.estimatedDate != null) ...[
            const SizedBox(height: NawySpace.s8),
            Text(l10n.getItBy(_dayLabel(p.estimatedDate!)), style: NawyText.titleSm.copyWith(color: c.textPrimary)),
          ],
          if ((p.orderBeforeSeconds ?? 0) > 0) ...[
            const SizedBox(height: 4),
            CountdownBuilder(
              endsAt: CountdownBuilder.endsIn(p.orderBeforeSeconds!),
              builder: (context, left) => left == Duration.zero
                  ? const SizedBox.shrink()
                  : Row(children: [
                      Icon(LucideIcons.clock, size: 14, color: c.statusError),
                      const SizedBox(width: 6),
                      Text(l10n.orderWithin(formatCountdown(left)), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                    ]),
            ),
          ],
          if (!p.isFree && p.fee != null && p.fee! > 0) ...[
            const SizedBox(height: 4),
            MoneyText(p.fee, currency: d.listing.currency, prefix: '${context.tr(p.name)}: ', style: NawyText.bodySm.copyWith(color: c.textSecondary)),
          ],
        ],
        if (others.isNotEmpty)
          Theme(
            data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
            child: ExpansionTile(
              key: const ValueKey('pdp.delivery.more'),
              tilePadding: EdgeInsets.zero,
              childrenPadding: EdgeInsets.zero,
              title: Text(l10n.moreDeliveryOptions, style: NawyText.labelMd.copyWith(color: c.textLink)),
              children: [
                for (final o in others)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: Row(children: [
                      Expanded(
                        child: Text(
                          [context.tr(o.name), if (o.estimatedDate != null) _dayLabel(o.estimatedDate!)].join(' · '),
                          style: NawyText.bodySm.copyWith(color: c.textPrimary),
                        ),
                      ),
                      o.isFree
                          ? Text(l10n.free, style: NawyText.bodySmStrong.copyWith(color: c.textPositive))
                          : MoneyText(o.fee, currency: d.listing.currency, style: NawyText.bodySmStrong.copyWith(color: c.textPrimary)),
                    ]),
                  ),
              ],
            ),
          ),
        if (site?.country != null) ...[
          const SizedBox(height: 6),
          Row(children: [
            Icon(LucideIcons.mapPin, size: 14, color: c.iconSecondary),
            const SizedBox(width: 6),
            Text(l10n.deliverTo(context.tr(site!.country!.shortName)), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
          ]),
        ],
        if (d.listing.isOutOfStock) ...[
          const SizedBox(height: 8),
          const SoldOutBadge(),
        ] else if (d.listing.lowStock != null) ...[
          const SizedBox(height: 8),
          NawyTag(
            label: l10n.onlyLeft(d.listing.lowStock!),
            background: c.statusWarningSubtle,
            foreground: c.statusWarning,
            style: NawyText.bodySm,
          ),
        ],
      ],
    );
  }

  ShippingBadge? _badgeFor(DeliveryOption p) {
    // The delivery option has no colours; reuse the matching seller-offer badge when it has one.
    final offer = d.otherSellers.where((o) => o.listingId == d.listing.listingId).firstOrNull;
    return offer?.shippingBadge ?? ShippingBadge(label: p.badgeLabel);
  }

  // --------------------------------------------------------------- variants

  Widget _variants(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final pickers = d.pickers;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        for (var ai = 0; ai < pickers.length; ai++) ...[
          if (ai > 0) const SizedBox(height: NawySpace.s16),
          Row(children: [
            Expanded(
              child: Text(
                pickers[ai].selected == null
                    ? context.tr(pickers[ai].name)
                    : l10n.selectedValue(context.tr(pickers[ai].name), context.tr(pickers[ai].selected!.label)),
                style: NawyText.titleSm.copyWith(color: c.textPrimary),
              ),
            ),
            if (ai == 0 && d.product.hasSizeGuide) _sizeGuideLink(context),
          ]),
          const SizedBox(height: NawySpace.s8),
          _picker(context, pickers[ai]),
        ],
        if (pickers.isEmpty && d.product.hasSizeGuide) _sizeGuideLink(context),
      ],
    );
  }

  Widget _sizeGuideLink(BuildContext context) => TestId(
        id: 'pdp.sizeguide',
        child: TextButton(
          onPressed: () => SizeGuideSheet.show(context, guide: d.product.sizeGuide, imageUrl: d.product.sizeGuideImage),
          child: Text(context.l10n.sizeGuide, style: NawyText.labelMd.copyWith(color: context.colors.textLink)),
        ),
      );

  Widget _picker(BuildContext context, VariantAttribute a) {
    final c = context.colors;
    final l10n = context.l10n;
    if (!a.isVisual) {
      return Wrap(spacing: 8, runSpacing: 8, children: [
        for (final v in a.values)
          ConstrainedBox(
            constraints: const BoxConstraints(minWidth: 48),
            child: NawyChip(
              id: 'pdp.variant.${a.id}.${v.id}',
              label: context.tr(v.label),
              type: NawyChipType.choice,
              selected: v.selected,
              enabled: !v.disabled,
              onTap: v.selected ? null : () => widget.onSwitch(v.target),
            ),
          ),
      ]);
    }
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(children: [
        for (final v in a.values)
          Padding(
            padding: const EdgeInsetsDirectional.only(end: 8),
            child: TestId(
              id: 'pdp.variant.${a.id}.${v.id}',
              child: Semantics(
                button: true,
                selected: v.selected,
                enabled: !v.disabled,
                label: context.tr(v.label),
                excludeSemantics: true,
                child: GestureDetector(
                  onTap: v.disabled || v.selected ? null : () => widget.onSwitch(v.target),
                  child: Opacity(
                    opacity: v.disabled ? 0.5 : 1,
                    child: Container(
                      width: 100,
                      padding: const EdgeInsets.all(6),
                      decoration: BoxDecoration(
                        color: v.selected ? c.brandPrimarySubtle : c.bgSurface,
                        borderRadius: BorderRadius.circular(NawyRadius.lg),
                        border: Border.all(
                          color: v.selected ? c.borderSelected : c.borderDefault,
                          width: v.selected ? 1.5 : 1,
                        ),
                      ),
                      child: Column(children: [
                        SizedBox(
                          height: 64,
                          width: double.infinity,
                          child: v.imageUrl != null
                              ? NawyNetworkImage(url: v.imageUrl, borderRadius: BorderRadius.circular(NawyRadius.md))
                              : Center(
                                  child: Container(
                                    width: 36,
                                    height: 36,
                                    decoration: BoxDecoration(
                                      color: colorFromHex(v.colorHex) ?? c.bgSurfaceAlt,
                                      shape: BoxShape.circle,
                                      border: Border.all(color: c.borderDefault),
                                    ),
                                  ),
                                ),
                        ),
                        const SizedBox(height: 6),
                        Text(context.tr(v.label),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: NawyText.bodySmStrong.copyWith(color: v.disabled ? c.textDisabled : c.textPrimary)),
                        if (v.disabled) Text(l10n.outOfStock.toUpperCase(), style: NawyText.micro.copyWith(color: c.textDisabled)),
                      ]),
                    ),
                  ),
                ),
              ),
            ),
          ),
      ]),
    );
  }

  // ---------------------------------------------------------- hassle-free

  List<(IconData, String)> _assurances(BuildContext context) {
    final l10n = context.l10n;
    final s = d.seller;
    final cod = ref.read(siteProvider)?.country?.codAvailable ?? false;
    return [
      if (s?.easyReturns ?? false) (LucideIcons.rotateCcw, l10n.easyReturns),
      if ((s?.warrantyMonths ?? 0) > 0) (LucideIcons.shieldCheck, l10n.warrantyMonths(s!.warrantyMonths!)),
      if (cod) (LucideIcons.banknote, l10n.codAvailable),
      if (s?.securePayments ?? false) (LucideIcons.lock, l10n.securePayments),
    ];
  }

  Widget _hassleFree(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final rows = _assurances(context);
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Text(l10n.hassleFree, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
      const SizedBox(height: NawySpace.s8),
      Container(
        decoration: BoxDecoration(border: Border.all(color: c.borderDefault), borderRadius: BorderRadius.circular(NawyRadius.lg)),
        child: Column(children: [
          for (var i = 0; i < rows.length; i++) ...[
            if (i > 0) const Divider(height: 1, indent: 12, endIndent: 12),
            SizedBox(
              height: 48,
              child: Row(children: [
                const SizedBox(width: 12),
                Icon(rows[i].$1, size: NawySize.iconMd, color: c.iconBrand),
                const SizedBox(width: 12),
                Expanded(child: Text(rows[i].$2, style: NawyText.bodyMd.copyWith(color: c.textPrimary))),
              ]),
            ),
          ],
        ]),
      ),
    ]);
  }

  // ----------------------------------------------------------------- seller

  Widget _seller(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final s = d.seller!;
    final alts = d.alternativeOffers;
    final cheapest = alts.isEmpty ? null : alts.reduce((a, b) => a.price <= b.price ? a : b);
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      InkWell(
        onTap: s.id == null || s.isAdmin ? null : () => context.push(Routes.vendor(s.id!)),
        child: Row(children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(color: c.brandPrimarySubtle, borderRadius: BorderRadius.circular(NawyRadius.md)),
            child: Icon(LucideIcons.store, color: c.iconBrand),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text.rich(TextSpan(children: [
                TextSpan(text: l10n.soldBy('').trim()),
                const TextSpan(text: ' '),
                TextSpan(text: s.name, style: const TextStyle(fontWeight: FontWeight.w700)),
              ]), style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
              if ((s.ratingAvg ?? 0) > 0 || s.positivePct != null)
                Wrap(spacing: 8, crossAxisAlignment: WrapCrossAlignment.center, children: [
                  if ((s.ratingAvg ?? 0) > 0)
                    Row(mainAxisSize: MainAxisSize.min, children: [
                      Icon(Icons.star_rounded, size: 14, color: c.brandAccent),
                      const SizedBox(width: 2),
                      Text(s.ratingAvg!.toStringAsFixed(1), style: NawyText.bodySmStrong.copyWith(color: c.textPrimary)),
                    ]),
                  if (s.positivePct != null) Text(l10n.positiveRatings(s.positivePct!), style: NawyText.bodySm.copyWith(color: c.textPositive)),
                ]),
            ]),
          ),
          if (s.id != null && !s.isAdmin) Icon(LucideIcons.chevronRightDir, color: c.iconSecondary),
        ]),
      ),
      if (s.itemAsShownPct != null || s.partnerSinceYears != null) ...[
        const SizedBox(height: NawySpace.s12),
        Wrap(spacing: 8, runSpacing: 8, children: [
          if (s.itemAsShownPct != null) _pill(context, l10n.itemAsShown(s.itemAsShownPct!)),
          if (s.partnerSinceYears != null && s.partnerSinceYears! > 0) _pill(context, l10n.partnerSince(s.partnerSinceYears!)),
        ]),
      ],
      if (cheapest != null) ...[
        const SizedBox(height: NawySpace.s12),
        TestId(
          id: 'pdp.offers',
          child: Material(
            color: c.bgSurfaceAlt,
            borderRadius: BorderRadius.circular(NawyRadius.lg),
            child: InkWell(
              borderRadius: BorderRadius.circular(NawyRadius.lg),
              onTap: () async {
                final id = await MoreOffersSheet.show(context, d.otherSellers, d.listing.listingId);
                widget.onSwitch(id);
              },
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                child: Row(children: [
                  Expanded(
                    child: MoneyText(cheapest.price,
                        currency: cheapest.currency, prefix: '${l10n.moreOffersFrom(alts.length)} ', style: NawyText.labelMd.copyWith(color: c.textLink)),
                  ),
                  Icon(LucideIcons.chevronRightDir, size: NawySize.iconMd, color: c.textLink),
                ]),
              ),
            ),
          ),
        ),
      ],
    ]);
  }

  Widget _pill(BuildContext context, String text) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
        decoration: BoxDecoration(color: context.colors.bgSurfaceAlt, borderRadius: BorderRadius.circular(NawyRadius.full)),
        child: Text(text, style: NawyText.bodySm.copyWith(color: context.colors.textPrimary)),
      );

  // --------------------------------------------------------------- warranty

  Widget _warranty(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    Widget row(String id, String? planId, String label, Widget? price) => TestId(
          id: id,
          child: InkWell(
            onTap: () => widget.onWarranty(planId),
            child: SizedBox(
              height: 40,
              child: Row(children: [
                NawyRadio(selected: widget.warrantyId == planId),
                const SizedBox(width: 12),
                Expanded(child: Text(label, maxLines: 2, style: NawyText.bodyMd.copyWith(color: c.textPrimary))),
                ?price,
              ]),
            ),
          ),
        );
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Text(l10n.protectPurchase, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
      const SizedBox(height: NawySpace.s8),
      row('pdp.warranty.none', null, l10n.noWarranty, null),
      for (final w in d.warrantyPlans)
        row(
          'pdp.warranty.${w.id}',
          w.id,
          w.durationLabel.isNotEmpty ? '${context.tr(w.name)} · ${context.tr(w.durationLabel)}' : context.tr(w.name),
          MoneyText(w.price, currency: w.currency.isEmpty ? d.listing.currency : w.currency, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
        ),
    ]);
  }

  // --------------------------------------------------------------- overview

  bool get _hasOverview =>
      d.product.highlights.isNotEmpty || d.product.specifications.isNotEmpty || htmlToPlainText(d.product.descriptionHtml.en ?? d.product.descriptionHtml.ar).isNotEmpty;

  Widget _overview(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final desc = htmlToPlainText(context.tr(d.product.descriptionHtml));
    final tabs = <(String, Widget)>[
      if (d.product.highlights.isNotEmpty)
        (
          l10n.highlights,
          Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            for (final h in d.product.highlights)
              Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Icon(LucideIcons.check, size: 18, color: c.iconBrand),
                  const SizedBox(width: 8),
                  Expanded(child: Text(context.tr(h), style: NawyText.bodyMd.copyWith(color: c.textPrimary))),
                ]),
              ),
          ]),
        ),
      if (d.product.specifications.isNotEmpty)
        (
          l10n.specifications,
          Container(
            decoration: BoxDecoration(border: Border.all(color: c.borderDefault), borderRadius: BorderRadius.circular(NawyRadius.lg)),
            clipBehavior: Clip.antiAlias,
            child: Column(children: [
              for (var i = 0; i < d.product.specifications.length; i++)
                Container(
                  color: i.isEven ? c.bgSurfaceAlt : c.bgSurface,
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                  child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    SizedBox(
                      width: 120,
                      child: Text(context.tr(d.product.specifications[i].$1), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                    ),
                    Expanded(child: Text(context.tr(d.product.specifications[i].$2), style: NawyText.bodySm.copyWith(color: c.textPrimary))),
                  ]),
                ),
            ]),
          ),
        ),
      if (desc.isNotEmpty) (l10n.description, Text(desc, style: NawyText.bodyMd.copyWith(color: c.textPrimary))),
    ];
    final tab = _tab.clamp(0, tabs.length - 1);
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Text(l10n.productOverview, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
      const SizedBox(height: NawySpace.s8),
      if (tabs.length > 1) ...[
        NawySegmentedControl(
          id: 'pdp.overview.tabs',
          height: 36,
          labels: [for (final t in tabs) t.$1],
          selectedIndex: tab,
          onChanged: (i) => setState(() => _tab = i),
        ),
        const SizedBox(height: NawySpace.s12),
      ],
      tabs[tab].$2,
    ]);
  }

  // ---------------------------------------------------------- bought together

  Widget _boughtTogether(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final fbt = d.boughtTogether!;
    final chosen = fbt.items.where((i) => _fbt.contains(i.listingId)).toList();
    final total = chosen.fold<num>(0, (a, i) => a + i.price);
    final currency = fbt.currency ?? d.listing.currency;
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Text(l10n.boughtTogether, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
      const SizedBox(height: NawySpace.s12),
      SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(children: [
          for (var i = 0; i < fbt.items.length; i++) ...[
            if (i > 0) Padding(padding: const EdgeInsets.symmetric(horizontal: 6), child: Icon(LucideIcons.plus, size: 16, color: c.iconSecondary)),
            TestId(
              id: 'pdp.fbt.$i',
              child: GestureDetector(
                onTap: () => setState(() {
                  final id = fbt.items[i].listingId;
                  _fbt.contains(id) ? _fbt.remove(id) : _fbt.add(id);
                }),
                child: SizedBox(
                  width: 100,
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Stack(children: [
                      NawyNetworkImage(url: fbt.items[i].imageUrl, width: 100, height: 100, borderRadius: BorderRadius.circular(NawyRadius.md)),
                      PositionedDirectional(
                        top: 6,
                        start: 6,
                        child: IgnorePointer(
                          child: NawyCheckbox(value: _fbt.contains(fbt.items[i].listingId), onChanged: (_) {}),
                        ),
                      ),
                    ]),
                    const SizedBox(height: 4),
                    Text(context.tr(fbt.items[i].name), maxLines: 2, overflow: TextOverflow.ellipsis, style: NawyText.bodySm.copyWith(color: c.textPrimary)),
                    MoneyText(fbt.items[i].price, currency: fbt.items[i].currency, style: NawyText.priceSm.copyWith(color: c.textPrimary)),
                  ]),
                ),
              ),
            ),
          ],
        ]),
      ),
      const SizedBox(height: NawySpace.s12),
      Row(children: [
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(l10n.totalForItems(chosen.length), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
            MoneyText(total, currency: currency, style: NawyText.priceMd.copyWith(color: c.textPrimary)),
          ]),
        ),
        NawyButton(
          id: 'pdp.fbt.add',
          label: l10n.addNToCart(chosen.length),
          style: NawyButtonStyle.secondary,
          size: NawyButtonSize.medium,
          loading: _addingFbt,
          onPressed: chosen.isEmpty ? null : () => _addFbt(chosen),
        ),
      ]),
    ]);
  }

  Future<void> _addFbt(List<BoughtTogetherItem> items) async {
    setState(() => _addingFbt = true);
    final l10n = context.l10n;
    try {
      final r = await ref.read(cartActionsProvider).addAll([for (final i in items) CartLine(listingId: i.listingId, listingType: i.listingType)]);
      if (mounted) {
        await AddedToCartSheet.show(
          context,
          name: Translated.same(l10n.totalForItems(items.length)),
          imageUrl: items.first.imageUrl,
          cartTotal: r.cartTotal,
          currency: r.currency,
        );
      }
    } catch (e) {
      if (mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    }
    if (mounted) setState(() => _addingFbt = false);
  }

  // ---------------------------------------------------------------- reviews

  Widget _reviews(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final r = d.reviews;
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Text(l10n.ratingsReviews, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
      const SizedBox(height: NawySpace.s12),
      RatingBreakdown(average: r.average, count: r.count, breakdown: r.breakdown),
      for (final rv in r.items.take(2)) ...[const SizedBox(height: NawySpace.s16), ReviewTile(review: rv)],
      const SizedBox(height: NawySpace.s16),
      NawyButton(
        id: 'pdp.reviews.all',
        label: l10n.seeAllReviews(r.count),
        style: NawyButtonStyle.secondary,
        size: NawyButtonSize.medium,
        onPressed: d.product.slug == null
            ? null
            : () => context.push('/p/${Uri.encodeComponent(widget.currentId)}/reviews?slug=${Uri.encodeComponent(d.product.slug!)}'),
      ),
    ]);
  }
}

/// Big average + 5→1 bars (Figma "Ratings & reviews").
class RatingBreakdown extends StatelessWidget {
  const RatingBreakdown({super.key, required this.average, required this.count, required this.breakdown});

  final double average;
  final int count;
  final Map<int, double> breakdown;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Row(children: [
      SizedBox(
        width: 90,
        child: Column(children: [
          Text(average.toStringAsFixed(1), style: NawyText.display.copyWith(color: c.textPrimary)),
          Text(context.l10n.ratingsCount(count), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
        ]),
      ),
      const SizedBox(width: NawySpace.s12),
      Expanded(
        child: Column(children: [
          for (var s = 5; s >= 1; s--)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 2),
              child: Row(children: [
                SizedBox(width: 14, child: Text('$s', style: NawyText.bodySm.copyWith(color: c.textSecondary))),
                Expanded(
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(3),
                    child: LinearProgressIndicator(
                      value: ((breakdown[s] ?? 0) / 100).clamp(0.0, 1.0),
                      minHeight: 6,
                      color: c.brandAccent,
                      backgroundColor: c.borderDefault,
                    ),
                  ),
                ),
                SizedBox(
                  width: 40,
                  child: Text('${(breakdown[s] ?? 0).round()}%', textAlign: TextAlign.end, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                ),
              ]),
            ),
        ]),
      ),
    ]);
  }
}

class ReviewTile extends StatelessWidget {
  const ReviewTile({super.key, required this.review});

  final Review review;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final r = review;
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Wrap(crossAxisAlignment: WrapCrossAlignment.center, spacing: 6, children: [
        Text(r.reviewerName ?? '—', style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
        Row(mainAxisSize: MainAxisSize.min, children: [
          Icon(Icons.star_rounded, size: 14, color: c.brandAccent),
          Text(r.rating.toStringAsFixed(1), style: NawyText.bodySmStrong.copyWith(color: c.textPrimary)),
        ]),
        if (r.verified) Text('· ${l10n.verifiedPurchase}', style: NawyText.bodySm.copyWith(color: c.textPositive)),
        if (r.createdAt != null) Text(westernDigits(DateFormat.yMMMd(context.lang).format(r.createdAt!)), style: NawyText.bodySm.copyWith(color: c.textTertiary)),
      ]),
      if (r.title != null && r.title!.isNotEmpty) ...[
        const SizedBox(height: 4),
        Text(r.title!, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
      ],
      if (r.body != null && r.body!.isNotEmpty) ...[
        const SizedBox(height: 4),
        Text(r.body!, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
      ],
      if (r.images.isNotEmpty) ...[
        const SizedBox(height: 8),
        SizedBox(
          height: 64,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            itemCount: r.images.length,
            separatorBuilder: (_, _) => const SizedBox(width: 6),
            itemBuilder: (context, i) => GestureDetector(
              onTap: () => GalleryViewer.open(context, r.images, i),
              child: NawyNetworkImage(url: r.images[i], width: 64, height: 64, fit: BoxFit.cover, borderRadius: BorderRadius.circular(NawyRadius.sm)),
            ),
          ),
        ),
      ],
      if (r.vendorReply != null) ...[
        const SizedBox(height: 8),
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(color: c.bgSurfaceAlt, borderRadius: BorderRadius.circular(NawyRadius.md)),
          child: Text('${l10n.sellerReply}: ${r.vendorReply}', style: NawyText.bodySm.copyWith(color: c.textSecondary)),
        ),
      ],
      if (r.helpfulCount > 0) ...[
        const SizedBox(height: 4),
        Text(l10n.helpfulCount(r.helpfulCount), style: NawyText.bodySm.copyWith(color: c.textTertiary)),
      ],
    ]);
  }
}

/// Dashed rounded box (coupon chips).
class DottedBox extends StatelessWidget {
  const DottedBox({super.key, required this.child, required this.color});

  final Widget child;
  final Color color;

  @override
  Widget build(BuildContext context) => CustomPaint(
        painter: _Dash(color),
        child: Container(
          decoration: BoxDecoration(color: context.colors.brandPrimarySubtle, borderRadius: BorderRadius.circular(NawyRadius.md)),
          child: child,
        ),
      );
}

class _Dash extends CustomPainter {
  _Dash(this.color);
  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = color
      ..style = PaintingStyle.stroke;
    final path = Path()..addRRect(RRect.fromRectAndRadius(Offset.zero & size, const Radius.circular(NawyRadius.md)));
    for (final m in path.computeMetrics()) {
      for (var d = 0.0; d < m.length; d += 7) {
        canvas.drawPath(m.extractPath(d, d + 4), paint);
      }
    }
  }

  @override
  bool shouldRepaint(_Dash old) => old.color != color;
}

class _PdpSkeleton extends StatelessWidget {
  const _PdpSkeleton();

  @override
  Widget build(BuildContext context) => const Shimmer(
        child: Padding(
          padding: EdgeInsets.all(NawySpace.gutter),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            AspectRatio(aspectRatio: 1, child: SkeletonBox(height: double.infinity, radius: NawyRadius.lg)),
            SizedBox(height: 16),
            SkeletonBox(width: 80),
            SizedBox(height: 8),
            SkeletonBox(height: 18),
            SizedBox(height: 6),
            SkeletonBox(width: 200, height: 18),
            SizedBox(height: 16),
            SkeletonBox(width: 140, height: 28),
          ]),
        ),
      );
}
