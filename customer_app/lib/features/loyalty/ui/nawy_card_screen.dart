import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart' show NumberFormat;
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../account/ui/account_widgets.dart';
import '../../account/ui/settings_screens.dart' show qrSvg;
import '../../checkout/ui/commerce_widgets.dart';
import '../data/loyalty_models.dart';
import '../data/loyalty_repository.dart';
import '../providers/loyalty_providers.dart';

/// Points as the storefront shows them: Western digits, up to 2 decimals.
String pointsStr(num? v) => NumberFormat('#,##0.##', 'en_US').format(v ?? 0);

/// Account › Nawy card & points (M1-02), the app twin of the storefront
/// `/nawy-card` page: card (tier, balance, value, member QR refreshed every
/// 60 s, member number, tier progress), summary, how it works, points
/// history with filters and in-store purchases.
class NawyCardScreen extends ConsumerWidget {
  const NawyCardScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final summary = ref.watch(loyaltySummaryProvider);
    return AccountPage(
      title: l10n.ncTitle,
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(loyaltySummaryProvider);
          ref.invalidate(loyaltyHistoryProvider);
          ref.invalidate(storePurchasesProvider);
          await ref.read(loyaltySummaryProvider.future);
        },
        child: summary.hasError && !summary.hasValue
            ? ErrorState(error: summary.error!, onRetry: () => ref.invalidate(loyaltySummaryProvider))
            : ListView(
                padding: const EdgeInsets.all(NawySpace.gutter),
                children: [
                  Text(l10n.ncSubtitle, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
                  const SizedBox(height: NawySpace.s12),
                  _LoyaltyCard(summary: summary.value),
                  if (summary.value case final s? when !s.enabled) ...[
                    const SizedBox(height: NawySpace.s12),
                    SurfaceCard(
                      id: 'nawycard.disabled',
                      child: Text(l10n.ncDisabled, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
                    ),
                  ],
                  if (summary.value case final s? when s.enabled) ...[
                    const SizedBox(height: NawySpace.s16),
                    GroupTitle(l10n.ncSummary),
                    _SummaryGrid(summary: s),
                    const SizedBox(height: NawySpace.s16),
                    _HowItWorks(summary: s),
                  ],
                  const SizedBox(height: NawySpace.s16),
                  GroupTitle(l10n.ncHistory),
                  const _HistorySection(),
                  const SizedBox(height: NawySpace.s16),
                  GroupTitle(l10n.ncStorePurchases),
                  const _PurchasesSection(),
                  const SizedBox(height: NawySpace.s24),
                ],
              ),
      ),
    );
  }
}

// ───────────────────────── Card ─────────────────────────

