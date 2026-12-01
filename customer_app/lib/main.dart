import 'package:flutter/foundation.dart';
import 'package:flutter/rendering.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'app.dart';
import 'core/config/app_info.dart';
import 'core/config/app_prefs.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  // Flutter web: build the semantics tree up front so Playwright (P9) can find
  // widgets by role / label / `flt-semantics-identifier` without the
  // "Enable accessibility" placeholder click.
  if (kIsWeb) SemanticsBinding.instance.ensureSemantics();

  // Decode the splash SVGs up front so the in-app splash never shows an empty frame.
  try {
    await Future.wait([
      for (final a in ['assets/brand/logo_mark.svg', 'assets/brand/logo_lockup.svg'])
        svg.cache.putIfAbsent(SvgAssetLoader(a).cacheKey(null), () => SvgAssetLoader(a).loadBytes(null)),
    ]);
  } catch (_) {}

  final prefs = await SharedPreferences.getInstance();
  var info = const AppInfo(version: '1.0.0', buildNumber: '1');
  try {
    final p = await PackageInfo.fromPlatform();
    info = AppInfo(version: p.version, buildNumber: p.buildNumber);
  } catch (_) {}

  runApp(
    ProviderScope(
      // Riverpod 3 retries failed providers by default; API errors are shown
      // with a Retry button instead.
      retry: (retryCount, error) => null,
      overrides: [
        appPrefsProvider.overrideWithValue(AppPrefs(prefs)),
        appInfoProvider.overrideWithValue(info),
      ],
      child: const NawyApp(),
    ),
  );
}
