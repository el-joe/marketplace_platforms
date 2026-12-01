import '../utils/json.dart';
import '../utils/translated.dart';

/// A row of `GET /v1/countries`. The API's `name` is server-localized and is
/// Arabic until `X-Locale` is deployed (P1 G3), so the app keeps its own
/// en/ar names for the launched sites and uses the API name only as a fallback.
class Country {
  const Country({
    required this.id,
    required this.siteCode,
    required this.iso2,
    required this.apiName,
    required this.flagEmoji,
    required this.phonePrefix,
    required this.currencyCode,
    required this.codAvailable,
    this.timezone,
  });

  final String id;
  final String siteCode;
  final String iso2;
  final String apiName;
  final String flagEmoji;
  final String phonePrefix;
  final String currencyCode;
  final bool codAvailable;
  final String? timezone;

  /// Figma order (frame 02): UAE, KSA, Egypt, Kuwait, Oman.
  static const order = ['uae', 'ksa', 'egy', 'kwt', 'omn'];

  static const _names = {
    'uae': Translated(en: 'United Arab Emirates', ar: 'الإمارات العربية المتحدة'),
    'ksa': Translated(en: 'Saudi Arabia', ar: 'المملكة العربية السعودية'),
    'egy': Translated(en: 'Egypt', ar: 'مصر'),
    'kwt': Translated(en: 'Kuwait', ar: 'الكويت'),
    'omn': Translated(en: 'Oman', ar: 'عُمان'),
  };

  static const _shortNames = {
    'uae': Translated(en: 'UAE', ar: 'الإمارات'),
    'ksa': Translated(en: 'KSA', ar: 'السعودية'),
  };

  static String fallbackCurrency(String site) =>
      const {'uae': 'AED', 'ksa': 'SAR', 'egy': 'EGP', 'kwt': 'KWD', 'omn': 'OMR'}[site] ?? 'AED';

  Translated get name => _names[siteCode] ?? Translated.same(apiName);
  Translated get shortName => _shortNames[siteCode] ?? name;

  factory Country.fromJson(Map<String, dynamic> j) => Country(
        id: asString(j['id']) ?? '',
        siteCode: asString(j['site_code']) ?? '',
        iso2: asString(j['iso_code_2']) ?? '',
        apiName: asString(j['name']) ?? '',
        flagEmoji: asString(j['flag_emoji']) ?? '',
        phonePrefix: asString(j['phone_prefix']) ?? '',
        currencyCode: asString(j['currency_code']) ?? fallbackCurrency(asString(j['site_code']) ?? ''),
        codAvailable: asBool(j['cod_available']),
        timezone: asString(j['timezone']),
      );

  Map<String, dynamic> toJson() => {
        'id': id,
        'site_code': siteCode,
        'iso_code_2': iso2,
        'name': apiName,
        'flag_emoji': flagEmoji,
        'phone_prefix': phonePrefix,
        'currency_code': currencyCode,
        'cod_available': codAvailable,
        'timezone': timezone,
      };

  /// Sorted in the Figma order; unknown sites go last.
  static List<Country> sorted(List<Country> list) {
    int rank(Country c) {
      final i = order.indexOf(c.siteCode);
      return i < 0 ? order.length : i;
    }

    return [...list]..sort((a, b) => rank(a).compareTo(rank(b)));
  }
}
