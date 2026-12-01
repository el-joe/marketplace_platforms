import 'dart:async';

import 'image_size_io.dart' if (dart.library.js_interop) 'image_size_web.dart' as impl;

/// Natural pixel size of a network image, or null if it can't be loaded.
///
/// Used to size server banners whose aspect ratio is not in the payload
/// (hero slides). On web, `/storage` has no CORS (G19), so the size is read
/// from an `<img>` element, which needs no CORS. Results are cached.
abstract final class ImageSizes {
  static final Map<String, Future<(int, int)?>> _cache = {};

  /// Tests set this to skip network work.
  static bool disabled = false;

  static Future<(int, int)?> of(String url) => disabled ? Future.value(null) : _cache.putIfAbsent(url, () => impl.loadImageSize(url).timeout(
        const Duration(seconds: 20),
        onTimeout: () => null,
      ));

  static Future<double?> aspect(String url) async {
    final s = await of(url);
    if (s == null || s.$1 <= 0 || s.$2 <= 0) return null;
    return s.$1 / s.$2;
  }
}
