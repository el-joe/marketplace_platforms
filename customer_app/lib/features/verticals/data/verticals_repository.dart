import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/config/site_controller.dart';
import '../../../core/utils/json.dart';
import '../../account/data/account_repository.dart' show UploadFile;
import 'vertical_models.dart';

/// Filters for a classifieds list (`/browse/classified/{section}` or `/classified`).
/// With a search text [q] the list comes from `/search?source_type=classified`
/// instead, which filters by section id ([sectionId]) and price only.
class AdQuery {
  const AdQuery({this.section, this.purpose, this.cityId, this.minPrice, this.maxPrice, this.q, this.sectionId});
  final String? section;
  final String? purpose;
  final String? cityId;
  final num? minPrice;
  final num? maxPrice;
  final String? q;

  /// Section UUID for the search endpoint's `category` filter.
  final String? sectionId;

  bool get isSearch => q != null && q!.trim().isNotEmpty;

  AdQuery copyWith({
    String? purpose,
    String? cityId,
    num? minPrice,
    num? maxPrice,
    String? q,
    String? sectionId,
    bool clearPurpose = false,
    bool clearCity = false,
    bool clearPrice = false,
    bool clearSearch = false,
  }) => AdQuery(
    section: section,
    purpose: clearPurpose ? null : (purpose ?? this.purpose),
    cityId: clearCity ? null : (cityId ?? this.cityId),
    minPrice: clearPrice ? null : (minPrice ?? this.minPrice),
    maxPrice: clearPrice ? null : (maxPrice ?? this.maxPrice),
    q: clearSearch ? null : (q ?? this.q),
    sectionId: clearSearch ? null : (sectionId ?? this.sectionId),
  );

  Map<String, dynamic> get searchParams => {
    'source_type': 'classified',
    'q': q!.trim(),
    'category': ?sectionId,
    'price_min': ?minPrice,
    'price_max': ?maxPrice,
  };

  Map<String, dynamic> get params => {
    'listing_purpose': ?purpose,
    'city_id': ?cityId,
    'min_price': ?minPrice,
    'max_price': ?maxPrice,
  };

  @override
  bool operator ==(Object other) =>
      other is AdQuery &&
      other.section == section &&
      other.purpose == purpose &&
      other.cityId == cityId &&
      other.minPrice == minPrice &&
      other.maxPrice == maxPrice &&
      other.q == q &&
      other.sectionId == sectionId;

  @override
  int get hashCode => Object.hash(section, purpose, cityId, minPrice, maxPrice, q, sectionId);
}

/// Verticals endpoints (API_CONTRACT §10). Reads are public GETs; every write
/// is JWT and, by PLAN §8, only ever exercised against the local backend.
class VerticalsRepository {
  VerticalsRepository(this._api);
  final ApiClient _api;

  /// The screens below filter on the device (G49) and have no "load more", so
  /// they read every page, capped at [maxPages].
  static const maxPages = 5;

  Future<Paginated<T>> _allPages<T>(Future<Paginated<T>> Function(int page) fetch) async {
    final first = await fetch(1);
    var last = first;
    final items = [...first.items];
    for (var n = 1; n < maxPages && last.hasMore; n++) {
      last = await fetch(last.nextPage);
      items.addAll(last.items);
    }
    return Paginated(items: items, currentPage: last.currentPage, lastPage: last.lastPage, perPage: first.perPage, total: first.total, extra: first.extra);
  }

  // ── Classifieds ──
  Future<List<ClassifiedSection>> sections() => _api.get('/classified/sections', query: {'placement': 'nav'}, parse: (d) => asMapList(d).map(ClassifiedSection.fromJson).toList());

  Future<Paginated<ClassifiedAd>> ads(AdQuery q, {int page = 1}) => q.isSearch
      ? _api.getPage('/search', query: q.searchParams, page: page, item: ClassifiedAd.fromJson)
      : _api.getPage(
          q.section == null ? '/classified' : '/browse/classified/${Uri.encodeComponent(q.section!)}',
          query: q.params,
          page: page,
          item: ClassifiedAd.fromJson,
        );

  Future<List<(String, String)>> adCities() => _api.get('/classified/cities', parse: (d) => [
    for (final m in asMapList(d is Map ? d['data'] ?? d['items'] : d))
      if (asString(m['id']) != null) (asString(m['id'])!, asString(m['name']) ?? ''),
  ]);

