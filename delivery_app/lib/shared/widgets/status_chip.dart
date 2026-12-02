import 'package:flutter/material.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/i18n/status_labels.dart';
import '../../core/theme/app_theme.dart';

class StatusChip extends StatelessWidget {
  final String status;

  const StatusChip({super.key, required this.status});

  Color _color() => switch (status) {
        'assigned' || 'pending' || 'open' || 'in_progress' || 'waiting_customer' || 'scheduled' => AppTheme.warning,
        'accepted' => AppTheme.primary,
        'picked_up' => const Color(0xFF7C3AED),
        'delivered' || 'on_shift' || 'active' || 'settled' || 'resolved' || 'verified' || 'completed' => AppTheme.success,
        'failed' || 'rejected' || 'expired' || 'suspended' || 'disputed' => AppTheme.danger,
        _ => Colors.grey,
      };

  @override
  Widget build(BuildContext context) {
    final color = _color();
    final label = statusLabel(context.l10n, status);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(
        label,
        style: TextStyle(
          color: color,
          fontSize: 12,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }
}
