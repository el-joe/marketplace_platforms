import 'package:dio/dio.dart';

enum ApiErrorKind {
  /// No connection / DNS / socket error.
  network,
  timeout,

  /// 401 after the refresh attempt failed (session is gone).
  unauthorized,
  forbidden,
  notFound,

  /// 422 with field errors.
  validation,
  rateLimited,
  server,
  cancelled,

  /// 2xx with `success: false`, or anything else.
  unknown,
}

/// Typed error for every API failure. Screens show [message] (server text,
/// already localized once `X-Locale` is deployed) or a localized fallback
/// for [kind] when [message] is null (see `apiErrorText` in core/i18n).
class ApiException implements Exception {
  ApiException({
    required this.kind,
    this.message,
    this.statusCode,
    this.errors = const {},
    this.code,
    this.data,
    this.retryAfter,
  });

  final ApiErrorKind kind;
  final String? message;
  final int? statusCode;

  /// `errors: {field: [msg, ...]}` from 422 responses.
  final Map<String, List<String>> errors;

  /// Machine code some business errors carry (e.g. `customer_contract_required`).
  final String? code;
  final Object? data;
  final Duration? retryAfter;

  bool get isUnauthorized => kind == ApiErrorKind.unauthorized;
  bool get isValidation => kind == ApiErrorKind.validation;
  bool get isNetwork => kind == ApiErrorKind.network || kind == ApiErrorKind.timeout;

  /// First message for a form field, e.g. `fieldError('email')`.
  String? fieldError(String field) {
    final list = errors[field];
    return (list == null || list.isEmpty) ? null : list.first;
  }

  /// Builds from a decoded body + status. Only `message`, `errors`, `code`
  /// and `data` are read; `exception`/`trace` (APP_DEBUG on prod, G1) are ignored.
  factory ApiException.fromResponse(int? status, Object? body, {Duration? retryAfter}) {
    String? message;
    String? code;
    Object? data;
    final errors = <String, List<String>>{};
    if (body is Map) {
      final m = body['message'];
      if (m is String && m.trim().isNotEmpty) message = m;
      final c = body['code'];
      if (c is String) code = c;
      data = body['data'];
      final e = body['errors'];
      if (e is Map) {
        e.forEach((k, v) {
          if (v is List) {
            errors[k.toString()] = v.map((x) => x.toString()).toList();
          } else if (v != null) {
            errors[k.toString()] = [v.toString()];
          }
        });
      }
    }
    // Hide raw framework messages from the debug output on 404/500.
    if (status != null && status >= 500) message = null;
    if (status == 404 && message != null && message.startsWith('No query results')) message = null;

    final kind = switch (status) {
      401 => ApiErrorKind.unauthorized,
      403 => ApiErrorKind.forbidden,
      404 => ApiErrorKind.notFound,
      422 => ApiErrorKind.validation,
      429 => ApiErrorKind.rateLimited,
      final s? when s >= 500 => ApiErrorKind.server,
      _ => ApiErrorKind.unknown,
    };
    return ApiException(
      kind: kind,
      message: message,
      statusCode: status,
      errors: errors,
      code: code,
      data: data,
      retryAfter: retryAfter,
    );
  }

  factory ApiException.fromDio(DioException e) {
    if (e.error is ApiException) return e.error as ApiException;
    switch (e.type) {
      case DioExceptionType.connectionTimeout:
      case DioExceptionType.sendTimeout:
      case DioExceptionType.receiveTimeout:
        return ApiException(kind: ApiErrorKind.timeout);
      case DioExceptionType.connectionError:
        return ApiException(kind: ApiErrorKind.network);
      case DioExceptionType.cancel:
        return ApiException(kind: ApiErrorKind.cancelled);
      case DioExceptionType.badResponse:
        final r = e.response;
        final ra = int.tryParse(r?.headers.value('retry-after') ?? '');
        return ApiException.fromResponse(r?.statusCode, r?.data, retryAfter: ra == null ? null : Duration(seconds: ra));
      default:
        // On web, CORS/network failures surface as `unknown` with no response.
        if (e.response == null) return ApiException(kind: ApiErrorKind.network);
        return ApiException.fromResponse(e.response?.statusCode, e.response?.data);
    }
  }

  @override
  String toString() => 'ApiException($kind, $statusCode, $message)';
}
