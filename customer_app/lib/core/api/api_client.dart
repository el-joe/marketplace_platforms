import 'package:dio/dio.dart';

import '../auth/token_store.dart';
import 'api_exception.dart';
import 'api_interceptors.dart';
import 'paginated.dart';

export 'api_exception.dart';
export 'paginated.dart';

/// Which API base a path is relative to (API_CONTRACT §0.1).
enum ApiScope {
  /// `/api/customer/v1/{site}` — almost everything.
  site,

  /// `/api/customer/v1` — `/countries`, `/otp/*`, `/reviews*`...
  global,

  /// `/api/public/v1` — `/streams`, `/settings`, `/{site}/marketers`...
  public,
}

/// Dio wrapper for the customer API.
///
/// * Paths are relative to a [ApiScope]; `{site}` is filled from [site].
/// * Unwraps the `{success, message, data}` envelope and returns `data`.
/// * Every failure is thrown as [ApiException].
///
/// ```dart
/// final cats = await api.get('/categories/browse', parse: (d) => (d as List).map(Category.fromJson).toList());
/// final page = await api.getPage('/products', query: {'category': slug}, item: ProductSummary.fromJson);
/// ```
class ApiClient {
  ApiClient({
    required this.apiBase,
    required this.tokens,
    required this.site,
    required this.locale,
    required this.sessionId,
    this.userAgent,
    this.onSessionExpired,
    Dio? dio,
    Dio? refreshDio,
  }) : dio = dio ?? Dio() {
    this.dio.options
      ..connectTimeout = const Duration(seconds: 20)
      ..receiveTimeout = const Duration(seconds: 30)
      ..responseType = ResponseType.json;
    auth = AuthRefreshInterceptor(
      dio: this.dio,
      refreshDio: refreshDio ?? Dio(),
      tokens: tokens,
      refreshUrl: () => '${scopeBase(ApiScope.site)}/auth/refresh-token',
      locale: locale,
      onSessionExpired: () => onSessionExpired?.call(),
    );
    this.dio.interceptors.addAll([
      HeadersInterceptor(tokens: tokens, locale: locale, sessionId: sessionId, userAgent: userAgent),
      GuestCartTokenInterceptor(tokens),
      auth,
    ]);
  }

  final String apiBase;
  final TokenStore tokens;
  final String Function() site;
  final String Function() locale;
  final String Function() sessionId;
  final String? userAgent;
  void Function()? onSessionExpired;
  final Dio dio;
  late final AuthRefreshInterceptor auth;

  String scopeBase(ApiScope scope) => switch (scope) {
        ApiScope.site => '$apiBase/api/customer/v1/${site()}',
        ApiScope.global => '$apiBase/api/customer/v1',
        ApiScope.public => '$apiBase/api/public/v1',
      };

  String url(String path, [ApiScope scope = ApiScope.site]) {
    if (path.startsWith('http')) return path;
    final p = path.startsWith('/') ? path : '/$path';
    return '${scopeBase(scope)}$p';
  }

  Future<T> get<T>(String path, {Map<String, dynamic>? query, ApiScope scope = ApiScope.site, required T Function(Object? data) parse}) =>
      _send('GET', path, query: query, scope: scope, parse: parse);

  Future<T> post<T>(String path, {Object? body, Map<String, dynamic>? query, ApiScope scope = ApiScope.site, T Function(Object? data)? parse}) =>
      _send('POST', path, body: body, query: query, scope: scope, parse: parse);

  Future<T> put<T>(String path, {Object? body, ApiScope scope = ApiScope.site, T Function(Object? data)? parse}) =>
      _send('PUT', path, body: body, scope: scope, parse: parse);

  Future<T> patch<T>(String path, {Object? body, ApiScope scope = ApiScope.site, T Function(Object? data)? parse}) =>
      _send('PATCH', path, body: body, scope: scope, parse: parse);

  Future<T> delete<T>(String path, {Object? body, ApiScope scope = ApiScope.site, T Function(Object? data)? parse}) =>
      _send('DELETE', path, body: body, scope: scope, parse: parse);

  /// Paginated list (`data.items` + `data.meta`, or `data.listings.{...}`).
  Future<Paginated<T>> getPage<T>(
    String path, {
    Map<String, dynamic>? query,
    int page = 1,
    int? perPage,
    ApiScope scope = ApiScope.site,
    required T Function(Map<String, dynamic> json) item,
  }) =>
      get(path,
          query: {...?query, 'page': page, 'per_page': ?perPage},
          scope: scope,
          parse: (d) => Paginated<T>.fromJson(d, item));

  /// Returns the full decoded body (envelope included) for odd endpoints.
  Future<Map<String, dynamic>> raw(String method, String path,
      {Object? body, Map<String, dynamic>? query, ApiScope scope = ApiScope.site}) async {
    final res = await _request(method, path, body: body, query: query, scope: scope);
    final data = res.data;
    return data is Map ? data.cast<String, dynamic>() : {'data': data};
  }

  Future<T> _send<T>(String method, String path,
      {Object? body, Map<String, dynamic>? query, required ApiScope scope, T Function(Object? data)? parse}) async {
    final res = await _request(method, path, body: body, query: query, scope: scope);
    final data = unwrapEnvelope(res.statusCode, res.data);
    if (parse != null) return parse(data);
    return data as T;
  }

  Future<Response<dynamic>> _request(String method, String path,
      {Object? body, Map<String, dynamic>? query, required ApiScope scope}) async {
    try {
      return await dio.request<dynamic>(
        url(path, scope),
        data: body,
        queryParameters: query,
        options: Options(
          method: method,
          contentType: body is FormData ? null : Headers.jsonContentType,
          extra: {if (scope == ApiScope.site) ApiExtra.site: site()},
        ),
      );
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  /// `{success, message, data}` → `data`. `success: false` with a 2xx is an error.
  static Object? unwrapEnvelope(int? status, Object? body) {
    if (body is Map) {
      if (body['success'] == false) throw ApiException.fromResponse(status, body);
      if (body.containsKey('data')) return body['data'];
      return body;
    }
    return body;
  }
}