/// The card: teal gradient (storefront #11535F → #06807F), yellow brand + tier
/// pill, balance and its value, member QR, member number, tier progress.
class _LoyaltyCard extends StatelessWidget {
  const _LoyaltyCard({required this.summary});
  final LoyaltySummary? summary;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final lang = context.lang;
    final s = summary;
    final onCard = c.textOnBrand;
    final muted = onCard.withValues(alpha: 0.8);
    return TestId(
      id: 'nawycard.card',
      child: Container(
        padding: const EdgeInsets.all(NawySpace.s20),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(NawyRadius.xl),
          boxShadow: NawyShadows.e2,
          gradient: LinearGradient(
            begin: AlignmentDirectional.topStart,
            end: AlignmentDirectional.bottomEnd,
            colors: [c.bgHeaderDeep, c.bgHeader],
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Wrap(
                        spacing: NawySpace.s8,
                        crossAxisAlignment: WrapCrossAlignment.center,
                        children: [
                          Text(l10n.ncBrand, style: NawyText.titleMd.copyWith(color: c.brandAccent, fontWeight: FontWeight.w900)),
                          if (s?.tier case final tier?)
                            TestId(
                              id: 'nawycard.tier',
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: NawySpace.s8, vertical: NawySpace.s2),
                                decoration: BoxDecoration(color: c.brandAccent, borderRadius: BorderRadius.circular(NawyRadius.full)),
                                child: Text(tier.nameFor(lang), style: NawyText.micro.copyWith(color: c.textOnAccent)),
                              ),
                            ),
                        ],
                      ),
                      const SizedBox(height: NawySpace.s12),
                      Text(l10n.ncBalance, style: NawyText.bodySm.copyWith(color: muted)),
                      if (s == null)
                        const Padding(
                          padding: EdgeInsets.symmetric(vertical: NawySpace.s12),
                          child: SizedBox(width: 120, child: LinearProgressIndicator()),
                        )
                      else ...[
                        TestId(
                          id: 'nawycard.balance',
                          child: Text(pointsStr(s.balance), style: NawyText.display.copyWith(color: onCard, fontSize: 32, height: 1.2)),
                        ),
                        if (s.enabled)
                          Text(
                            l10n.ncWorth(moneyStr(context, s.balanceValue, s.currency)),
                            style: NawyText.bodySmStrong.copyWith(color: c.brandAccent),
                          ),
                        if (s.pending > 0) ...[
                          const SizedBox(height: NawySpace.s2),
                          Text(l10n.ncPending(pointsStr(s.pending)), style: NawyText.caption.copyWith(color: muted)),
                        ],
                      ],
                    ],
                  ),
                ),
                const SizedBox(width: NawySpace.s12),
                const _CardQr(),
              ],
            ),
            const SizedBox(height: NawySpace.s16),
            Row(
              children: [
                if (s?.memberNumber case final number?)
                  Expanded(
                    child: TestId(
                      id: 'nawycard.member',
                      child: InkWell(
                        onTap: () {
                          Clipboard.setData(ClipboardData(text: number));
                          NawyToast.show(context, l10n.ncMemberCopied, type: ToastType.success);
                        },
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(l10n.ncMemberNumber, style: NawyText.caption.copyWith(color: muted)),
                            Text(number, textDirection: TextDirection.ltr, style: NawyText.labelMd.copyWith(color: onCard, letterSpacing: 1)),
                          ],
                        ),
                      ),
                    ),
                  )
                else
                  const Spacer(),
                if (s?.nextExpiryDate case final date?)
                  Flexible(
                    child: Text(
                      l10n.ncExpiring(pointsStr(s?.nextExpiryPoints), shortDate(context, date, weekday: false, year: true)),
                      textAlign: TextAlign.end,
                      style: NawyText.caption.copyWith(color: muted),
                    ),
                  ),
              ],
            ),
            if (s != null && s.enabled && s.tier != null) ...[
              const SizedBox(height: NawySpace.s12),
              ClipRRect(
                borderRadius: BorderRadius.circular(NawyRadius.full),
                child: LinearProgressIndicator(
                  value: s.nextTier == null ? 1 : s.tierProgressPct / 100,
                  minHeight: 6,
                  backgroundColor: onCard.withValues(alpha: 0.2),
                  color: c.brandAccent,
                ),
              ),
              const SizedBox(height: NawySpace.s6),
              Text(
                s.nextTier == null ? l10n.ncTopTier : l10n.ncToNextTier(pointsStr(s.nextTier!.pointsNeeded), s.nextTier!.nameFor(lang)),
                style: NawyText.caption.copyWith(color: onCard.withValues(alpha: 0.9)),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

/// Member QR: a signed single-use token from `/loyalty/card-token`, refreshed
/// every 60 s and whenever the app comes back to the foreground (a screenshot
/// therefore never works at the till). Tap to enlarge for the cashier.
class _CardQr extends ConsumerStatefulWidget {
  const _CardQr();

  @override
  ConsumerState<_CardQr> createState() => _CardQrState();
}

class _CardQrState extends ConsumerState<_CardQr> with WidgetsBindingObserver {
  static const _refreshEvery = 60;

  final _token = ValueNotifier<CardToken?>(null);
  final _secondsLeft = ValueNotifier<int>(_refreshEvery);
  Timer? _ticker;
  bool _failed = false;
  bool _loading = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _refresh();
    _ticker = Timer.periodic(const Duration(seconds: 1), (_) {
      if (_secondsLeft.value <= 1) {
        _refresh();
      } else {
        _secondsLeft.value--;
      }
    });
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) _refresh();
  }

  Future<void> _refresh() async {
    if (_loading) return;
    _loading = true;
    _secondsLeft.value = _refreshEvery;
    try {
      final token = await ref.read(loyaltyRepositoryProvider).cardToken();
      if (!mounted) return;
      _token.value = token;
      if (_failed) setState(() => _failed = false);
    } catch (_) {
      if (mounted && !_failed) setState(() => _failed = true);
    } finally {
      _loading = false;
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _ticker?.cancel();
    _token.dispose();
    _secondsLeft.dispose();
    super.dispose();
  }

  void _enlarge() {
    final l10n = context.l10n;
    showDialog<void>(
      context: context,
      builder: (ctx) => Dialog(
        child: Padding(
          padding: const EdgeInsets.all(NawySpace.s24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(l10n.ncShowQr, style: NawyText.titleMd.copyWith(color: ctx.colors.textPrimary)),
              const SizedBox(height: NawySpace.s16),
              _QrImage(token: _token, size: 240, failedText: l10n.ncQrUnavailable),
              const SizedBox(height: NawySpace.s12),
              _Countdown(seconds: _secondsLeft, color: ctx.colors.textSecondary),
              const SizedBox(height: NawySpace.s8),
              Text(l10n.ncInStoreHint, textAlign: TextAlign.center, style: NawyText.bodySm.copyWith(color: ctx.colors.textSecondary)),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final muted = c.textOnBrand.withValues(alpha: 0.8);
    return Column(
      children: [
        TestId(
          id: 'nawycard.qr',
          child: Semantics(
            button: true,
            label: l10n.ncShowQr,
            child: GestureDetector(
              onTap: _enlarge,
              child: Container(
                width: 96,
                height: 96,
                padding: const EdgeInsets.all(NawySpace.s6),
                decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(NawyRadius.md)),
                child: _QrImage(token: _token, size: 84, failedText: _failed ? l10n.ncQrUnavailable : null),
              ),
            ),
          ),
        ),
        const SizedBox(height: NawySpace.s4),
        TestId(
          id: 'nawycard.qr.refresh',
          child: InkWell(
            onTap: _refresh,
            borderRadius: BorderRadius.circular(NawyRadius.sm),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: NawySpace.s4, vertical: NawySpace.s2),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(LucideIcons.refreshCw, size: 12, color: muted),
                  const SizedBox(width: NawySpace.s4),
                  _Countdown(seconds: _secondsLeft, color: muted),
                ],
              ),
            ),
          ),
        ),
      ],
    );
  }
}

