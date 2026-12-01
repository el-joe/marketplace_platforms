import 'package:flutter/material.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../theme/app_theme.dart';
import 'test_id.dart';

enum NawyChipType { filter, choice, trending, dropdown }

/// Chip (Figma 5:96). Filter/Trending/Dropdown = pill (radius full, 32h);
/// Choice = radius 8, 36h (sizes/variants). Selected = teal 1.5 border +
/// primary-subtle bg + teal text. Disabled = dashed border (out-of-stock size).
class NawyChip extends StatelessWidget {
  const NawyChip({
    super.key,
    required this.label,
    this.type = NawyChipType.filter,
    this.selected = false,
    this.enabled = true,
    this.onTap,
    this.id,
  });

  final String label;
  final NawyChipType type;
  final bool selected;
  final bool enabled;
  final VoidCallback? onTap;
  final String? id;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final pill = type != NawyChipType.choice;
    final radius = BorderRadius.circular(pill ? NawyRadius.full : NawyRadius.md);
    final fg = !enabled ? c.textDisabled : (selected ? c.textBrand : c.textPrimary);
    final content = Row(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        if (type == NawyChipType.trending) ...[
          Icon(LucideIcons.trendingUp, size: NawySize.iconSm, color: c.iconBrand),
          const SizedBox(width: NawySpace.s6),
        ],
        Text(label, style: NawyText.bodyMdStrong.copyWith(color: fg)),
        if (type == NawyChipType.dropdown) ...[
          const SizedBox(width: NawySpace.s4),
          Icon(LucideIcons.chevronDown, size: NawySize.iconSm, color: fg),
        ],
      ],
    );
    final box = Container(
      height: pill ? 32 : 36,
      padding: const EdgeInsets.symmetric(horizontal: NawySpace.s12),
      decoration: BoxDecoration(
        color: selected ? c.brandPrimarySubtle : c.bgSurface,
        borderRadius: radius,
        border: enabled
            ? Border.all(color: selected ? c.borderSelected : c.borderStrong, width: selected ? 1.5 : 1)
            : null,
      ),
      child: content,
    );
    return TestId(
      id: id,
      child: Semantics(
        button: true,
        selected: selected,
        enabled: enabled,
        child: Material(
          color: Colors.transparent,
          borderRadius: radius,
          child: InkWell(
            borderRadius: radius,
            onTap: enabled ? onTap : null,
            child: enabled
                ? box
                : CustomPaint(painter: _DashedBorder(color: c.borderStrong, radius: pill ? 16 : NawyRadius.md), child: box),
          ),
        ),
      ),
    );
  }
}

class _DashedBorder extends CustomPainter {
  _DashedBorder({required this.color, required this.radius});

  final Color color;
  final double radius;

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1;
    final path = Path()..addRRect(RRect.fromRectAndRadius(Offset.zero & size, Radius.circular(radius)));
    for (final metric in path.computeMetrics()) {
      var d = 0.0;
      while (d < metric.length) {
        canvas.drawPath(metric.extractPath(d, d + 4), paint);
        d += 7;
      }
    }
  }

  @override
  bool shouldRepaint(_DashedBorder old) => old.color != color || old.radius != radius;
}
