import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../data/checkout_models.dart';
import '../data/checkout_repository.dart';
import '../providers/checkout_controller.dart';
import 'commerce_widgets.dart';

/// Shared scaffold for the checkout steps (Figma 09–09e): back + "Checkout",
/// the 4-step indicator, grey canvas, sticky single CTA.
class CheckoutScaffold extends StatelessWidget {
  const CheckoutScaffold({super.key, required this.step, required this.body, this.bar, this.title});

  final int step;
  final Widget body;
  final Widget? bar;
  final String? title;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(
        backgroundColor: c.bgSurface,
        leading: TestId(
          id: 'checkout.back',
          child: BackButton(onPressed: () => context.canPop() ? context.pop() : context.go(Routes.cart)),
        ),
        title: Text(title ?? context.l10n.checkoutTitle, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
        bottom: PreferredSize(preferredSize: const Size.fromHeight(36), child: CheckoutSteps(current: step)),
      ),
      body: body,
      bottomNavigationBar: bar,
    );
  }
}

/// Step 1 — address (Figma 09 `19:3438`): saved addresses as radio cards
/// (default first, edit pencil), add new, receiver row.
class CheckoutAddressScreen extends ConsumerWidget {
  const CheckoutAddressScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final async = ref.watch(addressesProvider);
    final st = ref.watch(checkoutProvider);
    final list = async.value;

    // Preselect the default (or first) address once loaded.
    if (list != null && list.isNotEmpty && (st.addressId == null || !list.any((a) => a.id == st.addressId))) {
      final pick = list.firstWhere((a) => a.isDefault, orElse: () => list.first);
      WidgetsBinding.instance.addPostFrameCallback((_) => ref.read(checkoutProvider.notifier).setAddress(pick.id));
    }

    Future<void> add() async {
      final a = await context.push<Address>(Routes.checkoutAddressNew);
      ref.invalidate(addressesProvider);
      if (a != null) ref.read(checkoutProvider.notifier).setAddress(a.id);
    }

    Widget body;
    if (list == null && async.hasError) {
      body = ErrorState(error: async.error!, onRetry: () => ref.invalidate(addressesProvider));
    } else if (list == null) {
      body = const Center(child: CircularProgressIndicator());
    } else {
      final receivers = ref.watch(receiversProvider).value ?? const <Receiver>[];
      final receiver = receivers.where((r) => r.id == st.receiverId).firstOrNull;
      body = ListView(
        padding: const EdgeInsets.all(NawySpace.gutter),
        children: [
          Text(l10n.checkoutDeliverTo, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
          const SizedBox(height: NawySpace.s12),
          if (list.isEmpty)
            Padding(
              padding: const EdgeInsets.only(bottom: NawySpace.s12),
              child: Text(l10n.checkoutNoAddress, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
            ),
          for (final a in list) ...[
            _AddressCard(
              address: a,
              selected: a.id == st.addressId,
              onTap: () => ref.read(checkoutProvider.notifier).setAddress(a.id),
              onEdit: () async {
                await context.push<Address>(Routes.checkoutAddressEdit(a.id), extra: a);
                ref.invalidate(addressesProvider);
              },
            ),
            const SizedBox(height: NawySpace.s12),
          ],
          TestId(
            id: 'checkout.address.add',
            child: OutlinedButton(
              style: OutlinedButton.styleFrom(
                minimumSize: const Size.fromHeight(NawySize.buttonMd),
                side: BorderSide(color: c.brandPrimary, width: 1.5),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(NawyRadius.lg)),
              ),
              onPressed: add,
              child: Text(l10n.checkoutAddAddress, style: NawyText.labelMd.copyWith(color: c.textBrand)),
            ),
          ),
          const SizedBox(height: NawySpace.s12),
          ListGroup(children: [
            ListRow(
              id: 'checkout.receiver',
              icon: LucideIcons.users,
              title: receiver == null ? l10n.checkoutReceiverRow : '${l10n.checkoutReceiver}: ${receiver.name}',
              divider: false,
              onTap: () => showReceiverSheet(context, ref),
            ),
          ]),
        ],
      );
    }

    return CheckoutScaffold(
      step: 0,
      body: body,
      bar: StickyActionBar(
        id: 'checkout.address.continue',
        label: l10n.checkoutContinueShipping,
        onPressed: st.addressId == null || (list?.isEmpty ?? true) ? null : () => context.push(Routes.checkoutShipping),
      ),
    );
  }
}