class _Countdown extends StatelessWidget {
  const _Countdown({required this.seconds, required this.color});
  final ValueListenable<int> seconds;
  final Color color;

  @override
  Widget build(BuildContext context) => ValueListenableBuilder<int>(
    valueListenable: seconds,
    builder: (context, s, _) => Text(context.l10n.ncQrRefreshIn(s), style: NawyText.micro.copyWith(color: color, fontWeight: FontWeight.w500)),
  );
}

class _QrImage extends StatelessWidget {
  const _QrImage({required this.token, required this.size, this.failedText});
  final ValueListenable<CardToken?> token;
  final double size;
  final String? failedText;

  @override
  Widget build(BuildContext context) => ValueListenableBuilder<CardToken?>(
    valueListenable: token,
    builder: (context, t, _) {
      if (t == null || t.token.isEmpty) {
        return SizedBox(
          width: size,
          height: size,
          child: Center(
            child: failedText != null
                ? Text(failedText!, textAlign: TextAlign.center, style: NawyText.micro.copyWith(color: context.colors.textSecondary))
                : const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2)),
          ),
        );
      }
      return Semantics(
        image: true,
        label: context.l10n.ncQrLabel,
        child: SvgPicture.string(qrSvg(t.token), width: size, height: size),
      );
    },
  );
}

