import 'dart:async';
import 'dart:convert';

import 'package:customer_app/core/api/api_client.dart';
import 'package:customer_app/core/auth/token_store.dart';
import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';

import '../helpers/fake_adapter.dart';

void main() {
  late MemoryTokenStore tokens;
  late FakeAdapter main;
  late FakeAdapter refresh;
  late int expiredCalls;

  ApiClient build({String lang = 'en', String? ua = 'NawyApp/1.0.0 (Mobile; Android)'}) {
    final dio = Dio()..httpClientAdapter = main;
    final rDio = Dio()..httpClientAdapter = refresh;
    final c = ApiClient(
      apiBase: 'https://api.test',
      tokens: tokens,
      site: () => 'uae',
      locale: () => lang,
      sessionId: () => 'sess-1',
      userAgent: ua,
      dio: dio,
      refreshDio: rDio,
    );
    c.onSessionExpired = () => expiredCalls++;
    return c;
  }

  setUp(() {
    tokens = MemoryTokenStore();
    expiredCalls = 0;
    refresh = FakeAdapter((o) async => FakeReply(500, {}));
  });

  group('envelope', () {
    test('unwraps data', () async {
      main = FakeAdapter((o) async => FakeReply(200, {'success': true, 'message': 'Success', 'data': {'a': 1}}));
      final res = await build().get('/x', parse: (d) => (d as Map)['a']);
      expect(res, 1);
      expect(main.requests.single.uri.toString(), 'https://api.test/api/customer/v1/uae/x');
    });

    test('global and public scopes', () async {
      main = FakeAdapter((o) async => FakeReply(200, {'success': true, 'data': []}));
      final api = build();
      await api.get('/countries', scope: ApiScope.global, parse: (d) => d);
      await api.get('/streams', scope: ApiScope.public, parse: (d) => d);
      expect(main.requests[0].uri.toString(), 'https://api.test/api/customer/v1/countries');
      expect(main.requests[1].uri.toString(), 'https://api.test/api/public/v1/streams');
    });

    test('success:false on 200 throws ApiException with message', () async {
      main = FakeAdapter((o) async => FakeReply(200, {'success': false, 'message': 'Nope'}));
      expect(
        () => build().get('/x', parse: (d) => d),
        throwsA(isA<ApiException>().having((e) => e.message, 'message', 'Nope')),
      );
    });

    test('422 maps field errors', () async {
      main = FakeAdapter((o) async => FakeReply(422, {
            'message': 'The email field is required.',
            'errors': {'email': ['The email field is required.'], 'password': ['Too short']},
          }));
      try {
        await build().post('/auth/register', body: {});
        fail('should throw');
      } on ApiException catch (e) {
        expect(e.kind, ApiErrorKind.validation);
        expect(e.fieldError('email'), 'The email field is required.');
        expect(e.fieldError('password'), 'Too short');
        expect(e.fieldError('name'), isNull);
      }
    });

    test('500 hides debug message; network error has kind network', () async {
      main = FakeAdapter((o) async => FakeReply(500, {'message': 'SQLSTATE...', 'trace': []}));
      await expectLater(
        build().get('/x', parse: (d) => d),
        throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.server).having((e) => e.message, 'm', isNull)),
      );
      main = FakeAdapter((o) async => FakeReply(0, null));
      await expectLater(
        build().get('/x', parse: (d) => d),
        throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.network)),
      );
    });

    test('429 carries Retry-After', () async {
      main = FakeAdapter((o) async => FakeReply(429, {'message': 'Too Many Attempts.'}, headers: {'retry-after': ['42']}));
      await expectLater(
        build().post('/otp/send', scope: ApiScope.global),
        throwsA(isA<ApiException>()
            .having((e) => e.kind, 'kind', ApiErrorKind.rateLimited)
            .having((e) => e.retryAfter, 'retryAfter', const Duration(seconds: 42))),
      );
    });

    test('paginated parsing: items/meta and listings nesting', () async {
      main = FakeAdapter((o) async => FakeReply(200, {
            'success': true,
            'data': {
              'items': [{'id': 1}, {'id': 2}],
              'meta': {'current_page': 1, 'last_page': 3, 'per_page': 2, 'total': 6},
              'facets': {'x': 1},
            },
          }));
      final page = await build().getPage('/products', item: (j) => j['id'] as int, perPage: 2);
      expect(page.items, [1, 2]);
      expect(page.hasMore, isTrue);
      expect(page.total, 6);
      expect(page.extra['facets'], {'x': 1});
      expect(main.requests.single.queryParameters, {'page': 1, 'per_page': 2});

      final nested = Paginated<int>.fromJson({
        'category': null,
        'listings': {
          'items': [{'id': 9}],
          'meta': {'current_page': 2, 'last_page': 2, 'per_page': 20, 'total': 21},
        },
      }, (j) => j['id'] as int);
      expect(nested.items, [9]);
      expect(nested.hasMore, isFalse);
      expect(nested.extra.containsKey('category'), isTrue);

      final plain = Paginated<int>.fromJson([{'id': 3}], (j) => j['id'] as int);
      expect(plain.items, [3]);
    });
  });

  group('headers', () {
    test('common headers, UA and bearer token', () async {
      tokens.access = 'A1';
      tokens.refresh = 'R1';
      main = FakeAdapter((o) async => FakeReply(200, {'success': true, 'data': null}));
      await build(lang: 'ar').get('/auth/me', parse: (d) => d);
      final h = main.requests.single.headers;
      expect(h['Accept'], 'application/json');
      expect(h['X-Locale'], 'ar');
      expect(h['Accept-Language'], 'ar');
      expect(h['X-Session-Id'], 'sess-1');
      expect(h['User-Agent'], 'NawyApp/1.0.0 (Mobile; Android)');
      expect(h['Authorization'], 'Bearer A1');
    });

    test('no UA header when null (web)', () async {
      main = FakeAdapter((o) async => FakeReply(200, {'success': true, 'data': null}));
      await build(ua: null).get('/x', parse: (d) => d);
      expect(main.requests.single.headers.containsKey('User-Agent'), isFalse);
    });

    test('no Authorization on login / otp even with a stored token', () async {
      tokens.access = 'A1';
      main = FakeAdapter((o) async => FakeReply(200, {'success': true, 'data': {}}));
      final api = build();
      await api.post('/auth/login', body: {});
      await api.post('/otp/send', body: {}, scope: ApiScope.global);
      for (final r in main.requests) {
        expect(r.headers.containsKey('Authorization'), isFalse, reason: r.path);
      }
    });

    test('guest cart: sends X-Cart-Token and stores the returned token', () async {
      main = FakeAdapter((o) async => FakeReply(200, {
            'success': true,
            'data': {'cart': {}, 'guest_cart_token': 'G-NEW'},
          }));
      final api = build();
      await api.get('/cart', parse: (d) => d);
      expect(main.requests.first.headers.containsKey('X-Cart-Token'), isFalse);
      expect(tokens.carts['uae'], 'G-NEW');
      await api.get('/cart', parse: (d) => d);
      expect(main.requests.last.headers['X-Cart-Token'], 'G-NEW');
    });

    test('no X-Cart-Token when logged in', () async {
      tokens.access = 'A1';
      tokens.carts['uae'] = 'G1';
      main = FakeAdapter((o) async => FakeReply(200, {'success': true, 'data': {}}));
      await build().get('/cart', parse: (d) => d);
      expect(main.requests.single.headers.containsKey('X-Cart-Token'), isFalse);
    });
  });

  group('refresh', () {
    test('401 → refresh (rotation saves both tokens) → retry once', () async {
      tokens.access = 'OLD';
      tokens.refresh = 'R-OLD';
      main = FakeAdapter((o) async {
        final auth = o.headers['Authorization'];
        if (auth == 'Bearer NEW') return FakeReply(200, {'success': true, 'data': {'ok': true}});
        return FakeReply(401, {'message': 'Unauthenticated.'});
      });
      refresh = FakeAdapter((o) async {
        expect(o.uri.toString(), 'https://api.test/api/customer/v1/uae/auth/refresh-token');
        expect(jsonDecode(jsonEncode(o.data)), {'refresh_token': 'R-OLD'});
        return FakeReply(200, {'success': true, 'data': {'access_token': 'NEW', 'refresh_token': 'R-NEW'}});
      });
      final api = build();
      final res = await api.get('/auth/me', parse: (d) => (d as Map)['ok']);
      expect(res, true);
      expect(tokens.access, 'NEW');
      expect(tokens.refresh, 'R-NEW');
      expect(api.auth.refreshCalls, 1);
      expect(main.requests.length, 2);
    });

    test('concurrent 401s share a single refresh', () async {
      tokens.access = 'OLD';
      tokens.refresh = 'R-OLD';
      final gate = Completer<void>();
      main = FakeAdapter((o) async {
        if (o.headers['Authorization'] == 'Bearer NEW') return FakeReply(200, {'success': true, 'data': 1});
        return FakeReply(401, {'message': 'Unauthenticated.'});
      });
      refresh = FakeAdapter((o) async {
        await gate.future;
        return FakeReply(200, {'success': true, 'data': {'access_token': 'NEW', 'refresh_token': 'R-NEW'}});
      });
      final api = build();
      final futures = [for (var i = 0; i < 4; i++) api.get('/orders', parse: (d) => d)];
      await Future<void>.delayed(const Duration(milliseconds: 20));
      gate.complete();
      final results = await Future.wait(futures);
      expect(results, [1, 1, 1, 1]);
      expect(api.auth.refreshCalls, 1);
      expect(refresh.requests.length, 1);
    });

    test('rejected refresh clears tokens and signals session expiry', () async {
      tokens.access = 'OLD';
      tokens.refresh = 'R-OLD';
      main = FakeAdapter((o) async => FakeReply(401, {'message': 'Unauthenticated.'}));
      refresh = FakeAdapter((o) async => FakeReply(401, {'message': 'Token invalid'}));
      await expectLater(
        build().get('/auth/me', parse: (d) => d),
        throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.unauthorized)),
      );
      expect(tokens.access, isNull);
      expect(tokens.refresh, isNull);
      expect(expiredCalls, 1);
    });

    test('network failure during refresh keeps tokens', () async {
      tokens.access = 'OLD';
      tokens.refresh = 'R-OLD';
      main = FakeAdapter((o) async => FakeReply(401, {'message': 'Unauthenticated.'}));
      refresh = FakeAdapter((o) async => FakeReply(0, null));
      await expectLater(build().get('/auth/me', parse: (d) => d), throwsA(isA<ApiException>()));
      expect(tokens.refresh, 'R-OLD');
      expect(expiredCalls, 0);
    });

    test('a retried request that 401s again is not refreshed twice', () async {
      tokens.access = 'OLD';
      tokens.refresh = 'R-OLD';
      main = FakeAdapter((o) async => FakeReply(401, {'message': 'Unauthenticated.'}));
      refresh = FakeAdapter((o) async => FakeReply(200, {'success': true, 'data': {'access_token': 'NEW', 'refresh_token': 'R-NEW'}}));
      final api = build();
      await expectLater(api.get('/auth/me', parse: (d) => d), throwsA(isA<ApiException>()));
      expect(api.auth.refreshCalls, 1);
      expect(main.requests.length, 2);
    });

    test('401 on login is not refreshed', () async {
      tokens.refresh = 'R';
      main = FakeAdapter((o) async => FakeReply(401, {'success': false, 'message': 'بيانات الدخول غير صحيحة.'}));
      final api = build();
      await expectLater(
        api.post('/auth/login', body: {'email_or_phone': 'x', 'password': 'y'}),
        throwsA(isA<ApiException>().having((e) => e.message, 'message', 'بيانات الدخول غير صحيحة.')),
      );
      expect(api.auth.refreshCalls, 0);
    });
  });
}
