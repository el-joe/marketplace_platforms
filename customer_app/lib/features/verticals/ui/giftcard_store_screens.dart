import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/api/api_exception.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../account/providers/account_providers.dart';
import '../../account/ui/account_widgets.dart';
import '../../auth/providers/auth_controller.dart';
import '../../checkout/ui/commerce_widgets.dart' show StatusPill;
import '../data/vertical_models.dart';
import '../data/verticals_repository.dart';
import 'classifieds_screens.dart' show AsyncValueView;
import 'vertical_auth.dart';
import 'vertical_widgets.dart';

/// Gift-card store (Figma 16 `21:4418`, Buy tab): hero, "Have a gift card?"
/// (→ the P7 redeem flow), and the amounts grid from
/// `/gift-card-store/available`. Used full screen (`/gift-cards`) and inside
/// the Account › Gift cards "Buy" tab.
class GiftCardStoreBody extends ConsumerWidget {
  const GiftCardStoreBody({super.key, this.onRedeem});

  /// Set when the store is a tab of Account › Gift cards, where "Redeem" only
  /// has to switch tab (navigating to the same route would do nothing).
  final VoidCallback? onRedeem;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final v = ref.watch(giftCardBatchesProvider);
    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(giftCardBatchesProvider),
      child: ListView(padding: const EdgeInsets.all(NawySpace.gutter), children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(NawyRadius.xl),
          child: AspectRatio(aspectRatio: 2.4, child: Image.asset(Illustrations.giftcardDefault, fit: BoxFit.cover, excludeFromSemantics: true)),
        ),
        VCard(
          id: 'giftstore.redeem',
          child: Row(children: [
            Expanded(child: Text(l10n.gsHaveCard, style: NawyText.titleSm.copyWith(color: c.textPrimary))),
            NawyButton(
              id: 'giftstore.redeem.open',
              label: l10n.gsRedeemCta,
              size: NawyButtonSize.small,
              onPressed: () {
                if (!ensureLoggedIn(context, ref)) return;
                onRedeem != null ? onRedeem!() : context.go(Routes.giftCards);
              },
            ),
          ]),
        ),
        const SizedBox(height: 16),
        Row(children: [
          Expanded(child: Text(l10n.gsChooseAmount, style: NawyText.titleMd.copyWith(color: c.textPrimary))),
          if (ref.watch(authProvider).isLoggedIn)
            TestId(
              id: 'giftstore.purchases',
              child: TextButton(
                onPressed: () => context.push(Routes.giftCardPurchases),
                child: Text(l10n.gsMyPurchases, style: NawyText.labelMd.copyWith(color: c.textLink)),
              ),
            ),
        ]),
        const SizedBox(height: 8),
        v.when(
          data: (list) => list.isEmpty
              ? TestId(id: 'giftstore.empty', child: EmptyState(illustration: Illustrations.giftcardDefault, title: l10n.gsEmpty, size: 120))
              : GridView.builder(
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: 2, mainAxisSpacing: 8, crossAxisSpacing: 8, mainAxisExtent: 156),
                  itemCount: list.length,
                  itemBuilder: (_, i) => _AmountTile(b: list[i]),
                ),
          loading: () => const Skeleton(type: SkeletonType.productCard),
          error: (e, _) => ErrorState(error: e, onRetry: () => ref.invalidate(giftCardBatchesProvider)),
        ),
      ]),
    );
  }
}

class _AmountTile extends ConsumerWidget {
  const _AmountTile({required this.b});
  final GiftCardBatch b;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    return TestId(
      id: 'giftstore.amount.${b.amount}',
      child: Material(
        color: c.bgSurface,
        borderRadius: BorderRadius.circular(NawyRadius.lg),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: b.soldOut
              ? null
              : () {
                  if (ensureLoggedIn(context, ref)) showBuyGiftCardSheet(context, ref, b);
                },
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            SizedBox(
              height: 96,
              width: double.infinity,
              child: Stack(fit: StackFit.expand, children: [
                b.imageUrl != null
                    ? NawyNetworkImage(url: b.imageUrl, fit: BoxFit.cover)
                    : Image.asset(Illustrations.giftcardDefault, fit: BoxFit.cover, excludeFromSemantics: true),
                if (b.soldOut)
                  Container(color: Colors.white70, alignment: Alignment.center, child: Text(l10n.gsSoldOut, style: NawyText.labelMd.copyWith(color: c.textPrimary))),
              ]),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(10, 6, 10, 0),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(l10n.gsNawyCard, style: NawyText.caption.copyWith(color: c.textSecondary)),
                VPrice(b.amount, b.currency, style: NawyText.priceMd),
              ]),
            ),
          ]),
        ),
      ),
    );
  }
}

