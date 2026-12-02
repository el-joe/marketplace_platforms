import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/api/api_client.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../verticals/ui/giftcard_store_screens.dart' show GiftCardStoreBody;
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/money.dart';
import '../../../core/widgets/widgets.dart';
import '../../cart/providers/cart_count_provider.dart';
import '../../checkout/data/checkout_models.dart';
import '../../checkout/providers/preview_providers.dart';
import '../../checkout/ui/checkout_payment_screen.dart' show gatewayIcon;
import '../../checkout/ui/commerce_widgets.dart';
import '../../checkout/ui/order_success_screen.dart' show paymentMethodLabel;
import '../data/account_models.dart';
import '../data/account_repository.dart';
import '../providers/account_providers.dart';
import 'account_widgets.dart';

// ───────────────────────── Wallet (Figma 15) ─────────────────────────

/// Account › Wallet & credits (Figma 15 `21:4348`). There is no top-up API
/// (G40): money comes in from refunds, cashback and redeemed gift cards, so
/// "Redeem gift card" is the in-app way to add credit. Withdrawal needs bank
/// details and admin approval; it stays a "coming soon" note in v1.
class WalletScreen extends ConsumerWidget {
  const WalletScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final wallet = ref.watch(walletDetailProvider);
    final tx = ref.watch(walletTxProvider);
    return AccountPage(
      title: l10n.walletTitle,
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(walletProvider);
          ref.invalidate(walletDetailProvider);
          ref.invalidate(walletTxProvider);
          await ref.read(walletTxProvider.future);
        },
        child: wallet.hasError && !wallet.hasValue
            ? ErrorState(error: wallet.error!, onRetry: () => ref.invalidate(walletDetailProvider))
            : ListView(
                padding: const EdgeInsets.all(NawySpace.gutter),
                children: [
                  _BalanceCard(wallet: wallet.value),
                  const SizedBox(height: NawySpace.s16),
                  GroupTitle(l10n.walletTransactions),
                  AsyncList<Paginated<WalletTx>>(
                    value: tx,
                    onRetry: () => ref.invalidate(walletTxProvider),
                    isEmpty: (p) => p.items.isEmpty,
                    empty: SurfaceCard(
                      id: 'wallet.tx.empty',
                      child: Text(
                        l10n.walletEmptyTx,
                        textAlign: TextAlign.center,
                        style: NawyText.bodyMd.copyWith(color: context.colors.textSecondary),
                      ),
                    ),
                    builder: (p) => TxList(items: WalletTx.withDirections(p.items), currency: wallet.value?.currency, idPrefix: 'wallet.tx'),
                  ),
                ],
              ),
      ),
    );
  }
}

