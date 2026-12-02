import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';

/// Bottom action bar for detail screens (safe-area aware, top hairline).
/// Purely presentational: the caller passes the existing buttons.
class StickyActionBar extends StatelessWidget {
  final Widget child;

  const StickyActionBar({super.key, required this.child});

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: const BoxDecoration(
        color: Colors.white,
        border: Border(top: BorderSide(color: AppTheme.border)),
      ),
      child: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsetsDirectional.fromSTEB(16, 12, 16, 12),
          child: child,
        ),
      ),
    );
  }
}

/// Small tinted square holding an icon (KPI tiles, list leading icons).
class IconChip extends StatelessWidget {
  final IconData icon;
  final Color color;
  final double size;

  const IconChip({super.key, required this.icon, required this.color, this.size = 40});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(size * 0.3),
      ),
      child: Icon(icon, color: color, size: size * 0.55),
    );
  }
}
