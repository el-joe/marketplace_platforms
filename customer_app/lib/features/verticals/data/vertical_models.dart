import '../../../core/config/env.dart';
import '../../../core/models/product_summary.dart';
import '../../../core/utils/brand_guard.dart';
import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';

/// Models for the P8 verticals (API_CONTRACT §10). All parsers are lenient:
/// unknown/missing keys become null or empty, never throw.

DateTime? _date(Object? v) => v == null ? null : DateTime.tryParse('$v')?.toLocal();

List<String> _imageUrls(Object? v) => [
  for (final m in asMapList(v)) ?asString(m['url']),
  if (v is List) for (final s in v.whereType<String>()) s,
];

// ───────────────────────────── Classifieds ─────────────────────────────

class ClassifiedSection {
  const ClassifiedSection({
    required this.id,
    required this.name,
    required this.slug,
    this.icon,
    this.imageUrl,
    this.total,
    this.children = const [],
    this.listings = const [],
  });

  final String id;
  final Translated name;
  final String slug;

  /// Usually an emoji (admin field), sometimes null.
  final String? icon;
  final String? imageUrl;
  /// Null when the API omits it (sub-sections).
  final int? total;
  final List<ClassifiedSection> children;
  final List<ClassifiedAd> listings;

  factory ClassifiedSection.fromJson(Map<String, dynamic> j) => ClassifiedSection(
    id: asString(j['id']) ?? '',
    name: BrandGuard.clean(Translated.field(j, 'name')),
    slug: asString(j['slug']) ?? asString(j['id']) ?? '',
    icon: asString(j['icon']),
    imageUrl: asString(j['image_url']),
    total: asInt(j['total']),
    children: asMapList(j['children']).map(ClassifiedSection.fromJson).toList(),
    listings: asMapList(j['listings']).map(ClassifiedAd.fromJson).toList(),
  );
}

/// Card shape from `/classified`, `/browse/classified/*`, sections, similar.
class ClassifiedAd {
  const ClassifiedAd({
    required this.id,
    required this.number,
    required this.title,
    this.thumbnail,
    this.images = const [],
    this.price,
    this.currency,
    this.negotiable = false,
    this.purpose,
    this.location,
    this.createdAt,
    this.exclusive = false,
    this.imagesCount = 0,
  });

  final String id;
  final String number;
  final Translated title;
  final String? thumbnail;
  final List<String> images;
  final num? price;
  final String? currency;
  final bool negotiable;

  /// `rent` | `sale` | ...
  final String? purpose;
  final String? location;
  final DateTime? createdAt;
  final bool exclusive;
  final int imagesCount;

  factory ClassifiedAd.fromJson(Map<String, dynamic> j) {
    final images = _imageUrls(j['images']);
    return ClassifiedAd(
      id: asString(j['listing_id']) ?? asString(j['id']) ?? '',
      number: asString(j['listing_number']) ?? asString(j['number']) ?? asString(j['slug']) ?? '',
      title: BrandGuard.clean(Translated.field(j, 'title')),
      thumbnail: asString(j['thumbnail']) ?? asString(j['primary_image']) ?? images.firstOrNull,
      images: images,
      price: asNum(j['price']),
      currency: asString(j['currency']),
      negotiable: asBool(j['price_negotiable']),
      purpose: asString(j['listing_purpose']) ?? asString(j['purpose']),
      location: asString(j['location']) is String ? asString(j['location']) : null,
      createdAt: _date(j['created_at']),
      exclusive: j['exclusive_contract'] != null && j['exclusive_contract'] != false,
      imagesCount: asInt(j['images_count']) ?? images.length,
    );
  }
}

class ClassifiedSeller {
  const ClassifiedSeller({required this.name, this.type, this.positiveRating, this.memberSince, this.activeListings});
  final String name;
  final String? type;
  final int? positiveRating;
  final String? memberSince;
  final int? activeListings;

  factory ClassifiedSeller.fromJson(Map<String, dynamic> j) => ClassifiedSeller(
    name: BrandGuard.cleanString(asString(j['display_name']) ?? asString(j['name'])) ?? '',
    type: asString(j['type']),
    positiveRating: asInt(j['positive_rating']),
    memberSince: asString(j['member_since']),
    activeListings: asInt(j['active_listings']),
  );
}