class _BalanceCard extends ConsumerWidget {
  const _BalanceCard({required this.wallet});
  final Wallet? wallet;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final w = wallet;
    final cur = w?.currency;
    return TestId(
      id: 'wallet.balance',
      child: Container(
        padding: const EdgeInsets.all(NawySpace.s20),
        decoration: BoxDecoration(color: c.bgHeader, borderRadius: BorderRadius.circular(NawyRadius.xl)),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(l10n.walletAvailable, style: NawyText.bodyMd.copyWith(color: c.textOnBrand)),
            const SizedBox(height: NawySpace.s4),
            if (w == null)
              const SizedBox(height: 36, width: 140, child: LinearProgressIndicator())
            else
              Text.rich(
                TextSpan(
                  children: [
                    TextSpan(
                      text: '${Money.label(cur, context.lang)} ',
                      style: NawyText.titleSm.copyWith(color: c.textOnBrand),
                    ),
                    TextSpan(
                      text: Money.amount(w.balance, cur, keepFraction: true),
                      style: NawyText.display.copyWith(color: c.textOnBrand),
                    ),
                  ],
                ),
                textDirection: TextDirection.ltr,
              ),
            const SizedBox(height: NawySpace.s4),
            Text(l10n.walletHint, style: NawyText.bodySm.copyWith(color: c.textOnBrand)),
            if (w != null && w.pending > 0) Text(l10n.walletPending(moneyStr(context, w.pending, cur)), style: NawyText.bodySm.copyWith(color: c.textOnBrand)),
            if (w?.frozen ?? false) ...[
              const SizedBox(height: NawySpace.s8),
              Text(l10n.walletFrozen, style: NawyText.bodySmStrong.copyWith(color: c.brandAccent)),
            ],
            const SizedBox(height: NawySpace.s16),
            Wrap(
              spacing: NawySpace.s8,
              runSpacing: NawySpace.s8,
              children: [
                _Pill(
                  id: 'wallet.withdraw',
                  label: l10n.walletWithdraw,
                  bg: c.brandAccent,
                  fg: c.textOnAccent,
                  onTap: () {
                    if (w == null) return;
                    if (w.frozen) {
                      NawyToast.show(context, l10n.walletFrozen, type: ToastType.error);
                    } else {
                      showWithdrawSheet(context, w);
                    }
                  },
                ),
                _Pill(
                  id: 'wallet.redeem',
                  label: l10n.walletRedeemGiftCard,
                  bg: c.bgSurface,
                  fg: c.textBrand,
                  onTap: () => showRedeemGiftCardSheet(context, ref),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _Pill extends StatelessWidget {
  const _Pill({required this.id, required this.label, required this.bg, required this.fg, required this.onTap});
  final String id;
  final String label;
  final Color bg;
  final Color fg;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => TestId(
    id: id,
    child: Material(
      color: bg,
      borderRadius: BorderRadius.circular(NawyRadius.full),
      child: InkWell(
        borderRadius: BorderRadius.circular(NawyRadius.full),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: NawySpace.s12, vertical: NawySpace.s6),
          child: Text(label, style: NawyText.labelSm.copyWith(color: fg)),
        ),
      ),
    ),
  );
}

String walletTxTitle(AppLocalizations l10n, WalletTx t) {
  final d = t.description;
  if (d != null && d.isNotEmpty) return d;
  return switch (t.sourceType ?? t.type) {
    'warranty_purchase' => l10n.walletTxWarranty,
    'cashback' => l10n.walletTxCashback,
    'refund' || 'order_refund' => l10n.walletTxRefund,
    'gift_card' || 'gift_card_redeem' || 'gift_card_redemption' => l10n.walletTxGiftCard,
    'order' || 'order_payment' || 'checkout' => l10n.walletTxOrder,
    'admin_adjustment' => l10n.walletTxAdjustment,
    _ => t.isCredit ? l10n.walletTxCredit : l10n.walletTxDebit,
  };
}

/// Transaction rows in one white card (Figma 15).
class TxList extends StatelessWidget {
  const TxList({super.key, required this.items, required this.currency, required this.idPrefix});
  final List<WalletTx> items;
  final String? currency;
  final String idPrefix;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return ListGroup(
      children: [
        for (final (i, t) in items.indexed)
          TestId(
            id: '$idPrefix.${t.id}',
            child: Column(
              children: [
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter, vertical: NawySpace.s12),
                  child: Row(
                    children: [
                      CircleAvatar(
                        radius: 18,
                        backgroundColor: t.isCredit ? c.statusSuccessSubtle : c.bgSurfaceAlt,
                        child: Icon(t.isCredit ? LucideIcons.rotateCcw : LucideIcons.wallet, size: 18, color: t.isCredit ? c.statusSuccess : c.iconSecondary),
                      ),
                      const SizedBox(width: NawySpace.s12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              walletTxTitle(l10n, t),
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                              style: NawyText.bodyMd.copyWith(color: c.textPrimary),
                            ),
                            if (t.createdAt != null) Text(dayLabel(context, t.createdAt), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                          ],
                        ),
                      ),
                      const SizedBox(width: NawySpace.s8),
                      Text(
                        '${t.isCredit ? '+' : '−'} ${moneyStr(context, t.amount, currency)}',
                        style: NawyText.priceSm.copyWith(color: t.isCredit ? c.textPositive : c.textPrimary),
                      ),
                    ],
                  ),
                ),
                if (i < items.length - 1) const Divider(indent: NawySpace.gutter, endIndent: NawySpace.gutter),
              ],
            ),
          ),
      ],
    );
  }
}

// ───────────────────────── Gift card redeem sheet ─────────────────────────