  /// Google Maps browser key from the public settings (`google_maps_api_key`,
  /// Admin → Settings → Integrations). Null when not configured.
  Future<String?> mapsKey() => _api.get('/settings', scope: ApiScope.public, parse: (d) {
        final k = asString(asMap(d)?['google_maps_api_key'])?.trim();
        return k == null || k.isEmpty ? null : k;
      });

  Future<List<ClassifiedPin>> pins({String? section}) => _api.raw('GET', '/classified/map-pins', query: {'category': ?section}).then(ClassifiedPin.parseList);

  Future<ClassifiedDetail> ad(String number) => _api.get('/listings/classified/${Uri.encodeComponent(number)}', parse: (d) => ClassifiedDetail.fromJson(asMap(d) ?? const {}));

  Future<List<ClassifiedAd>> similar(String slug) =>
      _api.get('/listings/classified/${Uri.encodeComponent(slug)}/similar', parse: (d) => asMapList(d is Map ? d['items'] : d).map(ClassifiedAd.fromJson).toList());

  Future<AdContractStatus> adContract(String number) =>
      _api.get('/listings/classified/$number/customer-contract', parse: (d) => AdContractStatus.fromJson(asMap(d) ?? const {}));

  Future<AdContractStatus> signAdContract(String number, {required AdContractStatus contract, required String signerName, required String lang}) => _api.post(
    '/listings/classified/$number/customer-contract/sign',
    body: {'signer_name': signerName, 'accept': true, 'template_id': contract.templateId, 'version': contract.version, 'language': lang},
    parse: (d) => AdContractStatus.fromJson(asMap(d) ?? const {}),
  );

  Future<void> sendAdInquiry(String number, {required String message, String? phone}) => _api.post<void>(
    '/listings/classified/$number/inquiries',
    body: {'message': message, if (phone != null && phone.isNotEmpty) 'contact_phone': phone},
    parse: (_) {},
  );

  // My ads (customer as seller) + my inquiries (as buyer)
  Future<Paginated<MyAd>> myAds() => _allPages((p) => _api.getPage('/account/classified-listings', page: p, item: MyAd.fromJson));
  Future<MyAd> myAd(String number) => _api.get('/account/classified-listings/$number', parse: (d) => MyAd.fromJson(asMap(d) ?? const {}));
  Future<Paginated<AdInquiry>> myAdInquiries(String number) => _api.getPage('/account/classified-listings/$number/inquiries', item: AdInquiry.fromJson);
  Future<Paginated<AdInquiry>> mySentInquiries() => _allPages((p) => _api.getPage('/account/inquiries', page: p, item: AdInquiry.fromJson));

  Future<MyAd> postAd(AdInput input, List<UploadFile> images) => _api.post(
    '/account/classified-listings',
    body: FormData.fromMap({
      ...input.toFields(),
      for (final (i, f) in images.indexed) 'images[$i]': MultipartFile.fromBytes(f.bytes, filename: f.name),
    }),
    parse: (d) => MyAd.fromJson(asMap(d) ?? const {}),
  );

  /// PHP doesn't parse multipart PUT bodies, so new photos go as POST + `_method=PUT`.
  Future<MyAd> updateAd(String number, AdInput input, List<UploadFile> images) => images.isEmpty
      ? _api.put('/account/classified-listings/$number', body: input.toFields(), parse: (d) => MyAd.fromJson(asMap(d) ?? const {}))
      : _api.post(
          '/account/classified-listings/$number',
          body: FormData.fromMap({
            '_method': 'PUT',
            ...input.toFields(),
            for (final (i, f) in images.indexed) 'images[$i]': MultipartFile.fromBytes(f.bytes, filename: f.name),
          }),
          parse: (d) => MyAd.fromJson(asMap(d) ?? const {}),
        );

  Future<void> deleteAd(String number) => _api.delete<void>('/account/classified-listings/$number', parse: (_) {});

  // ── Travel ──
  Future<Paginated<TravelPackageCard>> travel({String? categoryId}) =>
      _allPages((p) => _api.getPage(categoryId == null ? '/travel' : '/browse/travel/$categoryId', page: p, item: TravelPackageCard.fromJson));

  Future<TravelPackageDetail> travelPackage(String slug) =>
      _api.get('/listings/travel/${Uri.encodeComponent(slug)}', parse: (d) => TravelPackageDetail.fromJson(asMap(d) ?? const {}));