class ClassifiedDetail {
  const ClassifiedDetail({
    required this.id,
    required this.number,
    required this.slug,
    required this.title,
    this.description = Translated.empty,
    this.purpose,
    this.price,
    this.currency,
    this.negotiable = false,
    this.attributes = const [],
    this.city = Translated.empty,
    this.latitude,
    this.longitude,
    this.categoryId,
    this.categoryName = Translated.empty,
    this.images = const [],
    this.seller,
    this.views,
    this.createdAt,
  });

  final String id;
  final String number;

  /// Long slug (`…-clsf-cl-xxxx`): used by `/similar`.
  final String slug;
  final Translated title;
  final Translated description;
  final String? purpose;
  final num? price;
  final String? currency;
  final bool negotiable;

  /// Label → value pairs (`attributes` is a list of {label,value} or a map).
  final List<(Translated, String)> attributes;
  final Translated city;
  final double? latitude;
  final double? longitude;
  final String? categoryId;
  final Translated categoryName;
  final List<String> images;
  final ClassifiedSeller? seller;
  final int? views;
  final DateTime? createdAt;

  static List<(Translated, String)> _attrs(Object? v) {
    if (v is Map) {
      return [
        for (final e in v.entries)
          if (e.value != null && '${e.value}'.isNotEmpty) (Translated.same('${e.key}'), '${e.value}'),
      ];
    }
    return [
      for (final m in asMapList(v))
        if (asString(m['value']) != null)
          (Translated.firstOf(m, ['label', 'name', 'code']), asString(m['value_label']) ?? asString(m['value'])!),
    ];
  }

  factory ClassifiedDetail.fromJson(Map<String, dynamic> j) {
    final loc = asMap(j['location']) ?? const {};
    final cat = asMap(j['category']) ?? const {};
    return ClassifiedDetail(
      id: asString(j['id']) ?? '',
      number: asString(j['listing_number']) ?? '',
      slug: asString(j['slug']) ?? asString(j['listing_number']) ?? '',
      title: Translated.field(j, 'title'),
      description: Translated.field(j, 'description'),
      purpose: asString(j['listing_purpose']),
      price: asNum(j['price']),
      currency: asString(j['currency']),
      negotiable: asBool(j['price_negotiable']),
      attributes: _attrs(j['attributes']),
      city: Translated.parse(loc['city']),
      latitude: asDouble(loc['latitude']),
      longitude: asDouble(loc['longitude']),
      categoryId: asString(cat['id']),
      categoryName: Translated.parse(cat['name']),
      images: _imageUrls(j['images']),
      seller: asMap(j['seller']) == null ? null : ClassifiedSeller.fromJson(asMap(j['seller'])!),
      views: asInt(j['views_count']),
      createdAt: _date(j['created_at']),
    );
  }
}

class ClassifiedPin {
  const ClassifiedPin({required this.number, required this.title, this.price, this.currency, this.purpose, required this.lat, required this.lng, this.thumbnail});
  final String number;
  final String title;
  final num? price;
  final String? currency;
  final String? purpose;
  final double lat;
  final double lng;
  final String? thumbnail;

  static List<ClassifiedPin> parseList(Object? data) => [
    for (final m in asMapList(data is Map ? data['data'] ?? data['pins'] ?? data['items'] : data))
      if (asDouble(m['lat']) != null && asDouble(m['lng']) != null)
        ClassifiedPin(
          number: asString(m['number']) ?? asString(m['listing_number']) ?? '',
          title: asString(m['title']) ?? '',
          price: asNum(m['price']),
          currency: asString(m['currency']),
          purpose: asString(m['purpose']),
          lat: asDouble(m['lat'])!,
          lng: asDouble(m['lng'])!,
          thumbnail: asString(m['thumbnail']),
        ),
  ];
}

/// `GET /listings/classified/{n}/customer-contract`.
class AdContractStatus {
  const AdContractStatus({
    required this.required,
    required this.accepted,
    this.templateId,
    this.version,
    this.name,
    this.content = Translated.empty,
    this.signedAt,
    this.signerName,
  });

  final bool required;
  final bool accepted;
  final String? templateId;
  final int? version;
  final String? name;