/// Redeem a gift card (16-char code + 4-digit PIN) into the wallet.
/// Wallet › Withdraw: amount + bank name + IBAN → `POST /wallet/withdrawal`.
Future<void> showWithdrawSheet(BuildContext context, Wallet wallet) =>
    NawyBottomSheet.show<void>(context, title: context.l10n.walletWithdrawTitle, id: 'wallet.withdraw.sheet', child: WithdrawForm(wallet: wallet));

class WithdrawForm extends ConsumerStatefulWidget {
  const WithdrawForm({super.key, required this.wallet});
  final Wallet wallet;

  @override
  ConsumerState<WithdrawForm> createState() => _WithdrawFormState();
}

class _WithdrawFormState extends ConsumerState<WithdrawForm> {
  final _amount = TextEditingController();
  final _bank = TextEditingController();
  final _iban = TextEditingController();
  String? _amountErr;
  String? _bankErr;
  String? _ibanErr;
  String? _error;
  bool _busy = false;

  @override
  void dispose() {
    _amount.dispose();
    _bank.dispose();
    _iban.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final l10n = context.l10n;
    final amount = num.tryParse(_amount.text.trim());
    setState(() {
      _error = null;
      _amountErr = amount == null || amount <= 0
          ? l10n.walletWithdrawAmountInvalid
          : amount > widget.wallet.balance
              ? l10n.walletWithdrawAboveBalance
              : null;
      _bankErr = _bank.text.trim().isEmpty ? l10n.fieldRequired : null;
      _ibanErr = _iban.text.trim().isEmpty ? l10n.fieldRequired : null;
    });
    if (_amountErr != null || _bankErr != null || _ibanErr != null) return;
    setState(() => _busy = true);
    try {
      await ref.read(accountRepositoryProvider).requestWithdrawal(amount: amount!, bankName: _bank.text, iban: _iban.text);
      ref.invalidate(walletProvider);
      ref.invalidate(walletDetailProvider);
      ref.invalidate(walletTxProvider);
      if (!mounted) return;
      Navigator.of(context).pop();
      NawyToast.show(context, l10n.walletWithdrawSent, type: ToastType.success);
    } catch (e) {
      if (!mounted) return;
      setState(() {
        if (e is ApiException && e.errors.isNotEmpty) {
          _amountErr = e.fieldError('amount');
          _bankErr = e.fieldError('bank_name');
          _ibanErr = e.fieldError('bank_iban');
          if (_amountErr == null && _bankErr == null && _ibanErr == null) _error = apiErrorText(l10n, e);
        } else {
          _error = apiErrorText(l10n, e);
        }
      });
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final w = widget.wallet;
    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(l10n.walletWithdrawAvailable(moneyStr(context, w.balance, w.currency)), style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
          const SizedBox(height: NawySpace.s12),
          NawyTextField(
            id: 'wallet.withdraw.amount',
            label: l10n.walletWithdrawAmount,
            controller: _amount,
            errorText: _amountErr,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'^\d*\.?\d{0,2}'))],
            prefixText: '${Money.label(w.currency, context.lang)} ',
            textInputAction: TextInputAction.next,
          ),
          const SizedBox(height: NawySpace.s12),
          NawyTextField(
            id: 'wallet.withdraw.bank',
            label: l10n.walletWithdrawBank,
            controller: _bank,
            errorText: _bankErr,
            textInputAction: TextInputAction.next,
          ),
          const SizedBox(height: NawySpace.s12),
          NawyTextField(
            id: 'wallet.withdraw.iban',
            label: l10n.walletWithdrawIban,
            hint: l10n.walletWithdrawIbanHint,
            controller: _iban,
            errorText: _ibanErr,
            inputFormatters: [LengthLimitingTextInputFormatter(50)],
            onSubmitted: (_) => _submit(),
          ),
          const SizedBox(height: NawySpace.s8),
          Text(l10n.walletWithdrawNote, style: NawyText.bodySm.copyWith(color: c.textTertiary)),
          if (_error != null) ...[
            const SizedBox(height: NawySpace.s8),
            TestId(id: 'wallet.withdraw.error', child: Text(_error!, style: NawyText.bodySm.copyWith(color: c.statusError))),
          ],
          const SizedBox(height: NawySpace.s16),
          NawyButton(id: 'wallet.withdraw.submit', label: l10n.walletWithdrawSubmit, expand: true, loading: _busy, onPressed: _busy ? null : _submit),
        ],
      ),
    );
  }
}

