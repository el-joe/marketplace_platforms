import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/money.dart';
import '../../../core/widgets/widgets.dart';
import '../../home/ui/home_header.dart';
import '../../product/ui/shop_product_card.dart';
import '../data/vertical_models.dart';
import '../data/verticals_repository.dart';
import 'classifieds_screens.dart' show AsyncValueView;
import 'vertical_auth.dart';
import 'vertical_widgets.dart';

/// One marketer's type (cards, profile); [marketerTypeFilterLabel] is the plural for chips.
String marketerTypeLabel(AppLocalizations l10n, String? type) => switch (type) {
  'influencer' => l10n.mkOneInfluencer,
  'affiliate' => l10n.mkOneAffiliate,
  'agency' => l10n.mkOneAgency,
  'broker' => l10n.mkOneBroker,
  _ => l10n.mkOneOther,
};

String marketerTypeFilterLabel(AppLocalizations l10n, String? type) => switch (type) {
  'influencer' => l10n.mkTypeInfluencer,
  'affiliate' => l10n.mkTypeAffiliate,
  'agency' => l10n.mkTypeAgency,
  'broker' => l10n.mkTypeBroker,
  _ => l10n.mkTypeOther,
};

// ───────────────────────── Directory (Figma 19 `23:4208`) ─────────────────────────

class MarketersScreen extends ConsumerStatefulWidget {
  const MarketersScreen({super.key});

  @override
  ConsumerState<MarketersScreen> createState() => _MarketersScreenState();
}

class _MarketersScreenState extends ConsumerState<MarketersScreen> {
  final _q = TextEditingController();
  String? _type;

  @override
  void dispose() {
    _q.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final v = ref.watch(marketersProvider);
    final all = v.value?.items ?? const <Marketer>[];
    final types = {for (final m in all) ?m.type}.toList();
    final q = _q.text.trim().toLowerCase();
    final items = all
        .where((m) => _type == null || m.type == _type)
        .where((m) => q.isEmpty || m.name.toLowerCase().contains(q) || (m.specialty.en ?? '').toLowerCase().contains(q) || (m.specialty.ar ?? '').contains(q))
        .toList();

    return Scaffold(
      backgroundColor: c.bgCanvas,
      body: RefreshIndicator(
        color: c.brandPrimary,
        onRefresh: () async => ref.invalidate(marketersProvider),
        child: CustomScrollView(slivers: [
          SliverToBoxAdapter(
            child: VerticalHeader(service: HomeService.marketers, hint: l10n.mkSearchHint, controller: _q, onChanged: (_) => setState(() {}), idPrefix: 'marketers'),
          ),
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.only(top: 8),
              child: ChipStrip(children: [
                NawyChip(id: 'marketers.type.all', label: l10n.trAll, type: NawyChipType.choice, selected: _type == null, onTap: () => setState(() => _type = null)),
                for (final t in types)
                  NawyChip(id: 'marketers.type.$t', label: marketerTypeFilterLabel(l10n, t), type: NawyChipType.choice, selected: _type == t, onTap: () => setState(() => _type = t)),
              ]),
            ),
          ),
          if (v.hasError && !v.hasValue)
            SliverToBoxAdapter(child: ErrorState(error: v.error!, onRetry: () => ref.invalidate(marketersProvider)))
          else if (!v.hasValue)
            const SliverToBoxAdapter(child: Padding(padding: EdgeInsets.all(16), child: Skeleton(type: SkeletonType.productCard)))
          else if (items.isEmpty)
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.only(top: 32),
                child: TestId(id: 'marketers.empty', child: EmptyState(illustration: Illustrations.emptySearch, title: l10n.mkEmpty)),
              ),
            )
          else
            SliverPadding(
              padding: const EdgeInsets.all(16),
              sliver: SliverGrid.builder(
                gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: 2, mainAxisSpacing: 8, crossAxisSpacing: 8, mainAxisExtent: 200),
                itemCount: items.length,
                itemBuilder: (context, i) => _MarketerCard(m: items[i]),
              ),
            ),
        ]),
      ),
    );
  }
}