  /// HTML (rendered as text in the app).
  final Translated content;
  final DateTime? signedAt;
  final String? signerName;

  bool get canProceed => !required || accepted;

  factory AdContractStatus.fromJson(Map<String, dynamic> j) {
    final c = asMap(j['contract']) ?? const {};
    final a = asMap(j['acceptance']) ?? const {};
    return AdContractStatus(
      required: asBool(j['required']),
      accepted: asBool(j['accepted']),
      templateId: asString(c['template_id']),
      version: asInt(c['version']),
      name: BrandGuard.cleanString(asString(c['name'])),
      content: Translated(en: asString(c['content_en']), ar: asString(c['content_ar'])),
      signedAt: _date(a['signed_at']),
      signerName: asString(a['signer_name']),
    );
  }
}

/// The customer's own ad (`/account/classified-listings`).
class MyAd {
  const MyAd({
    required this.id,
    required this.number,
    required this.title,
    this.description = Translated.empty,
    this.price,
    this.currency,
    this.status,
    this.views,
    this.image,
    this.images = const [],
    this.createdAt,
    this.purpose,
    this.negotiable = false,
    this.categoryId,
    this.categoryName = Translated.empty,
    this.cityId,
    this.rejectionReason,
    this.inquiriesCount,
  });

  final String id;
  final String number;
  final Translated title;
  final Translated description;
  final num? price;
  final String? currency;

  /// draft | pending_contract | pending_review | active | paused | sold | expired | rejected
  final String? status;
  final int? views;
  final String? image;
  final List<String> images;
  final DateTime? createdAt;
  final String? purpose;
  final bool negotiable;
  final String? categoryId;
  final Translated categoryName;
  final String? cityId;
  final String? rejectionReason;
  final int? inquiriesCount;

  /// Server rule (`ClassifiedListingService::canEdit`).
  bool get canEdit => status == 'draft' || status == 'rejected';
  bool get canDelete => status == 'draft' || status == 'rejected' || status == 'expired';

  factory MyAd.fromJson(Map<String, dynamic> j) {
    final cat = asMap(j['category']) ?? const {};
    final images = _imageUrls(j['images']);
    return MyAd(
      id: asString(j['id']) ?? '',
      number: asString(j['listing_number']) ?? '',
      title: Translated.field(j, 'title'),
      description: Translated.field(j, 'description'),
      price: asNum(j['price']),
      currency: asString(j['currency']),
      status: asString(j['status']),
      views: asInt(j['views_count']),
      image: asString(j['primary_image']) ?? images.firstOrNull,
      images: images,
      createdAt: _date(j['created_at']),
      purpose: asString(j['listing_purpose']),
      negotiable: asBool(j['price_negotiable']),
      categoryId: asString(cat['id']),
      categoryName: Translated.parse(cat['name']),
      cityId: asString(j['city_id']),
      rejectionReason: asString(j['rejection_reason']),
      inquiriesCount: asInt(j['inquiries_count']),
    );
  }
}

/// An inquiry: sent by me (as buyer, with [adTitle]) or received on my ad (with [buyerName]).
class AdInquiry {
  const AdInquiry({required this.id, required this.message, this.phone, this.status, this.createdAt, this.adNumber, this.adTitle = Translated.empty, this.adImage, this.buyerName});
  final String id;
  final String message;
  final String? phone;
  final String? status;
  final DateTime? createdAt;
  final String? adNumber;
  final Translated adTitle;
  final String? adImage;
  final String? buyerName;

  factory AdInquiry.fromJson(Map<String, dynamic> j) {
    final l = asMap(j['listing']) ?? const {};
    return AdInquiry(
      id: asString(j['id']) ?? '',
      message: asString(j['message']) ?? '',
      phone: asString(j['contact_phone']),
      status: asString(j['status']),
      createdAt: _date(j['created_at']),
      adNumber: asString(l['listing_number']),
      adTitle: Translated.parse(l['title']),
      adImage: asString(l['primary_image']),
      buyerName: asString(j['buyer_name']),
    );
  }
}

