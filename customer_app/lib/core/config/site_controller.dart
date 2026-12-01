import 'dart:convert';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../models/country.dart';
import 'app_prefs.dart';
import 'env.dart';

/// Selected store (site code + its `/countries` row). `null` until first run
/// is completed; the router sends the user to `/welcome` while it is null.
class SiteState {
  const SiteState({required this.siteCode, this.country});

  final String siteCode;
  final Country? country;

  String get currency => country?.currencyCode ?? Country.fallbackCurrency(siteCode);
}

class SiteController extends Notifier<SiteState?> {
  @override
  SiteState? build() {
    final prefs = ref.read(appPrefsProvider);
    final code = prefs.siteCode;
    if (code == null) return null;
    Country? country;
    final raw = prefs.countryJson;
    if (raw != null) {
      try {
        country = Country.fromJson((jsonDecode(raw) as Map).cast<String, dynamic>());
      } catch (_) {}
    }
    return SiteState(siteCode: code, country: country);
  }

  Future<void> select(Country country) async {
    final prefs = ref.read(appPrefsProvider);
    await prefs.setSiteCode(country.siteCode);
    await prefs.setCountryJson(jsonEncode(country.toJson()));
    state = SiteState(siteCode: country.siteCode, country: country);
  }
}

final siteProvider = NotifierProvider<SiteController, SiteState?>(SiteController.new);

/// Site code for API calls; falls back to `DEFAULT_SITE` before first run.
String currentSiteCode(SiteState? s) => s?.siteCode ?? Env.defaultSite;
