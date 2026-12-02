import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/config/site_controller.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/models/product_summary.dart';
import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';

/// `GET /{site}/campaigns/{id}` → `data.campaign` (PROMO-ENGINE §9, M2-16).
class Campaign {
  const Campaign({
    required this.id,
    required this.name,
    this.description = Translated.empty,
    this.type,
    this.status,
    this.startsAt,
    this.endsAt,
    this.isUpcoming = false,
    this.bannerUrl,
  });

  final String id;
  final Translated name;
  final Translated description;

  /// price_discount | quantity_bundle | both.
  final String? type;
  final String? status;
  final DateTime? startsAt;
  final DateTime? endsAt;
  final bool isUpcoming;

  /// Already localized by the server (`X-Locale`).
  final String? bannerUrl;

  /// Start when upcoming, else end (same rule as the web countdown).
  DateTime? get countdownTarget => isUpcoming ? startsAt : endsAt;

  factory Campaign.fromJson(Map<String, dynamic> j) => Campaign(
        id: asString(j['id']) ?? '',
        name: Translated.field(j, 'name'),
        description: Translated.field(j, 'description'),
        type: asString(j['type']),
        status: asString(j['status']),
        startsAt: DateTime.tryParse(asString(j['starts_at']) ?? '')?.toLocal(),
        endsAt: DateTime.tryParse(asString(j['ends_at']) ?? '')?.toLocal(),
        isUpcoming: j['is_upcoming'] == true,
        bannerUrl: asString(j['banner_url']),
      );
}

/// "Buy 2, save 15%" chip under a campaign product (`quantity_offers[]`).
class CampaignQuantityOffer {
  const CampaignQuantityOffer({required this.id, required this.minQty, this.offerType, this.value, this.freeUnits, this.label});

  final String id;
  final int minQty;

  /// percent_off | amount_off_per_unit | free_units.
  final String? offerType;
  final num? value;
  final int? freeUnits;

  /// Server-localized label (preferred when present).
  final String? label;

  factory CampaignQuantityOffer.fromJson(Map<String, dynamic> j) => CampaignQuantityOffer(
        id: asString(j['id']) ?? '',
        minQty: asInt(j['min_qty']) ?? 1,
        offerType: asString(j['offer_type']),
        value: asNum(j['value']),
        freeUnits: asInt(j['free_units']),
        label: asString(j['label']),
      );
}

class CampaignProduct {
  const CampaignProduct({required this.product, this.offers = const []});
  final ProductSummary product;
  final List<CampaignQuantityOffer> offers;
}

class CampaignLanding {
  const CampaignLanding({required this.campaign, required this.products});
  final Campaign campaign;
  final List<CampaignProduct> products;

  factory CampaignLanding.fromJson(Object? data) {
    final j = asMap(data) ?? const {};
    return CampaignLanding(
      campaign: Campaign.fromJson(asMap(j['campaign']) ?? const {}),
      products: [
        for (final p in asMapList(j['products']))
          CampaignProduct(
            product: ProductSummary.fromJson(p),
            offers: asMapList(p['quantity_offers']).map(CampaignQuantityOffer.fromJson).toList(),
          ),
      ],
    );
  }
}

class CampaignRepository {
  CampaignRepository(this._api);
  final ApiClient _api;

  Future<CampaignLanding> landing(String id) =>
      _api.get('/campaigns/${Uri.encodeComponent(id)}', parse: CampaignLanding.fromJson);
}

final campaignRepositoryProvider = Provider((ref) => CampaignRepository(ref.watch(apiClientProvider)));

final campaignLandingProvider = FutureProvider.autoDispose.family<CampaignLanding, String>((ref, id) {
  ref.watch(siteProvider.select((s) => s?.siteCode));
  ref.watch(localeProvider);
  return ref.watch(campaignRepositoryProvider).landing(id);
});
