import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../cart/data/cart_actions.dart';
import '../../product/ui/product_actions.dart';
import '../../product/ui/shop_product_card.dart';
import '../data/wishlist_repository.dart';

/// Wishlist (Figma 13 `21:3995`): list chips (+ New list), 2-column grid with
/// filled hearts (remove) and + (move to cart = add, then remove from the list).
/// JWT only — the route is behind the login redirect. Writes are verified
/// against the local backend only (PLAN §8).
class WishlistScreen extends ConsumerStatefulWidget {
  const WishlistScreen({super.key});

  @override
  ConsumerState<WishlistScreen> createState() => _WishlistScreenState();
}

class _WishlistScreenState extends ConsumerState<WishlistScreen> {
  String? _groupId;
  final List<WishlistEntry> _items = [];
  int _page = 0;
  int _last = 1;
  bool _loading = false;
  Object? _error;

  Future<void> _load({bool reset = false}) async {
    final gid = _groupId;
    if (gid == null) return;
    if (reset) {
      _items.clear();
      _page = 0;
      _last = 1;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final p = await ref.read(wishlistRepositoryProvider).group(gid, page: _page + 1);
      if (!mounted || gid != _groupId) return;
      setState(() {
        _items.addAll(p.items);
        _page = p.page;
        _last = p.lastPage;
        _loading = false;
      });
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = e;
          _loading = false;
        });
      }
    }
  }

  void _select(String id) {
    if (id == _groupId) return;
    setState(() => _groupId = id);
    _load(reset: true);
  }

  Future<void> _remove(WishlistEntry e, {bool moved = false}) async {
    final l10n = context.l10n;
    final i = _items.indexOf(e);
    setState(() => _items.remove(e));
    ref.read(wishlistOverridesProvider.notifier).set(e.product.listingId, false);
    try {
      await ref.read(wishlistRepositoryProvider).removeItem(e.itemId);
      ref.invalidate(wishlistGroupsProvider);
      if (mounted && !moved) NawyToast.show(context, l10n.wishlistRemoved, type: ToastType.success);
    } catch (err) {
      if (!mounted) return;
      setState(() => _items.insert(i.clamp(0, _items.length), e));
      ref.read(wishlistOverridesProvider.notifier).set(e.product.listingId, true);
      NawyToast.show(context, apiErrorText(l10n, err), type: ToastType.error);
    }
  }

  Future<void> _moveToCart(WishlistEntry e) async {
    final ok = await ProductActions.addToCart(
      context,
      ref,
      CartLine(listingId: e.product.listingId, listingType: e.product.listingType),
      fallbackName: e.product.name,
      fallbackImage: e.product.imageUrl,
    );
    if (ok && mounted) {
      await _remove(e, moved: true);
      if (mounted) NawyToast.show(context, context.l10n.movedToCart, type: ToastType.success);
    }
  }

  Future<void> _newList() async {
    final l10n = context.l10n;
    final ctrl = TextEditingController();
    final name = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.newList),
        content: TestId(
          id: 'wishlist.newlist.name',
          child: TextField(controller: ctrl, autofocus: true, decoration: InputDecoration(hintText: l10n.listName)),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: Text(l10n.cancel)),
          TestId(
            id: 'wishlist.newlist.create',
            child: TextButton(onPressed: () => Navigator.pop(ctx, ctrl.text.trim()), child: Text(l10n.create)),
          ),
        ],
      ),
    );
    if (name == null || name.isEmpty) return;
    try {
      await ref.read(wishlistRepositoryProvider).createGroup(name);
      ref.invalidate(wishlistGroupsProvider);
    } catch (e) {
      if (mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final groups = ref.watch(wishlistGroupsProvider);
    ref.listen(wishlistGroupsProvider, (_, next) {
      final list = next.value;
      if (list != null && list.isNotEmpty && (_groupId == null || !list.any((g) => g.id == _groupId))) {
        _select((list.firstWhere((g) => g.isDefault, orElse: () => list.first)).id);
      }
    });
    final list = groups.value;
    if (_groupId == null && list != null && list.isNotEmpty) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted && _groupId == null) _select((list.firstWhere((g) => g.isDefault, orElse: () => list.first)).id);
      });
    }

    Widget body;
    if (groups.hasError && list == null) {
      body = ErrorState(error: groups.error!, onRetry: () => ref.invalidate(wishlistGroupsProvider));
    } else if (list == null || (_loading && _items.isEmpty) || (_groupId == null && list.isNotEmpty)) {
      body = const Center(child: CircularProgressIndicator());
    } else if (_error != null && _items.isEmpty) {
      body = ErrorState(error: _error!, onRetry: () => _load(reset: true));
    } else if (_items.isEmpty) {
      body = EmptyState(
        illustration: Illustrations.emptyWishlist,
        title: l10n.wishlistEmptyTitle,
        body: l10n.wishlistEmptyBody,
        ctaLabel: l10n.startShopping,
        ctaId: 'wishlist.empty.cta',
        onCta: () => context.go(Routes.home),
      );
    } else {
      body = NotificationListener<ScrollNotification>(
        onNotification: (n) {
          if (n.metrics.extentAfter < 400 && _page < _last && !_loading) _load();
          return false;
        },
        child: RefreshIndicator(
          color: c.brandPrimary,
          onRefresh: () => _load(reset: true),
          child: CustomScrollView(slivers: [
            const SliverToBoxAdapter(child: SizedBox(height: NawySpace.s12)),
            ProductGridSliver(
              products: [for (final e in _items) e.product],
              cardBuilder: (context, p) {
                final e = _items.firstWhere((x) => x.product.listingId == p.listingId);
                return ProductCard(
                  product: p,
                  width: double.infinity,
                  wishlisted: true,
                  onTap: () => ProductActions.open(context, ref, p),
                  onWishlistToggle: () => _remove(e),
                  onQuickAdd: () => _moveToCart(e),
                );
              },
            ),
            const SliverToBoxAdapter(child: SizedBox(height: NawySpace.s24)),
          ]),
        ),
      );
    }

    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(
        backgroundColor: c.bgSurface,
        leading: BackButton(onPressed: () => context.canPop() ? context.pop() : context.go(Routes.account)),
        title: Text(l10n.wishlistTitle, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
        actions: [
          IconButton(tooltip: l10n.searchHint, icon: const Icon(LucideIcons.search), onPressed: () => context.push(Routes.search())),
        ],
      ),
      body: Column(children: [
        if (list != null && list.isNotEmpty)
          Container(
            color: c.bgSurface,
            height: 56,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.fromLTRB(NawySpace.gutter, 8, NawySpace.gutter, 12),
              children: [
                for (final g in list)
                  Padding(
                    padding: const EdgeInsetsDirectional.only(end: 8),
                    child: NawyChip(
                      id: 'wishlist.group.${g.id}',
                      label: g.isDefault ? l10n.allItems(g.itemsCount) : '${g.name} (${g.itemsCount})',
                      type: NawyChipType.choice,
                      selected: g.id == _groupId,
                      onTap: () => _select(g.id),
                    ),
                  ),
                NawyChip(id: 'wishlist.newlist', label: '+ ${l10n.newList}', type: NawyChipType.choice, onTap: _newList),
              ],
            ),
          ),
        Expanded(child: body),
      ]),
    );
  }
}