class MarketerAvatar extends StatelessWidget {
  const MarketerAvatar({super.key, required this.m, this.radius = 32});
  final Marketer m;
  final double radius;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Container(
      padding: const EdgeInsets.all(3),
      decoration: BoxDecoration(color: c.bgSurface, shape: BoxShape.circle),
      child: ClipOval(
        child: SizedBox(
          width: radius * 2,
          height: radius * 2,
          child: m.avatarUrl != null
              ? NawyNetworkImage(url: m.avatarUrl, fit: BoxFit.cover)
              : Container(
                  color: c.brandAccent,
                  alignment: Alignment.center,
                  child: Text(m.initial ?? '?', style: NawyText.titleLg.copyWith(color: c.textOnAccent)),
                ),
        ),
      ),
    );
  }
}

class _MarketerCard extends StatelessWidget {
  const _MarketerCard({required this.m});
  final Marketer m;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final specialty = context.tr(m.specialty);
    return TestId(
      id: 'marketers.item.${m.slug}',
      child: Material(
        color: c.bgSurface,
        borderRadius: BorderRadius.circular(NawyRadius.lg),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: () => context.push(Routes.marketer(m.slug)),
          child: Column(children: [
            SizedBox(
              height: 92,
              width: double.infinity,
              child: Stack(alignment: Alignment.bottomCenter, children: [
                Positioned.fill(
                  bottom: 30,
                  child: m.bannerUrl != null ? NawyNetworkImage(url: m.bannerUrl, fit: BoxFit.cover) : Container(color: c.brandPrimarySubtle),
                ),
                MarketerAvatar(m: m, radius: 28),
              ]),
            ),
            const SizedBox(height: 6),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 8),
              child: Column(children: [
                Text(m.name, maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                Text(specialty.isNotEmpty ? specialty : marketerTypeLabel(l10n, m.type), maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                Text(l10n.mkCampaigns(m.campaigns), style: NawyText.caption.copyWith(color: c.textTertiary)),
                if ((m.adPrice ?? 0) > 0) ...[
                  const SizedBox(height: 4),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                    decoration: BoxDecoration(color: c.brandPrimarySubtle, borderRadius: BorderRadius.circular(NawyRadius.full)),
                    child: MoneyText(m.adPrice, currency: m.adCurrency, prefix: l10n.mkAdsFrom, style: NawyText.caption.copyWith(color: c.textBrand)),
                  ),
                ],
              ]),
            ),
          ]),
        ),
      ),
    );
  }
}

// ───────────────────────── Profile (Figma 19b `23:4414`) ─────────────────────────

class MarketerProfileScreen extends ConsumerStatefulWidget {
  const MarketerProfileScreen({super.key, required this.slug});
  final String slug;

  @override
  ConsumerState<MarketerProfileScreen> createState() => _MarketerProfileScreenState();
}

class _MarketerProfileScreenState extends ConsumerState<MarketerProfileScreen> {
  bool _chatBusy = false;