Future<void> showRedeemGiftCardSheet(BuildContext context, WidgetRef ref) =>
    NawyBottomSheet.show<void>(context, title: context.l10n.walletRedeemGiftCard, id: 'giftcard.redeem.sheet', child: const RedeemForm(inSheet: true));

/// Uppercase letters and digits only (dashes/spaces typed by the user are dropped).
final giftCodeFormatter = TextInputFormatter.withFunction((oldV, newV) {
  final t = newV.text.toUpperCase().replaceAll(RegExp(r'[^A-Z0-9]'), '');
  final clipped = t.length > 16 ? t.substring(0, 16) : t;
  return TextEditingValue(
    text: clipped,
    selection: TextSelection.collapsed(offset: clipped.length),
  );
});

class RedeemForm extends ConsumerStatefulWidget {
  const RedeemForm({super.key, this.inSheet = false});
  final bool inSheet;

  @override
  ConsumerState<RedeemForm> createState() => _RedeemFormState();
}

class _RedeemFormState extends ConsumerState<RedeemForm> {
  final _code = TextEditingController();
  final _pin = TextEditingController();
  String? _codeErr;
  String? _pinErr;
  String? _info;
  bool _busy = false;
  bool _checking = false;

  @override
  void dispose() {
    _code.dispose();
    _pin.dispose();
    super.dispose();
  }

  bool _validate({bool pin = true}) {
    final l10n = context.l10n;
    setState(() {
      _codeErr = _code.text.length == 16 ? null : l10n.giftCodeInvalid;
      _pinErr = !pin || RegExp(r'^\d{4}$').hasMatch(_pin.text) ? null : l10n.giftPinInvalid;
      _info = null;
    });
    return _codeErr == null && _pinErr == null;
  }

  Future<void> _redeem() async {
    if (!_validate()) return;
    final l10n = context.l10n;
    setState(() => _busy = true);
    try {
      final r = await ref.read(accountRepositoryProvider).redeemGiftCard(_code.text, _pin.text);
      ref.invalidate(walletProvider);
      ref.invalidate(walletDetailProvider);
      ref.invalidate(walletTxProvider);
      ref.invalidate(cartProvider); // wallet toggle in the cart reads the balance
      if (!mounted) return;
      final msg = l10n.giftRedeemed(moneyStr(context, r.amount, r.currency));
      _code.clear();
      _pin.clear();
      if (widget.inSheet) Navigator.of(context).pop();
      NawyToast.show(context, msg, type: ToastType.success);
    } catch (e) {
      if (!mounted) return;
      setState(() {
        if (e is ApiException) {
          _codeErr = e.fieldError('code') ?? (e.errors.isEmpty ? apiErrorText(l10n, e) : null);
          _pinErr = e.fieldError('pin');
        } else {
          _codeErr = apiErrorText(l10n, e);
        }
      });
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _check() async {
    if (!_validate(pin: false)) return;
    final l10n = context.l10n;
    setState(() => _checking = true);
    try {
      final b = await ref.read(accountRepositoryProvider).giftCardBalance(_code.text);
      if (!mounted) return;
      setState(() => _info = b.found ? l10n.giftBalanceIs(moneyStr(context, b.balance, b.currency)) : null);
      if (!b.found) setState(() => _codeErr = l10n.giftNotFound);
    } catch (e) {
      if (mounted) setState(() => _codeErr = apiErrorText(l10n, e));
    } finally {
      if (mounted) setState(() => _checking = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      mainAxisSize: MainAxisSize.min,
      children: [
        NawyTextField(
          id: 'giftcard.code',
          label: l10n.giftCode,
          hint: l10n.giftCodeHint,
          controller: _code,
          errorText: _codeErr,
          inputFormatters: [giftCodeFormatter],
          textInputAction: TextInputAction.next,
        ),
        const SizedBox(height: NawySpace.s12),
        Row(
          crossAxisAlignment: CrossAxisAlignment.end,
          children: [
            Expanded(
              child: NawyTextField(
                id: 'giftcard.pin',
                label: l10n.giftPin,
                hint: l10n.giftPinHint,
                controller: _pin,
                obscure: true,
                errorText: _pinErr,
                keyboardType: TextInputType.number,
                inputFormatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(4)],
                onSubmitted: (_) => _redeem(),
              ),
            ),
            const SizedBox(width: NawySpace.s8),
            Padding(
              padding: EdgeInsets.only(bottom: _pinErr == null ? 0 : 20),
              child: NawyButton(id: 'giftcard.redeem', label: l10n.giftRedeem, size: NawyButtonSize.large, loading: _busy, onPressed: _redeem),
            ),
          ],
        ),
        const SizedBox(height: NawySpace.s4),
        Row(
          children: [
            TestId(
              id: 'giftcard.check',
              child: TextButton(
                onPressed: _checking ? null : _check,
                child: Text(l10n.giftCheckBalance, style: NawyText.labelMd.copyWith(color: c.textLink)),
              ),
            ),
            if (_checking) const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2)),
            if (_info != null)
              Expanded(
                child: TestId(
                  id: 'giftcard.balance',
                  child: Text(
                    _info!,
                    textAlign: TextAlign.end,
                    style: NawyText.bodyMdStrong.copyWith(color: c.textPositive),
                  ),
                ),
              ),
          ],
        ),
      ],
    );
  }
}

