import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/i18n/locale_controller.dart';

/// Shown instead of a blank screen whenever a list/detail has no data.
class EmptyState extends StatelessWidget {
  final String message;
  final IconData icon;

  const EmptyState({super.key, required this.message, this.icon = Icons.inbox_outlined});

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsetsDirectional.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 88,
              height: 88,
              decoration: BoxDecoration(color: AppTheme.primary.withValues(alpha: 0.12), shape: BoxShape.circle),
              child: Icon(icon, size: 40, color: AppTheme.primary),
            ),
            const SizedBox(height: 16),
            Text(
              message,
              textAlign: TextAlign.center,
              style: const TextStyle(color: AppTheme.textPrimary, fontSize: 15, fontWeight: FontWeight.w600),
            ),
          ],
        ),
      ),
    );
  }
}

/// Wraps a list body so it always supports pull-to-refresh, even when
/// showing the [EmptyState] (an empty ListView so the gesture still works).
class RefreshableList extends StatelessWidget {
  final Future<void> Function() onRefresh;
  final bool isEmpty;
  final String? emptyMessage;
  final IconData emptyIcon;
  final Widget child;

  const RefreshableList({
    super.key,
    required this.onRefresh,
    required this.isEmpty,
    required this.child,
    this.emptyMessage,
    this.emptyIcon = Icons.inbox_outlined,
  });

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      onRefresh: onRefresh,
      child: isEmpty
          ? ListView(
              children: [
                const SizedBox(height: 120),
                EmptyState(message: emptyMessage ?? context.l10n.nothingHere, icon: emptyIcon),
              ],
            )
          : child,
    );
  }
}
