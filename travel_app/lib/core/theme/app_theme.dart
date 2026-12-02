import 'package:flutter/material.dart';

/// Colours follow the Nawy design system (docs/design-refactor/04-design-direction.md,
/// 08-mobile-ux-spec.md): brand teal `#06807F` is the primary colour (button
/// fills); its lighter `primary-400` step is used for foreground roles on the
/// dark canvas (icons, focus, status) for contrast. The travel-agency identity
/// accent ocean `#0369A1` is used only as secondary/accent; on dark surfaces its
/// lighter step `#38BDF8` keeps contrast.
class AppColors {
  AppColors._();

  // Nawy brand (primary-600 / primary-800 / on-brand).
  static const brand = Color(0xFF06807F);
  static const brandDeep = Color(0xFF11535F);
  static const onBrand = Color(0xFFFFFFFF);

  /// Travel identity ocean (web panel accent).
  static const ocean = Color(0xFF0369A1);

  static const background = Color(0xFF0F1724);
  static const card = Color(0xFF1A2535);

  /// Brand teal on dark surfaces (Nawy primary-400).
  static const primary = Color(0xFF3FA5A2);

  /// Travel identity accent (ocean, dark-surface step) — secondary/accent use only.
  static const accent = Color(0xFF38BDF8);

  static const success = Color(0xFF22C55E);
  static const warning = Color(0xFFF59E0B);
  static const error = Color(0xFFF87171);
  static const textPrimary = Color(0xFFE2E8F0);
  static const textSecondary = Color(0xFF94A3B8);
}

/// Nawy radius scale (customer_app NawyRadius): controls lg 12, cards xl 16, sheets xxl 24.
class AppRadius {
  AppRadius._();

  static const control = 12.0;
  static const card = 16.0;
  static const sheet = 24.0;
}

class AppTheme {
  AppTheme._();

  static ThemeData get dark {
    final base = ThemeData.dark(useMaterial3: true);
    return base.copyWith(
      scaffoldBackgroundColor: AppColors.background,
      colorScheme: base.colorScheme.copyWith(
        surface: AppColors.background,
        primary: AppColors.primary,
        onPrimary: const Color(0xFF082A30),
        secondary: AppColors.accent,
        onSecondary: const Color(0xFF082A30),
        error: AppColors.error,
      ),
      appBarTheme: const AppBarTheme(
        backgroundColor: AppColors.background,
        foregroundColor: AppColors.textPrimary,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
      ),
      cardTheme: const CardThemeData(
        color: AppColors.card,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.all(Radius.circular(AppRadius.card))),
      ),
      bottomNavigationBarTheme: const BottomNavigationBarThemeData(
        backgroundColor: AppColors.card,
        selectedItemColor: AppColors.accent,
        unselectedItemColor: AppColors.textSecondary,
        type: BottomNavigationBarType.fixed,
      ),
      textTheme: base.textTheme.apply(
        bodyColor: AppColors.textPrimary,
        displayColor: AppColors.textPrimary,
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: AppColors.card,
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(AppRadius.control),
          borderSide: BorderSide.none,
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(AppRadius.control),
          borderSide: const BorderSide(color: AppColors.primary, width: 1.5),
        ),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: AppColors.brand,
          foregroundColor: AppColors.onBrand,
          padding: const EdgeInsets.symmetric(vertical: 14),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(AppRadius.control)),
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(foregroundColor: AppColors.primary),
      ),
      progressIndicatorTheme: const ProgressIndicatorThemeData(color: AppColors.primary),
      textSelectionTheme: TextSelectionThemeData(
        cursorColor: AppColors.primary,
        selectionColor: AppColors.primary.withValues(alpha: 0.32),
        selectionHandleColor: AppColors.primary,
      ),
      bottomSheetTheme: const BottomSheetThemeData(
        backgroundColor: AppColors.card,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(AppRadius.sheet)),
        ),
      ),
    );
  }
}
