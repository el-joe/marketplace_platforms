import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/auth/token_store.dart';
import '../../../core/utils/json.dart';
import 'customer.dart';

enum OtpChannel { phone, email }

/// Auth endpoints (API_CONTRACT §0.6, §7).
class AuthRepository {
  AuthRepository(this._api, this._tokens);

  final ApiClient _api;
  final TokenStore _tokens;

  /// `POST /{site}/auth/login {email_or_phone, password}`.
  Future<Customer> login({required String emailOrPhone, required String password}) async {
    final data = await _api.post<Map<String, dynamic>>(
      '/auth/login',
      body: {'email_or_phone': emailOrPhone.trim(), 'password': password},
      parse: (d) => asMap(d) ?? const {},
    );
    return _storeSession(data);
  }

  /// `POST /{site}/auth/register` (email required, phone optional — G6).
  Future<Customer> register({
    required String name,
    required String email,
    required String password,
    String? phone,
    String? gender,
    String? referralCode,
  }) async {
    final data = await _api.post<Map<String, dynamic>>(
      '/auth/register',
      body: {
        'name': name.trim(),
        'email': email.trim(),
        'password': password,
        'password_confirmation': password,
        if (phone != null && phone.trim().isNotEmpty) 'phone': phone.replaceAll(' ', ''),
        'gender': ?gender,
        if (referralCode != null && referralCode.trim().isNotEmpty) 'referral_code': referralCode.trim(),
      },
      parse: (d) => asMap(d) ?? const {},
    );
    return _storeSession(data);
  }

  Future<Customer> _storeSession(Map<String, dynamic> data) async {
    final access = asString(data['access_token']);
    final refresh = asString(data['refresh_token']);
    if (access == null || refresh == null) {
      throw ApiException(kind: ApiErrorKind.unknown);
    }
    await _tokens.saveTokens(accessToken: access, refreshToken: refresh);
    final customer = asMap(data['customer']);
    return customer != null ? Customer.fromJson(customer) : await me();
  }

  /// `GET /{site}/auth/me`.
  Future<Customer> me() => _api.get('/auth/me', parse: (d) => Customer.fromJson(asMap(d) ?? const {}));

  /// Logout: server logout + device token removal, then local clear. Server
  /// failures are ignored so the user can always log out.
  Future<void> logout({String? pushToken}) async {
    try {
      await _api.post<void>('/auth/logout');
    } catch (_) {}
    // The API requires the token to remove; without push (no Firebase yet)
    // there is nothing registered, so nothing to delete.
    if (pushToken != null) {
      try {
        await _api.delete<void>('/notifications/device-token', body: {'token': pushToken});
      } catch (_) {}
    }
    await _tokens.clearTokens();
  }

  /// `POST /{site}/notifications/device-token` (push seam, P7).
  Future<void> registerDeviceToken(String token, String platform) =>
      _api.post<void>('/notifications/device-token', body: {'token': token, 'platform': platform});

  /// Guest → logged-in cart merge (§0.7). Best effort; clears the guest token on success.
  Future<bool> mergeGuestCart(String site) async {
    final token = await _tokens.guestCartToken(site);
    if (token == null) return false;
    try {
      await _api.post<void>('/cart/merge', body: {'guest_cart_token': token});
      await _tokens.clearGuestCartToken(site);
      return true;
    } on ApiException catch (e) {
      // 404/422: the guest cart expired or is empty — drop the stale token.
      if (e.kind == ApiErrorKind.notFound || e.kind == ApiErrorKind.validation) {
        await _tokens.clearGuestCartToken(site);
      }
      return false;
    }
  }

  /// `POST /{site}/security/verify-{phone|email}/send-otp` (JWT, 5/min).
  Future<void> sendVerificationOtp(OtpChannel channel) =>
      _api.post<void>('/security/verify-${channel.name}/send-otp');

  /// `POST /{site}/security/verify-{phone|email}/verify {otp}`.
  Future<void> verifyOtp(OtpChannel channel, String otp) =>
      _api.post<void>('/security/verify-${channel.name}/verify', body: {'otp': otp});

  /// Forgot password, step 1: `POST /v1/otp/send {email_or_phone}` (always succeeds; 429 if < 60 s).
  Future<void> sendResetOtp(String emailOrPhone) =>
      _api.post<void>('/otp/send', body: {'email_or_phone': emailOrPhone.trim()}, scope: ApiScope.global);

  /// Step 2: `POST /v1/otp/verify {email_or_phone, otp, new_password, new_password_confirmation}`.
  Future<void> resetPassword({required String emailOrPhone, required String otp, required String password}) =>
      _api.post<void>(
        '/otp/verify',
        body: {
          'email_or_phone': emailOrPhone.trim(),
          'otp': otp,
          'new_password': password,
          'new_password_confirmation': password,
        },
        scope: ApiScope.global,
      );
}

final authRepositoryProvider = Provider<AuthRepository>(
  (ref) => AuthRepository(ref.watch(apiClientProvider), ref.watch(tokenStoreProvider)),
);