class _AddressCard extends ConsumerWidget {
  const _AddressCard({required this.address, required this.selected, required this.onTap, required this.onEdit});
  final Address address;
  final bool selected;
  final VoidCallback onTap;
  final VoidCallback onEdit;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final a = address;
    // `/addresses` has only `city_id`; name it from the city list.
    final cityName = ref.watch(citiesProvider).value?.where((x) => x.id == a.cityId).firstOrNull?.name;
    final label = (a.label?.isNotEmpty ?? false) ? a.label! : _typeLabel(l10n, a.addressType);
    return TestId(
      id: 'checkout.address.${a.id}',
      child: Semantics(
        selected: selected,
        button: true,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(NawyRadius.xl),
          child: SurfaceCard(
            border: selected ? c.borderSelected : c.borderDefault,
            child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Padding(padding: const EdgeInsets.only(top: 2), child: NawyRadio(selected: selected)),
              const SizedBox(width: NawySpace.s12),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Row(children: [
                    Text(label, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
                    if (a.isDefault) ...[
                      const SizedBox(width: NawySpace.s8),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: NawySpace.s6, vertical: 1),
                        decoration: BoxDecoration(color: c.brandPrimarySubtle, borderRadius: BorderRadius.circular(NawyRadius.xs)),
                        child: Text(l10n.checkoutDefault, style: NawyText.caption.copyWith(color: c.textBrand)),
                      ),
                    ],
                  ]),
                  const SizedBox(height: NawySpace.s4),
                  Text('${a.recipientName} · ${a.recipientPhone}', style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                  Text([a.line(context.lang), if (a.city == null && cityName != null) cityName].join(', '),
                      style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                ]),
              ),
              NawyIconButton(
                id: 'checkout.address.${a.id}.edit',
                icon: LucideIcons.pencil,
                tooltip: l10n.addressEditTitle,
                size: 32,
                iconSize: 18,
                background: Colors.transparent,
                onPressed: onEdit,
              ),
            ]),
          ),
        ),
      ),
    );
  }
}

String _typeLabel(AppLocalizations l10n, String type) => switch (type) {
      'work' => l10n.addressTypeWork,
      'home' => l10n.addressTypeHome,
      _ => l10n.addressTypeOther,
    };

/// Receiver sheet: "me" (address contact) or a saved receiver, plus add.
Future<void> showReceiverSheet(BuildContext context, WidgetRef ref) {
  final l10n = context.l10n;
  return NawyBottomSheet.show<void>(
    context,
    id: 'receiver.sheet',
    title: l10n.checkoutReceiver,
    child: Consumer(builder: (context, ref, _) {
      final list = ref.watch(receiversProvider).value ?? const <Receiver>[];
      final sel = ref.watch(checkoutProvider).receiverId;
      return Column(mainAxisSize: MainAxisSize.min, children: [
        ListRow(
          id: 'receiver.me',
          type: ListRowType.radio,
          title: l10n.checkoutReceiverMe,
          toggled: sel == null,
          onTap: () {
            ref.read(checkoutProvider.notifier).setReceiver(null);
            Navigator.of(context).pop();
          },
        ),
        for (final r in list)
          ListRow(
            id: 'receiver.${r.id}',
            type: ListRowType.radio,
            title: '${r.name} · ${r.phone}',
            toggled: sel == r.id,
            onTap: () {
              ref.read(checkoutProvider.notifier).setReceiver(r.id);
              Navigator.of(context).pop();
            },
          ),
        Padding(padding: const EdgeInsets.only(top: NawySpace.s16), child: _ReceiverForm(onSaved: () => Navigator.of(context).pop())),
      ]);
    }),
  );
}

class _ReceiverForm extends ConsumerStatefulWidget {
  const _ReceiverForm({required this.onSaved});
  final VoidCallback onSaved;

  @override
  ConsumerState<_ReceiverForm> createState() => _ReceiverFormState();
}

class _ReceiverFormState extends ConsumerState<_ReceiverForm> {
  final _name = TextEditingController();
  final _phone = TextEditingController();
  bool _saving = false;
  String? _error;

  @override
  void dispose() {
    _name.dispose();
    _phone.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    final l10n = context.l10n;
    if (_name.text.trim().isEmpty || _phone.text.trim().isEmpty) {
      setState(() => _error = l10n.addressRequired);
      return;
    }
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      final r = await ref.read(checkoutRepositoryProvider).createReceiver(_name.text, _phone.text);
      ref.invalidate(receiversProvider);
      ref.read(checkoutProvider.notifier).setReceiver(r.id);
      widget.onSaved();
    } catch (e) {
      if (mounted) setState(() => _error = apiErrorText(l10n, e));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      NawyTextField(id: 'receiver.name', label: l10n.checkoutReceiverName, controller: _name),
      const SizedBox(height: NawySpace.s12),
      NawyTextField(
        id: 'receiver.phone',
        label: l10n.checkoutReceiverPhone,
        controller: _phone,
        keyboardType: TextInputType.phone,
        errorText: _error,
      ),
      const SizedBox(height: NawySpace.s12),
      NawyButton(id: 'receiver.save', label: l10n.checkoutReceiverAdd, style: NawyButtonStyle.secondary, loading: _saving, onPressed: _save),
    ]);
  }
}
