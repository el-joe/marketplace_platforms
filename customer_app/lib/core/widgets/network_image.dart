import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../config/env.dart';
import '../theme/app_theme.dart';

/// Media slot (Figma 6:64): cached network image on bg/surface-alt with the
/// image icon as placeholder while loading and on error. Products use
/// `BoxFit.contain`, banners `BoxFit.cover`. Relative storage paths are
/// prefixed with `<API_BASE>/storage/`.
class NawyNetworkImage extends StatelessWidget {
  const NawyNetworkImage({
    super.key,
    required this.url,
    this.fit = BoxFit.contain,
    this.width,
    this.height,
    this.borderRadius = BorderRadius.zero,
    this.background,
    this.semanticLabel,
  });

  final String? url;
  final BoxFit fit;
  final double? width;
  final double? height;
  final BorderRadius borderRadius;
  final Color? background;
  final String? semanticLabel;

  static String? resolve(String? url) {
    if (url == null || url.trim().isEmpty) return null;
    if (url.startsWith('http')) return Env.mediaUrl(url);
    // `Storage::url()` without a host (e.g. account ad images): `/storage/...`.
    if (url.startsWith('/storage/')) return '${Env.apiBase}$url';
    return '${Env.storageBase}${url.startsWith('/') ? url.substring(1) : url}';
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final resolved = resolve(url);
    final placeholder = Container(
      width: width,
      height: height,
      color: background ?? c.bgSurfaceAlt,
      alignment: Alignment.center,
      child: Icon(LucideIcons.image, size: 32, color: c.borderStrong),
    );
    final Widget img = resolved == null
        ? placeholder
        : kIsWeb
            // `/storage` images carry no CORS headers, so CanvasKit can't fetch
            // them; `fallback` renders an <img> element when the fetch fails.
            ? Image.network(
                resolved,
                fit: fit,
                width: width,
                height: height,
                webHtmlElementStrategy: WebHtmlElementStrategy.fallback,
                loadingBuilder: (_, child, progress) => progress == null ? child : placeholder,
                errorBuilder: (_, _, _) => placeholder,
              )
            : CachedNetworkImage(
            imageUrl: resolved,
            fit: fit,
            width: width,
            height: height,
            fadeInDuration: const Duration(milliseconds: 150),
            placeholder: (_, _) => placeholder,
            errorWidget: (_, _, _) => placeholder,
          );
    return Semantics(
      image: true,
      label: semanticLabel,
      excludeSemantics: true,
      child: ClipRRect(
        borderRadius: borderRadius,
        child: ColoredBox(color: background ?? c.bgSurfaceAlt, child: img),
      ),
    );
  }
}