// ───────────────────────── Summary + how it works ─────────────────────────

class _SummaryGrid extends StatelessWidget {
  const _SummaryGrid({required this.summary});
  final LoyaltySummary summary;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final s = summary;
    final tiles = [
      (id: 'available', label: l10n.ncSummaryAvailable, value: pointsStr(s.balance)),
      (id: 'pending', label: l10n.ncSummaryPending, value: pointsStr(s.pending)),
      (id: 'value', label: l10n.ncSummaryValue, value: moneyStr(context, s.balanceValue, s.currency)),
      (id: 'tier', label: l10n.ncSummaryTier, value: s.tier?.nameFor(context.lang) ?? '—'),
    ];
    return Column(
      children: [
        for (var row = 0; row < 2; row++) ...[
          if (row > 0) const SizedBox(height: NawySpace.s8),
          Row(
            children: [
              for (var col = 0; col < 2; col++) ...[
                if (col > 0) const SizedBox(width: NawySpace.s8),
                Expanded(child: _StatTile(id: 'nawycard.summary.${tiles[row * 2 + col].id}', label: tiles[row * 2 + col].label, value: tiles[row * 2 + col].value)),
              ],
            ],
          ),
        ],
      ],
    );
  }
}

class _StatTile extends StatelessWidget {
  const _StatTile({required this.id, required this.label, required this.value});
  final String id;
  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return SurfaceCard(
      id: id,
      padding: const EdgeInsets.all(NawySpace.s12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
          const SizedBox(height: NawySpace.s2),
          Text(value, maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
        ],
      ),
    );
  }
}

class _HowItWorks extends StatelessWidget {
  const _HowItWorks({required this.summary});
  final LoyaltySummary summary;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final s = summary;
    final body = NawyText.bodyMd.copyWith(color: c.textSecondary);
    return SurfaceCard(
      id: 'nawycard.how',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(l10n.ncHowItWorks, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
          const SizedBox(height: NawySpace.s8),
          Text(l10n.ncEarnRule(pointsStr(s.earnRate), s.currency ?? ''), style: body),
          const SizedBox(height: NawySpace.s4),
          Text(l10n.ncRedeemRule(moneyStr(context, s.pointValue * 100, s.currency), pointsStr(s.minRedeem), pointsStr(s.maxRedeemPct)), style: body),
          if (s.expiryMonths case final months? when months > 0) ...[
            const SizedBox(height: NawySpace.s4),
            Text(l10n.ncExpiryRule('$months'), style: body),
          ],
          if (s.tier?.benefits case final benefits? when benefits.isNotEmpty) ...[
            const SizedBox(height: NawySpace.s4),
            Text(benefits, style: body),
          ],
          const SizedBox(height: NawySpace.s12),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(NawySpace.s12),
            decoration: BoxDecoration(color: c.brandPrimarySubtle, borderRadius: BorderRadius.circular(NawyRadius.md)),
            child: Text(l10n.ncInStoreHint, style: NawyText.bodySmStrong.copyWith(color: c.textBrand)),
          ),
        ],
      ),
    );
  }
}

// ───────────────────────── Points history ─────────────────────────

String loyaltyFilterLabel(AppLocalizations l10n, LoyaltyFilter f) => switch (f) {
  LoyaltyFilter.all => l10n.ncFilterAll,
  LoyaltyFilter.inStore => l10n.ncFilterInStore,
  LoyaltyFilter.online => l10n.ncFilterOnline,
  LoyaltyFilter.redeemed => l10n.ncFilterRedeemed,
  LoyaltyFilter.expired => l10n.ncFilterExpired,
};