/// Full-screen store (`/gift-cards`), reachable from Home/Categories.
class GiftCardStoreScreen extends StatelessWidget {
  const GiftCardStoreScreen({super.key});

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: context.colors.bgCanvas,
    appBar: verticalAppBar(context, context.l10n.gsTitle, backId: 'giftstore.back'),
    body: const GiftCardStoreBody(),
  );
}

/// Deep link `/gift-cards/:batchId` → store with that amount's sheet open.
class GiftCardBatchScreen extends ConsumerStatefulWidget {
  const GiftCardBatchScreen({super.key, required this.batchId});
  final String batchId;

  @override
  ConsumerState<GiftCardBatchScreen> createState() => _GiftCardBatchScreenState();
}

class _GiftCardBatchScreenState extends ConsumerState<GiftCardBatchScreen> {
  bool _opened = false;

  @override
  Widget build(BuildContext context) {
    ref.listen(giftCardBatchesProvider, (_, next) {
      final b = next.value?.where((x) => x.id == widget.batchId).firstOrNull;
      if (b != null && !_opened && ref.read(authProvider).isLoggedIn) {
        _opened = true;
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (mounted) showBuyGiftCardSheet(context, ref, b);
        });
      }
    });
    return const GiftCardStoreScreen();
  }
}

Future<void> showBuyGiftCardSheet(BuildContext context, WidgetRef ref, GiftCardBatch b) async {
  final result = await NawyBottomSheet.show<GiftCardPurchaseResult>(
    context,
    title: context.tr(b.title).isEmpty ? context.l10n.gsNawyCard : context.tr(b.title),
    id: 'giftstore.buy.sheet',
    child: _BuyForm(b: b),
  );
  if (result == null || !context.mounted) return;
  ref.invalidate(giftCardBatchesProvider);
  ref.invalidate(giftCardPurchasesProvider);
  ref.invalidate(walletProvider);
  if (result.needsPayment) {
    // Card gateways: pay on the gateway page; the payment screen returns to
    // the purchases list with the outcome.
    context.push(Routes.checkoutPayFor(result.orderNumber, result.redirectUrl!, kind: PaymentKind.giftCard));
    return;
  }
  NawyToast.show(context, context.l10n.gsBought(result.orderNumber), type: ToastType.success);
  context.push(Routes.giftCardPurchases);
}

class _BuyForm extends ConsumerStatefulWidget {
  const _BuyForm({required this.b});
  final GiftCardBatch b;

  @override
  ConsumerState<_BuyForm> createState() => _BuyFormState();
}

class _BuyFormState extends ConsumerState<_BuyForm> {
  late int _qty = widget.b.minQty;
  bool _gift = false;
  String? _gateway;
  final _name = TextEditingController();
  final _email = TextEditingController();
  final _msg = TextEditingController();
  String? _emailError;
  String? _error;
  bool _busy = false;

