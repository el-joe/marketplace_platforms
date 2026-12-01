import 'package:customer_app/core/i18n/locale_controller.dart';
import 'package:customer_app/core/models/country.dart';
import 'package:customer_app/core/models/product_summary.dart';
import 'package:customer_app/core/router/app_router.dart';
import 'package:customer_app/core/utils/money.dart';
import 'package:customer_app/core/utils/translated.dart';
import 'package:customer_app/features/auth/providers/auth_controller.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('Translated', () {
    test('parses {ar,en} and falls back to the other side', () {
      final t = Translated.parse({'ar': null, 'en': 'Shoes'});
      expect(t.resolve('en'), 'Shoes');
      expect(t.resolve('ar'), 'Shoes');
      final both = Translated.parse({'ar': 'أحذية', 'en': 'Shoes'});
      expect(both.resolve('ar'), 'أحذية');
      expect(Translated.parse({'ar': ' ', 'en': ''}).isEmpty, isTrue);
    });

    test('plain string and null', () {
      expect(Translated.parse('مصر').resolve('en'), 'مصر');
      expect(Translated.parse(null).resolve('en'), '');
      expect(Translated.parse(12).resolve('ar'), '12');
    });

    test('field() reads {ar,en}, then _en/_ar pairs, then a string', () {
      expect(Translated.field({'name': {'en': 'A', 'ar': 'ب'}}, 'name').resolve('ar'), 'ب');
      final flat = Translated.field({'title_en': 'Trip', 'title_ar': 'رحلة'}, 'title');
      expect(flat.resolve('en'), 'Trip');
      expect(flat.resolve('ar'), 'رحلة');
      expect(Translated.field({'name_en': 'Only EN'}, 'name').resolve('ar'), 'Only EN');
      expect(Translated.field({'name': 'X'}, 'name').resolve('ar'), 'X');
      // Empty T object falls through to flat pairs.
      expect(Translated.field({'name': {'ar': null, 'en': null}, 'name_en': 'Flat'}, 'name').resolve('en'), 'Flat');
    });

    test('firstOf picks the first non-empty key', () {
      final t = Translated.firstOf({'name': null, 'product_name': {'en': 'P'}}, ['name', 'product_name']);
      expect(t.resolve('en'), 'P');
    });
  });

  group('Money', () {
    test('EN code first, AR symbol last, western digits', () {
      expect(Money.format(2799, 'AED'), 'AED 2,799');
      expect(Money.format(2799, 'AED', lang: 'ar'), '2,799 د.إ');
      expect(Money.format(150.5, 'SAR'), 'SAR 150.50');
      expect(Money.format(1234567.891, 'EGP', lang: 'ar'), '1,234,567.89 ج.م');
    });

    test('3-decimal currencies', () {
      expect(Money.format(12.5, 'KWD'), 'KWD 12.500');
      expect(Money.format(3, 'OMR', keepFraction: true), 'OMR 3.000');
    });

    test('decimal strings (travel prices) and nulls', () {
      expect(Money.amount('520000.0000', 'AED'), '520,000');
      expect(Money.amount(null, 'AED'), '0');
      expect(Money.format(10, null), '10');
    });

    test('discount pct', () {
      expect(Money.discountPct(2799, 5099), 45);
      expect(Money.discountPct(120, 120), isNull);
      expect(Money.discountPct(150, 100), isNull);
      expect(Money.discountPct(10, null), isNull);
      expect(Money.discountPct('75', '100'), 25);
    });

    test('compact counts', () {
      expect(Money.compactCount(950), '950');
      expect(Money.compactCount(53900), '53.9K');
    });
  });

  group('models', () {
    test('ProductSummary from a live-shaped card; missing P1 fields are null', () {
      final p = ProductSummary.fromJson({
        'listing_id': 'L1',
        'listing_type': 'admin',
        'url_param': 'p-L1',
        'name': {'ar': 'سوني', 'en': 'Sony PS5'},
        'image': {'url': 'https://x/img.jpg', 'alt': {'ar': null, 'en': null}},
        'price': 120,
        'compare_at_price': 150,
        'currency': 'AED',
        'rating_avg': 0,
        'rating_count': 0,
        'promo_badges': [],
        'shipping_badge': {'label': {'ar': 'التوصيل السريع', 'en': 'Express Delivery'}, 'color_hex': '#000'},
        'express_badge': {'label': {'en': 'Noon Express'}},
      });
      expect(p.urlParam, 'p-L1');
      expect(p.imageUrl, 'https://x/img.jpg');
      expect(p.discountPct, 20);
      expect(p.canWishlist, isFalse);
      expect(p.shippingBadge!.label.resolve('en'), 'Express Delivery');
      expect(p.isBestSeller, isFalse);
    });

    test('Country uses app names (API name is Arabic-only) and Figma order', () {
      final list = Country.sorted([
        Country.fromJson({'site_code': 'egy', 'name': 'مصر', 'currency_code': 'EGP'}),
        Country.fromJson({'site_code': 'uae', 'name': 'الإمارات', 'currency_code': 'AED'}),
        Country.fromJson({'site_code': 'ksa', 'name': 'السعودية', 'currency_code': 'SAR'}),
      ]);
      expect(list.map((c) => c.siteCode), ['uae', 'ksa', 'egy']);
      expect(list.first.name.resolve('en'), 'United Arab Emirates');
    });
  });

  group('locale', () {
    test('device ar/en wins, else en; saved choice wins over device', () {
      expect(resolveInitialLocale(null, const [Locale('fr'), Locale('ar', 'EG')]).languageCode, 'ar');
      expect(resolveInitialLocale(null, const [Locale('de')]).languageCode, 'en');
      expect(resolveInitialLocale('en', const [Locale('ar')]).languageCode, 'en');
    });
  });

  group('router redirects', () {
    String? r(String loc, {bool splash = true, AuthStatus auth = AuthStatus.guest, bool site = true}) =>
        redirectFor(uri: Uri.parse(loc), splashDone: splash, auth: auth, hasSite: site);

    test('splash holds deep links until the session is restored', () {
      expect(r('/p/abc', splash: false), '/splash?from=%2Fp%2Fabc');
      expect(r('/splash?from=/p/abc'), '/p/abc');
      expect(r('/splash?from=/p/abc', auth: AuthStatus.unknown), isNull);
    });

    test('first run before anything else', () {
      expect(r('/splash', site: false), '/welcome?from=%2Fhome');
      expect(r('/home', site: false), '/welcome?from=%2Fhome');
      expect(r('/welcome', site: false), isNull);
    });

    test('protected routes need login; public account routes do not', () {
      expect(r('/account/orders'), '/auth/login?from=%2Faccount%2Forders');
      expect(r('/account'), isNull);
      expect(r('/account/country'), isNull);
      expect(r('/checkout'), startsWith('/auth/login'));
      expect(r('/account/orders', auth: AuthStatus.authenticated), isNull);
      expect(r('/auth/login', auth: AuthStatus.authenticated), isNull);
    });
  });
}
