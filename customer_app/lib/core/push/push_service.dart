import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

/// Push-notification seam. There is no Firebase config yet (PLAN §8), so the
/// app ships [NoopPushService] and the Notifications screen is in-app only.
///
/// To plug in FCM later:
/// 1. add `firebase_core` + `firebase_messaging` and the platform config;
/// 2. implement [PushService] with `FirebaseMessaging.instance` (permission,
///    `getToken()`, `onTokenRefresh`, `onMessage`/`onMessageOpenedApp`);
/// 3. override [pushServiceProvider] in `main.dart`.
/// [registerPushToken] already posts the token after login, and logout
/// already calls `DELETE notifications/device-token`.
abstract class PushService {
  /// Asks for permission when needed; returns the device token or null.
  Future<String?> token();

  /// Platform name for `POST notifications/device-token` (`android` | `ios`).
  String get platform;

  /// Messages tapped by the user: `{action_type, action_id}` (same keys as the
  /// in-app notification `data`), routed by the Notifications screen logic.
  Stream<Map<String, dynamic>> get openedMessages;
}

class NoopPushService implements PushService {
  const NoopPushService();

  @override
  Future<String?> token() async => null;

  @override
  String get platform => defaultTargetPlatform == TargetPlatform.iOS ? 'ios' : 'android';

  @override
  Stream<Map<String, dynamic>> get openedMessages => const Stream.empty();
}

final pushServiceProvider = Provider<PushService>((ref) => const NoopPushService());