/// Post / edit an ad (`StoreClassifiedListingRequest`).
class AdInput {
  const AdInput({
    required this.categoryId,
    required this.purpose,
    required this.titleEn,
    required this.titleAr,
    required this.price,
    required this.currency,
    required this.countryId,
    this.cityId,
    this.descriptionEn,
    this.descriptionAr,
    this.negotiable = false,
  });

  final String categoryId;
  final String purpose;
  final String titleEn;
  final String titleAr;
  final num price;
  final String currency;
  final String countryId;
  final String? cityId;
  final String? descriptionEn;
  final String? descriptionAr;
  final bool negotiable;

  Map<String, dynamic> toFields() => {
    'classified_category_id': categoryId,
    'country_id': countryId,
    'city_id': ?cityId,
    'listing_purpose': purpose,
    'title_en': titleEn,
    'title_ar': titleAr,
    if (descriptionEn != null && descriptionEn!.isNotEmpty) 'description_en': descriptionEn,
    if (descriptionAr != null && descriptionAr!.isNotEmpty) 'description_ar': descriptionAr,
    'price': price,
    'currency': currency,
    'price_negotiable': negotiable ? '1' : '0',
  };
}

// ───────────────────────────── Travel ─────────────────────────────

class TravelCategory {
  const TravelCategory({required this.id, required this.name, required this.slug, this.icon, this.count = 0});
  final String id;
  final Translated name;
  final String slug;
  final String? icon;
  final int count;

  factory TravelCategory.fromJson(Map<String, dynamic> j) => TravelCategory(
    id: asString(j['id']) ?? '',
    name: Translated.field(j, 'name'),
    slug: asString(j['slug']) ?? '',
    icon: asString(j['icon']),
    count: asInt(j['package_count']) ?? 0,
  );
}

class TravelPackageCard {
  const TravelPackageCard({
    required this.id,
    required this.slug,
    required this.title,
    this.thumbnail,
    this.destination = Translated.empty,
    this.departure,
    this.returnDate,
    this.days,
    this.nights,
    this.price,
    this.currency,
    this.seatsRemaining,
    this.agency,
  });

  final String id;
  final String slug;
  final Translated title;
  final String? thumbnail;

  /// "City, Country" (either side may be missing).
  final Translated destination;
  final DateTime? departure;
  final DateTime? returnDate;
  final int? days;
  final int? nights;

  /// Per person (travel prices are decimal strings).
  final num? price;
  final String? currency;
  final int? seatsRemaining;
  final String? agency;

  static Translated destinationOf(Map<String, dynamic> j) {
    final d = asMap(j['destination']) ?? const {};
    String? join(String? a, String? b) => [?a, ?b].where((s) => s.trim().isNotEmpty).join(', ').nullIfEmpty;
    return Translated(
      en: join(asString(d['city_en']) ?? asString(j['destination_city']), asString(d['country_en']) ?? asString(j['destination_country'])),
      ar: join(asString(d['city_ar']), asString(d['country_ar'])),
    );
  }

  factory TravelPackageCard.fromJson(Map<String, dynamic> j) {
    final images = _imageUrls(j['images']);
    return TravelPackageCard(
      id: asString(j['package_id']) ?? asString(j['id']) ?? '',
      slug: asString(j['slug']) ?? '',
      title: BrandGuard.clean(Translated.field(j, 'title')),
      thumbnail: asString(j['thumbnail']) ?? images.firstOrNull,
      destination: destinationOf(j),
      departure: _date(j['departure_date']),
      returnDate: _date(j['return_date']),
      days: asInt(j['duration_days']),
      nights: asInt(j['duration_nights']),
      price: asNum(j['price']),
      currency: asString(j['currency']),
      seatsRemaining: asInt(j['seats_remaining']) ?? asInt(j['available_seats']),
      agency: BrandGuard.cleanString(asString(j['agency_name'])),
    );
  }
}

class TravelUnit {
  const TravelUnit({required this.id, required this.name, this.type, this.capacity, this.description});
  final String id;
  final Translated name;
  final String? type;
  final int? capacity;
  final String? description;

  factory TravelUnit.fromJson(Map<String, dynamic> j) => TravelUnit(
    id: asString(j['id']) ?? '',
    name: Translated(en: asString(j['name']), ar: asString(j['name_ar']) ?? asString(j['name'])),
    type: asString(j['type']),
    capacity: asInt(j['capacity']),
    description: asString(j['description']),
  );
}

