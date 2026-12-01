import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'nawy_colors.dart';
import 'nawy_text.dart';
import 'nawy_tokens.dart';

export 'nawy_colors.dart';
export 'nawy_text.dart';
export 'nawy_tokens.dart';

/// ThemeData built from the DESIGN.md tokens. Material mapping per §2.2.
abstract final class AppTheme {
  static ThemeData light() {
    const c = NawyColors.light;
    final scheme = ColorScheme.light(
      primary: c.brandPrimary,
      onPrimary: c.textOnBrand,
      secondary: c.brandAccent,
      onSecondary: c.textOnAccent,
      surface: c.bgSurface,
      onSurface: c.textPrimary,
      error: c.statusError,
      onError: c.textOnBrand,
      outline: c.borderStrong,
      outlineVariant: c.borderDefault,
      scrim: c.bgScrim,
    );
    final text = NawyText.textTheme(c.textPrimary, c.textSecondary);
    return ThemeData(
      useMaterial3: true,
      colorScheme: scheme,
      fontFamily: NawyText.family,
      textTheme: text,
      scaffoldBackgroundColor: c.bgCanvas,
      extensions: const [NawyColors.light],
      splashFactory: InkRipple.splashFactory,
      // Ink ripple on surfaces = text/primary @ 8% (DESIGN.md §3).
      splashColor: c.textPrimary.withValues(alpha: 0.08),
      highlightColor: c.textPrimary.withValues(alpha: 0.04),
      dividerTheme: DividerThemeData(color: c.borderDefault, thickness: 1, space: 1),
      appBarTheme: AppBarTheme(
        backgroundColor: c.bgSurface,
        foregroundColor: c.textPrimary,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
        toolbarHeight: NawySize.appBar,
        titleTextStyle: NawyText.titleSm.copyWith(color: c.textPrimary),
        systemOverlayStyle: SystemUiOverlayStyle.dark,
      ),
      progressIndicatorTheme: ProgressIndicatorThemeData(color: c.brandPrimary),
      textSelectionTheme: TextSelectionThemeData(
        cursorColor: c.brandPrimary,
        selectionColor: c.brandPrimaryMuted,
        selectionHandleColor: c.brandPrimary,
      ),
      bottomSheetTheme: BottomSheetThemeData(
        backgroundColor: c.bgSurface,
        surfaceTintColor: Colors.transparent,
        modalBarrierColor: c.bgScrim,
        shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(NawyRadius.xxl)),
        ),
      ),
      snackBarTheme: SnackBarThemeData(
        backgroundColor: c.bgInverse,
        contentTextStyle: NawyText.bodyMd.copyWith(color: c.textOnBrand),
        actionTextColor: c.brandAccent,
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(NawyRadius.lg)),
      ),
      dialogTheme: DialogThemeData(
        backgroundColor: c.bgSurface,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(NawyRadius.xl)),
        titleTextStyle: NawyText.titleMd.copyWith(color: c.textPrimary),
        contentTextStyle: NawyText.bodyMd.copyWith(color: c.textSecondary),
      ),
      switchTheme: SwitchThemeData(
        thumbColor: WidgetStatePropertyAll(c.bgSurface),
        trackColor: WidgetStateProperty.resolveWith(
          (s) => s.contains(WidgetState.selected) ? c.brandPrimary : c.borderStrong,
        ),
        trackOutlineColor: const WidgetStatePropertyAll(Colors.transparent),
      ),
      checkboxTheme: CheckboxThemeData(
        fillColor: WidgetStateProperty.resolveWith(
          (s) => s.contains(WidgetState.selected) ? c.brandPrimary : c.bgSurface,
        ),
        side: BorderSide(color: c.borderStrong, width: 1.5),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(NawyRadius.xs)),
      ),
      radioTheme: RadioThemeData(
        fillColor: WidgetStateProperty.resolveWith(
          (s) => s.contains(WidgetState.selected) ? c.brandPrimary : c.borderStrong,
        ),
      ),
    );
  }
}

extension NawyThemeContext on BuildContext {
  /// Semantic colour tokens.
  NawyColors get colors => Theme.of(this).extension<NawyColors>() ?? NawyColors.light;
}
