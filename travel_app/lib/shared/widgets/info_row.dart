import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';

/// `label ........ value` row used in detail cards.
class InfoRow extends StatelessWidget {
  const InfoRow({super.key, required this.label, required this.value, this.valueColor, this.ltrValue = false});

  final String label;
  final String? value;
  final Color? valueColor;

  /// Keep the value left-to-right in Arabic (phone numbers, e-mails, codes).
  final bool ltrValue;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsetsDirectional.symmetric(vertical: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(child: Text(label, style: const TextStyle(color: AppColors.textSecondary))),
          const SizedBox(width: 12),
          Flexible(
            child: Text(
              (value == null || value!.isEmpty) ? '-' : value!,
              textAlign: TextAlign.end,
              textDirection: ltrValue ? TextDirection.ltr : null,
              style: TextStyle(fontWeight: FontWeight.w600, color: valueColor),
            ),
          ),
        ],
      ),
    );
  }
}

class SectionTitle extends StatelessWidget {
  const SectionTitle(this.title, {super.key, this.trailing});

  final String title;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsetsDirectional.only(top: 16, bottom: 8),
      child: Row(
        children: [
          Expanded(child: Text(title, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 16))),
          ?trailing,
        ],
      ),
    );
  }
}