  Future<void> _buy(List<StoreGateway> gateways) async {
    final l10n = context.l10n;
    final g = gateways.where((x) => x.id == _gateway).firstOrNull;
    if (g == null) return;
    if (_gift && !RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(_email.text.trim())) {
      setState(() => _emailError = l10n.gsEmailInvalid);
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
      _emailError = null;
    });
    try {
      final r = await ref.read(verticalsRepositoryProvider).buyGiftCard(
            batchId: widget.b.id,
            quantity: _qty,
            gatewayId: g.id,
            recipientEmail: _gift ? _email.text.trim() : null,
            recipientName: _gift ? _name.text.trim() : null,
            message: _gift ? _msg.text.trim() : null,
          );
      if (mounted) Navigator.pop(context, r);
    } catch (e) {
      if (!mounted) return;
      final fe = e is ApiException ? (e.fieldError('country_payment_gateway_id') ?? e.fieldError('quantity') ?? e.fieldError('gift_card_batch_id')) : null;
      setState(() => _error = fe ?? apiErrorText(l10n, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final b = widget.b;
    final gateways = ref.watch(storeGatewaysProvider);
    final wallet = ref.watch(walletProvider).value;
    final list = gateways.value ?? const <StoreGateway>[];
    if (_gateway == null && list.isNotEmpty) {
      _gateway = (list.where((g) => g.code == 'wallet').firstOrNull ?? list.first).id;
    }
    final max = b.maxBuyable < b.minQty ? b.minQty : b.maxBuyable;
    return Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Row(children: [
        Expanded(child: Text(l10n.gsQuantity, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary))),
        QuantityStepper(id: 'giftstore.buy.qty', value: _qty, min: b.minQty, max: max, style: StepperStyle.pdp, onChanged: (n) => setState(() => _qty = n)),
      ]),
      const SizedBox(height: 8),
      Row(children: [
        NawyCheckbox(id: 'giftstore.buy.gift', value: _gift, onChanged: (v) => setState(() => _gift = v)),
        Text(l10n.gsForSomeone, style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
      ]),
      if (_gift) ...[
        NawyTextField(id: 'giftstore.buy.name', label: l10n.gsRecipientName, controller: _name),
        const SizedBox(height: 8),
        NawyTextField(id: 'giftstore.buy.email', label: l10n.gsRecipientEmail, controller: _email, keyboardType: TextInputType.emailAddress, errorText: _emailError),
        const SizedBox(height: 8),
        MultiLineField(id: 'giftstore.buy.message', label: l10n.gsMessage, controller: _msg, maxLength: 500),
      ],
      const SizedBox(height: 8),
      Text(l10n.gsPayWith, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
      const SizedBox(height: 4),
      if (gateways.isLoading) const LinearProgressIndicator(),
      for (final g in list)
        ListRow(
          id: 'giftstore.buy.gateway.${g.code}',
          title: g.code == 'wallet' && wallet != null
              ? '${context.tr(g.name)} · ${l10n.gsWalletBalance(vMoney(context, wallet.balance, wallet.currency))}'
              : context.tr(g.name),
          type: ListRowType.radio,
          toggled: _gateway == g.id,
          onTap: () => setState(() {
            _gateway = g.id;
            _error = null;
          }),
        ),
      Text(l10n.gsPin, style: NawyText.caption.copyWith(color: c.textTertiary)),
      if (_error != null) ...[
        const SizedBox(height: 8),
        TestId(id: 'giftstore.buy.error', child: Text(_error!, style: NawyText.bodySm.copyWith(color: c.statusError))),
      ],
      const SizedBox(height: 12),
      NawyButton(
        id: 'giftstore.buy.submit',
        label: '${l10n.gsBuy} · ${vMoney(context, b.amount * _qty, b.currency)}',
        loading: _busy,
        expand: true,
        onPressed: _busy || _gateway == null ? null : () => _buy(list),
      ),
    ]);
  }
}

// ───────────────────────── Bought cards ─────────────────────────

class GiftCardPurchasesScreen extends ConsumerWidget {
  const GiftCardPurchasesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final v = ref.watch(giftCardPurchasesProvider);
    return Scaffold(
      backgroundColor: context.colors.bgCanvas,
      appBar: verticalAppBar(context, l10n.gsMyPurchases, backId: 'giftstore.purchases.back'),
      body: RefreshIndicator(
        onRefresh: () async => ref.invalidate(giftCardPurchasesProvider),
        child: AsyncValueView(
          value: v,
          onRetry: () => ref.invalidate(giftCardPurchasesProvider),
          builder: (page) => page.items.isEmpty
              ? ListView(children: [
                  const SizedBox(height: 32),
                  TestId(id: 'giftstore.purchases.empty', child: EmptyState(illustration: Illustrations.giftcardDefault, title: l10n.gsNoPurchases, size: 120)),
                ])
              : ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: page.items.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 12),
                  itemBuilder: (_, i) => PurchasedCardTile(p: page.items[i]),
                ),
        ),
      ),
    );
  }
}