String loyaltyTypeLabel(AppLocalizations l10n, LoyaltyTxn t) => switch (t.type) {
  'earn' => l10n.ncTypeEarn,
  'redeem' => l10n.ncTypeRedeem,
  'expire' => l10n.ncTypeExpire,
  'reverse_earn' => l10n.ncTypeReverseEarn,
  'reverse_redeem' => l10n.ncTypeReverseRedeem,
  'adjust' => l10n.ncTypeAdjust,
  'signup_bonus' => l10n.ncTypeSignupBonus,
  'referral_bonus' => l10n.ncTypeReferralBonus,
  'migration_opening' => l10n.ncTypeMigrationOpening,
  _ => t.label ?? t.type,
};

String? loyaltyStatusLabel(AppLocalizations l10n, LoyaltyTxn t) => switch (t.status) {
  'pending' => l10n.ncStatusPending,
  'available' => l10n.ncStatusAvailable,
  'void' => l10n.ncStatusVoid,
  _ => t.statusLabel,
};

class _HistorySection extends ConsumerWidget {
  const _HistorySection();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final filter = ref.watch(loyaltyFilterProvider);
    final history = ref.watch(loyaltyHistoryProvider);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          child: Row(
            children: [
              for (final f in LoyaltyFilter.values) ...[
                NawyChip(
                  id: 'nawycard.filter.${f.api}',
                  label: loyaltyFilterLabel(l10n, f),
                  selected: f == filter,
                  onTap: () => ref.read(loyaltyFilterProvider.notifier).set(f),
                ),
                const SizedBox(width: NawySpace.s8),
              ],
            ],
          ),
        ),
        const SizedBox(height: NawySpace.s12),
        // A filter switch keeps the old page as `value` while loading: show the skeleton instead.
        AsyncList<LoyaltyHistory>(
          value: history.isLoading && history.value?.filter != filter ? const AsyncLoading() : history,
          onRetry: () => ref.invalidate(loyaltyHistoryProvider),
          isEmpty: (h) => h.items.isEmpty,
          empty: SurfaceCard(
            id: 'nawycard.history.empty',
            child: Text(l10n.ncEmptyHistory, textAlign: TextAlign.center, style: NawyText.bodyMd.copyWith(color: context.colors.textSecondary)),
          ),
          builder: (h) => Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              SurfaceCard(
                id: 'nawycard.history',
                padding: EdgeInsets.zero,
                child: Column(
                  children: [
                    for (final (i, t) in h.items.indexed) _TxnRow(txn: t, divider: i < h.items.length - 1),
                  ],
                ),
              ),
              if (h.hasMore) ...[
                const SizedBox(height: NawySpace.s8),
                NawyButton(
                  id: 'nawycard.history.more',
                  label: l10n.ncLoadMore,
                  style: NawyButtonStyle.secondary,
                  size: NawyButtonSize.medium,
                  loading: h.loadingMore,
                  onPressed: () => ref.read(loyaltyHistoryProvider.notifier).loadMore(),
                ),
              ],
            ],
          ),
        ),
      ],
    );
  }
}

