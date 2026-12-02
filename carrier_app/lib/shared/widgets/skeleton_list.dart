import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';

/// Static skeleton rows shaped like the final list cards (first-load state).
class SkeletonList extends StatelessWidget {
  final int count;
  final EdgeInsetsGeometry padding;

  const SkeletonList({super.key, this.count = 5, this.padding = const EdgeInsetsDirectional.fromSTEB(16, 0, 16, 16)});

  @override
  Widget build(BuildContext context) {
    Widget bar(double widthFactor) => FractionallySizedBox(
          alignment: AlignmentDirectional.centerStart,
          widthFactor: widthFactor,
          child: Container(
            height: 12,
            decoration: BoxDecoration(color: AppTheme.border, borderRadius: BorderRadius.circular(6)),
          ),
        );
    return ListView.separated(
      padding: padding,
      physics: const NeverScrollableScrollPhysics(),
      itemCount: count,
      separatorBuilder: (_, _) => const SizedBox(height: 12),
      itemBuilder: (_, _) => Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: AppTheme.surface,
          borderRadius: BorderRadius.circular(AppTheme.radiusCard),
          border: Border.all(color: AppTheme.border),
        ),
        child: Row(
          children: [
            Container(
              width: 40,
              height: 40,
              decoration: const BoxDecoration(color: AppTheme.border, shape: BoxShape.circle),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [bar(0.5), const SizedBox(height: 10), bar(0.8)],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
