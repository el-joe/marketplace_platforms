import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/config/site_controller.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../search/data/search_repository.dart';

/// The five verticals on the home header (PLAN §2 #2). Shop is the home itself;
/// the others open the P8 vertical screens.
enum HomeService {
  shop(Illustrations.tileShop, Routes.home),
  classifieds(Illustrations.tileClassifieds, Routes.classifieds),
  travel(Illustrations.tileTravel, Routes.travel),
  marketers(Illustrations.tileMarketers, Routes.marketers),
  live(Illustrations.tileLive, Routes.live);

  const HomeService(this.art, this.route);
  final String art;
  final String route;

  String label(AppLocalizations l) => switch (this) {
        shop => l.serviceShop,
        classifieds => l.serviceClassifieds,
        travel => l.serviceTravel,
        marketers => l.serviceMarketers,
        live => l.serviceLive,
      };
}

/// Sticky collapsing teal header (Figma 7:302 / 11:86 expanded, 11:1540 collapsed).
///
/// Expanded: service tiles (84×76) → deliver-to row → search. Collapsed
/// (after ~[collapseRange] px): compact service pills → search. Tiles fade
/// out while pills fade in; the search bar stays pinned at the bottom.
class HomeHeaderDelegate extends SliverPersistentHeaderDelegate {
  HomeHeaderDelegate({required this.topPadding});

  final double topPadding;

  static const double _tilesH = 76;
  static const double _pillsH = 32;
  static const double _deliverH = 36;
  static const double _bottomPad = 16;

  @override
  double get maxExtent => topPadding + 12 + _tilesH + 8 + _deliverH + 8 + NawySize.search + _bottomPad;

  @override
  double get minExtent => topPadding + 12 + _pillsH + 12 + NawySize.search + _bottomPad;

  double get collapseRange => maxExtent - minExtent;

  @override
  Widget build(BuildContext context, double shrinkOffset, bool overlapsContent) {
    final t = (shrinkOffset / collapseRange).clamp(0.0, 1.0);
    final c = context.colors;
    return Container(
      decoration: BoxDecoration(
        color: c.bgHeader,
        borderRadius: const BorderRadius.vertical(bottom: Radius.circular(NawyRadius.xxl)),
      ),
      child: ClipRRect(
        borderRadius: const BorderRadius.vertical(bottom: Radius.circular(NawyRadius.xxl)),
        child: Stack(
          children: [
            // Expanded tiles + deliver-to row.
            Positioned(
              top: topPadding + 12 - shrinkOffset * 0.6,
              left: 0,
              right: 0,
              child: IgnorePointer(
                ignoring: t > 0.5,
                child: Opacity(
                  opacity: (1 - t * 1.6).clamp(0.0, 1.0),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const SizedBox(height: _tilesH, child: _ServiceTiles()),
                      const SizedBox(height: 8),
                      const SizedBox(height: _deliverH, child: _DeliverTo()),
                    ],
                  ),
                ),
              ),
            ),
            // Collapsed pills.
            Positioned(
              top: topPadding + 12,
              left: 0,
              right: 0,
              height: _pillsH,
              child: IgnorePointer(
                ignoring: t < 0.5,
                child: Opacity(opacity: ((t - 0.4) / 0.6).clamp(0.0, 1.0), child: const ServicePills()),
              ),
            ),
            // Search, pinned to the bottom.
            Positioned(
              left: NawySpace.gutter,
              right: NawySpace.gutter,
              bottom: _bottomPad,
              child: const _HomeSearch(),
            ),
          ],
        ),
      ),
    );
  }

  @override
  bool shouldRebuild(HomeHeaderDelegate old) => old.topPadding != topPadding;
}

void _switchVertical(BuildContext context, HomeService s, HomeService current) {
  if (s == current) return;
  if (s == HomeService.shop) {
    context.go(Routes.home);
    return;
  }
  context.pushReplacement(s.route);
}

void _openService(BuildContext context, HomeService s) {
  if (s == HomeService.shop) return;
  context.push(s.route);
}

