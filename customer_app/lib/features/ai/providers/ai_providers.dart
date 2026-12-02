import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/config/site_controller.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../auth/providers/auth_controller.dart';
import '../data/ai_repository.dart';

/// `GET ai/features` for the current visitor. Refetches on sign-in/out,
/// language and country change. Any error → every AI entry point hidden.
final aiFeaturesProvider = FutureProvider<AiFeatures>((ref) async {
  ref.watch(authProvider.select((s) => s.isLoggedIn));
  ref.watch(localeProvider);
  ref.watch(siteProvider);
  try {
    return await ref.read(aiRepositoryProvider).features();
  } catch (_) {
    return AiFeatures.none;
  }
});

/// Try-on availability for one listing (`vendor` | `admin`), keyed `type|id`.
final tryOnAvailabilityProvider = FutureProvider.autoDispose.family<TryOnAvailability, String>((ref, key) async {
  ref.watch(authProvider.select((s) => s.isLoggedIn));
  ref.watch(localeProvider);
  final parts = key.split('|');
  try {
    return await ref.read(aiRepositoryProvider).tryOnAvailability(parts[0], parts[1]);
  } catch (_) {
    return const TryOnAvailability();
  }
});
