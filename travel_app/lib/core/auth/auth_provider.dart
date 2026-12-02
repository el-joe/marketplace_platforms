import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../shared/models/agency.dart';
import '../api/api_client.dart';
import '../api/api_exception.dart';
import '../i18n/locale_controller.dart';
import '../api/endpoints.dart';
import '../fcm/fcm_service.dart';

class AuthState {
  const AuthState({this.agency, this.isLoading = false, this.error});

  final Agency? agency;
  final bool isLoading;
  final String? error;

  bool get isAuthenticated => agency != null;

  AuthState copyWith({Agency? agency, bool? isLoading, String? error}) => AuthState(
        agency: agency ?? this.agency,
        isLoading: isLoading ?? this.isLoading,
        error: error,
      );
}

class AuthNotifier extends StateNotifier<AuthState> {
  AuthNotifier(this._ref) : super(const AuthState()) {
    _ref.read(tokenStorageProvider).onSessionExpired = () {
      if (mounted) state = const AuthState();
    };
  }

  final Ref _ref;

  Future<bool> login(String email, String password) async {
    state = state.copyWith(isLoading: true, error: null);
    final dio = _ref.read(apiClientProvider);
    final tokenStorage = _ref.read(tokenStorageProvider);

    try {
      // Optional push registration in the same call (LoginRequest: fcm_token + platform).
      final fcm = FcmService.instance;
      final fcmToken = await fcm.getToken();
      final response = await dio.post(Endpoints.login, data: {
        'email': email,
        'password': password,
        if (fcmToken != null && fcm.platform != null) ...{'fcm_token': fcmToken, 'platform': fcm.platform},
      });
      // POST /auth/login → { data: { agency, access_token, refresh_token, ... } }
      final token = response.data['data']?['access_token'] ?? response.data['access_token'];
      if (token == null) throw Exception('No token in response');
      await tokenStorage.saveToken(token as String);

      final me = await dio.get(Endpoints.me);
      final agencyJson = (me.data['data'] ?? me.data) as Map<String, dynamic>;
      state = AuthState(agency: Agency.fromJson(agencyJson));
      // Keeps the device registered when the FCM token rotates.
      if (fcmToken != null) fcm.register(dio);
      return true;
    } catch (e) {
      final message = e is DioException && e.response?.data is Map
          ? ApiException.from(e).firstError
          : AppLanguage.strings.loginFailed;
      state = state.copyWith(isLoading: false, error: message);
      return false;
    }
  }

  Future<void> logout() async {
    final dio = _ref.read(apiClientProvider);
    final tokenStorage = _ref.read(tokenStorageProvider);
    await FcmService.instance.unregister(dio);
    try {
      await dio.post(Endpoints.logout);
    } catch (_) {
      // ignore network errors on logout
    }
    await tokenStorage.clear();
    state = const AuthState();
  }

  Future<void> tryRestoreSession() async {
    final tokenStorage = _ref.read(tokenStorageProvider);
    final token = await tokenStorage.readToken();
    if (token == null) return;

    state = state.copyWith(isLoading: true);
    final dio = _ref.read(apiClientProvider);
    try {
      final me = await dio.get(Endpoints.me);
      final agencyJson = (me.data['data'] ?? me.data) as Map<String, dynamic>;
      state = AuthState(agency: Agency.fromJson(agencyJson));
      FcmService.instance.register(dio);
    } catch (_) {
      await tokenStorage.clear();
      state = const AuthState();
    }
  }

  /// Same answer whether or not the address exists; returns the server message.
  Future<String?> forgotPassword(String email) async {
    final res = await _ref.read(apiClientProvider).post(Endpoints.forgotPassword, data: {'email': email});
    return (res.data as Map?)?['message'] as String?;
  }

  Future<String?> resetPassword({
    required String email,
    required String token,
    required String password,
    required String passwordConfirmation,
  }) async {
    final res = await _ref.read(apiClientProvider).post(Endpoints.resetPassword, data: {
      'email': email,
      'token': token,
      'password': password,
      'password_confirmation': passwordConfirmation,
    });
    return (res.data as Map?)?['message'] as String?;
  }
}

final authProvider = StateNotifierProvider<AuthNotifier, AuthState>(
  (ref) => AuthNotifier(ref),
);
