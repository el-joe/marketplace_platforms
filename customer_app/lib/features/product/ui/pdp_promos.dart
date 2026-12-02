import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/api/ad_tracking.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/app_links.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../checkout/ui/commerce_widgets.dart' show moneyStr;
import '../data/pdp.dart';
import '../data/placement_banner.dart';

Color? _hex(String? v) {
  if (v == null) return null;
  final h = v.replaceFirst('#', '');
  if (h.length != 6 && h.length != 8) return null;
  final n = int.tryParse(h.length == 6 ? 'FF$h' : h, radix: 16);
  return n == null ? null : Color(n);
}

/// "Buy 2, save 15%" chips and the live campaign name (storefront
/// `productView/quantity-offer-chips`, M2-03 / M2-16).
class QuantityOfferChips extends StatelessWidget {
  const QuantityOfferChips({super.key, required this.listing});
  final PdpListing listing;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final offers = listing.quantityOffers;
    final campaign = context.tr(listing.campaignName);
    if (offers.isEmpty && campaign.isEmpty) return const SizedBox.shrink();
    return TestId(
      id: 'pdp.qtyoffers',
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        if (campaign.isNotEmpty)
          NawyTag(
            label: l10n.pdpCampaignLabel(campaign),
            background: c.badgeCountdownSubtle,
            foreground: c.textPrimary,
            style: NawyText.bodySmStrong,
          ),
        if (campaign.isNotEmpty && offers.isNotEmpty) const SizedBox(height: NawySpace.s8),
        if (offers.isNotEmpty)
          Wrap(spacing: NawySpace.s8, runSpacing: NawySpace.s8, crossAxisAlignment: WrapCrossAlignment.center, children: [
            Text(l10n.pdpQtyOffersTitle, style: NawyText.bodySmStrong.copyWith(color: c.textSecondary)),
            for (final o in offers)
              Container(
                padding: const EdgeInsets.symmetric(horizontal: NawySpace.s12, vertical: NawySpace.s4),
                decoration: BoxDecoration(
                  color: c.statusSuccessSubtle,
                  border: Border.all(color: c.statusSuccess),
                  borderRadius: BorderRadius.circular(NawyRadius.full),
                ),
                child: Text(
                  o.campaignOnly ? '${o.label} · ${l10n.pdpQtyOfferCampaignOnly}' : o.label,
                  style: NawyText.bodySmStrong.copyWith(color: c.statusSuccess),
                ),
              ),
          ]),
      ]),
    );
  }
}

/// Payment offers carousel (storefront `productView/payment-discount`):
/// BNPL providers and the wallet, with the provider logo.
class PaymentOffersCarousel extends ConsumerWidget {
  const PaymentOffersCarousel({super.key, required this.offers, required this.currency});
  final List<PaymentOffer> offers;
  final String currency;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final l10n = context.l10n;
    final base = ref.read(apiClientProvider).apiBase;
    String? logo(String? p) => p == null || p.isEmpty ? null : (p.startsWith('http') ? p : '$base/storage/${p.replaceFirst(RegExp('^/?(storage/)?'), '')}');
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Text(l10n.pdpPaymentOffers, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
      const SizedBox(height: NawySpace.s12),
      SizedBox(
        height: 64,
        child: ListView.separated(
          scrollDirection: Axis.horizontal,
          itemCount: offers.length,
          separatorBuilder: (_, _) => const SizedBox(width: NawySpace.s8),
          itemBuilder: (context, i) {
            final o = offers[i];
            final name = o.label.isNotEmpty ? context.tr(o.label) : l10n.installmentsTitle;
            final sub = o.isWallet
                ? (o.balance != null ? l10n.pdpWalletBalance(moneyStr(context, o.balance!, currency)) : null)
                : l10n.pdpBnplHint;
            final url = o.learnMoreUrl;
            return TestId(
              id: 'pdp.payoffer.$i',
              child: InkWell(
                onTap: url == null || url.isEmpty ? null : () => launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication),
                borderRadius: BorderRadius.circular(NawyRadius.lg),
                child: Container(
                  width: MediaQuery.sizeOf(context).width * 0.72,
                  padding: const EdgeInsets.symmetric(horizontal: NawySpace.s12, vertical: NawySpace.s8),
                  decoration: BoxDecoration(
                    gradient: const LinearGradient(colors: [Color(0xFFFFECD3), Color(0xFFF8ECFD)]),
                    border: Border.all(color: c.borderDefault),
                    borderRadius: BorderRadius.circular(NawyRadius.lg),
                  ),
                  child: Row(children: [
                    if (logo(o.logoUrl) != null)
                      NawyNetworkImage(url: logo(o.logoUrl), width: 36, height: 36, borderRadius: BorderRadius.circular(NawyRadius.sm))
                    else
                      Icon(o.isWallet ? LucideIcons.wallet : LucideIcons.creditCard, size: NawySize.iconMd, color: const Color(0xFF404553)),
                    const SizedBox(width: NawySpace.s12),
                    Expanded(
                      child: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.start, children: [
                        Text(name, maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodyMdStrong.copyWith(color: const Color(0xFF404553))),
                        if (sub != null)
                          Text(sub, maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodySm.copyWith(color: const Color(0xFF404553))),
                      ]),
                    ),
                    if (url != null && url.isNotEmpty)
                      Text(l10n.pdpLearnMore, style: NawyText.labelSm.copyWith(color: const Color(0xFF404553), decoration: TextDecoration.underline)),
                  ]),
                ),
              ),
            );
          },
        ),
      ),
    ]);
  }
}

