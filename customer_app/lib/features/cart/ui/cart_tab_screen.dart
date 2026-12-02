import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/models/product_summary.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../auth/providers/auth_controller.dart';
import '../../checkout/data/price_breakdown.dart';
import '../../checkout/ui/commerce_widgets.dart';
import '../../product/ui/pdp_promos.dart';
import '../../product/ui/shop_product_card.dart';
import '../data/cart_models.dart';
import '../providers/cart_controller.dart';
import 'cart_item_tile.dart';
import 'cart_sheets.dart';
import 'deliver_to.dart';

/// Cart tab (Figma 08 `19:2549`, empty 08b `19:3086`, AR `25:6013`):
/// lines grouped by shipping method, coupon & offers, wallet credit, summary,
/// recommendations, sticky total + Checkout. Guests are sent to login and
/// come back to checkout (their guest cart is merged on login).
class CartTabScreen extends ConsumerStatefulWidget {
  const CartTabScreen({super.key});

  @override
  ConsumerState<CartTabScreen> createState() => _CartTabScreenState();
}

class _CartTabScreenState extends ConsumerState<CartTabScreen> {
  final Set<String> _busy = {};

  CartController get _ctl => ref.read(cartProvider.notifier);

  Future<void> _run(String key, Future<void> Function() op, {String? success}) async {
    final l10n = context.l10n;
    setState(() => _busy.add(key));
    try {
      await op();
      if (mounted && success != null) NawyToast.show(context, success, type: ToastType.success);
    } catch (e) {
      if (mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    } finally {
      if (mounted) setState(() => _busy.remove(key));
    }
  }

  Future<void> _remove(CartItem item) async {
    final l10n = context.l10n;
    await _run(item.id, () => _ctl.remove(item));
    if (!mounted) return;
    NawyToast.show(context, l10n.cartRemoved, actionLabel: l10n.cartUndo, onAction: () => _run('undo', () => _ctl.restore(item)));
  }

  void _checkout(Cart cart) {
    final l10n = context.l10n;
    if (cart.hasBlockingIssue) {
      NawyToast.show(context, l10n.cartOutOfStock, type: ToastType.error);
      return;
    }
    final loggedIn = ref.read(authProvider).isLoggedIn;
    if (!loggedIn) {
      NawyBottomSheet.show<void>(
        context,
        id: 'cart.login.sheet',
        title: l10n.cartLoginToCheckout,
        child: Padding(
          padding: EdgeInsets.zero,
          child: Text(l10n.cartLoginBody, style: NawyText.bodyMd.copyWith(color: context.colors.textSecondary)),
        ),
        footer: NawyButton(
          id: 'cart.login',
          label: l10n.logIn,
          expand: true,
          onPressed: () {
            Navigator.of(context, rootNavigator: true).pop();
            context.push(Routes.login(from: Routes.checkout));
          },
        ),
      );
      return;
    }
    context.push(Routes.checkout);
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final async = ref.watch(cartProvider);
    ref.watch(cartUpsellTrackerProvider); // reports Nawy Options adds (M1-01)
    final cart = async.value;

    Widget body;
    if (cart == null && async.hasError) {
      body = ErrorState(error: async.error!, onRetry: () => ref.invalidate(cartProvider));
    } else if (cart == null) {
      body = const Center(child: CircularProgressIndicator());
    } else if (cart.isEmpty) {
      body = _EmptyCart(onRefresh: _ctl.refresh);
    } else {
      body = RefreshIndicator(
        color: c.brandPrimary,
        onRefresh: _ctl.refresh,
        child: ListView(
          key: const PageStorageKey('cart.list'),
          padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s12, NawySpace.gutter, NawySpace.s24),
          children: [
            if (cart.banner != null) ...[
              PlacementBannerView(banner: cart.banner!, id: 'cart.banner'),
              const SizedBox(height: NawySpace.s12),
            ],
            if (cart.expiresAt != null && cart.expiresAt!.difference(DateTime.now()).inDays < 3)
              _InfoStrip(id: 'cart.expiry', icon: LucideIcons.clock, text: l10n.cartExpires(shortDate(context, cart.expiresAt!))),
            if (cart.offers.isNotEmpty && cart.coupon == null) ...[
              _OffersStrip(cart: cart, onApply: (code) => _run('coupon', () => _ctl.applyCoupon(code), success: l10n.cartCouponApplied(code))),
              const SizedBox(height: NawySpace.s12),
            ],
            for (final (i, g) in cart.displayGroups.indexed) ...[
              _GroupCard(
                index: i,
                group: g,
                cart: cart,
                busy: _busy,
                onQuantity: (item, q) => _run(item.id, () => _ctl.setQuantity(item, q)),
                onRemove: _remove,
                onWarranty: (item) => showWarrantySheet(context, ref, cart, item),
              ),
              const SizedBox(height: NawySpace.s12),
            ],
            _CouponCard(cart: cart, busy: _busy.contains('coupon'), run: _run),
            if (ref.watch(authProvider).isLoggedIn && (cart.wallet?.balance ?? 0) > 0) ...[
              const SizedBox(height: NawySpace.s12),
              SurfaceCard(
                id: 'cart.wallet',
                padding: const EdgeInsets.symmetric(horizontal: NawySpace.s16, vertical: NawySpace.s8),
                child: Row(children: [
                  Icon(LucideIcons.wallet, color: c.iconBrand),
                  const SizedBox(width: NawySpace.s12),
                  Expanded(
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Text(l10n.cartUseWallet, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                      Text(l10n.cartWalletBalance(moneyStr(context, cart.wallet!.balance, cart.currency)),
                          style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                    ]),
                  ),
                  NawySwitch(
                    id: 'cart.wallet.toggle',
                    value: (cart.summary.walletToUse ?? 0) > 0,
                    onChanged: _busy.contains('wallet') ? null : (v) => _run('wallet', () => _ctl.useWallet(v)),
                  ),
                ]),
              ),
            ],
            if (cart.installments.isNotEmpty) ...[
              const SizedBox(height: NawySpace.s12),
              _InfoStrip(id: 'cart.installments', icon: LucideIcons.calendarClock, text: l10n.cartInstallments),
            ],
            const SizedBox(height: NawySpace.s12),
            PriceBreakdownCard(
              id: 'cart.summary',
              title: l10n.cartOrderSummary,
              itemCount: cart.itemCount,
              breakdown: _breakdown(cart),
            ),
            const SizedBox(height: NawySpace.s16),
            _Recommendations(title: l10n.cartYouMightLike, exclude: {for (final i in cart.items) i.listingId}),
          ],
        ),
      );
    }

    final showBar = cart != null && !cart.isEmpty;
    final b = cart == null ? null : _breakdown(cart);
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(
        backgroundColor: c.bgSurface,
        // Signed in with a non-empty cart: "Deliver to" row (Figma 08, PLAN §10).
        // Guest / empty cart: "Cart · N items" as before.
        title: ref.watch(authProvider).isLoggedIn && cart != null && !cart.isEmpty
            ? const DeliverToRow()
            : Text.rich(TextSpan(children: [
                TextSpan(text: l10n.cartTitle, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
                if (cart != null && !cart.isEmpty)
                  TextSpan(text: '  ${l10n.cartItemsCount(cart.itemCount)}', style: NawyText.bodySm.copyWith(color: c.textTertiary)),
              ])),
        actions: [
          if (showBar)
            IconButton(
              tooltip: l10n.cartClear,
              icon: const Icon(LucideIcons.trash2),
              onPressed: () => _confirmClear(),
            ),
        ],
      ),
      body: body,
      bottomNavigationBar: showBar
          ? StickyActionBar(
              id: 'cart.checkout',
              safeArea: false,
              label: l10n.cartCheckout,
              total: b!.total,
              currency: cart.currency,
              subline: b.savings > 0 ? l10n.cartSaved(moneyStr(context, b.savings, cart.currency)) : null,
              onPressed: () => _checkout(cart),
            )
          : null,
    );
  }

