import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../cart/data/cart_models.dart';
import '../../cart/providers/cart_controller.dart';
import '../data/checkout_models.dart';
import '../data/checkout_repository.dart';
import '../providers/checkout_controller.dart';
import 'checkout_address_screen.dart';
import 'commerce_widgets.dart';

/// Delivery options valid for a listing (its PDP `delivery_options`).
final deliveryOptionsProvider = FutureProvider.family<List<ShippingOption>, String>(
  (ref, listingId) => ref.watch(checkoutRepositoryProvider).deliveryOptions(listingId),
);

/// Options every item of [g] supports (intersection by method id).
List<ShippingOption> groupOptions(List<List<ShippingOption>> perItem) {
  if (perItem.isEmpty) return const [];
  var ids = perItem.first.map((o) => o.id).toSet();
  for (final l in perItem.skip(1)) {
    ids = ids.intersection(l.map((o) => o.id).toSet());
  }
  return [for (final o in perItem.first) if (ids.contains(o.id)) o];
}

/// Step 2 — shipping (Figma 09c `19:3614`): one card per shipment with its
/// thumbnails and radio delivery options, then delivery instructions.
/// Selecting a method writes it to each line (`PUT /cart/items/{id}`), which
/// is how the API groups shipments.
class CheckoutShippingScreen extends ConsumerStatefulWidget {
  const CheckoutShippingScreen({super.key});

  @override
  ConsumerState<CheckoutShippingScreen> createState() => _CheckoutShippingScreenState();
}

class _CheckoutShippingScreenState extends ConsumerState<CheckoutShippingScreen> {
  bool _saving = false;

  Future<void> _select(Cart cart, ShippingGroup g, ShippingOption o) async {
    if (o.id == g.methodId) return;
    final l10n = context.l10n;
    setState(() => _saving = true);
    try {
      final ctl = ref.read(cartProvider.notifier);
      for (final id in g.itemIds) {
        final item = cart.item(id);
        if (item != null) await ctl.setShipping(item, o.id);
      }
    } catch (e) {
      if (mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final cart = ref.watch(cartProvider).value;
    final st = ref.watch(checkoutProvider);
    final groups = cart?.displayGroups ?? const <ShippingGroup>[];
    final instructions = [('get_items_together', l10n.deliveryTogether), ('leave_at_door', l10n.deliveryLeaveAtDoor)];

    return CheckoutScaffold(
      step: 1,
      body: cart == null
          ? const Center(child: CircularProgressIndicator())
          : ListView(
              padding: const EdgeInsets.all(NawySpace.gutter),
              children: [
                for (final (i, g) in groups.indexed) ...[
                  _ShipmentCard(
                    index: i,
                    total: groups.length,
                    group: g,
                    cart: cart,
                    enabled: !_saving,
                    onSelect: (o) => _select(cart, g, o),
                  ),
                  const SizedBox(height: NawySpace.s12),
                ],
                SurfaceCard(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text(l10n.checkoutDeliveryInstructions, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                    const SizedBox(height: NawySpace.s12),
                    Wrap(spacing: NawySpace.s8, runSpacing: NawySpace.s8, children: [
                      for (final (key, label) in instructions)
                        NawyChip(
                          id: 'checkout.instruction.$key',
                          label: label,
                          type: NawyChipType.choice,
                          selected: st.deliveryInstruction == key,
                          onTap: () => ref.read(checkoutProvider.notifier).setInstruction(key),
                        ),
                    ]),
                  ]),
                ),
              ],
            ),
      bar: StickyActionBar(
        id: 'checkout.shipping.continue',
        label: l10n.checkoutContinuePayment,
        loading: _saving,
        onPressed: cart == null || cart.isEmpty ? null : () => context.push(Routes.checkoutPayment),
      ),
    );
  }
}

class _ShipmentCard extends ConsumerWidget {
  const _ShipmentCard({required this.index, required this.total, required this.group, required this.cart, required this.enabled, required this.onSelect});

  final int index;
  final int total;
  final ShippingGroup group;
  final Cart cart;
  final bool enabled;
  final ValueChanged<ShippingOption> onSelect;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final items = [for (final id in group.itemIds) ?cart.item(id)];
    final perItem = [for (final i in items) ref.watch(deliveryOptionsProvider(i.listingId))];
    final loading = perItem.any((a) => a.isLoading && !a.hasValue);
    final options = groupOptions([for (final a in perItem) a.value ?? const <ShippingOption>[]]);
    final qty = items.fold(0, (s, i) => s + i.quantity);
    final title = [
      l10n.checkoutShipmentOf(index + 1, total),
      group.vendorName != null ? l10n.cartSoldBy(group.vendorName!) : l10n.checkoutShipmentItems(qty),
    ].join(' · ');

    Widget optionTile(ShippingOption? o) {
      final selected = o == null || o.id == group.methodId || (group.methodId == null && o.isPrimary);
      final name = o == null ? (group.methodName ?? l10n.checkoutOnlyOption) : (o.badge.isNotEmpty ? context.tr(o.badge) : context.tr(o.name));
      final date = o?.date ?? group.estimatedDate;
      final free = o == null ? true : (o.isFree || o.fee == 0);
      return Padding(
        padding: const EdgeInsets.only(top: NawySpace.s8),
        child: TestId(
          id: 'checkout.shipment.$index.${o?.id ?? 'default'}',
          child: InkWell(
            onTap: o == null || !enabled ? null : () => onSelect(o),
            borderRadius: BorderRadius.circular(NawyRadius.lg),
            child: Container(
              padding: const EdgeInsets.all(NawySpace.s12),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(NawyRadius.lg),
                border: Border.all(color: selected ? c.borderSelected : c.borderDefault, width: selected ? 1.5 : 1),
              ),
              child: Row(children: [
                NawyRadio(selected: selected),
                const SizedBox(width: NawySpace.s12),
                Expanded(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    if (o?.isExpress ?? false)
                      DeliveryTag(dayLabel: date == null ? null : shortDate(context, date, weekday: true))
                    else
                      Text(name, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                    if (date != null)
                      Text(l10n.checkoutDeliveredBy(shortDate(context, date)), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                  ]),
                ),
                free
                    ? Text(l10n.free, style: NawyText.bodyMdStrong.copyWith(color: c.textPositive))
                    : MoneyText(o.fee, currency: cart.currency, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
              ]),
            ),
          ),
        ),
      );
    }

    return SurfaceCard(
      id: 'checkout.shipment.$index',
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text(title, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
        const SizedBox(height: NawySpace.s8),
        Wrap(spacing: NawySpace.s8, children: [for (final i in items) ThumbImage(url: i.imageUrl)]),
        const SizedBox(height: NawySpace.s4),
        if (loading)
          const Padding(padding: EdgeInsets.all(NawySpace.s12), child: Center(child: CircularProgressIndicator()))
        else if (options.isEmpty)
          optionTile(null)
        else
          for (final o in options) optionTile(o),
      ]),
    );
  }
}
