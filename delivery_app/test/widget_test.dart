import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:delivery_app/main.dart';

// The default counter template test referenced a `MyApp` that does not exist.
// The app needs secure storage and the API, so this only checks it builds.
void main() {
  test('DeliveryApp is a widget', () {
    expect(const DeliveryApp(), isA<Widget>());
  });
}