  PriceBreakdown _breakdown(Cart cart) {
    final s = cart.summary;
    return PriceBreakdown.fromCartSummary({
      'subtotal': s.subtotal,
      'estimated_shipping': s.shipping,
      'estimated_tax': s.tax,
      'warranty_total': s.warranty,
      'discount': s.discount,
      'wallet_amount_to_use': s.walletToUse,
      'estimated_total': s.total,
    }, couponCode: cart.coupon?.code, currency: cart.currency);
  }

  Future<void> _confirmClear() async {
    final l10n = context.l10n;
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        content: Text(l10n.cartClearConfirm),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.cancel)),
          TestId(id: 'cart.clear.confirm', child: TextButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l10n.cartClear))),
        ],
      ),
    );
    if (ok == true) {
      await _run('clear', () async {
        await _ctl.clear();
      });
    }
  }
}

class _InfoStrip extends StatelessWidget {
  const _InfoStrip({required this.icon, required this.text, this.id});
  final IconData icon;
  final String text;
  final String? id;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Padding(
      padding: const EdgeInsets.only(bottom: NawySpace.s12),
      child: SurfaceCard(
        id: id,
        color: c.brandPrimarySubtle,
        padding: const EdgeInsets.symmetric(horizontal: NawySpace.s16, vertical: NawySpace.s12),
        child: Row(children: [
          Icon(icon, size: NawySize.iconMd, color: c.iconBrand),
          const SizedBox(width: NawySpace.s8),
          Expanded(child: Text(text, style: NawyText.bodyMd.copyWith(color: c.textPrimary))),
        ]),
      ),
    );
  }
}

