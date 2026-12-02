import 'package:flutter/material.dart';

import '../../core/i18n/status_labels.dart';
import '../../core/theme/app_theme.dart';
import '../../core/i18n/locale_controller.dart';

/// Color-coded status pill. Covers order, return/warranty-claim, listing,
/// inventory-transfer, payout and classified statuses in one map — statuses
/// are unique enough across these domains that a single switch is safe and
/// keeps the color rules in one auditable place.
class StatusChip extends StatelessWidget {
  final String status;

  const StatusChip({super.key, required this.status});

  ({Color color, String label}) _config(BuildContext context) {
    String label(String value) => statusLabel(context.l10n, value);

    switch (status) {
      // Orders
      case 'placed':
      case 'confirmed':
        return (color: AppTheme.warning, label: label(status));
      case 'processing':
      case 'shipped':
        return (color: AppTheme.primary, label: label(status));
      case 'delivered':
      case 'completed':
      case 'approved':
      case 'received':
      case 'resolved':
      case 'active':
      case 'in_stock':
      case 'paid':
        return (color: AppTheme.success, label: label(status));
      case 'cancelled':
      case 'rejected':
      case 'failed':
      case 'declined':
      case 'expired':
        return (color: AppTheme.error, label: label(status));
      case 'returned':
      case 'refunded':
      case 'return_requested':
        return (color: AppTheme.error, label: label(status));

      // Returns / warranty claims
      case 'pending':
      case 'requested':
      case 'awaiting_pickup':
      case 'in_transit':
      case 'submitted':
      case 'under_review':
      case 'processing_payout':
        return (color: AppTheme.warning, label: label(status));

      // Listings
      case 'draft':
      case 'inactive':
      case 'paused':
        return (color: AppTheme.textSecondary, label: label(status));
      case 'out_of_stock':
        return (color: AppTheme.error, label: label(status));

      // Payouts
      case 'scheduled':
        return (color: AppTheme.primary, label: label(status));

      default:
        return (color: AppTheme.textSecondary, label: label(status));
    }
  }

  @override
  Widget build(BuildContext context) {
    final config = _config(context);
    return Container(
      padding: const EdgeInsetsDirectional.fromSTEB(8, 3, 10, 3),
      decoration: BoxDecoration(
        color: config.color.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: config.color.withValues(alpha: 0.32)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 6,
            height: 6,
            decoration: BoxDecoration(color: config.color, shape: BoxShape.circle),
          ),
          const SizedBox(width: 6),
          Text(
            config.label,
            style: TextStyle(color: config.color, fontSize: 12, fontWeight: FontWeight.w600),
          ),
        ],
      ),
    );
  }
}
