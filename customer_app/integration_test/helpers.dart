// Shared helpers for the on-device flows (emulator only, local backend).
import 'package:customer_app/core/auth/token_store.dart';
import 'package:customer_app/main.dart' as app;
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

Finder byId(String id) => find.byKey(ValueKey(id));

/// Any widget whose `ValueKey<String>` starts with [prefix].
Finder byIdPrefix(String prefix) => find.byWidgetPredicate((w) {
      final k = w.key;
      return k is ValueKey<String> && k.value.startsWith(prefix);
    }, description: 'id starting with $prefix');

/// Pumps frames until [finder] matches (screens with shimmers never "settle").
Future<void> waitFor(WidgetTester t, Finder finder, {Duration timeout = const Duration(seconds: 40), String? reason}) async {
  final end = DateTime.now().add(timeout);
  while (DateTime.now().isBefore(end)) {
    await t.pump(const Duration(milliseconds: 150));
    if (finder.evaluate().isNotEmpty) return;
  }
  fail('Timed out waiting for ${reason ?? finder.toString()}');
}

Future<void> settle(WidgetTester t, [int ms = 900]) async {
  for (var i = 0; i < ms ~/ 100; i++) {
    await t.pump(const Duration(milliseconds: 100));
  }
}

/// Drags the screen up until [id] is built and visible.
Future<void> scrollTo(WidgetTester t, String id, {int max = 25}) async {
  final f = byId(id);
  final size = t.view.physicalSize / t.view.devicePixelRatio;
  for (var i = 0; i < max; i++) {
    if (f.evaluate().isNotEmpty) {
      final r = t.getRect(f.first);
      if (r.top > 60 && r.top < size.height - 130) return;
    }
    await t.dragFrom(Offset(size.width / 2, size.height * 0.6), const Offset(0, -220));
    await settle(t, 300);
  }
  expect(f, findsWidgets, reason: 'scrollTo $id');
}

Future<void> tapId(WidgetTester t, String id) async {
  await waitFor(t, byId(id), reason: id);
  await settle(t, 300);
  await t.tap(byId(id).first, warnIfMissed: false);
  await settle(t, 600);
}

Future<void> typeId(WidgetTester t, String id, String text) async {
  await waitFor(t, byId(id), reason: id);
  await t.enterText(find.descendant(of: byId(id), matching: find.byType(EditableText)).first, text);
  await settle(t, 300);
  FocusManager.instance.primaryFocus?.unfocus();
  await settle(t, 600);
}

/// Debug-only assertions that are already filed in docs/qa/BUGS.md. They are
/// printed and skipped so the flows can run; anything else still fails the test.
const knownDebugAssertions = {
  'ListTile background color or ink splashes may be invisible': 'BUG-022',
};

/// Runs [body] with the filed debug assertions filtered out.
Future<void> allowingKnownBugs(Future<void> Function() body) async {
  final previous = FlutterError.onError;
  FlutterError.onError = (details) {
    final text = details.exceptionAsString();
    for (final e in knownDebugAssertions.entries) {
      if (text.contains(e.key)) {
        debugPrint('KNOWN ${e.value}: ${e.key}');
        return;
      }
    }
    previous?.call(details);
  };
  try {
    await body();
  } finally {
    FlutterError.onError = previous;
  }
}

/// A clean install: no preferences, no tokens. Optionally pre-seeded.
Future<void> bootApp(WidgetTester t, {String? locale, String? site, String? accessToken, String? refreshToken}) async {
  final prefs = await SharedPreferences.getInstance();
  await prefs.clear();
  await const FlutterSecureStorage().deleteAll();
  if (locale != null) await prefs.setString('nawy.locale', locale);
  if (site != null) await prefs.setString('nawy.site_code', site);
  if (accessToken != null) {
    await SecureTokenStore().saveTokens(accessToken: accessToken, refreshToken: refreshToken ?? '');
  }
  // A back press with nothing left to pop asks Android to close the activity,
  // which would end the whole test run: record it instead.
  appExits = 0;
  t.binding.defaultBinaryMessenger.setMockMethodCallHandler(SystemChannels.platform, (call) async {
    if (call.method == 'SystemNavigator.pop') appExits++;
    return null;
  });
  await app.main();
  await settle(t, 1500);
}

/// Times the app asked the system to close it since the last [bootApp].
int appExits = 0;

/// The system back button.
Future<void> systemBack(WidgetTester t) async {
  await t.binding.handlePopRoute();
  await settle(t, 900);
}