/// "Extra 10% off with code …" strip (Figma 08 top): offer chips that apply the code.
class _OffersStrip extends StatelessWidget {
  const _OffersStrip({required this.cart, required this.onApply});
  final Cart cart;
  final ValueChanged<String> onApply;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return SurfaceCard(
      id: 'cart.offers',
      color: c.brandAccentSubtle,
      padding: const EdgeInsets.all(NawySpace.s12),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          Icon(LucideIcons.tag, size: NawySize.iconMd, color: c.iconBrand),
          const SizedBox(width: NawySpace.s8),
          Text(l10n.cartOffersAvailable, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
        ]),
        const SizedBox(height: NawySpace.s8),
        for (final o in cart.offers)
          Padding(
            padding: const EdgeInsets.only(top: NawySpace.s4),
            child: TestId(
              id: 'cart.offer.${o.code}',
              child: InkWell(
                onTap: () => onApply(o.code),
                child: Row(children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: NawySpace.s8, vertical: NawySpace.s2),
                    decoration: BoxDecoration(
                      color: c.bgSurface,
                      borderRadius: BorderRadius.circular(NawyRadius.xs),
                      border: Border.all(color: c.brandPrimary),
                    ),
                    child: Text(o.code, style: NawyText.labelSm.copyWith(color: c.textBrand)),
                  ),
                  const SizedBox(width: NawySpace.s8),
                  Expanded(
                    child: Text(context.tr(o.title), maxLines: 2, overflow: TextOverflow.ellipsis, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                  ),
                  if (o.saving != null && o.saving! > 0)
                    Text(l10n.cartOfferSave(moneyStr(context, o.saving, cart.currency)),
                        style: NawyText.bodySmStrong.copyWith(color: c.textPositive)),
                ]),
              ),
            ),
          ),
      ]),
    );
  }
}

/// A shipping group (Figma "Shipping group · Nawy Now" / "· Standard").
class _GroupCard extends StatelessWidget {
  const _GroupCard({
    required this.index,
    required this.group,
    required this.cart,
    required this.busy,
    required this.onQuantity,
    required this.onRemove,
    required this.onWarranty,
  });

