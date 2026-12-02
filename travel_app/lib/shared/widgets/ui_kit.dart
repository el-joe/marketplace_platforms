import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';

/// Presentational building blocks for the Phase 2 screen redesign
/// (Figma page "15a Apps — Partner & Travel"). Stateless/callback-based:
/// no providers and no navigation of their own.

/// Rounded square with a tinted background and a centred icon.
class IconTile extends StatelessWidget {
  const IconTile({super.key, required this.icon, this.color = AppColors.primary, this.size = 40});

  final IconData icon;
  final Color color;
  final double size;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      alignment: Alignment.center,
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.16),
        borderRadius: BorderRadius.circular(size >= 40 ? AppRadius.control : 10),
      ),
      child: Icon(icon, size: size * 0.5, color: color),
    );
  }
}

/// Codes, booking numbers, phone numbers and e-mails stay left-to-right
/// inside Arabic layouts.
class LtrText extends StatelessWidget {
  const LtrText(this.text, {super.key, this.style, this.maxLines, this.overflow, this.textAlign});

  final String text;
  final TextStyle? style;
  final int? maxLines;
  final TextOverflow? overflow;
  final TextAlign? textAlign;

  @override
  Widget build(BuildContext context) {
    return Directionality(
      textDirection: TextDirection.ltr,
      child: Text(text, style: style, maxLines: maxLines, overflow: overflow, textAlign: textAlign),
    );
  }
}

/// Grey placeholder block used by [SkeletonList].
class SkeletonBox extends StatelessWidget {
  const SkeletonBox({super.key, required this.width, required this.height, this.radius = 6});

  final double width;
  final double height;
  final double radius;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: width,
      height: height,
      decoration: BoxDecoration(
        color: AppColors.textSecondary.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(radius),
      ),
    );
  }
}

/// First-load placeholder: rows shaped like the list cards, gently pulsing.
/// Purely visual (replaces a centred spinner).
class SkeletonList extends StatefulWidget {
  const SkeletonList({super.key, this.count = 6});

  final int count;

  @override
  State<SkeletonList> createState() => _SkeletonListState();
}

class _SkeletonListState extends State<SkeletonList> with SingleTickerProviderStateMixin {
  late final AnimationController _controller =
      AnimationController(vsync: this, duration: const Duration(milliseconds: 900))..repeat(reverse: true);

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return FadeTransition(
      opacity: Tween<double>(begin: 0.55, end: 1).animate(_controller),
      child: ListView.separated(
        physics: const NeverScrollableScrollPhysics(),
        padding: const EdgeInsetsDirectional.all(16),
        itemCount: widget.count,
        separatorBuilder: (_, _) => const SizedBox(height: 8),
        itemBuilder: (_, _) => Container(
          height: 84,
          padding: const EdgeInsetsDirectional.symmetric(horizontal: 16),
          decoration: BoxDecoration(color: AppColors.card, borderRadius: BorderRadius.circular(AppRadius.card)),
          child: const Row(
            children: [
              Expanded(
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    SkeletonBox(width: 120, height: 12),
                    SizedBox(height: 8),
                    SkeletonBox(width: 180, height: 10),
                    SizedBox(height: 8),
                    SkeletonBox(width: 90, height: 10),
                  ],
                ),
              ),
              SkeletonBox(width: 72, height: 22, radius: 11),
            ],
          ),
        ),
      ),
    );
  }
}
