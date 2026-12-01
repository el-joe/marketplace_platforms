import 'package:customer_app/core/api/paginated.dart';
import 'package:customer_app/core/models/product_summary.dart';
import 'package:customer_app/core/utils/html_text.dart';
import 'package:customer_app/core/utils/money.dart';
import 'package:customer_app/features/cart/data/cart_actions.dart';
import 'package:customer_app/features/categories/data/categories_repository.dart';
import 'package:customer_app/features/listing/data/listing_models.dart';
import 'package:customer_app/features/product/data/pdp.dart';
import 'package:customer_app/features/search/data/search_repository.dart';
import 'package:flutter_test/flutter_test.dart';

import '../helpers/fixtures.dart';

ListingPage page(String f) => ListingPage.fromPaginated(Paginated.fromJson(fixtureData(f), ProductSummary.fromJson));

void main() {
  group('listing + facets (uae /products?category=smartphones)', () {
    final p = page('products_smartphones_uae.json');

    test('items, meta and category title', () {
      expect(p.items.length, 5);
      expect(p.total, 5);
      expect(p.hasMore, isFalse);
      expect(p.categoryName.en, 'Smartphones');
      expect(p.items.every((i) => i.currency == 'AED'), isTrue);
    });

    test('facets: price range and only values that match products', () {
      expect(p.facets.priceMin, 4987);
      expect(p.facets.priceMax, 370000);
      expect(p.facets.hasPriceRange, isTrue);
      final color = p.facets.attributes.firstWhere((a) => a.code == 'color');
      expect(color.isColor, isTrue);
      expect(color.values.map((v) => v.apiValue), containsAll(['Black', 'White', 'Gold']));
      expect(color.values.map((v) => v.apiValue), isNot(contains('Silver')), reason: 'count 0');
      final storage = p.facets.attributes.firstWhere((a) => a.code == 'storage');
      expect(storage.values.firstWhere((v) => v.apiValue == '256GB').label.ar, '256 جيجا');
    });

    test('search response: facets without attributes', () {
      final s = page('search_phone_uae.json');
      expect(s.total, 8);
      expect(s.facets.attributes, isEmpty);
      expect(s.facets.priceMin, 10);
    });
  });

  group('ListingQuery', () {
    test('params: search vs category, sort, filters, attribute arrays', () {
      const q = ListingQuery(q: ' phone ', sort: ListingSort.priceAsc, priceMin: 10, ratingMin: 4, attributes: {'color': {'Black'}});
      final p = q.toParams();
      expect(q.isSearch, isTrue);
      expect(p['q'], 'phone');
      expect(p['sort'], 'price_asc');
      expect(p['price_min'], 10);
      expect(p['rating_min'], 4);
      expect(p['attributes[color][]'], ['Black']);
      expect(q.filterCount, 3);
      expect(const ListingQuery(category: 'x').toParams(), {'category': 'x'});
    });

    test('value equality (attribute sets order-independent) and clearFilters keeps scope + sort', () {
      const a = ListingQuery(category: 'c', attributes: {'size': {'40', '41'}});
      const b = ListingQuery(category: 'c', attributes: {'size': {'41', '40'}});
      expect(a, b);
      expect(a.hashCode, b.hashCode);
      final c = a.copyWith(sort: ListingSort.newest, priceMax: () => 99).clearFilters();
      expect(c, const ListingQuery(category: 'c', sort: ListingSort.newest));
      expect(ListingSort.fromApi('best_selling'), ListingSort.bestSelling);
      expect(ListingSort.fromApi('bogus'), ListingSort.relevance);
    });
  });

  group('search', () {
    test('trending cleans junk input and keeps real terms', () {
      final raw = ((fixtureData('search_popular_uae.json') as Map)['keywords'] as List).cast<String>();
      final t = SearchRepository.cleanTrending([...raw, 'zzqqxx', 'Headphones']);
      expect(t, contains('Headphones'));
      expect(t, isNot(contains('zzqqxx')));
      expect(t, contains('iPhone 15'));
      expect(t, isNot(contains('zzzzzzzz')));
      expect(t, isNot(contains('test')));
      expect(t, isNot(contains('iph')));
      expect(t.every((s) => s.length <= 32), isTrue);
    });

    test('suggestions: queries, products (listing ids), categories', () {
      final s = SearchSuggestions.fromJson(fixtureData('search_suggestions_uae.json'));
      expect(s.products, isNotEmpty);
      expect(s.products.first.id, isNotEmpty);
      expect(s.products.first.imageUrl, startsWith('https://'));
      expect(s.queries, isNotEmpty);
      expect(s.isEmpty, isFalse);
    });
  });

  group('categories/browse', () {
    test('roots with children and totals', () {
      final cats = (fixtureData('categories_browse_uae.json') as List).cast<Map>().map((m) => Category.fromJson(m.cast())).toList();
      expect(cats.length, 21);
      final home = cats.firstWhere((c) => c.slug == 'home');
      expect(home.children.map((c) => c.name.en), contains('Kitchen & Dining'));
      expect(home.totalProducts, greaterThanOrEqualTo(home.productCount));
    });
  });

  group('PDP (uae /l/{url_param})', () {
    final phone = ProductDetail.fromJson(fixtureData('pdp_iphone_uae.json'));
    final jeans = ProductDetail.fromJson(fixtureData('pdp_jeans_uae.json'));
    final ps5 = ProductDetail.fromJson(fixtureData('pdp_ps5_admin_uae.json'));

    test('listing: price, currency, qty limits; P1 stock fields optional', () {
      expect(phone.listing.price, 5000);
      expect(phone.listing.currency, 'AED');
      expect(phone.listing.maxOrderQuantity, 2);
      expect(phone.listing.maxQty, 2);
      expect(phone.listing.inStock, isNull, reason: 'not deployed yet');
      expect(phone.listing.isOutOfStock, isFalse);
      expect(phone.listing.effectiveDiscountPct, isNull);
      expect(phone.title.en, 'iPhone 15 Pro Natural Titanium / 128GB');
      expect(phone.variantId, '8a113f7a-d74d-41f7-adf6-7f5a6a58dad0');
    });

    test('variant pickers: selected, disabled (out of stock), switch target', () {
      expect(phone.pickers.map((a) => a.name.en), ['Color', 'Storage']);
      final color = phone.pickers.first;
      expect(color.isVisual, isTrue);
      expect(color.selected!.label.en, 'Gold');
      final black = color.values.firstWhere((v) => v.label.en == 'Black');
      expect(black.disabled, isTrue);
      expect(black.target, isNull);
      expect(color.selected!.target, contains('--'));
      expect(jeans.pickers.where((a) => a.values.length < 2), isEmpty, reason: 'single-value attributes are not pickers');
    });

    test('product: images (primary first), brand, highlights, specs, description', () {
      expect(phone.product.images.length, 6);
      expect(phone.product.brandName.en, 'Apple');
      expect(phone.product.highlights.length, 6);
      expect(phone.product.specifications.first.$1.en, 'Model');
      expect(htmlToPlainText(phone.product.descriptionHtml.en), startsWith('The iPhone 15 Pro'));
      expect(phone.product.hasSizeGuide, isFalse);
    });

    test('delivery, seller, offers, warranty, bought-together, rails', () {
      expect(phone.primaryDelivery!.isPrimary, isTrue);
      expect(phone.primaryDelivery!.estimatedDate, isNotNull);
      expect(phone.deliveryOptions.where((d) => d.isFree), isNotEmpty);
      expect(phone.seller!.name, 'TechZone Electronics');
      expect(phone.seller!.positivePct, 80);
      expect(phone.otherSellers.single.isSelected, isTrue);
      expect(phone.alternativeOffers, isEmpty);
      expect(phone.warrantyPlans.first.price, 500);
      expect(phone.warrantyPlans.first.durationLabel.en, '1 year');
      expect(phone.boughtTogether!.items.length, 3);
      expect(jeans.boughtTogether, isNull, reason: 'only the product itself');
      expect(phone.related, isNotEmpty);
      expect(phone.topPicks.length, 6);
      expect(phone.reviews.count, 0);
      expect(phone.reviews.breakdown.keys, containsAll([1, 2, 3, 4, 5]));
      expect(phone.paymentOptions, isEmpty);
      expect(phone.coupons, isEmpty);
    });

    test('brand named after the reference brand is never shown', () {
      final d = ProductDetail.fromJson({
        ...(fixtureData('pdp_jeans_uae.json') as Map).cast<String, dynamic>(),
        'product': {
          ...((fixtureData('pdp_jeans_uae.json') as Map)['product'] as Map).cast<String, dynamic>(),
          'brand': {'id': 'b', 'name': {'ar': 'ماركة نون', 'en': 'Noon Brand'}, 'slug': 'noon-brand'},
        },
      });
      expect(d.product.brandName.isEmpty, isTrue);
      expect(ProductSummary.fromJson({'listing_id': 'x', 'brand': {'name': {'en': 'Canon', 'ar': 'كانون'}}}).brandName.ar, 'كانون');
    });

    test('admin listing: Nawy seller without details, no pickers', () {
      expect(ps5.listing.listingType, 'admin');
      expect(ps5.seller!.isAdmin, isTrue);
      expect(ps5.seller!.id, isNull);
      expect(ps5.pickers, isEmpty);
    });

    test('best seller rank, size guide, coupons and stock parse when present', () {
      final d = ProductDetail.fromJson({
        ...(fixtureData('pdp_jeans_uae.json') as Map).cast<String, dynamic>(),
        'best_seller_badge': {'rank': 3, 'category_name_en': 'Jeans', 'category_name_ar': 'جينز', 'category_slug': 'jeans'},
        'coupons': [
          {'code': 'NAWY10', 'description': {'en': 'Extra 10%', 'ar': 'خصم 10%'}},
        ],
        'listing': {
          ...((fixtureData('pdp_jeans_uae.json') as Map)['listing'] as Map).cast<String, dynamic>(),
          'compare_at_price': 200,
          'in_stock': true,
          'available_quantity': 2,
        },
        'product': {
          ...((fixtureData('pdp_jeans_uae.json') as Map)['product'] as Map).cast<String, dynamic>(),
          'size_guide': {
            'id': 'g',
            'title': {'en': 'Jeans size guide'},
            'unit': 'cm',
            'columns': [{'key': 'waist', 'label': {'en': 'Waist'}}],
            'rows': [{'size': '32', 'values': {'waist': '81'}}],
          },
        },
      });
      expect(d.bestSeller!.rank, 3);
      expect(d.bestSeller!.category.ar, 'جينز');
      expect(d.coupons.single.code, 'NAWY10');
      expect(d.coupons.single.label.en, 'Extra 10%');
      expect(d.listing.effectiveDiscountPct, 25);
      expect(d.listing.lowStock, 2);
      expect(d.listing.maxQty, 2);
      expect(d.product.sizeGuide!.rows.single.$2['waist'], '81');
      expect(d.product.hasSizeGuide, isTrue);
    });

    test('identifier: admin card `p-<id>` → listing id (PDP 404s on p-)', () {
      expect(ProductSummary.pdpIdentifier('p-01a0', '01a0'), '01a0');
      expect(ProductSummary.pdpIdentifier('v--l', 'l'), 'v--l');
      expect(ProductSummary.pdpIdentifier('', 'l'), 'l');
    });
  });

  group('cart line + money', () {
    test('cart body per listing type (API_CONTRACT §6.1)', () {
      expect(const CartLine(listingId: 'A', listingType: 'admin', quantity: 2).toJson(),
          {'listing_type': 'admin', 'admin_listing_id': 'A', 'quantity': 2});
      expect(const CartLine(listingId: 'V', listingType: 'vendor', warrantyPlanId: 'W').toJson(),
          {'listing_type': 'vendor', 'vendor_listing_id': 'V', 'quantity': 1, 'warranty_plan_id': 'W'});
      expect(const CartLine(listingId: 'M', listingType: 'marketer').toJson()['vendor_listing_id'], 'M');
      expect(const CartLine(listingId: 'M', listingType: 'marketer').toJson(bulk: true)['marketer_listing_id'], 'M');
    });

    test('added-to-cart result reads item + cart summary', () {
      final r = AddToCartResult.fromJson({
        'item': {'name': {'en': 'Jeans'}, 'thumbnail': 'https://x/t.jpg'},
        'cart': {'currency': 'AED', 'summary': {'estimated_total': 150, 'item_count': 1}},
      });
      expect(r.name.en, 'Jeans');
      expect(r.cartTotal, 150);
      expect(r.itemCount, 1);
    });

    test('money in every site currency', () {
      expect(Money.format(2799, 'AED'), 'AED 2,799');
      expect(Money.format(2799, 'AED', lang: 'ar'), '2,799 د.إ');
      expect(Money.format(12.5, 'KWD'), 'KWD 12.500');
      expect(Money.format(12.5, 'OMR', lang: 'ar'), '12.500 ر.ع.');
      expect(Money.format(99.9, 'EGP'), 'EGP 99.90');
      expect(Money.format(5, 'SAR', lang: 'ar'), '5 ر.س');
    });
  });

  test('htmlToPlainText', () {
    expect(htmlToPlainText('<p>A &amp; B</p><ul><li>one</li><li>two</li></ul>'), 'A & B\n\n• one\n• two');
    expect(htmlToPlainText(null), '');
  });

  test('westernDigits keeps Arabic dates in 0-9', () {
    expect(westernDigits('٢٧ نوفمبر'), '27 نوفمبر');
    expect(westernDigits('۱۲'), '12');
  });
}
