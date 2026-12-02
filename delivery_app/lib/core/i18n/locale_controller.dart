import 'dart:ui' as ui;

import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'gen/app_localizations.dart';

export 'gen/app_localizations.dart';

const supportedLanguages = ['en', 'ar'];

const _prefsKey = 'delivery_app.locale';

/// Language of code that has no [BuildContext] (API client headers and
/// fallback error messages, relative dates). Kept in sync by [LocaleController].
class AppLanguage {
  AppLanguage._();

  static String code = 'en';

  static AppLocalizations get strings => lookupAppLocalizations(Locale(code));
}

/// Saved choice first, then the device language if it is ar/en, else English.
Locale resolveInitialLocale(String? saved, List<ui.Locale> device) {
  if (saved != null && supportedLanguages.contains(saved)) return Locale(saved);
  for (final l in device) {
    if (supportedLanguages.contains(l.languageCode)) return Locale(l.languageCode);
  }
  return const Locale('en');
}

/// Loaded once in `main()` and injected through [sharedPreferencesProvider].
final sharedPreferencesProvider = Provider<SharedPreferences>((ref) => throw UnimplementedError());

/// Current app language; persisted. Switching rebuilds MaterialApp, which
/// flips Directionality (ar → RTL) and the `X-Locale` header for new requests.
class LocaleController extends Notifier<Locale> {
  @override
  Locale build() {
    final saved = ref.read(sharedPreferencesProvider).getString(_prefsKey);
    final locale = resolveInitialLocale(saved, ui.PlatformDispatcher.instance.locales);
    AppLanguage.code = locale.languageCode;
    return locale;
  }

  Future<void> set(String languageCode) async {
    if (!supportedLanguages.contains(languageCode)) return;
    AppLanguage.code = languageCode;
    state = Locale(languageCode);
    await ref.read(sharedPreferencesProvider).setString(_prefsKey, languageCode);
  }
}

final localeProvider = NotifierProvider<LocaleController, Locale>(LocaleController.new);

extension L10nContext on BuildContext {
  AppLocalizations get l10n => AppLocalizations.of(this);

  /// `ar` | `en`.
  String get lang => Localizations.localeOf(this).languageCode;

  bool get isRtl => Directionality.of(this) == TextDirection.rtl;

  /// "from → to" arrow that points the reading direction (← in Arabic).
  String get arrow => isRtl ? '←' : '→';

  /// Bilingual API field: `name_ar` in Arabic, else `name_en`, else plain `name`.
  String? field(Map<String, dynamic> map, String base) {
    final value = map['${base}_$lang'] ?? map['${base}_en'] ?? map[base];
    return value?.toString();
  }
}
