import 'package:flutter/material.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/i18n/status_labels.dart';
import '../../core/theme/app_theme.dart';

enum StatusChipType { booking, package, campaign, inquiry, bankAccount, agency }

class StatusChip extends StatelessWidget {
  const StatusChip({super.key, required this.status, this.type = StatusChipType.booking});

  final String status;
  final StatusChipType type;

  static const Map<String, Color> _booking = {
    'pending_documents': AppColors.warning,
    'confirmed': AppColors.primary,
    'completed': AppColors.success,
    'cancelled': AppColors.error,
    'no_show': AppColors.textSecondary,
  };

  static const Map<String, Color> _package = {
    'draft': AppColors.textSecondary,
    'pending_review': AppColors.warning,
    'active': AppColors.success,
    'inactive': AppColors.error,
    'rejected': AppColors.error,
    'expired': AppColors.textSecondary,
    'sold_out': Colors.orange,
    'withdrawn': AppColors.textSecondary,
  };

  static const Map<String, Color> _campaign = {
    'draft': AppColors.textSecondary,
    'pending_admin': AppColors.warning,
    'active': AppColors.success,
    'auto_approved': AppColors.success,
    'paused': Colors.orange,
    'completed': AppColors.accent,
    'rejected': AppColors.error,
  };

  static const Map<String, Color> _inquiry = {
    'new': AppColors.primary,
    'contacted': AppColors.warning,
    'converted': AppColors.success,
    'closed': AppColors.textSecondary,
  };

  static const Map<String, Color> _bankAccount = {
    'pending': AppColors.warning,
    'verified': AppColors.success,
    'rejected': AppColors.error,
  };

  static const Map<String, Color> _agency = {
    'pending': AppColors.warning,
    'active': AppColors.success,
    'suspended': AppColors.error,
  };

  Color get _color {
    final map = switch (type) {
      StatusChipType.booking => _booking,
      StatusChipType.package => _package,
      StatusChipType.campaign => _campaign,
      StatusChipType.inquiry => _inquiry,
      StatusChipType.bankAccount => _bankAccount,
      StatusChipType.agency => _agency,
    };
    return map[status] ?? AppColors.textSecondary;
  }

  @override
  Widget build(BuildContext context) {
    final color = _color;
    return Container(
      padding: const EdgeInsetsDirectional.fromSTEB(8, 3, 10, 3),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: color.withValues(alpha: 0.32)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(width: 6, height: 6, decoration: BoxDecoration(color: color, shape: BoxShape.circle)),
          const SizedBox(width: 6),
          Text(
            statusLabel(context.l10n, status),
            style: TextStyle(color: color, fontSize: 12, fontWeight: FontWeight.w600),
          ),
        ],
      ),
    );
  }
}