/// A bought card: amount, recipient, delivery state, code (hidden until tapped), resend.
class PurchasedCardTile extends ConsumerStatefulWidget {
  const PurchasedCardTile({super.key, required this.p});
  final GiftCardPurchase p;

  @override
  ConsumerState<PurchasedCardTile> createState() => _PurchasedCardTileState();
}

class _PurchasedCardTileState extends ConsumerState<PurchasedCardTile> {
  bool _show = false;
  bool _busy = false;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final p = widget.p;
    final (pill, label) = switch (p.deliveryStatus) {
      'sent' || 'delivered' => ('delivered', l10n.gsDeliverySent),
      'failed' => ('cancelled', l10n.gsDeliveryFailed),
      _ => ('pending', l10n.gsDeliveryPending),
    };
    final code = p.code;
    return TestId(
      id: 'giftstore.purchase.${p.id}',
      child: Container(
        decoration: BoxDecoration(color: c.bgSurface, borderRadius: BorderRadius.circular(NawyRadius.xl)),
        clipBehavior: Clip.antiAlias,
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Container(
            height: 110,
            decoration: BoxDecoration(image: DecorationImage(image: AssetImage(Illustrations.giftcardDefault), fit: BoxFit.cover)),
            padding: const EdgeInsets.all(12),
            alignment: AlignmentDirectional.bottomStart,
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
              decoration: BoxDecoration(color: c.bgSurface, borderRadius: BorderRadius.circular(NawyRadius.md)),
              child: VPrice(p.amount, p.currency, style: NawyText.priceMd),
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(12),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Row(children: [
                Expanded(
                  child: Text(
                    context.tr(p.batchTitle).isEmpty ? l10n.gsNawyCard : context.tr(p.batchTitle),
                    style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary),
                  ),
                ),
                StatusPill(status: pill, label: label),
              ]),
              if (p.recipientName != null || p.recipientEmail != null)
                Text(l10n.gsTo([?p.recipientName, ?p.recipientEmail].join(' · ')), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
              if (p.createdAt != null) Text(dayLabel(context, p.createdAt), style: NawyText.caption.copyWith(color: c.textTertiary)),
              if (p.message != null && p.message!.isNotEmpty) ...[
                const SizedBox(height: 4),
                Text('“${p.message}”', style: NawyText.bodySm.copyWith(color: c.textSecondary, fontStyle: FontStyle.italic)),
              ],
              const SizedBox(height: 8),
              Row(children: [
                if (code != null) ...[
                  Expanded(
                    child: TestId(
                      id: 'giftstore.purchase.${p.id}.code',
                      child: InkWell(
                        onTap: () => setState(() => _show = !_show),
                        child: Text(
                          _show ? code : '${code.substring(0, code.length.clamp(0, 4))}••••••••',
                          textDirection: TextDirection.ltr,
                          textAlign: TextAlign.start,
                          style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary, letterSpacing: 1),
                        ),
                      ),
                    ),
                  ),
                  TestId(
                    id: 'giftstore.purchase.${p.id}.copy',
                    child: IconButton(
                      tooltip: l10n.gsCopy,
                      icon: Icon(LucideIcons.copy, size: 18, color: c.iconBrand),
                      onPressed: () {
                        Clipboard.setData(ClipboardData(text: code));
                        NawyToast.show(context, l10n.gsCopied);
                      },
                    ),
                  ),
                ] else
                  Expanded(child: Text(l10n.gsPendingPayment, style: NawyText.bodySm.copyWith(color: c.textTertiary))),
                NawyButton(
                  id: 'giftstore.purchase.${p.id}.resend',
                  label: l10n.gsResend,
                  size: NawyButtonSize.small,
                  style: NawyButtonStyle.ghost,
                  loading: _busy,
                  onPressed: _busy
                      ? null
                      : () async {
                          setState(() => _busy = true);
                          try {
                            await ref.read(verticalsRepositoryProvider).resendGiftCard(p.id);
                            if (context.mounted) NawyToast.show(context, l10n.gsResent, type: ToastType.success);
                          } catch (e) {
                            if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
                          } finally {
                            if (mounted) setState(() => _busy = false);
                          }
                        },
                ),
              ]),
            ]),
          ),
        ]),
      ),
    );
  }
}
