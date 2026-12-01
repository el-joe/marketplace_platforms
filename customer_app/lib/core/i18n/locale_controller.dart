import 'dart:ui' as ui;

import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../api/api_exception.dart';
import '../config/app_prefs.dart';
import '../utils/translated.dart';
import 'gen/app_localizations.dart';

export 'gen/app_localizations.dart';

const supportedLanguages = ['en', 'ar'];

/// Picks the device language if it is ar/en, else English (PLAN: default to
/// the device locale, fallback en).
Locale resolveInitialLocale(String? saved, List<ui.Locale> device) {
  if (saved != null && supportedLanguages.contains(saved)) return Locale(saved);
  for (final l in device) {
    if (supportedLanguages.contains(l.languageCode)) return Locale(l.languageCode);
  }
  return const Locale('en');
}

/// Current app language; persisted. Switching rebuilds MaterialApp, which
/// flips Directionality (ar → RTL) and the `X-Locale` header for new requests.
class LocaleController extends Notifier<Locale> {
  @override
  Locale build() {
    final prefs = ref.read(appPrefsProvider);
    return resolveInitialLocale(prefs.localeCode, ui.PlatformDispatcher.instance.locales);
  }

  Future<void> set(String languageCode) async {
    if (!supportedLanguages.contains(languageCode)) return;
    state = Locale(languageCode);
    await ref.read(appPrefsProvider).setLocaleCode(languageCode);
  }

  /// True once the user (or first run) has saved a choice.
  bool get hasSavedChoice => ref.read(appPrefsProvider).localeCode != null;
}

final localeProvider = NotifierProvider<LocaleController, Locale>(LocaleController.new);

extension L10nContext on BuildContext {
  AppLocalizations get l10n => AppLocalizations.of(this);

  /// `ar` | `en` — use with [Translated.resolve].
  String get lang => Localizations.localeOf(this).languageCode;

  bool get isRtl => Directionality.of(this) == TextDirection.rtl;

  /// Resolve a translated API field in the current language.
  String tr(Translated t) => t.resolve(lang);
}

/// User-facing text for an API error: the server message when there is one,
/// else a localized fallback for its kind.
String apiErrorText(AppLocalizations l10n, Object error) {
  if (error is ApiException) {
    if (error.message != null && error.kind != ApiErrorKind.network) return error.message!;
    return switch (error.kind) {
      ApiErrorKind.network => l10n.errorNetwork,
      ApiErrorKind.timeout => l10n.errorTimeout,
      ApiErrorKind.rateLimited => l10n.errorRateLimited,
      ApiErrorKind.notFound => l10n.errorNotFound,
      ApiErrorKind.unauthorized => l10n.sessionExpired,
      _ => l10n.errorGeneric,
    };
  }
  return l10n.errorGeneric;
}
