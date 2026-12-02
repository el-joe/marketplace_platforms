import 'package:flutter/material.dart';

/// Fixed dark theme for the Partner monitoring app.
///
/// Colours follow the Nawy design system (docs/design-refactor/04-design-direction.md,
/// 08-mobile-ux-spec.md): brand teal `#06807F` is the primary colour, the
/// partner (vendor) identity accent is also teal. The dark canvas is kept on
/// purpose (monitoring app); on dark surfaces brand teal is used as a fill
/// (buttons) and its lighter `primary-400` step is used for foreground roles
/// (icons, chart bars, focus rings) so it keeps WCAG contrast on navy.
class AppTheme {
  AppTheme._();

  // Nawy brand (primary-600 / primary-800 / on-brand).
  static const brand = Color(0xFF06807F);
  static const brandDeep = Color(0xFF11535F);
  static const onBrand = Color(0xFFFFFFFF);

  static const background = Color(0xFF1A1F2E);
  static const card = Color(0xFF222840);
  static const border = Color(0xFF333A55);

  /// Brand teal on dark surfaces (Nawy primary-400).
  static const primary = Color(0xFF3FA5A2);

  /// Partner identity accent (teal) used for the active tab indicator only.
  static const accent = primary;

  static const success = Color(0xFF22C55E);
  static const warning = Color(0xFFF59E0B);
  /// Rating stars: brand yellow (they were amber before the teal re-theme).
  static const rating = Color(0xFFF8B200);
  static const error = Color(0xFFF87171);
  static const textPrimary = Color(0xFFE2E8F0);
  static const textSecondary = Color(0xFF94A3B8);

  // Nawy radius scale (customer_app NawyRadius): controls lg 12, cards xl 16, sheets xxl 24.
  static const radiusControl = 12.0;
  static const radiusCard = 16.0;
  static const radiusSheet = 24.0;

  static ThemeData dark() {
    final colorScheme = ColorScheme.fromSeed(
      seedColor: brand,
      brightness: Brightness.dark,
      primary: primary,
      onPrimary: const Color(0xFF082A30),
      secondary: accent,
      surface: card,
      error: error,
    );

    return ThemeData(
      useMaterial3: true,
      brightness: Brightness.dark,
      colorScheme: colorScheme,
      scaffoldBackgroundColor: background,
      fontFamily: 'Roboto',
      appBarTheme: const AppBarTheme(
        backgroundColor: background,
        foregroundColor: textPrimary,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        centerTitle: false,
        titleTextStyle: TextStyle(color: textPrimary, fontSize: 18, fontWeight: FontWeight.w600, letterSpacing: 0),
        iconTheme: IconThemeData(color: textPrimary),
      ),
      cardTheme: CardThemeData(
        elevation: 0,
        color: card,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(radiusCard)),
        margin: EdgeInsets.zero,
      ),
      textTheme: const TextTheme(
        bodyLarge: TextStyle(color: textPrimary),
        bodyMedium: TextStyle(color: textPrimary),
        bodySmall: TextStyle(color: textSecondary),
        titleMedium: TextStyle(color: textPrimary, fontWeight: FontWeight.w600),
        titleLarge: TextStyle(color: textPrimary, fontWeight: FontWeight.w700),
        headlineSmall: TextStyle(color: textPrimary, fontWeight: FontWeight.w700),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: brand,
          foregroundColor: onBrand,
          minimumSize: const Size.fromHeight(50),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(radiusControl)),
          elevation: 0,
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: textPrimary,
          side: const BorderSide(color: border),
          minimumSize: const Size.fromHeight(50),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(radiusControl)),
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(foregroundColor: primary),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: card,
        hintStyle: const TextStyle(color: textSecondary),
        labelStyle: const TextStyle(color: textSecondary),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(radiusControl),
          borderSide: const BorderSide(color: border),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(radiusControl),
          borderSide: const BorderSide(color: border),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(radiusControl),
          borderSide: const BorderSide(color: primary, width: 1.5),
        ),
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      ),
      bottomNavigationBarTheme: const BottomNavigationBarThemeData(
        backgroundColor: card,
        selectedItemColor: accent,
        unselectedItemColor: textSecondary,
        type: BottomNavigationBarType.fixed,
      ),
      dividerTheme: const DividerThemeData(color: border),
      progressIndicatorTheme: const ProgressIndicatorThemeData(color: primary),
      textSelectionTheme: TextSelectionThemeData(
        cursorColor: primary,
        selectionColor: primary.withValues(alpha: 0.32),
        selectionHandleColor: primary,
      ),
      dialogTheme: DialogThemeData(
        backgroundColor: card,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(radiusCard)),
      ),
      bottomSheetTheme: const BottomSheetThemeData(
        backgroundColor: card,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(radiusSheet)),
        ),
      ),
    );
  }
}