  Future<void> travelInquiry(String slug, {required String name, required String email, String? phone, int? travelers, required String message}) => _api.post<void>(
    '/listings/travel/$slug/inquiries',
    body: {'name': name, 'email': email, if (phone != null && phone.isNotEmpty) 'phone': phone, 'travelers_count': ?travelers, 'message': message},
    parse: (_) {},
  );

  /// Month availability of a bookable unit (web `use-unit-booking.ts`). [month] = `YYYY-MM`.
  Future<UnitCalendar> unitCalendar(String unitId, String month) => _api.get(
    '/bookable-units/${Uri.encodeComponent(unitId)}/calendar',
    query: {'month': month},
    parse: (d) => UnitCalendar.fromJson(asMap(d) ?? const {}),
  );

  /// [unitDays] = `[{date, includes_overnight}|{date, time_slot_id}]` (optional, like the web).
  Future<TravelBookingResult> bookTravel(String slug, {required int travelers, String? unitId, List<Map<String, Object>>? unitDays}) => _api.post(
    '/listings/travel/$slug/bookings',
    body: {'travelers_count': travelers, 'unit_id': ?unitId, if (unitDays != null && unitDays.isNotEmpty) 'unit_days': unitDays},
    parse: (d) => TravelBookingResult.fromJson(asMap(d) ?? const {}),
  );

  Future<void> signTravelContract(String slug, String bookingNumber, String signature) =>
      _api.post<void>('/listings/travel/$slug/bookings/$bookingNumber/contract', body: {'signature_data': signature}, parse: (_) {});

  // ── Marketers (public API) ──
  Future<Paginated<Marketer>> marketers() =>
      _allPages((p) => _api.getPage('/$_site/marketers', scope: ApiScope.public, page: p, item: Marketer.fromJson));

  Future<MarketerProfile> marketer(String slug) =>
      _api.get('/$_site/marketers/$slug', scope: ApiScope.public, parse: (d) => MarketerProfile.fromJson(asMap(d) ?? const {}));

  /// Starts (or reopens) a chat with a marketer; returns the conversation id.
  Future<String> startChat(String marketerSlug) =>
      _api.post('/chats', body: {'marketer_slug': marketerSlug}, parse: (d) => asString(asMap(d)?['id']) ?? asString(asMap(asMap(d)?['conversation'])?['id']) ?? '');

  // ── Live (public, country-agnostic) ──
  Future<List<LiveStreamItem>> streams() => _api.get('/streams', scope: ApiScope.public, parse: (d) => asMapList(d).map(LiveStreamItem.fromJson).toList());
  Future<LiveStreamItem> stream(String id) => _api.get('/streams/$id', scope: ApiScope.public, parse: (d) => LiveStreamItem.fromJson(asMap(d) ?? const {}));

  // ── Gift-card store ──
  Future<List<GiftCardBatch>> giftCardBatches(String currency) =>
      _api.get('/gift-card-store/available', query: {'currency_code': currency}, parse: (d) => asMapList(d).map(GiftCardBatch.fromJson).toList());

  Future<List<StoreGateway>> storeGateways() => _api.get('/payment-gateways', parse: StoreGateway.parseList);

  Future<GiftCardPurchaseResult> buyGiftCard({
    required String batchId,
    required int quantity,
    required String gatewayId,
    String? recipientEmail,
    String? recipientName,
    String? message,
  }) => _api.post(
    '/gift-card-store/purchase',
    body: {
      'gift_card_batch_id': batchId,
      'quantity': quantity,
      'country_payment_gateway_id': gatewayId,
      if (recipientEmail != null && recipientEmail.isNotEmpty) 'recipient_email': recipientEmail,
      if (recipientName != null && recipientName.isNotEmpty) 'recipient_name': recipientName,
      if (message != null && message.isNotEmpty) 'gift_message': message,
    },
    parse: (d) => GiftCardPurchaseResult.fromJson(asMap(d) ?? const {}),
  );

  Future<Paginated<GiftCardPurchase>> giftCardPurchases() =>
      _allPages((p) => _api.getPage('/gift-card-store/my-purchases', page: p, item: GiftCardPurchase.fromJson));

  Future<void> resendGiftCard(String purchaseId) => _api.post<void>('/gift-card-store/resend/$purchaseId', parse: (_) {});

  String get _site => _api.site();
}

final verticalsRepositoryProvider = Provider((ref) => VerticalsRepository(ref.watch(apiClientProvider)));

// ── Providers (autoDispose: every visit reloads; keyed on the country) ──