  final int index;
  final ShippingGroup group;
  final Cart cart;
  final Set<String> busy;
  final void Function(CartItem, int) onQuantity;
  final ValueChanged<CartItem> onRemove;
  final ValueChanged<CartItem> onWarranty;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final items = [for (final id in group.itemIds) ?cart.item(id)];
    if (items.isEmpty) return const SizedBox.shrink();
    final express = group.isExpress;
    final methodName = group.badge.isNotEmpty ? context.tr(group.badge) : (group.methodName ?? l10n.cartShipmentStandard);
    final header = Padding(
      padding: const EdgeInsets.symmetric(horizontal: NawySpace.s12, vertical: NawySpace.s8),
      child: Row(children: [
        if (express)
          DeliveryTag(dayLabel: group.estimatedDate == null ? null : shortDate(context, group.estimatedDate!, weekday: true))
        else ...[
          Icon(LucideIcons.truck, size: NawySize.iconSm, color: c.iconSecondary),
          const SizedBox(width: NawySpace.s6),
          Flexible(
            child: Text(
              [methodName, if (group.vendorName != null) l10n.cartSoldBy(group.vendorName!)].join(' · '),
              overflow: TextOverflow.ellipsis,
              style: NawyText.bodySm.copyWith(color: c.textSecondary),
            ),
          ),
        ],
        const SizedBox(width: NawySpace.s8),
        Text(l10n.cartItemsCount(items.fold(0, (s, i) => s + i.quantity)), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
      ]),
    );
    final inner = Container(
      padding: const EdgeInsets.all(NawySpace.s12),
      decoration: BoxDecoration(
        color: c.bgSurface,
        borderRadius: BorderRadius.circular(NawyRadius.xl),
        border: express ? Border.all(color: c.brandAccent) : null,
      ),
      child: Column(children: [
        for (final (i, item) in items.indexed) ...[
          if (i > 0) const Padding(padding: EdgeInsets.symmetric(vertical: NawySpace.s16), child: Divider(height: 1)),
          CartItemTile(
            item: item,
            currency: cart.currency,
            busy: busy.contains(item.id),
            onTap: () => context.push(Routes.product(item.pdpId)),
            onQuantity: (q) => onQuantity(item, q),
            onRemove: () => onRemove(item),
            onWarranty: (cart.warrantyPlans[item.id]?.isNotEmpty ?? false) ? () => onWarranty(item) : null,
          ),
          if (group.estimatedDate != null && !express)
            Align(
              alignment: AlignmentDirectional.centerStart,
              child: Padding(
                padding: const EdgeInsetsDirectional.only(start: 108, top: NawySpace.s6),
                child: Text(l10n.cartGetIt(shortDate(context, group.estimatedDate!)), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
              ),
            ),
        ],
      ]),
    );
    return TestId(
      id: 'cart.group.$index',
      child: Container(
        decoration: BoxDecoration(
          color: express ? c.brandAccentSubtle : c.bgSurface,
          borderRadius: BorderRadius.circular(NawyRadius.xl),
        ),
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          header,
          inner,
          if (group.isFree)
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: NawySpace.s12, vertical: NawySpace.s8),
              child: Row(children: [
                Icon(LucideIcons.truck, size: NawySize.iconSm, color: c.textPositive),
                const SizedBox(width: NawySpace.s6),
                Text(l10n.cartGroupFreeDelivery, style: NawyText.bodySm.copyWith(color: c.textPositive)),
              ]),
            ),
        ]),
      ),
    );
  }
}