class _TxnRow extends StatelessWidget {
  const _TxnRow({required this.txn, required this.divider});
  final LoyaltyTxn txn;
  final bool divider;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final t = txn;
    final positive = t.points >= 0;
    final meta = [
      if (t.createdAt != null) shortDate(context, t.createdAt!, weekday: false, year: true),
      ?t.store,
      ?loyaltyStatusLabel(l10n, t),
    ].join(' · ');
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: NawySpace.s16, vertical: NawySpace.s12),
      decoration: BoxDecoration(border: divider ? Border(bottom: BorderSide(color: c.borderDefault)) : null),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(color: positive ? c.statusSuccessSubtle : c.statusErrorSubtle, shape: BoxShape.circle),
            child: Icon(
              t.channel == 'in_store' ? LucideIcons.store : LucideIcons.globe,
              size: NawySize.iconSm,
              color: positive ? c.statusSuccess : c.statusError,
            ),
          ),
          const SizedBox(width: NawySpace.s12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(loyaltyTypeLabel(l10n, t), style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                if (meta.isNotEmpty) Text(meta, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                if (t.reference case final ref? when ref.isNotEmpty)
                  Text(ref, textDirection: TextDirection.ltr, style: NawyText.caption.copyWith(color: c.textTertiary)),
                if (t.expiresAt != null && positive)
                  Text(l10n.ncExpiresOn(shortDate(context, t.expiresAt!, weekday: false, year: true)), style: NawyText.caption.copyWith(color: c.textTertiary)),
              ],
            ),
          ),
          const SizedBox(width: NawySpace.s8),
          Text(
            '${positive ? '+' : '−'}${pointsStr(t.points.abs())}',
            textDirection: TextDirection.ltr,
            style: NawyText.priceSm.copyWith(color: t.status == 'void' ? c.textTertiary : (positive ? c.textPositive : c.textNegative)),
          ),
        ],
      ),
    );
  }
}

// ───────────────────────── In-store purchases ─────────────────────────

String saleStatusLabel(AppLocalizations l10n, StorePurchase s) => switch (s.status) {
  'completed' => l10n.ncSaleCompleted,
  'voided' => l10n.ncSaleVoided,
  'partially_refunded' => l10n.ncSalePartiallyRefunded,
  'refunded' => l10n.ncSaleRefunded,
  _ => s.statusLabel ?? s.status ?? '',
};

