import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/config/site_controller.dart';
import '../../../core/push/push_service.dart';
import '../data/auth_repository.dart';
import '../data/customer.dart';

enum AuthStatus {
  /// Restoring the session at launch.
  unknown,
  guest,
  authenticated,
}

class AuthState {
  const AuthState(this.status, {this.customer, this.expired = false});

  final AuthStatus status;

  /// Null while authenticated-but-offline (tokens kept, `/auth/me` failed on network).
  final Customer? customer;

  /// True right after a rejected refresh, so the UI can say "session expired".
  final bool expired;

  bool get isLoggedIn => status == AuthStatus.authenticated;
  bool get isRestoring => status == AuthStatus.unknown;
}

/// Session owner: restore at launch, login/register (+ guest cart merge),
/// logout, and the drop to guest when a refresh is rejected.
class AuthController extends Notifier<AuthState> {
  AuthRepository get _repo => ref.read(authRepositoryProvider);

  @override
  AuthState build() {
    ref.listen(sessionExpiredSignal, (prev, next) {
      if (state.isLoggedIn) state = const AuthState(AuthStatus.guest, expired: true);
    });
    Future.microtask(_restore);
    return const AuthState(AuthStatus.unknown);
  }

  Future<void> _restore() async {
    final tokens = ref.read(tokenStoreProvider);
    final access = await tokens.accessToken;
    final refresh = await tokens.refreshToken;
    if (access == null && refresh == null) {
      state = const AuthState(AuthStatus.guest);
      return;
    }
    try {
      // An expired access token is refreshed by the interceptor transparently.
      final me = await _repo.me();
      state = AuthState(AuthStatus.authenticated, customer: me);
    } on ApiException catch (e) {
      if (e.isNetwork || e.kind == ApiErrorKind.server) {
        state = const AuthState(AuthStatus.authenticated);
      } else {
        await tokens.clearTokens();
        state = const AuthState(AuthStatus.guest);
      }
    }
  }

  Future<Customer> login(String emailOrPhone, String password) async {
    final c = await _repo.login(emailOrPhone: emailOrPhone, password: password);
    await _afterSignIn(c);
    return c;
  }

  Future<Customer> register({
    required String name,
    required String email,
    required String password,
    String? phone,
    String? gender,
    String? referralCode,
  }) async {
    final c = await _repo.register(
      name: name,
      email: email,
      password: password,
      phone: phone,
      gender: gender,
      referralCode: referralCode,
    );
    await _afterSignIn(c);
    return c;
  }

  Future<void> _afterSignIn(Customer c) async {
    state = AuthState(AuthStatus.authenticated, customer: c);
    await _repo.mergeGuestCart(currentSiteCode(ref.read(siteProvider)));
    await _registerPush();
  }

  /// Push seam (P7): posts the device token when a [PushService] provides one.
  /// [NoopPushService] (no Firebase yet) returns null, so nothing is sent.
  Future<void> _registerPush() async {
    try {
      final push = ref.read(pushServiceProvider);
      final token = await push.token();
      if (token != null) await _repo.registerDeviceToken(token, push.platform);
    } catch (_) {}
  }

  /// Local sign-out after the server already ended the session (password
  /// change, log out of all devices, account deletion).
  Future<void> signedOutByServer() async {
    await ref.read(tokenStoreProvider).clearTokens();
    state = const AuthState(AuthStatus.guest);
  }

  /// Re-reads `/auth/me` (e.g. after phone verification).
  Future<void> refreshProfile() async {
    if (!state.isLoggedIn) return;
    try {
      state = AuthState(AuthStatus.authenticated, customer: await _repo.me());
    } catch (_) {}
  }

  Future<void> logout() async {
    String? pushToken;
    try {
      pushToken = await ref.read(pushServiceProvider).token();
    } catch (_) {}
    await _repo.logout(pushToken: pushToken);
    state = const AuthState(AuthStatus.guest);
  }
}

final authProvider = NotifierProvider<AuthController, AuthState>(AuthController.new);
