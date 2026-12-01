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
import '../../checkout/ui/commerce_widgets.dart';
import '../data/account_repository.dart';
import '../../cart/ui/deliver_to.dart' show addressLabel;
import 'account_widgets.dart';

/// Account › Addresses (Figma 14 `21:4272`): cards with Default pill, edit,
/// delete and "Set as default"; sticky "Add new address". The form is P6's
/// [AddressFormScreen] (Figma 09b), on the account stack.
class AddressesScreen extends ConsumerWidget {
  const AddressesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final async = ref.watch(addressesProvider);
    return AccountPage(
      title: l10n.acctAddresses,
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(addressesProvider.future),
        child: AsyncList<List<Address>>(
          value: async,
          onRetry: () => ref.invalidate(addressesProvider),
          empty: EmptyState(illustration: Illustrations.emptyAddresses, title: l10n.addressesEmptyTitle, body: l10n.addressesEmptyBody),
          builder: (list) {
            // Default first, as on the web.
            final sorted = [...list]..sort((a, b) => (b.isDefault ? 1 : 0) - (a.isDefault ? 1 : 0));
            return ListView(
              padding: const EdgeInsets.all(NawySpace.gutter),
              children: [
                for (final a in sorted)
                  Padding(
                    padding: const EdgeInsets.only(bottom: NawySpace.s12),
                    child: AddressCard(address: a),
                  ),
              ],
            );
          },
        ),
      ),
      bottomBar: SafeArea(
        top: false,
        child: Container(
          padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s12, NawySpace.gutter, NawySpace.s12),
          decoration: BoxDecoration(
            color: context.colors.bgSurface,
            borderRadius: const BorderRadius.vertical(top: Radius.circular(NawyRadius.xl)),
            boxShadow: NawyShadows.e3,
          ),
          child: NawyButton(id: 'account.addresses.add', label: '+ ${l10n.addressesAddNew}', expand: true, onPressed: () => context.push(Routes.addressNew)),
        ),
      ),
    );
  }
}

class AddressCard extends ConsumerStatefulWidget {
  const AddressCard({super.key, required this.address});
  final Address address;

  @override
  ConsumerState<AddressCard> createState() => _AddressCardState();
}

class _AddressCardState extends ConsumerState<AddressCard> {
  bool _busy = false;

  Future<void> _run(Future<void> Function() action, String done) async {
    setState(() => _busy = true);
    try {
      await action();
      ref.invalidate(addressesProvider);
      if (mounted) NawyToast.show(context, done, type: ToastType.success);
    } catch (e) {
      if (mounted) NawyToast.show(context, apiErrorText(context.l10n, e), type: ToastType.error);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _delete() async {
    final l10n = context.l10n;
    final ok = await confirmDialog(
      context,
      title: l10n.addressDeleteTitle,
      body: l10n.addressDeleteBody,
      confirmLabel: l10n.delete,
      idPrefix: 'account.addresses.delete',
    );
    if (!ok || !mounted) return;
    await _run(() => ref.read(checkoutRepositoryProvider).deleteAddress(widget.address.id), l10n.addressDeleted);
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final a = widget.address;
    final id = 'account.addresses.item.${a.id}';
    final label = addressLabel(l10n, a);
    return SurfaceCard(
      id: id,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(LucideIcons.mapPin, size: NawySize.iconMd, color: c.iconBrand),
              const SizedBox(width: NawySpace.s8),
              Flexible(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: NawyText.titleSm.copyWith(color: c.textPrimary),
                ),
              ),
              if (a.isDefault) ...[
                const SizedBox(width: NawySpace.s8),
                TestId(
                  id: '$id.default',
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: NawySpace.s6, vertical: NawySpace.s2),
                    decoration: BoxDecoration(color: c.brandPrimarySubtle, borderRadius: BorderRadius.circular(NawyRadius.sm)),
                    child: Text(l10n.checkoutDefault, style: NawyText.caption.copyWith(color: c.textBrand)),
                  ),
                ),
              ],
              const Spacer(),
              if (_busy)
                const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2))
              else ...[
                TestId(
                  id: '$id.edit',
                  child: IconButton(
                    tooltip: l10n.edit,
                    visualDensity: VisualDensity.compact,
                    icon: Icon(LucideIcons.pencil, size: NawySize.iconMd, color: c.iconSecondary),
                    onPressed: () => context.push(Routes.addressEdit('${a.id}'), extra: a),
                  ),
                ),
                TestId(
                  id: '$id.delete',
                  child: IconButton(
                    tooltip: l10n.delete,
                    visualDensity: VisualDensity.compact,
                    icon: Icon(LucideIcons.trash2, size: NawySize.iconMd, color: c.iconSecondary),
                    onPressed: _delete,
                  ),
                ),
              ],
            ],
          ),
          const SizedBox(height: NawySpace.s4),
          Text('${a.recipientName} · \u2066${a.recipientPhone}\u2069', style: NawyText.bodySm.copyWith(color: c.textSecondary)),
          const SizedBox(height: NawySpace.s4),
          Text(a.line(context.lang), style: NawyText.bodySm.copyWith(color: c.textPrimary)),
          if (!a.isDefault) ...[
            const SizedBox(height: NawySpace.s8),
            TestId(
              id: '$id.setdefault',
              child: InkWell(
                onTap: _busy ? null : () => _run(() => ref.read(accountRepositoryProvider).setDefaultAddress(a.id), l10n.addressDefaultSet),
                child: Padding(
                  padding: const EdgeInsets.symmetric(vertical: NawySpace.s4),
                  child: Text(l10n.addressSetDefault, style: NawyText.labelMd.copyWith(color: c.textLink)),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}
