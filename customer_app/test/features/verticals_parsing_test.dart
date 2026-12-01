import 'package:customer_app/core/utils/json.dart';
import 'package:customer_app/core/widgets/network_image.dart';
import 'package:customer_app/core/api/paginated.dart';
import 'package:customer_app/features/verticals/data/vertical_models.dart';
import 'package:flutter_test/flutter_test.dart';

import '../helpers/fixtures.dart';

Map<String, dynamic> obj(String name) => asMap(fixtureData(name))!;
List<Map<String, dynamic>> list(String name) => asMapList(fixtureData(name));
Paginated<T> page<T>(String name, T Function(Map<String, dynamic>) item) => Paginated.fromJson(fixtureData(name), item);

void main() {
  group('classifieds', () {
    test('sections: totals on roots, none on sub-sections', () {
      final s = list('classified_sections_local.json').map(ClassifiedSection.fromJson).toList();
      expect(s.map((x) => x.slug), ['qa-property', 'qa-motors', 'qa-electronics']);
      expect(s.first.total, 3);
      expect(s.first.children, hasLength(2));
      expect(s.first.children.first.total, isNull, reason: 'the API omits it; the tile hides the count');
      expect(s.first.listings, isNotEmpty);
      expect(s.first.name.ar, 'QA عقارات');
    });

    test('browse list nests under data.listings', () {
      final p = page('classified_browse_local.json', ClassifiedAd.fromJson);
      final a = p.items.firstWhere((x) => x.number == 'CL-QAP80001');
      expect(a.price, 145000);
      expect(a.currency, 'AED');
      expect(a.purpose, 'rent');
      expect(a.imagesCount, 2);
      expect(a.title.ar, startsWith('QA'));
    });

    test('detail: slug, city, seller, coordinates', () {
      final d = ClassifiedDetail.fromJson(obj('classified_detail_local.json'));
      expect(d.number, 'CL-QAP80001');
      expect(d.slug, isNot(d.number), reason: '/similar needs the long slug');
      expect(d.city.ar, 'دبي');
      expect(d.latitude, closeTo(25.08, 0.01));
      expect(d.negotiable, isTrue);
      expect(d.seller!.name, 'TechZone Electronics');
      expect(d.seller!.positiveRating, 80);
      expect(d.images, hasLength(2));
    });

    test('map pins come without an envelope flag', () {
      final pins = ClassifiedPin.parseList(fixture('classified_pins_local.json'));
      expect(pins.length, greaterThanOrEqualTo(3));
      expect(pins.first.lat, isNot(0));
    });

    test('buyer contract: required and unsigned blocks the inquiry', () {
      final s = AdContractStatus.fromJson(obj('classified_contract_local.json'));
      expect(s.required, isTrue);
      expect(s.accepted, isFalse);
      expect(s.canProceed, isFalse);
      expect(s.version, 1);
      expect(s.templateId, isNotNull);
      expect(s.content.ar, contains('<h3>'));
    });

    test('my ads: rejected can be edited and deleted; images are relative', () {
      final row = page('classified_myads_local.json', MyAd.fromJson).items.single;
      expect(row.number, 'CL-JIN9JRNQ');
      expect(row.canEdit, isTrue);
      expect(row.canDelete, isTrue);
      final ad = MyAd.fromJson(obj('classified_myad_local.json'));
      expect(ad.rejectionReason, 'QA: please add the bike size');
      expect(ad.cityId, isNotNull);
      expect(ad.categoryId, isNotNull);
      expect(NawyNetworkImage.resolve(ad.images.single), endsWith('/storage/classified-images/kz4RNDJXSvOtBlaG8sZywoFWK7SIvxsPn6Ty4659.jpg'));
      expect(NawyNetworkImage.resolve(ad.images.single), startsWith('http'));
      for (final s in ['active', 'pending_review', 'pending_contract', 'sold']) {
        expect(MyAd.fromJson({'status': s}).canEdit, isFalse, reason: s);
        expect(MyAd.fromJson({'status': s}).canDelete, isFalse, reason: s);
      }
    });

    test('sent inquiries carry the ad', () {
      final q = page('classified_myinquiries_local.json', AdInquiry.fromJson).items.single;
      expect(q.adNumber, 'CL-QAP80001');
      expect(q.adTitle.en, contains('2BR'));
      expect(q.status, 'new');
    });

    test('AdInput sends only what the form filled', () {
      const input = AdInput(categoryId: 'c', purpose: 'sale', titleEn: 'a', titleAr: 'ب', price: 5, currency: 'AED', countryId: 'x', descriptionEn: '');
      final f = input.toFields();
      expect(f['classified_category_id'], 'c');
      expect(f['price_negotiable'], '0');
      expect(f.containsKey('city_id'), isFalse);
      expect(f.containsKey('description_en'), isFalse);
    });
  });

  group('travel', () {
    test('list: string price, destination, categories in extra', () {
      final p = page('travel_local.json', TravelPackageCard.fromJson);
      final m = p.items.first;
      expect(m.slug, 'qa-maldives-overwater-escape-2xpncb');
      expect(m.price, 6450);
      expect(m.destination.en, 'Malé, Maldives');
      expect(m.destination.ar, contains('المالديف'));
      expect(m.nights, 5);
      expect(m.seatsRemaining, 12);
      final cats = asMapList(p.extra['available_categories']).map(TravelCategory.fromJson).toList();
      expect(cats.firstWhere((c) => c.slug == 'beach-resorts').count, 1);
    });

    test('detail: inclusions, agency, total = price × travellers', () {
      final d = TravelPackageDetail.fromJson(obj('travel_detail_local.json'));
      expect(d.inclusions, contains('QA Hotel'));
      expect(d.agencyName, isNotEmpty);
      expect(d.images, hasLength(2));
      expect(d.tiers, isEmpty);
      expect(d.totalFor(2), 12900);
    });

    test('a price tier wins over price × travellers', () {
      final d = TravelPackageDetail.fromJson({'price': '100', 'price_tiers': [{'travelers_count': 2, 'price': '150'}]});
      expect(d.totalFor(2), 150);
      expect(d.totalFor(3), 300);
    });
  });

  group('marketers', () {
    test('directory', () {
      final m = page('marketers_uae.json', Marketer.fromJson).items.first;
      expect(m.slug, 'yasmin-style-profile');
      expect(m.type, 'influencer');
      expect(m.adPrice, 250);
      expect(m.initial, 'Y');
    });

    test('profile: stats, bio, social links; the old-brand profile_url is not kept', () {
      final p = MarketerProfile.fromJson(obj('marketer_profile_uae.json'));
      expect(p.marketer.name, 'Yasmin Style');
      expect(p.followers, 250000);
      expect(p.engagement, 4.2);
      expect(p.country.ar, 'الإمارات العربية المتحدة');
      expect(p.socialLinks.keys, ['instagram']);
    });
  });

  group('live', () {
    test('list statuses and sources', () {
      final s = list('streams_local.json').map(LiveStreamItem.fromJson).toList();
      expect(s, hasLength(4));
      expect(s.map((x) => x.status).toSet(), {StreamStatus.live, StreamStatus.scheduled, StreamStatus.ended});
      expect(s.every((x) => !x.canPlay), isTrue, reason: 'playback is on the detail only');
    });

    test('detail: HLS playback with a sync offset', () {
      final d = LiveStreamItem.fromJson(obj('stream_detail_local.json'));
      expect(d.canPlay, isTrue);
      expect(d.playbackUrl, contains('.m3u8'));
      expect(d.offsetSeconds, 313);
      expect(d.isAudio, isFalse);
    });
  });

  group('gift-card store', () {
    test('batches', () {
      final b = list('giftcard_store_local.json').map(GiftCardBatch.fromJson).toList();
      expect(b.map((x) => x.amount), [50, 100, 250, 500]);
      expect(b.first.maxBuyable, 5);
      expect(b.first.soldOut, isFalse);
      expect(GiftCardBatch.fromJson({'max_quantity': 5, 'available_count': 2}).maxBuyable, 2);
      expect(GiftCardBatch.fromJson({'available_count': 0}).soldOut, isTrue);
    });

    test('purchases', () {
      final p = page('giftcard_store_purchases_local.json', GiftCardPurchase.fromJson).items.single;
      expect(p.amount, 50);
      expect(p.isGift, isTrue);
      expect(p.recipientEmail, 'qa+friend@nawy.test');
      expect(p.deliveryStatus, 'pending');
      expect(p.code, 'QASTORE005000002');
    });

    test('gateways: COD is never offered', () {
      final g = StoreGateway.parseList([
        {'id': '1', 'gateway_code': 'cod'},
        {'id': '2', 'gateway_code': 'wallet', 'display_name_en': 'Wallet'},
      ]);
      expect(g.map((x) => x.code), ['wallet']);
    });
  });
}
