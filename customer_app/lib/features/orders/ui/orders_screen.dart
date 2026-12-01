import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../checkout/ui/commerce_widgets.dart';
import '../data/order_models.dart';
import '../data/orders_repository.dart';

/// My orders (Figma 12 `21:3536`): status chips, paginated cards with
/// thumbnails, status pill, delivery line and total.
class OrdersScreen extends ConsumerStatefulWidget {
  const OrdersScreen({super.key});

  @override
  ConsumerState<OrdersScreen> createState() => _OrdersScreenState();
}

class _OrdersScreenState extends ConsumerState<OrdersScreen> {
  String? _status;
  final List<Order> _items = [];
  int _page = 0;
  int _last = 1;
  bool _loading = false;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _load(reset: true);
  }

  Future<void> _load({bool reset = false}) async {
    if (reset) {
      _items.clear();
      _page = 0;
      _last = 1;
    }
    final status = _status;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final p = await ref.read(ordersRepositoryProvider).list(status: status, page: _page + 1);
      if (!mounted || status != _status) return;
      setState(() {
        _items.addAll(p.items);
        _page = p.currentPage;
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

  String _chipLabel(AppLocalizations l10n, String? s) => switch (s) {
        null => l10n.ordersAll,
        'placed' => l10n.ordersInProgress,
        'shipped' => l10n.statusShipped,
        'delivered' => l10n.ordersDelivered,
        'cancelled' => l10n.ordersCancelled,
        _ => s,
      };

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;

    Widget body;
    if (_error != null && _items.isEmpty) {
      body = ErrorState(error: _error!, onRetry: () => _load(reset: true));
    } else if (_loading && _items.isEmpty) {
      body = const Center(child: CircularProgressIndicator());
    } else if (_items.isEmpty) {
      body = EmptyState(
        illustration: Illustrations.emptyOrders,
        title: l10n.ordersEmptyTitle,
        body: l10n.ordersEmptyBody,
        ctaLabel: l10n.startShopping,
        ctaId: 'orders.empty.cta',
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
          child: ListView.separated(
            padding: const EdgeInsets.all(NawySpace.gutter),
            itemCount: _items.length + (_page < _last ? 1 : 0),
            separatorBuilder: (_, _) => const SizedBox(height: NawySpace.s12),
            itemBuilder: (context, i) {
              if (i >= _items.length) {
                return const Padding(padding: EdgeInsets.all(NawySpace.s16), child: Center(child: CircularProgressIndicator()));
              }
              return OrderCard(order: _items[i]);
            },
          ),
        ),
      );
    }

    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(
        backgroundColor: c.bgSurface,
        leading: BackButton(onPressed: () => context.canPop() ? context.pop() : context.go(Routes.account)),
        title: Text(l10n.ordersTitle, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
      ),
      body: Column(children: [
        Container(
          color: c.bgSurface,
          height: 56,
          child: ListView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.fromLTRB(NawySpace.gutter, 8, NawySpace.gutter, 12),
            children: [
              for (final s in orderStatusFilters)
                Padding(
                  padding: const EdgeInsetsDirectional.only(end: 8),
                  child: NawyChip(
                    id: 'orders.filter.${s ?? 'all'}',
                    label: _chipLabel(l10n, s),
                    type: NawyChipType.choice,
                    selected: _status == s,
                    onTap: () {
                      if (_status == s) return;
                      setState(() => _status = s);
                      _load(reset: true);
                    },
                  ),
                ),
              NawyChip(id: 'orders.filter.returns', label: l10n.ordersReturns, type: NawyChipType.choice, onTap: () => context.push(Routes.returns)),
            ],
          ),
        ),
        Expanded(child: body),
      ]),
    );
  }
}

class OrderCard extends StatelessWidget {
  const OrderCard({super.key, required this.order});
  final Order order;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final o = order;
    final String footer;
    Color footerColor = c.textPrimary;
    if (o.status == 'cancelled') {
      footer = l10n.ordersCancelledByYou;
      footerColor = c.statusError;
    } else if (o.deliveredAt != null) {
      footer = l10n.ordersDeliveredOn(shortDate(context, o.deliveredAt!, weekday: false));
    } else if (o.estimatedDate != null) {
      footer = l10n.ordersArriving(shortDate(context, o.estimatedDate!));
    } else {
      footer = statusLabel(l10n, o.status, serverLabel: context.tr(o.statusLabel));
    }
    return TestId(
      id: 'orders.item.${o.number}',
      child: InkWell(
        onTap: () => context.push(Routes.order(o.number)),
        borderRadius: BorderRadius.circular(NawyRadius.xl),
        child: SurfaceCard(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(o.number, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                  if (o.placedAt != null)
                    Text(l10n.ordersPlacedOn(shortDate(context, o.placedAt!, weekday: false, year: true)),
                        style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                ]),
              ),
              StatusPill(status: o.status, label: statusLabel(l10n, o.status, serverLabel: context.tr(o.statusLabel))),
            ]),
            const SizedBox(height: NawySpace.s12),
            Wrap(spacing: NawySpace.s8, runSpacing: NawySpace.s8, children: [for (final i in o.items.take(4)) ThumbImage(url: i.imageUrl)]),
            const SizedBox(height: NawySpace.s12),
            Row(children: [
              Expanded(child: Text(footer, style: NawyText.bodySm.copyWith(color: footerColor))),
              MoneyText(o.total, currency: o.currency, keepFraction: true, style: NawyText.priceSm.copyWith(color: c.textPrimary)),
            ]),
          ]),
        ),
      ),
    );
  }
}
