import 'package:flutter/material.dart';

import '../../core/i18n/locale_controller.dart';
import '../../core/i18n/status_labels.dart';

/// Horizontal "All / status..." choice chips above a list.
class StatusFilterBar extends StatelessWidget {
  const StatusFilterBar({super.key, required this.statuses, required this.selected, required this.onSelected});

  final List<String> statuses;
  final String? selected;
  final ValueChanged<String?> onSelected;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return SizedBox(
      height: 52,
      child: ListView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsetsDirectional.fromSTEB(16, 8, 16, 4),
        children: [
          for (final s in <String?>[null, ...statuses])
            Padding(
              padding: const EdgeInsetsDirectional.only(end: 8),
              child: ChoiceChip(
                label: Text(s == null ? l10n.filterAll : statusLabel(l10n, s)),
                selected: selected == s,
                onSelected: (_) => onSelected(s),
              ),
            ),
        ],
      ),
    );
  }
}
