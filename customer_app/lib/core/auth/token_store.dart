import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Secure storage for the JWT pair and the per-site guest cart token.
///
/// Access token lives 60 min, refresh token 30 days; the refresh call rotates
/// both (API_CONTRACT §0.6), so they are always written together.
abstract class TokenStore {
  Future<String?> get accessToken;
  Future<String?> get refreshToken;
  Future<void> saveTokens({required String accessToken, required String refreshToken});
  Future<void> clearTokens();

  /// Guest cart token, stored per site (carts are per country).
  Future<String?> guestCartToken(String site);
  Future<void> saveGuestCartToken(String site, String token);
  Future<void> clearGuestCartToken(String site);
}

class SecureTokenStore implements TokenStore {
  SecureTokenStore([FlutterSecureStorage? storage]) : _s = storage ?? const FlutterSecureStorage();

  final FlutterSecureStorage _s;

  static const _kAccess = 'nawy.access_token';
  static const _kRefresh = 'nawy.refresh_token';
  static String _kCart(String site) => 'nawy.guest_cart_token.$site';

  // Cached in memory: every request reads the access token.
  String? _access;
  String? _refresh;
  bool _loaded = false;

  Future<void> _load() async {
    if (_loaded) return;
    try {
      _access = await _s.read(key: _kAccess);
      _refresh = await _s.read(key: _kRefresh);
    } catch (_) {
      // Corrupt keystore (e.g. after a backup restore): start logged out.
      _access = null;
      _refresh = null;
    }
    _loaded = true;
  }

  @override
  Future<String?> get accessToken async {
    await _load();
    return _access;
  }

  @override
  Future<String?> get refreshToken async {
    await _load();
    return _refresh;
  }

  @override
  Future<void> saveTokens({required String accessToken, required String refreshToken}) async {
    _access = accessToken;
    _refresh = refreshToken;
    _loaded = true;
    await _s.write(key: _kAccess, value: accessToken);
    await _s.write(key: _kRefresh, value: refreshToken);
  }

  @override
  Future<void> clearTokens() async {
    _access = null;
    _refresh = null;
    _loaded = true;
    await _s.delete(key: _kAccess);
    await _s.delete(key: _kRefresh);
  }

  @override
  Future<String?> guestCartToken(String site) async {
    try {
      return await _s.read(key: _kCart(site));
    } catch (_) {
      return null;
    }
  }

  @override
  Future<void> saveGuestCartToken(String site, String token) => _s.write(key: _kCart(site), value: token);

  @override
  Future<void> clearGuestCartToken(String site) => _s.delete(key: _kCart(site));
}

/// In-memory store for tests.
class MemoryTokenStore implements TokenStore {
  String? access;
  String? refresh;
  final Map<String, String> carts = {};

  @override
  Future<String?> get accessToken async => access;
  @override
  Future<String?> get refreshToken async => refresh;
  @override
  Future<void> saveTokens({required String accessToken, required String refreshToken}) async {
    access = accessToken;
    refresh = refreshToken;
  }

  @override
  Future<void> clearTokens() async {
    access = null;
    refresh = null;
  }

  @override
  Future<String?> guestCartToken(String site) async => carts[site];
  @override
  Future<void> saveGuestCartToken(String site, String token) async => carts[site] = token;
  @override
  Future<void> clearGuestCartToken(String site) async => carts.remove(site);
}
