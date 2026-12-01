import 'package:customer_app/core/api/ad_tracking.dart';
import 'package:customer_app/core/api/api_client.dart';
import 'package:customer_app/core/auth/token_store.dart';
import 'package:customer_app/core/config/env.dart';
import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';

import '../helpers/fake_adapter.dart';

void main() {
  (AdTracker, FakeAdapter) make({required bool enabled}) {
    final adapter = FakeAdapter((_) async => FakeReply(200, {'success': true}));
    final api = ApiClient(
      apiBase: 'http://localhost:8090',
      tokens: MemoryTokenStore(),
      site: () => 'uae',
      locale: () => 'en',
      sessionId: () => 's',
      dio: Dio()..httpClientAdapter = adapter,
    );
    return (AdTracker(api, () => 'sess', enabled: enabled), adapter);
  }

  test('default build: tracking is off (and never on against production)', () {
    expect(Env.adTracking, isFalse);
    expect(Env.trackingEnabled, isFalse);
  });

  test('disabled tracker sends nothing', () async {
    final (t, a) = make(enabled: false);
    t.impression('ad1', 'sig');
    t.flush();
    t.adClick('ad1', 'sig');
    t.blockClick('b1', target: '/x', targetType: 'url');
    t.bannerClick('bn');
    await Future<void>.delayed(Duration.zero);
    expect(a.requests, isEmpty);
    expect(t.sent, 0);
  });

  test('enabled tracker: batched, de-duplicated impressions + clicks with the contract bodies', () async {
    final (t, a) = make(enabled: true);
    t.impression('ad1', 'sig1');
    t.impression('ad1', 'sig1'); // same ad: once per session
    t.impression('ad2', 'sig2');
    t.flush();
    t.adClick('ad1', 'sig1');
    t.blockClick('b1', target: '/smartphones', targetType: 'category');
    await Future<void>.delayed(const Duration(milliseconds: 10));
    final paths = a.requests.map((r) => r.uri.path).toList();
    expect(paths, ['/api/customer/v1/uae/ads/impressions', '/api/customer/v1/uae/ads/clicks', '/api/customer/v1/uae/blocks/b1/click']);
    expect((a.requests.first.data as Map)['items'], [
      {'id': 'ad1', 'sig': 'sig1'},
      {'id': 'ad2', 'sig': 'sig2'},
    ]);
    expect((a.requests.last.data as Map)['device_type'], 'app');
  });
}
