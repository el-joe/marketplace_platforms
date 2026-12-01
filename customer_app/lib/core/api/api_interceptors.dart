import 'dart:async';

import 'package:dio/dio.dart';

import '../auth/token_store.dart';

/// Request keys stored in [RequestOptions.extra].
abstract final class ApiExtra {
  /// Never send `Authorization` (login/register/otp/forgot/reset/refresh).
  static const skipAuth = 'nawy.skipAuth';

  /// Set on the replayed request after a refresh, so it is retried only once.
  static const retried = 'nawy.retried';

  /// Site code the request was built for (used to store the guest cart token).
  static const site = 'nawy.site';
}

/// Paths that must never carry a bearer token (API_CONTRACT §0.2: a stale
/// token can break them; the web does the same).
bool isNoAuthPath(String path) {
  const markers = [
    '/auth/login',
    '/auth/register',
    '/auth/forgot-password',
    '/auth/reset-password',
    '/auth/refresh-token',
    '/otp/',
  ];
  return markers.any(path.contains);
}

/// Adds the common headers (§0.2): Accept, Accept-Language, X-Locale,
/// X-Session-Id, the app User-Agent (not on web — browsers forbid it),
/// `Authorization` when logged in, and `X-Cart-Token` on guest cart calls.
class HeadersInterceptor extends Interceptor {
  HeadersInterceptor({
    required this.tokens,
    required this.locale,
    required this.sessionId,
    this.userAgent,
  });

  final TokenStore tokens;
  final String Function() locale;
  final String Function() sessionId;

  /// `NawyApp/<version> (Mobile; Android|iOS)`; null on web.
  final String? userAgent;

  @override
  Future<void> onRequest(RequestOptions options, RequestInterceptorHandler handler) async {
    final lang = locale();
    options.headers['Accept'] = 'application/json';
    options.headers['Accept-Language'] = lang;
    options.headers['X-Locale'] = lang;
    options.headers['X-Session-Id'] = sessionId();
    if (userAgent != null) options.headers['User-Agent'] = userAgent;

    final skip = options.extra[ApiExtra.skipAuth] == true || isNoAuthPath(options.path);
    final access = skip ? null : await tokens.accessToken;
    if (access != null && options.extra[ApiExtra.retried] != true) {
      options.headers['Authorization'] = 'Bearer $access';
    } else if (skip) {
      options.headers.remove('Authorization');
    }

    final site = options.extra[ApiExtra.site] as String?;
    if (site != null && access == null && options.path.contains('/cart')) {
      final cart = await tokens.guestCartToken(site);
      if (cart != null) options.headers['X-Cart-Token'] = cart;
    }
    handler.next(options);
  }
}

/// Saves `data.guest_cart_token` whenever a cart response carries one (§0.7).
class GuestCartTokenInterceptor extends Interceptor {
  GuestCartTokenInterceptor(this.tokens);

  final TokenStore tokens;

  @override
  Future<void> onResponse(Response response, ResponseInterceptorHandler handler) async {
    final site = response.requestOptions.extra[ApiExtra.site] as String?;
    final body = response.data;
    if (site != null && body is Map && body['data'] is Map) {
      final token = (body['data'] as Map)['guest_cart_token'];
      if (token is String && token.isNotEmpty) {
        await tokens.saveGuestCartToken(site, token);
      }
    }
    handler.next(response);
  }
}

enum RefreshResult { refreshed, rejected, failed }

/// On a 401, refreshes the JWT pair once (single-flight: concurrent 401s share
/// one refresh call), stores **both** rotated tokens, and replays the request
/// once. If the refresh is rejected the tokens are cleared and
/// [onSessionExpired] fires; the original 401 is passed on.
class AuthRefreshInterceptor extends Interceptor {
  AuthRefreshInterceptor({
    required this.dio,
    required this.refreshDio,
    required this.tokens,
    required this.refreshUrl,
    required this.locale,
    this.onSessionExpired,
  });

  /// The main client, used to replay the failed request.
  final Dio dio;

  /// A bare client (no interceptors) for the refresh call itself.
  final Dio refreshDio;
  final TokenStore tokens;

  /// Absolute `.../api/customer/v1/{site}/auth/refresh-token`, resolved per call.
  final String Function() refreshUrl;
  final String Function() locale;
  final void Function()? onSessionExpired;

  Future<RefreshResult>? _inFlight;

  /// Exposed for tests.
  int refreshCalls = 0;

  @override
  Future<void> onError(DioException err, ErrorInterceptorHandler handler) async {
    final req = err.requestOptions;
    final is401 = err.response?.statusCode == 401;
    if (!is401 || req.extra[ApiExtra.retried] == true || isNoAuthPath(req.path) || req.extra[ApiExtra.skipAuth] == true) {
      return handler.next(err);
    }
    final refresh = await tokens.refreshToken;
    if (refresh == null) return handler.next(err);

    // Another call may already have rotated the pair after this request left.
    final sentAuth = req.headers['Authorization'] as String?;
    final current = await tokens.accessToken;
    var ok = current != null && sentAuth != null && sentAuth != 'Bearer $current';
    if (!ok) {
      final result = await refreshOnce();
      ok = result == RefreshResult.refreshed;
      if (result == RefreshResult.rejected) {
        return handler.next(err);
      }
    }
    if (!ok) return handler.next(err);

    final access = await tokens.accessToken;
    final replay = req.copyWith(
      headers: {...req.headers, 'Authorization': 'Bearer $access'},
      extra: {...req.extra, ApiExtra.retried: true},
    );
    try {
      final response = await dio.fetch<dynamic>(replay);
      handler.resolve(response);
    } on DioException catch (e) {
      handler.next(e);
    }
  }

  /// Runs at most one refresh at a time; concurrent callers await the same future.
  Future<RefreshResult> refreshOnce() {
    return _inFlight ??= _doRefresh().whenComplete(() => _inFlight = null);
  }

  Future<RefreshResult> _doRefresh() async {
    refreshCalls++;
    final refresh = await tokens.refreshToken;
    if (refresh == null) return RefreshResult.rejected;
    try {
      final res = await refreshDio.post<dynamic>(
        refreshUrl(),
        data: {'refresh_token': refresh},
        options: Options(headers: {
          'Accept': 'application/json',
          'X-Locale': locale(),
        }),
      );
      final body = res.data;
      final data = body is Map ? body['data'] : null;
      final access = data is Map ? data['access_token'] : null;
      final newRefresh = data is Map ? data['refresh_token'] : null;
      if (access is String && newRefresh is String) {
        await tokens.saveTokens(accessToken: access, refreshToken: newRefresh);
        return RefreshResult.refreshed;
      }
      await _expire();
      return RefreshResult.rejected;
    } on DioException catch (e) {
      final status = e.response?.statusCode;
      if (status != null && status >= 400 && status < 500) {
        await _expire();
        return RefreshResult.rejected;
      }
      // Network/5xx: keep the tokens, the user is not logged out for a flaky link.
      return RefreshResult.failed;
    }
  }

  Future<void> _expire() async {
    await tokens.clearTokens();
    onSessionExpired?.call();
  }
}
