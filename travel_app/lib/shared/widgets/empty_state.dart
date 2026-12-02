import 'package:flutter/material.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';

/// Shown instead of a blank screen whenever a list/detail has no data.
class EmptyState extends StatelessWidget {
  const EmptyState({super.key, required this.message, this.icon = Icons.inbox_outlined});

  final String message;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 48, color: AppColors.textSecondary),
            const SizedBox(height: 12),
            Text(
              message,
              textAlign: TextAlign.center,
              style: const TextStyle(color: AppColors.textSecondary),
            ),
          ],
        ),
      ),
    );
  }
}

/// Pull-to-refresh body that still refreshes while showing [EmptyState].
class RefreshableList extends StatelessWidget {
  const RefreshableList({
    super.key,
    required this.onRefresh,
    required this.isEmpty,
    required this.child,
    this.emptyMessage,
    this.emptyIcon = Icons.inbox_outlined,
  });

  final Future<void> Function() onRefresh;
  final bool isEmpty;
  final String? emptyMessage;
  final IconData emptyIcon;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      onRefresh: onRefresh,
      child: isEmpty
          ? ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              children: [
                const SizedBox(height: 120),
                EmptyState(message: emptyMessage ?? context.l10n.nothingHere, icon: emptyIcon),
              ],
            )
          : child,
    );
  }
}