final classifiedSectionsProvider = FutureProvider.autoDispose<List<ClassifiedSection>>((ref) {
  ref.watch(siteProvider.select((s) => s?.siteCode));
  return ref.watch(verticalsRepositoryProvider).sections();
});

final latestAdsProvider = FutureProvider.autoDispose<Paginated<ClassifiedAd>>((ref) {
  ref.watch(siteProvider.select((s) => s?.siteCode));
  return ref.watch(verticalsRepositoryProvider).ads(const AdQuery());
});

final adCitiesProvider = FutureProvider.autoDispose<List<(String, String)>>((ref) => ref.watch(verticalsRepositoryProvider).adCities());

final adDetailProvider = FutureProvider.autoDispose.family<ClassifiedDetail, String>((ref, n) => ref.watch(verticalsRepositoryProvider).ad(n));

final similarAdsProvider = FutureProvider.autoDispose.family<List<ClassifiedAd>, String>((ref, slug) => ref.watch(verticalsRepositoryProvider).similar(slug));

final adContractProvider = FutureProvider.autoDispose.family<AdContractStatus, String>((ref, n) => ref.watch(verticalsRepositoryProvider).adContract(n));

final mapsKeyProvider = FutureProvider<String?>((ref) => ref.watch(verticalsRepositoryProvider).mapsKey());

final adPinsProvider = FutureProvider.autoDispose.family<List<ClassifiedPin>, String?>((ref, s) => ref.watch(verticalsRepositoryProvider).pins(section: s));

final myAdsProvider = FutureProvider.autoDispose<Paginated<MyAd>>((ref) => ref.watch(verticalsRepositoryProvider).myAds());
final myAdProvider = FutureProvider.autoDispose.family<MyAd, String>((ref, n) => ref.watch(verticalsRepositoryProvider).myAd(n));
final myAdInquiriesProvider = FutureProvider.autoDispose.family<Paginated<AdInquiry>, String>((ref, n) => ref.watch(verticalsRepositoryProvider).myAdInquiries(n));
final sentInquiriesProvider = FutureProvider.autoDispose<Paginated<AdInquiry>>((ref) => ref.watch(verticalsRepositoryProvider).mySentInquiries());

final travelListProvider = FutureProvider.autoDispose.family<Paginated<TravelPackageCard>, String?>((ref, cat) {
  ref.watch(siteProvider.select((s) => s?.siteCode));
  return ref.watch(verticalsRepositoryProvider).travel(categoryId: cat);
});

/// Categories come with the `/travel` response (`available_categories`).
final travelCategoriesProvider = FutureProvider.autoDispose<List<TravelCategory>>((ref) async {
  final all = await ref.watch(travelListProvider(null).future);
  return asMapList(all.extra['available_categories']).map(TravelCategory.fromJson).toList();
});

final unitCalendarProvider = FutureProvider.autoDispose.family<UnitCalendar, (String, String)>(
  (ref, k) => ref.watch(verticalsRepositoryProvider).unitCalendar(k.$1, k.$2),
);

final travelPackageProvider = FutureProvider.autoDispose.family<TravelPackageDetail, String>((ref, slug) => ref.watch(verticalsRepositoryProvider).travelPackage(slug));

final marketersProvider = FutureProvider.autoDispose<Paginated<Marketer>>((ref) {
  ref.watch(siteProvider.select((s) => s?.siteCode));
  return ref.watch(verticalsRepositoryProvider).marketers();
});

final marketerProvider = FutureProvider.autoDispose.family<MarketerProfile, String>((ref, slug) => ref.watch(verticalsRepositoryProvider).marketer(slug));

final streamsProvider = FutureProvider.autoDispose<List<LiveStreamItem>>((ref) => ref.watch(verticalsRepositoryProvider).streams());
final streamProvider = FutureProvider.autoDispose.family<LiveStreamItem, String>((ref, id) => ref.watch(verticalsRepositoryProvider).stream(id));

final giftCardBatchesProvider = FutureProvider.autoDispose<List<GiftCardBatch>>((ref) {
  final cur = ref.watch(siteProvider.select((s) => s?.currency)) ?? 'AED';
  return ref.watch(verticalsRepositoryProvider).giftCardBatches(cur);
});

final storeGatewaysProvider = FutureProvider.autoDispose<List<StoreGateway>>((ref) => ref.watch(verticalsRepositoryProvider).storeGateways());

final giftCardPurchasesProvider = FutureProvider.autoDispose<Paginated<GiftCardPurchase>>((ref) => ref.watch(verticalsRepositoryProvider).giftCardPurchases());
