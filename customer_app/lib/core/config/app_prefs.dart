import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:uuid/uuid.dart';

/// Non-secret, persisted app settings (language, country, install session id).
/// Tokens live in [TokenStore] (secure storage), never here.
class AppPrefs {
  AppPrefs(this._prefs);

  final SharedPreferences _prefs;

  static const _kLocale = 'nawy.locale';
  static const _kSite = 'nawy.site_code';
  static const _kCountry = 'nawy.country_json';
  static const _kSessionId = 'nawy.session_id';
  static const _kRecent = 'nawy.recent_searches';

  String? get localeCode => _prefs.getString(_kLocale);
  Future<void> setLocaleCode(String code) => _prefs.setString(_kLocale, code);

  String? get siteCode => _prefs.getString(_kSite);
  Future<void> setSiteCode(String code) => _prefs.setString(_kSite, code);

  /// Raw JSON of the selected `/countries` row (currency, phone prefix, flag).
  String? get countryJson => _prefs.getString(_kCountry);
  Future<void> setCountryJson(String json) => _prefs.setString(_kCountry, json);

  /// Stable per-install id sent as `X-Session-Id` (API_CONTRACT §0.2).
  String get sessionId {
    final existing = _prefs.getString(_kSessionId);
    if (existing != null) return existing;
    final id = const Uuid().v4();
    _prefs.setString(_kSessionId, id);
    return id;
  }

  /// Client-side recent searches (P5).
  List<String> get recentSearches => _prefs.getStringList(_kRecent) ?? const [];
  Future<void> setRecentSearches(List<String> v) => _prefs.setStringList(_kRecent, v);
}

/// Overridden in `main.dart` with the loaded instance.
final appPrefsProvider = Provider<AppPrefs>((ref) => throw UnimplementedError('appPrefsProvider must be overridden'));
