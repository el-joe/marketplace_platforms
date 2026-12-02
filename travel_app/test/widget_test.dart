import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:travel_app/core/i18n/locale_controller.dart';
import 'package:travel_app/main.dart';

void main() {
  testWidgets('App boots to login screen', (WidgetTester tester) async {
    SharedPreferences.setMockInitialValues({'travel_app.locale': 'en'});
    final prefs = await SharedPreferences.getInstance();
    await tester.pumpWidget(
      ProviderScope(
        overrides: [sharedPreferencesProvider.overrideWithValue(prefs)],
        child: const TravelApp(),
      ),
    );
    await tester.pump();

    expect(find.text('Log In'), findsOneWidget);
  });
}
