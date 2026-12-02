import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/api/ad_tracking.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/app_links.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../verticals/ui/marketers_screens.dart';
import '../data/home_repository.dart';
import '../data/page_builder.dart';

// ------------------------------------------------------------ placements

/// Where the placement banners go (web `placementSlots`), as "after section
/// index N" (-1 = before every section):
/// - hero: under the first section when it only holds a hero slider, else on top;
/// - secondary left + right: after the first section;
/// - mid-page: after the middle section.
/// A page with one section gets hero + secondary on top and mid-page at the end.
({int hero, int secondary, int midpage}) placementSlots(List<PbSection> sections) {
  if (sections.length <= 1) return (hero: -1, secondary: -1, midpage: sections.length - 1);
  final first = sections.first.allBlocks;
  final opensWithHero = first.isNotEmpty && first.every((b) => b is HeroSliderBlock);
  return (hero: opensWithHero ? 0 : -1, secondary: 0, midpage: sections.length ~/ 2);
}

/// The placement banners rendered after section [index] (web `bannersAfter`).
Widget? placementsAfter(HomePlacements p, List<PbSection> sections, int index) {
  final slots = placementSlots(sections);
  final banners = <PlacementBanner>[
    if (slots.hero == index && p.hero != null) p.hero!,
    // Secondary left + right stack on phones (side by side only from md up on the web).
    if (slots.secondary == index) ...[?p.secondaryLeft, ?p.secondaryRight],
    if (slots.midpage == index && p.midpage != null) p.midpage!,
  ];
  if (banners.isEmpty) return null;
  return Padding(
    padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s12, NawySpace.gutter, 0),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        for (var i = 0; i < banners.length; i++) ...[
          if (i > 0) const SizedBox(height: NawySpace.s12),
          PlacementBannerView(banner: banners[i]),
        ],
      ],
    ),
  );
}

/// One home placement banner: the creative at its own ratio (never cropped),
/// the admin's title / subtitle / CTA over it, the Ad badge for paid ads.
/// Paid ads are tracked like the web `SponsoredLink` (impression + click).
class PlacementBannerView extends ConsumerStatefulWidget {
  const PlacementBannerView({super.key, required this.banner});

  final PlacementBanner banner;

  @override
  ConsumerState<PlacementBannerView> createState() => _PlacementBannerViewState();
}

class _PlacementBannerViewState extends ConsumerState<PlacementBannerView> {
  @override
  void initState() {
    super.initState();
    final b = widget.banner;
    if (b.adId != null) ref.read(adTrackerProvider).impression(b.adId, b.adSig);
  }

  void _open() {
    final b = widget.banner;
    if (b.adId != null) ref.read(adTrackerProvider).adClick(b.adId, b.adSig);
    AppLinks.open(context, b.ctaUrl, linkType: b.linkType, referenceId: b.linkReferenceId);
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final b = widget.banner;
    final title = context.tr(b.title);
    final subtitle = context.tr(b.subtitle);
    final cta = context.tr(b.ctaLabel);
    return TestId(
      id: 'home.placement.${b.id ?? b.adId ?? 'ad'}',
      child: GestureDetector(
        onTap: b.hasLink ? _open : null,
        child: ClipRRect(
          borderRadius: BorderRadius.circular(NawyRadius.xl),
          child: Stack(
            children: [
              NawyNetworkImage(url: context.tr(b.mobileImage), width: double.infinity, semanticLabel: title.isEmpty ? null : title),
              if (title.isNotEmpty || subtitle.isNotEmpty)
                PositionedDirectional(
                  start: NawySpace.s16,
                  end: NawySpace.s16,
                  bottom: NawySpace.s12,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      if (title.isNotEmpty)
                        Text(title, maxLines: 2, overflow: TextOverflow.ellipsis, style: NawyText.titleMd.copyWith(color: c.textOnBrand, shadows: const [Shadow(blurRadius: 8)])),
                      if (subtitle.isNotEmpty)
                        Text(subtitle, maxLines: 2, overflow: TextOverflow.ellipsis, style: NawyText.bodySm.copyWith(color: c.textOnBrand, shadows: const [Shadow(blurRadius: 6)])),
                      if (cta.isNotEmpty && b.hasLink) ...[
                        const SizedBox(height: NawySpace.s8),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: NawySpace.s12, vertical: NawySpace.s4),
                          decoration: BoxDecoration(color: c.brandAccent, borderRadius: BorderRadius.circular(NawyRadius.full)),
                          child: Text(cta, style: NawyText.labelSm.copyWith(color: c.textOnAccent)),
                        ),
                      ],
                    ],
                  ),
                ),
              if (b.isPaid) const PositionedDirectional(top: 8, end: 8, child: AdBadge()),
            ],
          ),
        ),
      ),
    );
  }
}

// ----------------------------------------------------- featured marketers