class _ServiceTiles extends StatelessWidget {
  const _ServiceTiles();

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return ListView.separated(
      scrollDirection: Axis.horizontal,
      padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
      itemCount: HomeService.values.length,
      separatorBuilder: (_, _) => const SizedBox(width: NawySpace.s8),
      itemBuilder: (context, i) {
        final s = HomeService.values[i];
        final selected = s == HomeService.shop;
        return TestId(
          id: 'home.service.${s.name}',
          child: Semantics(
            button: true,
            selected: selected,
            label: s.label(l10n),
            excludeSemantics: true,
            child: Material(
              color: selected ? c.brandAccent : c.bgSurface,
              borderRadius: BorderRadius.circular(NawyRadius.xl),
              child: InkWell(
                borderRadius: BorderRadius.circular(NawyRadius.xl),
                onTap: () => _openService(context, s),
                child: SizedBox(
                  width: 84,
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Image.asset(s.art, width: 40, height: 40),
                      const SizedBox(height: 4),
                      Text(s.label(l10n),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: NawyText.bodySmStrong.copyWith(color: selected ? c.textOnAccent : c.textPrimary)),
                    ],
                  ),
                ),
              ),
            ),
          ),
        );
      },
    );
  }
}

/// Compact vertical switcher (Figma 6:260 Compact). Also used on the vertical
/// landing pages (P8) with [selected] = that vertical; there a tap on another
/// vertical replaces the page, and Shop returns to Home.
class ServicePills extends StatelessWidget {
  const ServicePills({super.key, this.selected = HomeService.shop, this.idPrefix});
  final HomeService selected;
  /// When set, each pill gets the test id `<idPrefix>.<service>`.
  final String? idPrefix;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return ListView.separated(
      scrollDirection: Axis.horizontal,
      padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
      itemCount: HomeService.values.length,
      separatorBuilder: (_, _) => const SizedBox(width: NawySpace.s8),
      itemBuilder: (context, i) {
        final s = HomeService.values[i];
        final selected = s == this.selected;
        final pill = Material(
          color: selected ? c.brandAccent : c.bgSurface,
          shape: const StadiumBorder(),
          child: InkWell(
            customBorder: const StadiumBorder(),
            onTap: () => this.selected == HomeService.shop ? _openService(context, s) : _switchVertical(context, s, this.selected),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              child: Row(mainAxisSize: MainAxisSize.min, children: [
                Image.asset(s.art, width: 20, height: 20),
                const SizedBox(width: 6),
                Text(s.label(l10n), style: NawyText.bodySmStrong.copyWith(color: selected ? c.textOnAccent : c.textPrimary)),
              ]),
            ),
          ),
        );
        return idPrefix == null ? pill : TestId(id: '$idPrefix.${s.name}', child: pill);
      },
    );
  }
}

class _DeliverTo extends ConsumerWidget {
  const _DeliverTo();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final site = ref.watch(siteProvider);
    final country = site?.country;
    final place = country == null ? (site?.siteCode.toUpperCase() ?? '') : context.tr(country.shortName);
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter - 4),
      child: Align(
        alignment: AlignmentDirectional.centerStart,
        child: TestId(
          id: 'home.deliver',
          child: InkWell(
            borderRadius: BorderRadius.circular(NawyRadius.md),
            onTap: () => context.go(Routes.country),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 4),
              child: Row(mainAxisSize: MainAxisSize.min, children: [
                Icon(LucideIcons.mapPin, size: NawySize.iconMd, color: c.iconOnBrand),
                const SizedBox(width: 6),
                if (country != null) ...[Text(country.flagEmoji, style: NawyText.bodyMd), const SizedBox(width: 4)],
                Text(context.l10n.deliverTo(place), style: NawyText.labelMd.copyWith(color: c.textOnBrand)),
                const SizedBox(width: 4),
                Icon(LucideIcons.chevronDown, size: NawySize.iconSm, color: c.iconOnBrand),
              ]),
            ),
          ),
        ),
      ),
    );
  }
}

class _HomeSearch extends ConsumerWidget {
  const _HomeSearch();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final trending = ref.watch(popularSearchesProvider).value;
    final hint = (trending != null && trending.isNotEmpty) ? context.l10n.searchHintTerm(trending.first) : null;
    return NawySearchBar(id: 'home.search', hint: hint, onTap: () => context.push(Routes.search()));
  }
}
