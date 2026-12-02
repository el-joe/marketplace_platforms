import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_exception.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../product/ui/shop_product_card.dart';
import '../data/campaign_repository.dart';

/// `/campaigns/:id` — campaign landing (web `campaigns/[campaignId]`): banner,
/// name, description, countdown to start (upcoming) or end (live), then every
/// campaign product with its quantity-offer chips.
class CampaignScreen extends ConsumerWidget {
  const CampaignScreen({super.key, required this.campaignId});

  final String campaignId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final async = ref.watch(campaignLandingProvider(campaignId));
    final title = async.value == null ? '' : context.tr(async.value!.campaign.name);
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(
        backgroundColor: c.bgSurface,
        title: Text(title, maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
      ),
      body: async.when(
        skipLoadingOnRefresh: true,
        loading: () => const _CampaignSkeleton(),
        error: (e, _) => e is ApiException && e.kind == ApiErrorKind.notFound
            ? EmptyState(illustration: Illustrations.onboardDeals, title: l10n.discCampaignNotAvailable)
            : ErrorState(error: e, onRetry: () => ref.invalidate(campaignLandingProvider(campaignId))),
        data: (d) => TestId(
          id: 'campaign.landing',
          child: RefreshIndicator(
            color: c.brandPrimary,
            onRefresh: () async {
              ref.invalidate(campaignLandingProvider(campaignId));
              await ref.read(campaignLandingProvider(campaignId).future).catchError((_) => d);
            },
            child: CustomScrollView(
              physics: const AlwaysScrollableScrollPhysics(),
              slivers: [
                SliverToBoxAdapter(child: _CampaignHeader(campaign: d.campaign)),
                if (d.products.isEmpty)
                  SliverFillRemaining(
                    hasScrollBody: false,
                    child: EmptyState(illustration: Illustrations.emptySearch, title: l10n.discCampaignNoProducts),
                  )
                else
                  ProductGridSliver(
                    products: [for (final p in d.products) p.product],
                    cardBuilder: (context, product) {
                      final offers = d.products.firstWhere((p) => identical(p.product, product)).offers;
                      final card = ShopProductCard(product: product, width: double.infinity);
                      if (offers.isEmpty) return card;
                      return Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [Expanded(child: card), const SizedBox(height: NawySpace.s4), _OfferChips(offers: offers, currency: product.currency)],
                      );
                    },
                  ),
                const SliverToBoxAdapter(child: SizedBox(height: NawySpace.s32)),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _CampaignHeader extends StatelessWidget {
  const _CampaignHeader({required this.campaign});

  final Campaign campaign;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final description = context.tr(campaign.description);
    final target = campaign.countdownTarget;
    return Padding(
      padding: const EdgeInsets.fromLTRB(NawySpace.gutter, NawySpace.s12, NawySpace.gutter, NawySpace.s16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (campaign.bannerUrl != null) ...[
            AspectRatio(
              aspectRatio: 3,
              child: NawyNetworkImage(
                url: campaign.bannerUrl,
                fit: BoxFit.cover,
                borderRadius: BorderRadius.circular(NawyRadius.xl),
                semanticLabel: context.tr(campaign.name),
              ),
            ),
            const SizedBox(height: NawySpace.s12),
          ],
          Text(context.tr(campaign.name), style: NawyText.titleLg.copyWith(color: c.textPrimary)),
          if (description.isNotEmpty) ...[
            const SizedBox(height: NawySpace.s4),
            Text(description, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
          ],
          if (target != null) ...[
            const SizedBox(height: NawySpace.s8),
            TestId(id: 'campaign.countdown', child: _Countdown(target: target, upcoming: campaign.isUpcoming)),
          ],
        ],
      ),
    );
  }
}

class _Countdown extends StatelessWidget {
  const _Countdown({required this.target, required this.upcoming});

  final DateTime target;
  final bool upcoming;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    String two(int n) => n.toString().padLeft(2, '0');
    return CountdownBuilder(
      endsAt: target,
      builder: (context, left) => Row(
        children: [
          Text(upcoming ? l10n.discStartsIn : l10n.discEndsIn, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
          const SizedBox(width: NawySpace.s8),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: NawySpace.s8, vertical: 2),
            decoration: BoxDecoration(color: c.badgeCountdown, borderRadius: BorderRadius.circular(NawyRadius.sm)),
            child: Directionality(
              textDirection: TextDirection.ltr,
              child: Text(
                l10n.discCountdown(left.inDays, two(left.inHours % 24), two(left.inMinutes % 60), two(left.inSeconds % 60)),
                style: NawyText.labelMd.copyWith(color: c.textOnBrand, fontFeatures: const [FontFeature.tabularFigures()]),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// M2-03 "Buy 2, save 15%" chips (green, like the web).
class _OfferChips extends StatelessWidget {
  const _OfferChips({required this.offers, required this.currency});

  final List<CampaignQuantityOffer> offers;
  final String currency;

  String _label(BuildContext context, CampaignQuantityOffer o) {
    final l10n = context.l10n;
    String n(num? v) => v == null ? '0' : (v == v.roundToDouble() ? v.toInt().toString() : v.toString());
    return switch (o.offerType) {
      'free_units' => l10n.discOfferFree(o.minQty, o.freeUnits ?? 1),
      'amount_off_per_unit' => l10n.discOfferAmount(o.minQty, n(o.value), currency),
      _ => l10n.discOfferPercent(o.minQty, n(o.value)),
    };
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Wrap(
      spacing: NawySpace.s4,
      runSpacing: NawySpace.s4,
      children: [
        for (final o in offers)
          NawyTag(
            label: _label(context, o),
            background: c.statusSuccessSubtle,
            foreground: c.textPositive,
            borderRadius: const BorderRadius.all(Radius.circular(NawyRadius.full)),
          ),
      ],
    );
  }
}

class _CampaignSkeleton extends StatelessWidget {
  const _CampaignSkeleton();

  @override
  Widget build(BuildContext context) => const Padding(
        padding: EdgeInsets.all(NawySpace.gutter),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Skeleton(type: SkeletonType.banner),
            SizedBox(height: NawySpace.s12),
            Shimmer(child: SkeletonBox(width: 200, height: 20)),
            SizedBox(height: NawySpace.s16),
            Row(children: [
              Expanded(child: Skeleton(type: SkeletonType.productCard)),
              SizedBox(width: NawySpace.gridGap),
              Expanded(child: Skeleton(type: SkeletonType.productCard)),
            ]),
          ],
        ),
      );
}
