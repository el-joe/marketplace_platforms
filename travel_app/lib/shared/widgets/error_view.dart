import 'package:flutter/material.dart';

import '../../core/api/api_exception.dart';
import '../../core/i18n/locale_controller.dart';
import '../../core/theme/app_theme.dart';

/// Error with a retry button; scrollable so pull-to-refresh still works.
class ErrorView extends StatelessWidget {
  const ErrorView({super.key, required this.error, this.onRetry});

  final Object error;
  final Future<void> Function()? onRetry;

  @override
  Widget build(BuildContext context) {
    final body = ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      children: [
        const SizedBox(height: 120),
        Padding(
          padding: const EdgeInsetsDirectional.all(24),
          child: Column(
            children: [
              Container(
                width: 88,
                height: 88,
                decoration: BoxDecoration(color: AppColors.error.withValues(alpha: 0.14), shape: BoxShape.circle),
                child: const Icon(Icons.error_outline, size: 40, color: AppColors.error),
              ),
              const SizedBox(height: 16),
              Text(
                errorMessage(error),
                textAlign: TextAlign.center,
                style: const TextStyle(color: AppColors.textPrimary, fontSize: 15, fontWeight: FontWeight.w600),
              ),
              if (onRetry != null) ...[
                const SizedBox(height: 16),
                OutlinedButton.icon(
                  onPressed: onRetry,
                  style: OutlinedButton.styleFrom(minimumSize: const Size(140, 44)),
                  icon: const Icon(Icons.refresh, size: 18),
                  label: Text(context.l10n.retry),
                ),
              ],
            ],
          ),
        ),
      ],
    );
    return onRetry == null ? body : RefreshIndicator(onRefresh: onRetry!, child: body);
  }
}