class TravelPackageDetail {
  const TravelPackageDetail({
    required this.id,
    required this.slug,
    required this.title,
    this.description = Translated.empty,
    this.destination = Translated.empty,
    this.price,
    this.currency,
    this.seatsRemaining,
    this.tiers = const [],
    this.days,
    this.nights,
    this.departure,
    this.returnDate,
    this.inclusions = const [],
    this.images = const [],
    this.categories = const [],
    this.agencyName,
    this.agencyLicense,
    this.units = const [],
  });

  final String id;
  final String slug;
  final Translated title;
  final Translated description;
  final Translated destination;
  final num? price;
  final String? currency;
  final int? seatsRemaining;

  /// Group prices: (travellers, total price).
  final List<(int, num)> tiers;
  final int? days;
  final int? nights;
  final DateTime? departure;
  final DateTime? returnDate;

  /// Single-locale names from the server (G48-class).
  final List<String> inclusions;
  final List<String> images;
  final List<Translated> categories;
  final String? agencyName;
  final String? agencyLicense;
  final List<TravelUnit> units;

  /// Total for [travelers]: the matching tier, else price × travellers (server rule).
  num? totalFor(int travelers) {
    for (final t in tiers) {
      if (t.$1 == travelers) return t.$2;
    }
    final p = price;
    return p == null ? null : p * travelers;
  }

  factory TravelPackageDetail.fromJson(Map<String, dynamic> j) {
    final agency = asMap(j['agency']) ?? const {};
    return TravelPackageDetail(
      id: asString(j['id']) ?? '',
      slug: asString(j['slug']) ?? '',
      title: Translated.field(j, 'title'),
      description: Translated.field(j, 'description'),
      destination: TravelPackageCard.destinationOf(j),
      price: asNum(j['price']),
      currency: asString(j['currency']),
      seatsRemaining: asInt(j['seats_remaining']) ?? asInt(j['available_seats']),
      tiers: [
        for (final t in asMapList(j['price_tiers']))
          if (asInt(t['travelers_count']) != null && asNum(t['price']) != null) (asInt(t['travelers_count'])!, asNum(t['price'])!),
      ],
      days: asInt(j['duration_days']),
      nights: asInt(j['duration_nights']),
      departure: _date(j['departure_date']),
      returnDate: _date(j['return_date']),
      inclusions: [for (final m in asMapList(j['inclusions'])) ?asString(m['name'])],
      images: _imageUrls(j['images']),
      categories: [for (final m in asMapList(j['categories'])) Translated.firstOf(m, ['name', 'name_en'])],
      agencyName: BrandGuard.cleanString(asString(agency['name'])),
      agencyLicense: asString(agency['license_number']),
      units: asMapList(j['bookable_units']).map(TravelUnit.fromJson).toList(),
    );
  }
}

/// `POST /listings/travel/{slug}/bookings` → 201.
class TravelBookingResult {
  const TravelBookingResult({required this.id, required this.number, this.status, this.total, this.currency, this.message});
  final String id;
  final String number;
  final String? status;
  final num? total;
  final String? currency;
  final String? message;

  factory TravelBookingResult.fromJson(Map<String, dynamic> j) => TravelBookingResult(
    id: asString(j['id']) ?? '',
    number: asString(j['booking_number']) ?? '',
    status: asString(j['status']),
    total: asNum(j['total_price']),
    currency: asString(j['currency']),
    message: asString(j['message']),
  );
}

// ───────────────────────────── Marketers ─────────────────────────────

class Marketer {
  const Marketer({
    required this.id,
    required this.slug,
    required this.name,
    this.type,
    this.avatarUrl,
    this.bannerUrl,
    this.initial,
    this.specialty = Translated.empty,
    this.adPrice,
    this.adCurrency,
    this.campaigns = 0,
    this.conversions = 0,
    this.classifiedCount = 0,
  });

  final String id;
  final String slug;
  final String name;

  /// influencer | affiliate | agency | broker ... (labels are localized in the app).
  final String? type;
  final String? avatarUrl;
  final String? bannerUrl;
  final String? initial;
  final Translated specialty;
  final num? adPrice;
  final String? adCurrency;
  final int campaigns;
  final int conversions;
  final int classifiedCount;