class _PurchasesSection extends ConsumerWidget {
  const _PurchasesSection();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    return AsyncList<List<StorePurchase>>(
      value: ref.watch(storePurchasesProvider),
      onRetry: () => ref.invalidate(storePurchasesProvider),
      empty: SurfaceCard(
        id: 'nawycard.purchases.empty',
        child: Text(l10n.ncEmptyPurchases, textAlign: TextAlign.center, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
      ),
      builder: (list) => SurfaceCard(
        id: 'nawycard.purchases',
        padding: EdgeInsets.zero,
        child: Column(
          children: [
            for (final (i, sale) in list.indexed)
              InkWell(
                key: ValueKey(sale.saleNumber),
                onTap: () => context.push(Routes.storePurchase(sale.saleNumber)),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: NawySpace.s16, vertical: NawySpace.s12),
                  decoration: BoxDecoration(border: i < list.length - 1 ? Border(bottom: BorderSide(color: c.borderDefault)) : null),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(sale.store ?? '—', maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                            Text(
                              [sale.saleNumber, if (sale.createdAt != null) shortDate(context, sale.createdAt!, weekday: false, year: true)].join(' · '),
                              style: NawyText.bodySm.copyWith(color: c.textSecondary),
                            ),
                            Text('${l10n.ncItems(sale.itemsCount)} · ${saleStatusLabel(l10n, sale)}', style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                          ],
                        ),
                      ),
                      const SizedBox(width: NawySpace.s8),
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          Text(moneyStr(context, sale.total, sale.currency), style: NawyText.priceSm.copyWith(color: c.textPrimary)),
                          if (sale.pointsEarned > 0)
                            Text(l10n.ncPointsEarned(pointsStr(sale.pointsEarned)), style: NawyText.bodySm.copyWith(color: c.textPositive)),
                        ],
                      ),
                      const SizedBox(width: NawySpace.s4),
                      Icon(LucideIcons.chevronRightDir, size: NawySize.iconSm, color: c.iconSecondary),
                    ],
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

/// One in-store receipt (`/store-purchases/{saleNumber}`): lines, totals, payments, points.
class StorePurchaseScreen extends ConsumerWidget {
  const StorePurchaseScreen({super.key, required this.saleNumber});
  final String saleNumber;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final sale = ref.watch(storePurchaseProvider(saleNumber));
    return AccountPage(
      title: l10n.ncReceipt(saleNumber),
      body: sale.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => ErrorState(error: e, onRetry: () => ref.invalidate(storePurchaseProvider(saleNumber))),
        data: (s) {
          Widget line(String label, String value, {TextStyle? style}) => Padding(
            padding: const EdgeInsets.symmetric(vertical: NawySpace.s4),
            child: Row(
              children: [
                Expanded(child: Text(label, style: style ?? NawyText.bodyMd.copyWith(color: c.textSecondary))),
                Text(value, style: style ?? NawyText.bodyMd.copyWith(color: c.textPrimary)),
              ],
            ),
          );
          return ListView(
            padding: const EdgeInsets.all(NawySpace.gutter),
            children: [
              SurfaceCard(
                id: 'receipt.header',
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(child: Text(s.store ?? '—', style: NawyText.titleSm.copyWith(color: c.textPrimary))),
                        StatusPill(status: s.status ?? '', label: saleStatusLabel(l10n, s)),
                      ],
                    ),
                    const SizedBox(height: NawySpace.s4),
                    Text(
                      [s.saleNumber, if (s.createdAt != null) dateTime(context, s.createdAt!)].join(' · '),
                      style: NawyText.bodySm.copyWith(color: c.textSecondary),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: NawySpace.s12),
              SurfaceCard(
                id: 'receipt.items',
                child: Column(
                  children: [
                    for (final item in s.items)
                      Padding(
                        padding: const EdgeInsets.symmetric(vertical: NawySpace.s6),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(item.description, style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
                                  Text(
                                    '${pointsStr(item.qty)} × ${moneyStr(context, item.unitPrice, s.currency)}',
                                    style: NawyText.bodySm.copyWith(color: c.textSecondary),
                                  ),
                                  if (item.refundedQty > 0)
                                    Text(l10n.ncRefundedQty(pointsStr(item.refundedQty)), style: NawyText.bodySm.copyWith(color: c.textNegative)),
                                ],
                              ),
                            ),
                            Text(moneyStr(context, item.lineTotal, s.currency), style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                          ],
                        ),
                      ),
                    Divider(color: c.borderDefault),
                    if (s.subtotal != null) line(l10n.ncSubtotal, moneyStr(context, s.subtotal, s.currency)),
                    if ((s.discountTotal ?? 0) > 0) line(l10n.ncDiscount, '−${moneyStr(context, s.discountTotal, s.currency)}'),
                    if ((s.taxTotal ?? 0) > 0) line(l10n.ncTax, moneyStr(context, s.taxTotal, s.currency)),
                    line(l10n.ncTotal, moneyStr(context, s.total, s.currency), style: NawyText.priceMd.copyWith(color: c.textPrimary)),
                  ],
                ),
              ),
              if (s.payments.isNotEmpty) ...[
                const SizedBox(height: NawySpace.s12),
                GroupTitle(l10n.ncPayments),
                SurfaceCard(
                  id: 'receipt.payments',
                  child: Column(children: [for (final p in s.payments) line(p.label, moneyStr(context, p.amount, s.currency))]),
                ),
              ],
              if (s.pointsEarned > 0 || s.pointsRedeemed > 0) ...[
                const SizedBox(height: NawySpace.s12),
                SurfaceCard(
                  id: 'receipt.points',
                  child: Column(
                    children: [
                      if (s.pointsEarned > 0) line(l10n.ncTypeEarn, l10n.ncPointsEarned(pointsStr(s.pointsEarned))),
                      if (s.pointsRedeemed > 0) line(l10n.ncTypeRedeem, l10n.ncPointsRedeemed(pointsStr(s.pointsRedeemed))),
                    ],
                  ),
                ),
              ],
            ],
          );
        },
      ),
    );
  }
}
