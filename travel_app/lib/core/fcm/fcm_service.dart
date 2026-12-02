import 'dart:async';

import 'package:dio/dio.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

import '../api/endpoints.dart';

@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  // Background messages are shown by the OS notification tray.
}

/// Push token handling. Every call is a best-effort no-op while Firebase is
/// not configured (placeholder `firebase_options.dart`, no google-services).
class FcmService {
  FcmService._();
  static final FcmService instance = FcmService._();

  String? _token;
  StreamSubscription<String>? _refreshSub;

  bool get _available => Firebase.apps.isNotEmpty;

  /// `ios` | `android`, or null where the API has no platform value (web/desktop).
  String? get platform => switch (defaultTargetPlatform) {
        TargetPlatform.iOS => 'ios',
        TargetPlatform.android => kIsWeb ? null : 'android',
        _ => null,
      };

  /// Device token for the login request (`fcm_token`), or null.
  Future<String?> getToken() async {
    if (!_available || platform == null) return null;
    try {
      await FirebaseMessaging.instance
          .requestPermission(alert: true, badge: true, sound: true)
          .timeout(const Duration(seconds: 5));
      _token = await FirebaseMessaging.instance.getToken().timeout(const Duration(seconds: 5));
      return _token;
    } catch (e) {
      debugPrint('FCM token unavailable: $e');
      return null;
    }
  }

  /// Registers the device (session restore) and keeps it registered when the
  /// token rotates.
  Future<void> register(Dio dio) async {
    try {
      final token = _token ?? await getToken();
      if (token == null || platform == null) return;
      await dio.post(Endpoints.fcmRegister, data: {'token': token, 'platform': platform});
      await _refreshSub?.cancel();
      _refreshSub = FirebaseMessaging.instance.onTokenRefresh.listen((fresh) {
        _token = fresh;
        dio.post(Endpoints.fcmRegister, data: {'token': fresh, 'platform': platform}).catchError((_) => Response(requestOptions: RequestOptions()));
      });
    } catch (e) {
      debugPrint('FCM register failed: $e');
    }
  }

  /// Called before logout while the access token is still valid.
  Future<void> unregister(Dio dio) async {
    await _refreshSub?.cancel();
    _refreshSub = null;
    if (!_available) return;
    try {
      await dio.post(Endpoints.fcmUnregister);
    } catch (_) {
      // Best effort — logout must not fail because of this.
    }
  }
}
