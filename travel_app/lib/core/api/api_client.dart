import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../auth/token_storage.dart';
import '../i18n/locale_controller.dart';
import 'endpoints.dart';

final tokenStorageProvider = Provider<TokenStorage>((ref) => TokenStorage());

final apiClientProvider = Provider<Dio>((ref) {
  final tokenStorage = ref.watch(tokenStorageProvider);
  final dio = Dio(
    BaseOptions(
      baseUrl: Endpoints.baseUrl,
      connectTimeout: const Duration(seconds: 15),
      receiveTimeout: const Duration(seconds: 15),
      headers: {'Accept': 'application/json'},
    ),
  );

  dio.interceptors.add(
    InterceptorsWrapper(
      onRequest: (options, handler) async {
        // Server messages/validation errors follow the app language.
        options.headers['X-Locale'] = AppLanguage.code;
        options.headers['Accept-Language'] = AppLanguage.code;
        final token = await tokenStorage.readToken();
        if (token != null) {
          options.headers['Authorization'] = 'Bearer $token';
        }
        handler.next(options);
      },
      onError: (error, handler) async {
        final path = error.requestOptions.path;
        final isAuthCall = path.contains(Endpoints.login) ||
            path.contains(Endpoints.refresh) ||
            path.contains(Endpoints.forgotPassword) ||
            path.contains(Endpoints.resetPassword);
        if (error.response?.statusCode == 401 && !isAuthCall && error.requestOptions.extra['retried'] != true) {
          // Access tokens live 60 minutes; the backend refreshes an expired
          // token (within refresh_ttl) when it is sent to POST /auth/refresh.
          final current = await tokenStorage.readToken();
          if (current != null) {
            try {
              final fresh = Dio(BaseOptions(baseUrl: Endpoints.baseUrl, headers: {
                'Accept': 'application/json',
                'X-Locale': AppLanguage.code,
                'Accept-Language': AppLanguage.code,
              }));
              final res = await fresh.post(
                Endpoints.refresh,
                options: Options(headers: {'Authorization': 'Bearer $current'}),
              );
              final newToken = (res.data['data'] as Map?)?['access_token'] as String?;
              if (newToken != null) {
                await tokenStorage.saveToken(newToken);
                final retry = error.requestOptions
                  ..headers['Authorization'] = 'Bearer $newToken'
                  ..extra['retried'] = true;
                return handler.resolve(await fresh.fetch(retry));
              }
            } catch (_) {
              // fall through: session is over
            }
          }
          await tokenStorage.clear();
          tokenStorage.onSessionExpired?.call();
        }
        handler.next(error);
      },
    ),
  );

  return dio;
});