  factory Marketer.fromJson(Map<String, dynamic> j) {
    final name = BrandGuard.cleanString(asString(j['name'])) ?? '';
    return Marketer(
      id: asString(j['id']) ?? '',
      slug: asString(j['profile_slug']) ?? asString(j['slug']) ?? '',
      name: name,
      type: asString(j['marketer_type']) ?? asString(j['type']),
      avatarUrl: asString(j['avatar_url']),
      bannerUrl: asString(j['banner_url']),
      initial: asString(j['avatar_initial']) ?? (name.isEmpty ? null : name.substring(0, 1).toUpperCase()),
      specialty: Translated(en: asString(j['specialty_en']) ?? asString(j['specialty']), ar: asString(j['specialty_ar'])),
      adPrice: asNum(j['ad_price']),
      adCurrency: asString(j['ad_price_currency']),
      campaigns: asInt(j['total_campaigns']) ?? 0,
      conversions: asInt(j['total_conversions']) ?? 0,
      classifiedCount: asInt(j['classified_count']) ?? 0,
    );
  }
}

class MarketerProfile {
  const MarketerProfile({
    required this.marketer,
    this.bio = Translated.empty,
    this.country = Translated.empty,
    this.socialLinks = const {},
    this.followers,
    this.engagement,
    this.niche,
    this.deals = const [],
    this.ads = const [],
  });

  final Marketer marketer;
  final Translated bio;
  final Translated country;

  /// network → URL (instagram, tiktok…). `profile_url` is never shown (old brand host, G9).
  final Map<String, String> socialLinks;
  final int? followers;
  final double? engagement;
  final String? niche;

  /// Products the marketer promotes (`vendor_campaign_listings`) → PDP.
  final List<ProductSummary> deals;

  /// The marketer's own listings (`own_listings`).
  final List<ProductSummary> ads;

  factory MarketerProfile.fromJson(Map<String, dynamic> j) {
    final m = asMap(j['marketer']) ?? const {};
    final p = asMap(j['profile']) ?? const {};
    final contact = asMap(p['contact_details']) ?? const {};
    final country = asMap(m['country']) ?? const {};
    List<ProductSummary> cards(Object? v) =>
        asMapList(v is Map ? v['items'] : v).map(ProductSummary.fromJson).where((c) => c.listingId.isNotEmpty).toList();
    return MarketerProfile(
      marketer: Marketer.fromJson({...m, ...p, 'name': m['name'], 'id': m['id']}),
      bio: BrandGuard.clean(Translated(en: asString(p['bio_en']), ar: asString(p['bio_ar']))),
      country: Translated(en: asString(country['name_en']), ar: asString(country['name_ar'])),
      socialLinks: {
        for (final e in (asMap(p['social_links']) ?? const {}).entries)
          if (asString(e.value) != null && !BrandGuard.isLeak(asString(e.value))) e.key: asString(e.value)!,
      },
      followers: asInt(contact['followers_count']),
      engagement: asDouble(contact['engagement_rate']),
      niche: asString(contact['niche']),
      deals: cards(j['vendor_campaign_listings']),
      ads: cards(j['own_listings']),
    );
  }
}

// ───────────────────────────── Live ─────────────────────────────

enum StreamStatus { live, scheduled, ended, unknown }

class LiveStreamItem {
  const LiveStreamItem({
    required this.id,
    required this.title,
    this.description = Translated.empty,
    this.thumbnail,
    this.status = StreamStatus.unknown,
    this.source,
    this.mediaType,
    this.durationSeconds,
    this.scheduledAt,
    this.startedAt,
    this.endedAt,
    this.viewers = 0,
    this.likes = 0,
    this.playbackUrl,
    this.playbackType,
    this.offsetSeconds = 0,
    this.comments = const [],
  });

  final String id;
  final Translated title;
  final Translated description;
  final String? thumbnail;
  final StreamStatus status;

  /// `recorded` (a file the app can play) or `live` (WebRTC, not playable in v1).
  final String? source;
  final String? mediaType;
  final int? durationSeconds;
  final DateTime? scheduledAt;
  final DateTime? startedAt;
  final DateTime? endedAt;
  final int viewers;
  final int likes;