class _CouponCard extends ConsumerWidget {
  const _CouponCard({required this.cart, required this.busy, required this.run});
  final Cart cart;
  final bool busy;
  final Future<void> Function(String key, Future<void> Function() op, {String? success}) run;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final applied = cart.coupon;
    return SurfaceCard(
      id: 'cart.coupon',
      padding: const EdgeInsets.symmetric(horizontal: NawySpace.s16, vertical: NawySpace.s12),
      child: Row(children: [
        Icon(LucideIcons.ticketPercent, color: c.iconBrand),
        const SizedBox(width: NawySpace.s12),
        Expanded(
          child: applied == null
              ? InkWell(
                  onTap: () => showCouponSheet(context, ref, cart),
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text(l10n.cartCouponTitle, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                    Text(l10n.cartCouponHint, style: NawyText.bodySm.copyWith(color: c.textTertiary)),
                  ]),
                )
              : Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(l10n.cartCouponApplied(applied.code), style: NawyText.bodyMdStrong.copyWith(color: c.textPositive)),
                  if (applied.description != null)
                    Text(applied.description!, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                ]),
        ),
        if (applied == null)
          Icon(LucideIcons.chevronRightDir, size: NawySize.iconMd, color: c.iconSecondary)
        else
          TestId(
            id: 'cart.coupon.remove',
            child: TextButton(
              onPressed: busy ? null : () => run('coupon', ref.read(cartProvider.notifier).removeCoupon, success: l10n.cartCouponRemoved),
              child: Text(l10n.cartCouponRemove),
            ),
          ),
      ]),
    );
  }
}

class _Recommendations extends ConsumerWidget {
  const _Recommendations({required this.title, this.exclude = const {}});
  final String title;
  final Set<String> exclude;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final sections = ref.watch(cartRecommendationsProvider).value ?? const [];
    // Nawy Options are an upsell for a filled cart only (storefront M1-01).
    final hasItems = exclude.isNotEmpty;
    return Column(children: [
      for (final (i, s) in sections.indexed)
        Builder(builder: (context) {
          if (s.isNawyOptions && !hasItems) return const SizedBox.shrink();
          final products = <ProductSummary>[for (final p in s.products) if (!exclude.contains(p.listingId)) p];
          if (products.isEmpty) return const SizedBox.shrink();
          if (s.isNawyOptions) ref.read(cartUpsellTrackerProvider).shown(products.map((p) => p.listingId));
          final heading = s.title.isNotEmpty ? context.tr(s.title) : title;
          final subtitle = context.tr(s.subtitle);
          return Padding(
            padding: const EdgeInsets.only(bottom: NawySpace.s16),
            child: SurfaceCard(
              id: s.isNawyOptions ? 'cart.upsell' : null,
              border: s.isNawyOptions ? c.borderSelected : null,
              padding: const EdgeInsets.symmetric(vertical: NawySpace.s12),
              child: ProductRail(
                id: 'cart.reco.$i',
                title: heading,
                products: products,
                header: !s.isNawyOptions
                    ? null
                    : Padding(
                        padding: const EdgeInsets.fromLTRB(NawySpace.gutter, 0, NawySpace.gutter, NawySpace.s12),
                        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: NawySpace.s8, vertical: 2),
                            decoration: BoxDecoration(color: c.brandPrimary, borderRadius: BorderRadius.circular(NawyRadius.full)),
                            child: Row(mainAxisSize: MainAxisSize.min, children: [
                              BoltIcon(size: 11, color: c.textOnBrand),
                              const SizedBox(width: 2),
                              Text(context.l10n.cartNawyOptionsLabel, style: NawyText.labelSm.copyWith(color: c.textOnBrand)),
                            ]),
                          ),
                          const SizedBox(width: NawySpace.s8),
                          Expanded(
                            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                              Text(heading, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                              if (subtitle.isNotEmpty) Text(subtitle, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                            ]),
                          ),
                        ]),
                      ),
              ),
            ),
          );
        }),
    ]);
  }
}

/// Empty cart (Figma 08b): illustration, title, CTA, then a bestsellers rail.
class _EmptyCart extends StatelessWidget {
  const _EmptyCart({required this.onRefresh});
  final Future<void> Function() onRefresh;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return RefreshIndicator(
      onRefresh: onRefresh,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s16, NawySpace.gutter, NawySpace.s24),
        children: [
          TestId(
            id: 'cart.empty',
            child: EmptyState(
              illustration: Illustrations.emptyCart,
              title: l10n.cartEmptyTitle,
              body: l10n.cartEmptyBody,
              ctaLabel: l10n.startShopping,
              ctaId: 'cart.empty.cta',
              onCta: () => context.go(Routes.home),
            ),
          ),
          _Recommendations(title: l10n.cartBestsellers),
        ],
      ),
    );
  }
}
