import 'package:flutter/material.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/i18n/status_labels.dart';
import '../../core/theme/app_theme.dart';

/// Renders a colored pill for assignment / agent / claim status values.
class StatusChip extends StatelessWidget {
  final String status;

  const StatusChip({super.key, required this.status});

  Color _color() {
    switch (status) {
      // Assignment statuses
      case 'assigned':
        return AppTheme.warning;
      case 'accepted':
        return AppTheme.primary;
      case 'picked_up':
        return const Color(0xFF7C3AED);
      case 'delivered':
        return AppTheme.success;
      case 'failed':
        return AppTheme.danger;

      // Agent statuses
      case 'active':
        return AppTheme.success;
      case 'on_shift':
        return AppTheme.success;
      case 'inactive':
        return AppTheme.textSecondary;
      case 'suspended':
        return AppTheme.danger;

      // Claim statuses
      case 'submitted':
        return AppTheme.warning;
      case 'under_review':
        return AppTheme.primary;
      case 'approved':
        return const Color(0xFF7C3AED);
      case 'compensated':
        return AppTheme.success;
      case 'rejected':
        return AppTheme.danger;

      // Generic / payout / settlement statuses
      case 'pending':
        return AppTheme.warning;
      case 'paid':
      case 'settled':
        return AppTheme.success;
      case 'disputed':
        return AppTheme.danger;
      default:
        return AppTheme.textSecondary;
    }
  }

  @override
  Widget build(BuildContext context) {
    final color = _color();
    final label = statusLabel(context.l10n, status);
    return Container(
      padding: const EdgeInsetsDirectional.fromSTEB(8, 4, 10, 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.16),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 6,
            height: 6,
            decoration: BoxDecoration(color: color, shape: BoxShape.circle),
          ),
          const SizedBox(width: 6),
          Text(
            label,
            style: TextStyle(
              color: color,
              fontSize: 12,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }
}