  /// Detail only. HLS (`.m3u8`), MP4 or audio URL.
  final String? playbackUrl;
  final String? playbackType;

  /// Where a synced channel is right now (seconds from the file start).
  final int offsetSeconds;
  final List<(String, String)> comments;

  bool get isAudio => (playbackType ?? mediaType) == 'audio';
  bool get canPlay => playbackUrl != null && playbackUrl!.isNotEmpty;

  factory LiveStreamItem.fromJson(Map<String, dynamic> j) {
    final pb = asMap(j['playback']);
    final url = asString(pb?['url']);
    return LiveStreamItem(
      id: asString(j['id']) ?? '',
      title: BrandGuard.clean(Translated.field(j, 'title')),
      description: BrandGuard.clean(Translated.field(j, 'description')),
      thumbnail: asString(j['thumbnail_url']),
      status: switch (asString(j['status'])) {
        'live' => StreamStatus.live,
        'scheduled' => StreamStatus.scheduled,
        'ended' => StreamStatus.ended,
        _ => StreamStatus.unknown,
      },
      source: asString(j['source']),
      mediaType: asString(j['media_type']),
      durationSeconds: asInt(j['duration_seconds']),
      scheduledAt: _date(j['scheduled_at']),
      startedAt: _date(j['started_at']),
      endedAt: _date(j['ended_at']),
      viewers: asInt(j['total_viewers']) ?? 0,
      likes: asInt(j['likes_count']) ?? 0,
      playbackUrl: url == null ? null : Env.mediaUrl(url),
      playbackType: asString(pb?['type']),
      offsetSeconds: asInt(pb?['offset_seconds']) ?? 0,
      comments: [
        for (final c in asMapList(j['comments']))
          if (asString(c['body']) != null) (asString(c['author']) ?? '', asString(c['body'])!),
      ],
    );
  }
}

// ───────────────────────────── Gift cards ─────────────────────────────

class GiftCardBatch {
  const GiftCardBatch({
    required this.id,
    required this.title,
    required this.amount,
    required this.currency,
    this.description,
    this.imageUrl,
    this.minQty = 1,
    this.maxQty = 1,
    this.available = 0,
  });

  final String id;
  final Translated title;
  final num amount;
  final String currency;
  final String? description;
  final String? imageUrl;
  final int minQty;
  final int maxQty;
  final int available;

  bool get soldOut => available <= 0;
  int get maxBuyable => available < maxQty ? available : maxQty;

  factory GiftCardBatch.fromJson(Map<String, dynamic> j) => GiftCardBatch(
    id: asString(j['id']) ?? '',
    title: BrandGuard.clean(Translated(en: asString(j['title_en']), ar: asString(j['title_ar']))),
    amount: asNum(j['amount']) ?? 0,
    currency: asString(j['currency_code']) ?? '',
    description: BrandGuard.cleanString(asString(j['description'])),
    imageUrl: asString(j['image_url']),
    minQty: asInt(j['min_quantity']) ?? 1,
    maxQty: asInt(j['max_quantity']) ?? 1,
    available: asInt(j['available_count']) ?? 0,
  );
}

class GiftCardPurchase {
  const GiftCardPurchase({
    required this.id,
    required this.amount,
    required this.currency,
    this.isGift = false,
    this.recipientEmail,
    this.recipientName,
    this.message,
    this.deliveryStatus,
    this.code,
    this.batchTitle = Translated.empty,
    this.createdAt,
  });

  final String id;
  final num amount;
  final String currency;
  final bool isGift;
  final String? recipientEmail;
  final String? recipientName;
  final String? message;

  /// pending | sent | failed
  final String? deliveryStatus;

  /// Present once the card is assigned (shown masked until revealed).
  final String? code;
  final Translated batchTitle;
  final DateTime? createdAt;