// ───────────────────────── Gift cards (Figma 16) ─────────────────────────

/// Account › Gift cards (Figma 16 `21:4418`): Buy | My cards & redeem. The
/// store itself (amounts, purchase) is P8, so Buy links to it; this screen
/// opens on "My cards & redeem".
class GiftCardsScreen extends ConsumerStatefulWidget {
  const GiftCardsScreen({super.key});

  @override
  ConsumerState<GiftCardsScreen> createState() => _GiftCardsScreenState();
}

class _GiftCardsScreenState extends ConsumerState<GiftCardsScreen> {
  int _tab = 1;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return AccountPage(
      title: l10n.acctGiftCards,
      bottom: PreferredSize(
        preferredSize: const Size.fromHeight(60),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(NawySpace.gutter, 0, NawySpace.gutter, NawySpace.s12),
          child: NawySegmentedControl(
            id: 'giftcards.tab',
            labels: [l10n.giftCardsBuy, l10n.giftCardsMine],
            selectedIndex: _tab,
            onChanged: (i) => setState(() => _tab = i),
          ),
        ),
      ),
      body: _tab == 0
          ? GiftCardStoreBody(onRedeem: () => setState(() => _tab = 1))
          : const _MyCardsTab(),
    );
  }
}

class _MyCardsTab extends ConsumerWidget {
  const _MyCardsTab();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final wallet = ref.watch(walletDetailProvider).value;
    final mine = ref.watch(myGiftCardsProvider);
    return ListView(
      padding: const EdgeInsets.all(NawySpace.gutter),
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(NawyRadius.xl),
          child: AspectRatio(aspectRatio: 2.4, child: Image.asset(Illustrations.giftcardDefault, fit: BoxFit.cover, excludeFromSemantics: true)),
        ),
        const SizedBox(height: NawySpace.s12),
        SurfaceCard(
          id: 'giftcards.redeem.card',
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(l10n.giftHaveCard, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
              const SizedBox(height: NawySpace.s12),
              const RedeemForm(),
            ],
          ),
        ),
        const SizedBox(height: NawySpace.s12),
        ListGroup(
          children: [
            ListRow(
              id: 'giftcards.wallet',
              icon: LucideIcons.wallet,
              title: l10n.giftWalletBalance,
              value: wallet == null ? null : moneyStr(context, wallet.balance, wallet.currency),
              divider: false,
              onTap: () => context.go(Routes.wallet),
            ),
          ],
        ),
        const SizedBox(height: NawySpace.s16),
        GroupTitle(l10n.giftMyCards),
        AsyncList<List<OwnedGiftCard>>(
          value: mine,
          onRetry: () => ref.invalidate(myGiftCardsProvider),
          empty: SurfaceCard(
            id: 'giftcards.mine.empty',
            child: Text(
              l10n.giftNoCards,
              textAlign: TextAlign.center,
              style: NawyText.bodyMd.copyWith(color: c.textSecondary),
            ),
          ),
          builder: (list) => ListGroup(
            children: [
              for (final (i, g) in list.indexed)
                ListRow(
                  id: 'giftcards.mine.${g.id}',
                  icon: LucideIcons.gift,
                  title: g.maskedCode ?? moneyStr(context, g.amount, g.currency),
                  value: moneyStr(context, g.balance ?? g.amount, g.currency),
                  type: ListRowType.value,
                  divider: i < list.length - 1,
                ),
            ],
          ),
        ),
      ],
    );
  }
}