/// M2-02 "Featured marketers" strip (web `home/featured-marketers`): hidden
/// when nobody is featured; each avatar opens the marketer page.
class FeaturedMarketersSection extends ConsumerWidget {
  const FeaturedMarketersSection({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final list = ref.watch(featuredMarketersProvider).value ?? const [];
    if (list.isEmpty) return const SizedBox.shrink();
    return TestId(
      id: 'home.featuredMarketers',
      child: Padding(
        padding: const EdgeInsets.only(top: NawySpace.s24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            SectionHeader(title: context.l10n.discFeaturedMarketers, onAction: () => context.push(Routes.marketers)),
            const SizedBox(height: NawySpace.s8),
            SizedBox(
              height: 112,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
                itemCount: list.length,
                separatorBuilder: (_, _) => const SizedBox(width: NawySpace.s16),
                itemBuilder: (context, i) {
                  final m = list[i];
                  return TestId(
                    id: 'home.featuredMarketer.${m.slug}',
                    child: GestureDetector(
                      behavior: HitTestBehavior.opaque,
                      onTap: () => context.push(Routes.marketer(m.slug)),
                      child: SizedBox(
                        width: 80,
                        child: Column(children: [
                          Container(
                            decoration: BoxDecoration(shape: BoxShape.circle, border: Border.all(color: c.borderDefault)),
                            child: MarketerAvatar(m: m, radius: 34),
                          ),
                          const SizedBox(height: NawySpace.s4),
                          Text(m.name, maxLines: 1, overflow: TextOverflow.ellipsis, textAlign: TextAlign.center, style: NawyText.bodySm.copyWith(color: c.textPrimary)),
                        ]),
                      ),
                    ),
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// ------------------------------------------------------- featured popup

/// Shown at most once per app session — the web keeps the same flag in
/// `sessionStorage` (`nawi_ads_popup_seen`), which also lives until the
/// browser session ends. Set as soon as a popup is shown.
final featuredPopupSeenProvider = NotifierProvider<_SeenFlag, bool>(_SeenFlag.new);

class _SeenFlag extends Notifier<bool> {
  @override
  bool build() => false;
  void mark() => state = true;
  void reset() => state = false;
}

/// Fetches `/active-popup` once per session and shows it (web
/// `SeriousFeaturedPopup`). A failed fetch never breaks the page.
Future<void> maybeShowFeaturedPopup(BuildContext context, WidgetRef ref) async {
  if (ref.read(featuredPopupSeenProvider)) return;
  ref.read(featuredPopupSeenProvider.notifier).mark();
  FeaturedPopup? popup;
  try {
    popup = await ref.read(homeRepositoryProvider).activePopup();
  } catch (_) {
    popup = null;
  }
  // Like the web, the flag only sticks once a popup was actually shown.
  if (popup == null || !context.mounted) {
    if (context.mounted) ref.read(featuredPopupSeenProvider.notifier).reset();
    return;
  }
  final p = popup;
  await showDialog<void>(
    context: context,
    barrierColor: Colors.black.withValues(alpha: 0.6),
    builder: (_) => _FeaturedPopupDialog(popup: p, parent: context),
  );
}

class _FeaturedPopupDialog extends StatelessWidget {
  const _FeaturedPopupDialog({required this.popup, required this.parent});

  final FeaturedPopup popup;

  /// The page context (still mounted after the dialog closes) used to navigate.
  final BuildContext parent;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final title = context.tr(popup.title);
    final body = context.tr(popup.body);
    final image = context.tr(popup.image);
    final cta = context.tr(popup.ctaLabel);
    final maxImage = MediaQuery.sizeOf(context).height * 0.55;
    return Dialog(
      backgroundColor: c.bgSurface,
      insetPadding: const EdgeInsets.all(NawySpace.s16),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
      clipBehavior: Clip.antiAlias,
      child: TestId(
        id: 'popup.featured',
        child: Stack(
          children: [
            SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  if (image.isNotEmpty)
                    ConstrainedBox(
                      constraints: BoxConstraints(maxHeight: maxImage),
                      child: NawyNetworkImage(url: image, width: double.infinity, background: c.bgSurfaceAlt, semanticLabel: title),
                    ),
                  Padding(
                    padding: const EdgeInsets.all(NawySpace.s24),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        if (title.isNotEmpty) Text(title, textAlign: TextAlign.center, style: NawyText.titleLg.copyWith(color: c.textPrimary)),
                        if (body.isNotEmpty) ...[
                          const SizedBox(height: NawySpace.s8),
                          Text(body, textAlign: TextAlign.center, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
                        ],
                        if (popup.ctaUrl != null) ...[
                          const SizedBox(height: NawySpace.s16),
                          NawyButton(
                            id: 'popup.featured.cta',
                            label: cta.isNotEmpty ? cta : l10n.discViewProduct,
                            onPressed: () {
                              Navigator.of(context).pop();
                              AppLinks.open(parent, popup.ctaUrl);
                            },
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
              ),
            ),
            PositionedDirectional(
              top: NawySpace.s12,
              end: NawySpace.s12,
              child: TestId(
                id: 'popup.featured.close',
                child: Material(
                  color: c.bgSurface.withValues(alpha: 0.9),
                  shape: const CircleBorder(),
                  elevation: 2,
                  child: IconButton(
                    tooltip: l10n.discClose,
                    icon: Icon(LucideIcons.x, size: NawySize.iconMd, color: c.iconPrimary),
                    onPressed: () => Navigator.of(context).pop(),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
