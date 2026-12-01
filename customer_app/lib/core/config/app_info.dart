import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

/// App version, loaded once in `main.dart` (package_info_plus).
class AppInfo {
  const AppInfo({required this.version, required this.buildNumber});

  final String version;
  final String buildNumber;

  /// `NawyApp/<version> (Mobile; Android|iOS)` (PLAN §5 G12). The `Mobile`
  /// token makes `/home` serve mobile blocks. Returns null on web: browsers
  /// do not let scripts set `User-Agent`, so the browser UA is used there.
  String? get userAgent {
    if (kIsWeb) return null;
    final os = switch (defaultTargetPlatform) {
      TargetPlatform.iOS => 'iOS',
      TargetPlatform.android => 'Android',
      _ => 'Android',
    };
    return 'NawyApp/$version (Mobile; $os)';
  }
}

final appInfoProvider = Provider<AppInfo>((ref) => const AppInfo(version: '1.0.0', buildNumber: '1'));