  factory GiftCardPurchase.fromJson(Map<String, dynamic> j) {
    final b = asMap(j['batch']) ?? const {};
    return GiftCardPurchase(
      id: asString(j['id']) ?? '',
      amount: asNum(j['amount_paid']) ?? asNum(b['amount']) ?? 0,
      currency: asString(j['currency_code']) ?? '',
      isGift: asBool(j['is_gift']),
      recipientEmail: asString(j['recipient_email']),
      recipientName: asString(j['recipient_name']),
      message: asString(j['gift_message']),
      deliveryStatus: asString(j['delivery_status']),
      code: asString(j['gift_card_code']),
      batchTitle: BrandGuard.clean(Translated(en: asString(b['title_en']), ar: asString(b['title_ar']))),
      createdAt: _date(j['created_at']),
    );
  }
}

class GiftCardPurchaseResult {
  const GiftCardPurchaseResult({required this.orderNumber, required this.purchases, this.redirectUrl, this.paymentStatus});
  final String orderNumber;
  final List<GiftCardPurchase> purchases;

  /// Redirect gateways (card): the gateway page where the buyer pays.
  final String? redirectUrl;
  final String? paymentStatus;

  bool get needsPayment => redirectUrl != null && redirectUrl!.isNotEmpty;

  factory GiftCardPurchaseResult.fromJson(Map<String, dynamic> j) => GiftCardPurchaseResult(
    orderNumber: asString(j['order_number']) ?? '',
    purchases: asMapList(j['purchases']).map(GiftCardPurchase.fromJson).toList(),
    redirectUrl: asString(j['payment_redirect_url']),
    paymentStatus: asString(j['payment_status']),
  );
}

/// A payment option for the gift-card store (`/payment-gateways`, id =
/// `country_payment_gateway_id`). COD is excluded by the server.
class StoreGateway {
  const StoreGateway({required this.id, required this.code, required this.name, this.isRedirect = false});
  final String id;
  final String code;
  final Translated name;
  final bool isRedirect;

  static List<StoreGateway> parseList(Object? data) => [
    for (final g in asMapList(data is Map ? data['gateways'] : data))
      if (asString(g['id']) != null && asString(g['gateway_code']) != 'cod')
        StoreGateway(
          id: asString(g['id'])!,
          code: asString(g['gateway_code']) ?? '',
          name: Translated.field(g, 'display_name'),
          isRedirect: asBool(g['is_redirect']),
        ),
  ];
}

extension on String {
  String? get nullIfEmpty => isEmpty ? null : this;
}

// ── Bookable unit calendar (`GET /bookable-units/{id}/calendar?month=YYYY-MM`) ──

class UnitDay {
  const UnitDay({required this.date, required this.available, this.capacity, this.priceDayOnly, this.priceWithOvernight});
  /// `YYYY-MM-DD` as sent by the API.
  final String date;
  final bool available;
  final int? capacity;
  final num? priceDayOnly;
  final num? priceWithOvernight;

  factory UnitDay.fromJson(Map<String, dynamic> j) => UnitDay(
    date: asString(j['date']) ?? '',
    available: asBool(j['is_available']),
    capacity: asInt(j['capacity']),
    priceDayOnly: asNum(j['price_day_only']),
    priceWithOvernight: asNum(j['price_with_overnight']),
  );
}

class UnitTimeSlot {
  const UnitTimeSlot({required this.id, required this.type, this.startsAt, this.endsAt, this.price});
  final String id;
  /// `morning` | `evening` | `custom`.
  final String type;
  /// `HH:mm[:ss]`.
  final String? startsAt;
  final String? endsAt;
  final num? price;

  factory UnitTimeSlot.fromJson(Map<String, dynamic> j) => UnitTimeSlot(
    id: asString(j['id']) ?? '',
    type: asString(j['slot_type']) ?? 'custom',
    startsAt: asString(j['starts_at']),
    endsAt: asString(j['ends_at']),
    price: asNum(j['price']),
  );
}

class UnitCalendar {
  const UnitCalendar({required this.month, this.days = const [], this.slots = const []});
  final String month;
  final List<UnitDay> days;
  final List<UnitTimeSlot> slots;

  factory UnitCalendar.fromJson(Map<String, dynamic> j) => UnitCalendar(
    month: asString(j['month']) ?? '',
    days: asMapList(j['days']).map(UnitDay.fromJson).toList(),
    slots: asMapList(j['time_slots']).map(UnitTimeSlot.fromJson).toList(),
  );
}