/// Sponsored cross-sell bar at the top of the PDP (storefront
/// `productView/ad-bar`). A tap reports `POST /ads/sponsored/click`
/// (only when ad tracking is on, like every other ad write) and opens it.
class CrossSellAdBar extends ConsumerWidget {
  const CrossSellAdBar({super.key, required this.ad});
  final CrossSellAd ad;

  void _open(BuildContext context, WidgetRef ref) {
    final tracker = ref.read(adTrackerProvider);
    if (tracker.enabled && ad.impressionId.isNotEmpty) {
      ref
          .read(apiClientProvider)
          .post<void>('/ads/sponsored/click', body: {'impression_id': ad.impressionId, 'vendor_listing_id': ad.listingId}, parse: (_) {})
          .catchError((Object _) {});
    }
    context.push(Routes.product(ad.urlParam));
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final c = context.colors;
    final badge = context.tr(ad.badge);
    return TestId(
      id: 'pdp.crosssell',
      child: Material(
        color: c.bgSurfaceAlt,
        child: InkWell(
          onTap: () => _open(context, ref),
          child: Padding(
            padding: const EdgeInsetsDirectional.fromSTEB(NawySpace.gutter, NawySpace.s6, NawySpace.s8, NawySpace.s6),
            child: Row(children: [
              NawyNetworkImage(url: ad.thumbnail, width: 32, height: 32, borderRadius: BorderRadius.circular(NawyRadius.xs)),
              const SizedBox(width: NawySpace.s8),
              Expanded(
                child: Text(context.tr(ad.name), maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodySm.copyWith(color: c.textPrimary)),
              ),
              const SizedBox(width: NawySpace.s8),
              MoneyText(ad.price, currency: ad.currency, style: NawyText.bodySmStrong.copyWith(color: c.textPrimary)),
              if (badge.isNotEmpty) ...[
                const SizedBox(width: NawySpace.s6),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: NawySpace.s6, vertical: 2),
                  decoration: BoxDecoration(color: _hex(ad.badgeColor) ?? c.brandPrimarySubtle, borderRadius: BorderRadius.circular(NawyRadius.xs)),
                  child: Text(badge, style: NawyText.labelSm.copyWith(color: _hex(ad.badgeTextColor) ?? c.textBrand)),
                ),
              ],
              const SizedBox(width: NawySpace.s6),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: NawySpace.s6, vertical: 2),
                decoration: BoxDecoration(color: c.borderDefault, borderRadius: BorderRadius.circular(NawyRadius.xs)),
                child: Text(context.l10n.ad, style: NawyText.labelSm.copyWith(color: c.textSecondary)),
              ),
            ]),
          ),
        ),
      ),
    );
  }
}

/// Placement banner (storefront `inline-banner-slot` / `placement-banner`):
/// full-width image, or a compact sponsored card for product ads. Clicks are
/// tracked (`/ads/clicks` for paid ads, `/banners/{id}/click` otherwise).
class PlacementBannerView extends ConsumerStatefulWidget {
  const PlacementBannerView({super.key, required this.banner, this.id});
  final PlacementBanner banner;
  final String? id;

  @override
  ConsumerState<PlacementBannerView> createState() => _PlacementBannerViewState();
}

class _PlacementBannerViewState extends ConsumerState<PlacementBannerView> {
  PlacementBanner get b => widget.banner;

  @override
  void initState() {
    super.initState();
    if (b.isPaid) ref.read(adTrackerProvider).impression(b.adId, b.adSig);
  }

  void _tap() {
    final tracker = ref.read(adTrackerProvider);
    if (b.isPaid) {
      tracker.adClick(b.adId, b.adSig);
    } else {
      tracker.bannerClick(b.id);
    }
    AppLinks.open(context, b.ctaUrl, linkType: b.linkType, referenceId: b.linkReferenceId);
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final img = b.image(context.lang);
    final title = context.tr(b.title);
    final label = b.advertiserLabel.isNotEmpty ? context.tr(b.advertiserLabel) : context.l10n.ad;
    final Widget body;
    if (b.isProductCard) {
      final subtitle = context.tr(b.subtitle);
      final cta = context.tr(b.ctaLabel);
      body = Container(
        padding: const EdgeInsets.all(NawySpace.s12),
        decoration: BoxDecoration(color: c.bgSurface, border: Border.all(color: c.borderDefault), borderRadius: BorderRadius.circular(NawyRadius.xl)),
        child: Row(children: [
          NawyNetworkImage(url: img, width: 56, height: 56, background: c.bgSurfaceAlt, borderRadius: BorderRadius.circular(NawyRadius.md)),
          const SizedBox(width: NawySpace.s12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(title, maxLines: 2, overflow: TextOverflow.ellipsis, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
              if (subtitle.isNotEmpty) Text(subtitle, maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
              const SizedBox(height: NawySpace.s2),
              Text(label, style: NawyText.labelSm.copyWith(color: c.textTertiary)),
            ]),
          ),
          if (cta.isNotEmpty) ...[
            const SizedBox(width: NawySpace.s8),
            Text(cta, style: NawyText.labelMd.copyWith(color: c.textLink)),
          ],
        ]),
      );
    } else {
      body = ClipRRect(
        borderRadius: BorderRadius.circular(NawyRadius.xl),
        child: Stack(children: [
          NawyNetworkImage(url: img, fit: BoxFit.fitWidth, width: double.infinity, semanticLabel: title.isEmpty ? null : title),
          if (b.isPaid)
            PositionedDirectional(
              bottom: 0,
              end: 0,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: NawySpace.s6, vertical: 2),
                color: Colors.black.withValues(alpha: 0.45),
                child: Text(label, style: NawyText.labelSm.copyWith(color: Colors.white)),
              ),
            ),
        ]),
      );
    }
    return TestId(id: widget.id, child: GestureDetector(onTap: _tap, behavior: HitTestBehavior.opaque, child: body));
  }
}
