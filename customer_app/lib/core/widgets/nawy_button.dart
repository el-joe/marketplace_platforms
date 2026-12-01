import 'package:flutter/material.dart';

import '../theme/app_theme.dart';
import 'test_id.dart';

enum NawyButtonStyle { primary, secondary, ghost, accent }

enum NawyButtonSize { large, medium, small }

/// Button (Figma 5:50). Primary = teal CTA, Secondary = 1.5px teal outline,
/// Ghost = text only, Accent = yellow promo CTA. L52 / M44 / S32; radius 12
/// (L/M) or full (S). Pressed uses the `*-pressed` token; loading swaps the
/// label for a spinner at the same width.
class NawyButton extends StatelessWidget {
  const NawyButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.style = NawyButtonStyle.primary,
    this.size = NawyButtonSize.large,
    this.loading = false,
    this.expand = false,
    this.icon,
    this.id,
  });

  final String label;
  final VoidCallback? onPressed;
  final NawyButtonStyle style;
  final NawyButtonSize size;
  final bool loading;

  /// Full width (sticky bars, forms).
  final bool expand;
  final IconData? icon;
  final String? id;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final enabled = onPressed != null && !loading;
    final height = switch (size) {
      NawyButtonSize.large => NawySize.buttonLg,
      NawyButtonSize.medium => NawySize.buttonMd,
      NawyButtonSize.small => NawySize.buttonSm,
    };
    final textStyle = switch (size) {
      NawyButtonSize.large => NawyText.labelLg,
      NawyButtonSize.medium => NawyText.labelMd,
      NawyButtonSize.small => NawyText.labelSm,
    };
    final padX = switch (size) {
      NawyButtonSize.large => NawySpace.s20,
      NawyButtonSize.medium => NawySpace.s16,
      NawyButtonSize.small => NawySpace.s12,
    };
    final radius = size == NawyButtonSize.small ? NawyRadius.full : NawyRadius.lg;

    final (Color bg, Color bgPressed, Color fg, BorderSide side) = switch (style) {
      NawyButtonStyle.primary => (c.brandPrimary, c.brandPrimaryPressed, c.textOnBrand, BorderSide.none),
      NawyButtonStyle.accent => (c.brandAccent, c.brandAccentPressed, c.textOnAccent, BorderSide.none),
      NawyButtonStyle.secondary => (c.bgSurface, c.brandPrimarySubtle, c.textBrand, BorderSide(color: c.brandPrimary, width: 1.5)),
      NawyButtonStyle.ghost => (Colors.transparent, c.brandPrimarySubtle, c.textBrand, BorderSide.none),
    };

    final buttonStyle = ButtonStyle(
      minimumSize: WidgetStatePropertyAll(Size(expand ? double.infinity : 0, height)),
      fixedSize: WidgetStatePropertyAll(Size.fromHeight(height)),
      padding: WidgetStatePropertyAll(EdgeInsets.symmetric(horizontal: padX)),
      elevation: const WidgetStatePropertyAll(0),
      shadowColor: const WidgetStatePropertyAll(Colors.transparent),
      surfaceTintColor: const WidgetStatePropertyAll(Colors.transparent),
      overlayColor: const WidgetStatePropertyAll(Colors.transparent),
      tapTargetSize: MaterialTapTargetSize.padded,
      shape: WidgetStatePropertyAll(RoundedRectangleBorder(borderRadius: BorderRadius.circular(radius))),
      side: WidgetStateProperty.resolveWith((s) {
        if (style == NawyButtonStyle.secondary && s.contains(WidgetState.disabled) && !loading) {
          return BorderSide(color: c.borderStrong, width: 1.5);
        }
        return side;
      }),
      backgroundColor: WidgetStateProperty.resolveWith((s) {
        if (s.contains(WidgetState.disabled)) {
          if (loading) return bg;
          return style == NawyButtonStyle.ghost ? Colors.transparent : c.bgDisabled;
        }
        if (s.contains(WidgetState.pressed)) return bgPressed;
        return bg;
      }),
      foregroundColor: WidgetStateProperty.resolveWith(
        (s) => s.contains(WidgetState.disabled) && !loading ? c.textDisabled : fg,
      ),
      textStyle: WidgetStatePropertyAll(textStyle),
    );

    final child = loading
        ? SizedBox.square(
            dimension: height * 0.42,
            child: CircularProgressIndicator(strokeWidth: 2, color: fg),
          )
        : Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (icon != null) ...[Icon(icon, size: NawySize.iconMd), const SizedBox(width: NawySpace.s8)],
              Flexible(child: Text(label, maxLines: 1, overflow: TextOverflow.ellipsis)),
            ],
          );

    return TestId(
      id: id,
      child: Semantics(
        label: loading ? label : null,
        child: ElevatedButton(onPressed: enabled ? onPressed : null, style: buttonStyle, child: child),
      ),
    );
  }
}

/// Round icon button (e.g. the 40px close/back circle on auth screens).
class NawyIconButton extends StatelessWidget {
  const NawyIconButton({
    super.key,
    required this.icon,
    required this.onPressed,
    required this.tooltip,
    this.size = 40,
    this.iconSize = NawySize.iconMd,
    this.background,
    this.foreground,
    this.id,
  });

  final IconData icon;
  final VoidCallback? onPressed;
  final String tooltip;
  final double size;
  final double iconSize;
  final Color? background;
  final Color? foreground;
  final String? id;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return TestId(
      id: id,
      child: Tooltip(
        message: tooltip,
        excludeFromSemantics: true,
        child: Semantics(
          button: true,
          label: tooltip,
          child: SizedBox.square(
            // Keep a 44px hit area around smaller circles.
            dimension: size < NawySize.touch ? NawySize.touch : size,
            child: Center(
              child: Material(
                color: background ?? c.bgSurfaceAlt,
                shape: const CircleBorder(),
                clipBehavior: Clip.antiAlias,
                child: InkWell(
                  onTap: onPressed,
                  child: SizedBox.square(
                    dimension: size,
                    child: Icon(icon, size: iconSize, color: foreground ?? c.iconPrimary),
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
