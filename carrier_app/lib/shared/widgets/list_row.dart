import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';

/// Leading 40px circle for list rows: initials (agents) or an icon (shipments).
class ListLeading extends StatelessWidget {
  final String? initialsOf;
  final IconData icon;
  final double size;

  const ListLeading({super.key, this.initialsOf, this.icon = Icons.local_shipping_outlined, this.size = 40});

  String? get _initials {
    final name = initialsOf?.trim();
    if (name == null || name.isEmpty) return null;
    final parts = name.split(RegExp(r'\s+')).where((p) => p.isNotEmpty).toList();
    final first = parts.first.characters.first;
    final second = parts.length > 1 ? parts.last.characters.first : '';
    return (first + second).toUpperCase();
  }

  @override
  Widget build(BuildContext context) {
    final initials = _initials;
    return Container(
      width: size,
      height: size,
      alignment: Alignment.center,
      decoration: BoxDecoration(color: AppTheme.primary.withValues(alpha: 0.16), shape: BoxShape.circle),
      child: initials != null
          ? Text(initials, style: TextStyle(color: AppTheme.primary, fontWeight: FontWeight.w700, fontSize: size * 0.33))
          : Icon(icon, color: AppTheme.primary, size: size * 0.5),
    );
  }
}

/// Section title used on carrier screens (start-aligned, RTL-aware).
class SectionHeader extends StatelessWidget {
  final String title;
  final Widget? trailing;

  const SectionHeader({super.key, required this.title, this.trailing});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsetsDirectional.only(top: 8, bottom: 8),
      child: Row(
        children: [
          Expanded(
            child: Text(
              title,
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: AppTheme.textPrimary),
            ),
          ),
          ?trailing,
        ],
      ),
    );
  }
}
