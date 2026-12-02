import 'package:dio/dio.dart';

import '../auth/token_storage.dart';
import '../i18n/locale_controller.dart';
import 'api_exception.dart';

/// Dio wrapper for the Carrier (shipping company supervisor) API.
///
/// Every request carries `X-Locale` / `Accept-Language` with the app language
/// so server messages and validation errors come back in Arabic or English.
class ApiClient {
  ApiClient._internal() {
    _dio = Dio(
      BaseOptions(
        baseUrl: baseUrl,
        connectTimeout: const Duration(seconds: 15),
        receiveTimeout: const Duration(seconds: 15),
        headers: {'Accept': 'application/json'},
      ),
    );

    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          // Server messages/validation errors follow the app language.
          options.headers['X-Locale'] = AppLanguage.code;
          options.headers['Accept-Language'] = AppLanguage.code;
          if (!options.path.contains('/auth/login') && !options.path.contains('/auth/refresh-token')) {
            final token = await TokenStorage.instance.accessToken;
            if (token != null) {
              options.headers['Authorization'] = 'Bearer $token';
            }
          }
          return handler.next(options);
        },
        onError: (error, handler) async {
          if (error.response?.statusCode == 401 && !error.requestOptions.path.contains('/auth/')) {
            try {
              final refreshed = await _refreshToken();
              if (refreshed != null) {
                final retryOptions = error.requestOptions;
                retryOptions.headers['Authorization'] = 'Bearer $refreshed';
                final response = await _dio.fetch(retryOptions);
                return handler.resolve(response);
              }
            } catch (_) {
              // fall through to error
            }
          }
          return handler.next(error);
        },
      ),
    );
  }

  static final ApiClient instance = ApiClient._internal();

  /// Override per build: `--dart-define=CARRIER_API_BASE_URL=http://admin.noon.loc/api/carrier/v1`.
  static const String baseUrl = String.fromEnvironment(
    'CARRIER_API_BASE_URL',
    defaultValue: 'https://api.noon.codefanz.com/api/carrier/v1',
  );

  late final Dio _dio;
  Dio get dio => _dio;

  Future<String?> _refreshToken() async {
    final refreshToken = await TokenStorage.instance.refreshToken;
    if (refreshToken == null) return null;

    final freshDio = Dio(BaseOptions(
      baseUrl: baseUrl,
      headers: {'Accept': 'application/json', 'X-Locale': AppLanguage.code, 'Accept-Language': AppLanguage.code},
    ));
    final response = await freshDio.post(
      '/auth/refresh-token',
      options: Options(headers: {'Authorization': 'Bearer $refreshToken'}),
    );
    final newAccessToken = response.data['data']?['access_token'] as String?;
    if (newAccessToken != null) {
      await TokenStorage.instance.saveAccessToken(newAccessToken);
    }
    return newAccessToken;
  }

  Future<T> request<T>(
    Future<Response> Function(Dio dio) call, {
    required T Function(dynamic data) parse,
  }) async {
    try {
      final response = await call(_dio);
      return parse(response.data['data']);
    } on DioException catch (e) {
      throw _toApiException(e);
    }
  }

  ApiException _toApiException(DioException e) {
    final data = e.response?.data;
    final strings = AppLanguage.strings;
    String message = strings.errorGeneric;
    Map<String, dynamic>? errors;

    if (data is Map<String, dynamic>) {
      message = (data['message'] as String?) ?? message;
      final rawErrors = data['errors'] ?? data['data'];
      if (rawErrors is Map<String, dynamic>) errors = rawErrors;
    } else if (e.type == DioExceptionType.connectionTimeout ||
        e.type == DioExceptionType.receiveTimeout ||
        e.type == DioExceptionType.sendTimeout) {
      message = strings.errorTimeout;
    } else if (e.type == DioExceptionType.connectionError) {
      message = strings.errorNetwork;
    }

    return ApiException(message, statusCode: e.response?.statusCode, errors: errors);
  }
}