// ───────────────────────── Payments ─────────────────────────

/// Account › Payments. No saved-cards API (G39): shows the methods the
/// country accepts (`/payment-gateways`) and the payment history.
class PaymentsScreen extends ConsumerWidget {
  const PaymentsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final gateways = ref.watch(countryGatewaysProvider);
    final history = ref.watch(paymentHistoryProvider);
    return AccountPage(
      title: l10n.acctPayments,
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(countryGatewaysProvider);
          ref.invalidate(paymentHistoryProvider);
          await ref.read(paymentHistoryProvider.future);
        },
        child: ListView(
          padding: const EdgeInsets.all(NawySpace.gutter),
          children: [
            GroupTitle(l10n.paymentsMethods),
            AsyncList<List<PaymentGateway>>(
              value: gateways,
              onRetry: () => ref.invalidate(countryGatewaysProvider),
              empty: const SizedBox.shrink(),
              builder: (list) => ListGroup(
                children: [
                  for (final (i, g) in list.indexed)
                    TestId(
                      id: 'payments.method.${g.code}',
                      child: ListRow(
                        icon: gatewayIcon(g),
                        title: context.tr(g.name).isEmpty ? paymentMethodLabel(context, g.code) : context.tr(g.name),
                        trailing: const SizedBox.shrink(),
                        divider: i < list.length - 1,
                      ),
                    ),
                ],
              ),
            ),
            const SizedBox(height: NawySpace.s8),
            SurfaceCard(
              id: 'payments.cards.soon',
              color: c.statusInfoSubtle,
              child: Row(
                children: [
                  Icon(LucideIcons.creditCard, size: NawySize.iconMd, color: c.statusInfo),
                  const SizedBox(width: NawySpace.s8),
                  Expanded(
                    child: Text(l10n.paymentsSavedCardsSoon, style: NawyText.bodySm.copyWith(color: c.textPrimary)),
                  ),
                ],
              ),
            ),
            const SizedBox(height: NawySpace.s16),
            GroupTitle(l10n.paymentsHistory),
            AsyncList<Paginated<PaymentRecord>>(
              value: history,
              onRetry: () => ref.invalidate(paymentHistoryProvider),
              isEmpty: (p) => p.items.isEmpty,
              empty: SurfaceCard(
                id: 'payments.history.empty',
                child: Text(
                  l10n.paymentsEmpty,
                  textAlign: TextAlign.center,
                  style: NawyText.bodyMd.copyWith(color: c.textSecondary),
                ),
              ),
              builder: (p) => ListGroup(
                children: [
                  for (final (i, r) in p.items.indexed)
                    TestId(
                      id: 'payments.history.${r.id}',
                      child: InkWell(
                        onTap: r.orderNumber == null ? null : () => context.push(Routes.order(r.orderNumber!)),
                        child: Column(
                          children: [
                            Padding(
                              padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter, vertical: NawySpace.s12),
                              child: Row(
                                children: [
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          r.orderNumber ?? (r.type == 'refund' ? l10n.paymentTypeRefund : l10n.paymentTypeSale),
                                          style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary),
                                        ),
                                        Text(
                                          [
                                            paymentMethodLabel(context, r.gateway),
                                            if (r.createdAt != null) dayLabel(context, r.createdAt),
                                          ].where((s) => s.isNotEmpty).join(' · '),
                                          style: NawyText.bodySm.copyWith(color: c.textSecondary),
                                        ),
                                      ],
                                    ),
                                  ),
                                  Column(
                                    crossAxisAlignment: CrossAxisAlignment.end,
                                    children: [
                                      Text(moneyStr(context, r.amount, r.currency), style: NawyText.priceSm.copyWith(color: c.textPrimary)),
                                      if (r.status != null) StatusPill(status: r.status!, label: statusLabel(l10n, r.status)),
                                    ],
                                  ),
                                ],
                              ),
                            ),
                            if (i < p.items.length - 1) const Divider(indent: NawySpace.gutter, endIndent: NawySpace.gutter),
                          ],
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
