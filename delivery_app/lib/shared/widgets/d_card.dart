import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';

/// Nawy card surface: white, 16 radius, 1px neutral border (border OR shadow,
/// never both — 04-design-direction §4). The ripple is clipped to the card.
class DCard extends StatelessWidget {
  final Widget child;
  final EdgeInsetsGeometry padding;
  final VoidCallback? onTap;
  final Color? color;

  const DCard({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(16),
    this.onTap,
    this.color,
  });

  @override
  Widget build(BuildContext context) {
    final shape = RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(AppTheme.radiusCard),
      side: color == null ? const BorderSide(color: AppTheme.border) : BorderSide.none,
    );
    return Material(
      color: color ?? Colors.white,
      shape: shape,
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(padding: padding, child: child),
      ),
    );
  }
}
