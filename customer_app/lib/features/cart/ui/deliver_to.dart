import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../checkout/data/checkout_models.dart';
import '../../checkout/data/checkout_repository.dart';
import '../../checkout/providers/checkout_controller.dart';

/// The address the cart delivers to: the one chosen for checkout, else the
/// default, else the first. Shared with checkout via [checkoutProvider].
Address? deliveryAddress(List<Address>? list, int? chosenId) {
  if (list == null || list.isEmpty) return null;
  return list.where((a) => a.id == chosenId).firstOrNull ?? list.where((a) => a.isDefault).firstOrNull ?? list.first;
}

/// Address title: the saved label, except that the default type names
/// ("Home"/"المنزل"…, stored in the language they were created in) follow the
/// app language.
String addressLabel(AppLocalizations l10n, Address a) {
  String typeName(AppLocalizations t) => switch (a.addressType) {
        'work' => t.addressTypeWork,
        'home' => t.addressTypeHome,
        _ => t.addressTypeOther,
      };
  final label = a.label?.trim() ?? '';
  final defaults = {
    for (final code in const ['en', 'ar'])
      for (final t in [lookupAppLocalizations(Locale(code))]) ...[t.addressTypeHome, t.addressTypeWork, t.addressTypeOther],
  };
  return label.isEmpty || defaults.contains(label) ? typeName(l10n) : label;
}

/// Cart header "Deliver to" row (Figma 08 `19:2549`, PLAN §10): pin, address
/// label over area/city, chevron. Tapping opens the address book.
class DeliverToRow extends ConsumerWidget {
  const DeliverToRow({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final list = ref.watch(addressesProvider).value;
    final chosen = ref.watch(checkoutProvider.select((s) => s.addressId));
    final a = deliveryAddress(list, chosen);
    final city = a?.city?.resolve(context.lang);
    final sub = a == null ? null : [a.area, city].whereType<String>().where((s) => s.isNotEmpty).join(', ');
    return TestId(
      id: 'cart.deliverto',
      child: InkWell(
        borderRadius: BorderRadius.circular(NawyRadius.md),
        onTap: () => a == null ? _add(context, ref) : _pick(context, ref),
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: NawySpace.s4),
          child: Row(mainAxisSize: MainAxisSize.min, children: [
            Icon(LucideIcons.mapPin, size: NawySize.iconMd, color: c.iconPrimary),
            const SizedBox(width: NawySpace.s8),
            Flexible(
              child: a == null
                  ? Text(l10n.cartAddAddress, style: NawyText.titleSm.copyWith(color: c.textPrimary))
                  : Column(crossAxisAlignment: CrossAxisAlignment.start, mainAxisSize: MainAxisSize.min, children: [
                      Text(addressLabel(l10n, a), maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                      if (sub != null && sub.isNotEmpty)
                        Text(sub, maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                    ]),
            ),
            const SizedBox(width: NawySpace.s4),
            Icon(LucideIcons.chevronDown, size: NawySize.iconMd, color: c.iconPrimary),
          ]),
        ),
      ),
    );
  }

  Future<void> _add(BuildContext context, WidgetRef ref) async {
    final saved = await context.push<Address>(Routes.checkoutAddressNew);
    if (saved != null) ref.read(checkoutProvider.notifier).setAddress(saved.id);
  }

  Future<void> _pick(BuildContext context, WidgetRef ref) async {
    final l10n = context.l10n;
    final result = await NawyBottomSheet.show<Object>(
      context,
      title: l10n.cartChooseAddress,
      id: 'cart.deliverto.sheet',
      child: Consumer(builder: (ctx, ref, _) {
        final c = ctx.colors;
        final list = ref.watch(addressesProvider).value ?? const <Address>[];
        final chosen = deliveryAddress(list, ref.watch(checkoutProvider.select((s) => s.addressId)));
        return Column(mainAxisSize: MainAxisSize.min, children: [
          ListGroup(children: [
            for (final a in list)
              TestId(
                id: 'cart.deliverto.${a.id}',
                child: InkWell(
                  onTap: () => Navigator.of(ctx).pop(a.id),
                  child: Padding(
                    padding: const EdgeInsets.all(NawySpace.s12),
                    child: Row(children: [
                      NawyRadio(selected: a.id == chosen?.id),
                      const SizedBox(width: NawySpace.s12),
                      Expanded(
                        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                          Text(addressLabel(l10n, a), style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                          Text(a.line(ctx.lang), maxLines: 2, overflow: TextOverflow.ellipsis, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                        ]),
                      ),
                    ]),
                  ),
                ),
              ),
          ]),
          const SizedBox(height: NawySpace.s12),
          ListGroup(children: [
            ListRow(id: 'cart.deliverto.add', icon: LucideIcons.plus, title: l10n.addressesAddNew, onTap: () => Navigator.of(ctx).pop('add')),
            ListRow(id: 'cart.deliverto.manage', icon: LucideIcons.settings2, title: l10n.cartManageAddresses, divider: false, onTap: () => Navigator.of(ctx).pop('manage')),
          ]),
        ]);
      }),
    );
    if (!context.mounted) return;
    if (result is int) ref.read(checkoutProvider.notifier).setAddress(result);
    if (result == 'add') await _add(context, ref);
    if (result == 'manage' && context.mounted) context.go(Routes.addresses);
  }
}