  Future<void> _chat() async {
    if (!ensureLoggedIn(context, ref)) return;
    setState(() => _chatBusy = true);
    try {
      final id = await ref.read(verticalsRepositoryProvider).startChat(widget.slug);
      if (!mounted) return;
      if (id.isEmpty) throw StateError('no chat id');
      context.go(Routes.chat(id));
    } catch (e) {
      if (mounted) NawyToast.show(context, apiErrorText(context.l10n, e), type: ToastType.error);
    } finally {
      if (mounted) setState(() => _chatBusy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final v = ref.watch(marketerProvider(widget.slug));
    return Scaffold(
      backgroundColor: c.bgCanvas,
      body: AsyncValueView<MarketerProfile>(
        value: v,
        onRetry: () => ref.invalidate(marketerProvider(widget.slug)),
        builder: (p) {
          final m = p.marketer;
          final top = MediaQuery.paddingOf(context).top;
          final sub = [
            if (context.tr(m.specialty).isNotEmpty) context.tr(m.specialty) else marketerTypeLabel(l10n, m.type),
            if (p.country.isNotEmpty) context.tr(p.country),
          ].join(' · ');
          final picks = [...p.deals, ...p.ads];
          return ListView(padding: EdgeInsets.zero, children: [
            SizedBox(
              height: 180 + top + 44,
              child: Stack(children: [
                Positioned(
                  top: 0,
                  left: 0,
                  right: 0,
                  height: 180 + top,
                  child: m.bannerUrl != null ? NawyNetworkImage(url: m.bannerUrl, fit: BoxFit.cover) : Container(color: c.bgHeader),
                ),
                PositionedDirectional(
                  top: top + 8,
                  start: 16,
                  child: NawyIconButton(id: 'marketer.back', icon: LucideIcons.chevronLeftDir, tooltip: l10n.back, background: c.bgSurface, foreground: c.iconPrimary, onPressed: () => verticalBack(context)),
                ),
                PositionedDirectional(bottom: 0, start: 16, child: MarketerAvatar(m: m, radius: 40)),
              ]),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Row(children: [
                  Flexible(child: TestId(id: 'marketer.name', child: Text(m.name, style: NawyText.titleLg.copyWith(color: c.textPrimary)))),
                  const SizedBox(width: 8),
                  NawyTag(label: marketerTypeLabel(l10n, m.type), background: c.brandPrimary, foreground: c.textOnBrand),
                ]),
                Text(sub, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
                const SizedBox(height: 12),
                Row(children: [
                  _Stat(value: Money.compactCount(m.campaigns), label: l10n.mkCampaignsLabel),
                  const SizedBox(width: 8),
                  _Stat(value: Money.compactCount(m.conversions), label: l10n.mkConversions),
                  const SizedBox(width: 8),
                  if (p.followers != null)
                    _Stat(value: Money.compactCount(p.followers!), label: l10n.mkFollowers)
                  else
                    _Stat(value: '${picks.length}', label: l10n.mkListings),
                ]),
                const SizedBox(height: 12),
                Row(children: [
                  Expanded(
                    flex: 3,
                    child: NawyButton(
                      id: 'marketer.bookad',
                      size: NawyButtonSize.medium,
                      label: (m.adPrice ?? 0) > 0 ? '${l10n.mkBookAd} · ${vMoney(context, m.adPrice, m.adCurrency)}' : l10n.mkBookAd,
                      onPressed: () => NawyToast.show(context, l10n.mkBookAdSoon),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: NawyButton(id: 'marketer.chat', size: NawyButtonSize.medium, style: NawyButtonStyle.secondary, label: l10n.mkChat, loading: _chatBusy, onPressed: _chatBusy ? null : _chat),
                  ),
                ]),
              ]),
            ),
            if (p.bio.isNotEmpty || p.socialLinks.isNotEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 0),
                child: VCard(
                  id: 'marketer.about',
                  title: l10n.mkAbout,
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    if (p.bio.isNotEmpty) Text(context.tr(p.bio), style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
                    if (p.engagement != null) ...[
                      const SizedBox(height: 6),
                      Text('${l10n.mkEngagement}: ${p.engagement}%', style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                    ],
                    if (p.socialLinks.isNotEmpty) ...[
                      const SizedBox(height: 8),
                      Wrap(spacing: 8, children: [
                        for (final e in p.socialLinks.entries)
                          NawyChip(
                            id: 'marketer.social.${e.key}',
                            label: e.key,
                            onTap: () => launchUrl(Uri.parse(e.value), mode: LaunchMode.externalApplication),
                          ),
                      ]),
                    ],
                  ]),
                ),
              ),
            Padding(
              padding: const EdgeInsets.only(top: 12),
              child: SectionHeader(title: l10n.mkPicks(m.name.split(' ').first)),
            ),
            if (picks.isEmpty)
              Padding(
                padding: const EdgeInsets.all(16),
                child: TestId(id: 'marketer.picks.empty', child: Text(l10n.mkNoPicks, style: NawyText.bodyMd.copyWith(color: c.textTertiary))),
              )
            else
              SizedBox(
                height: 330,
                child: ListView.separated(
                  scrollDirection: Axis.horizontal,
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  itemCount: picks.length,
                  separatorBuilder: (_, _) => const SizedBox(width: 8),
                  itemBuilder: (_, i) => TestId(id: 'marketer.pick.$i', child: ShopProductCard(product: picks[i], layout: ProductCardLayout.rail, width: 150)),
                ),
              ),
            const SizedBox(height: 24),
          ]);
        },
      ),
    );
  }
}

class _Stat extends StatelessWidget {
  const _Stat({required this.value, required this.label});
  final String value;
  final String label;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10),
        decoration: BoxDecoration(color: c.bgSurface, borderRadius: BorderRadius.circular(NawyRadius.lg)),
        child: Column(children: [
          Text(value, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
          Text(label, style: NawyText.caption.copyWith(color: c.textSecondary)),
        ]),
      ),
    );
  }
}
