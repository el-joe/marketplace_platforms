import 'package:flutter/material.dart';

import '../theme/app_theme.dart';
import 'test_id.dart';

/// Segmented control (Figma 5:221): canvas track, radius 12, 4px padding;
/// selected segment is white, radius 8, elevation/1.
class NawySegmentedControl extends StatelessWidget {
  const NawySegmentedControl({
    super.key,
    required this.labels,
    required this.selectedIndex,
    required this.onChanged,
    this.id,
    this.height = 44,
  });

  final List<String> labels;
  final int selectedIndex;
  final ValueChanged<int> onChanged;

  /// Each segment gets `<id>.<index>`.
  final String? id;
  final double height;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Container(
      height: height,
      padding: const EdgeInsets.all(NawySpace.s4),
      decoration: BoxDecoration(color: c.bgCanvas, borderRadius: BorderRadius.circular(NawyRadius.lg)),
      child: Row(
        children: [
          for (var i = 0; i < labels.length; i++) ...[
            if (i > 0) const SizedBox(width: NawySpace.s4),
            Expanded(
              child: TestId(
                id: id == null ? null : '$id.$i',
                child: Semantics(
                  button: true,
                  selected: i == selectedIndex,
                  inMutuallyExclusiveGroup: true,
                  child: GestureDetector(
                    behavior: HitTestBehavior.opaque,
                    onTap: () => onChanged(i),
                    child: AnimatedContainer(
                      duration: const Duration(milliseconds: 150),
                      alignment: Alignment.center,
                      decoration: BoxDecoration(
                        color: i == selectedIndex ? c.bgSurface : Colors.transparent,
                        borderRadius: BorderRadius.circular(NawyRadius.md),
                        boxShadow: i == selectedIndex ? NawyShadows.e1 : null,
                      ),
                      child: Text(
                        labels[i],
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: NawyText.labelMd.copyWith(color: i == selectedIndex ? c.textPrimary : c.textSecondary),
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

/// Radio dot (Figma 5:238): 20px, off = 1.5 border/strong, on = 6px teal ring.
class NawyRadio extends StatelessWidget {
  const NawyRadio({super.key, required this.selected});

  final bool selected;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return AnimatedContainer(
      duration: const Duration(milliseconds: 120),
      width: 20,
      height: 20,
      decoration: BoxDecoration(
        color: c.bgSurface,
        shape: BoxShape.circle,
        border: Border.all(color: selected ? c.brandPrimary : c.borderStrong, width: selected ? 6 : 1.5),
      ),
    );
  }
}

/// Checkbox (radius 4, teal when on).
class NawyCheckbox extends StatelessWidget {
  const NawyCheckbox({super.key, required this.value, required this.onChanged, this.id});

  final bool value;
  final ValueChanged<bool>? onChanged;
  final String? id;

  @override
  Widget build(BuildContext context) => TestId(
        id: id,
        child: Checkbox(value: value, onChanged: onChanged == null ? null : (v) => onChanged!(v ?? false)),
      );
}

/// Switch (teal track when on).
class NawySwitch extends StatelessWidget {
  const NawySwitch({super.key, required this.value, required this.onChanged, this.id});

  final bool value;
  final ValueChanged<bool>? onChanged;
  final String? id;

  @override
  Widget build(BuildContext context) => TestId(id: id, child: Switch(value: value, onChanged: onChanged));
}
