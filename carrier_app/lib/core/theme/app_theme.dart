import 'package:flutter/material.dart';

/// Dark theme for the Carrier (Shipping Supervisor) portal.
///
/// Colours follow the Nawy design system (docs/design-refactor/04-design-direction.md,
/// 08-mobile-ux-spec.md): brand teal `#06807F` is the primary colour (button
/// fills); its lighter `primary-400` step is used for foreground roles on the
/// dark slate canvas (icons, charts, focus) for contrast. The supervisor
/// identity accent amber `#D97706` is used only as secondary/accent (active tab
/// indicator). The deep-slate canvas matches the supervisor web panel rail.
class AppTheme {
  AppTheme._();

  // Nawy brand (primary-600 / primary-800 / on-brand).
  static const brand = Color(0xFF06807F);
  static const brandDeep = Color(0xFF11535F);
  static const onBrand = Color(0xFFFFFFFF);

  static const background = Color(0xFF1E2433);
  static const surface = Color(0xFF232B3C);
  static const border = Color(0xFF394153);

  /// Brand teal on dark surfaces (Nawy primary-400).
  static const primary = Color(0xFF3FA5A2);

  /// Supervisor identity accent (amber) — secondary/accent use only.
  static const accent = Color(0xFFD97706);

  static const success = Color(0xFF22C55E);
  static const warning = Color(0xFFFBBF24);
  static const danger = Color(0xFFF87171);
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
      onSecondary: const Color(0xFF16181E),
      surface: surface,
      error: danger,
    );

    return ThemeData(
      useMaterial3: true,
      brightness: Brightness.dark,
      colorScheme: colorScheme,
      scaffoldBackgroundColor: background,
      textTheme: const TextTheme(
        bodyLarge: TextStyle(color: textPrimary),
        bodyMedium: TextStyle(color: textPrimary),
        bodySmall: TextStyle(color: textSecondary),
        titleLarge: TextStyle(color: textPrimary),
        titleMedium: TextStyle(color: textPrimary),
        titleSmall: TextStyle(color: textPrimary),
      ),
      appBarTheme: const AppBarTheme(
        backgroundColor: background,
        foregroundColor: textPrimary,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        centerTitle: false,
      ),
      cardTheme: CardThemeData(
        elevation: 0,
        color: surface,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(radiusCard)),
        margin: EdgeInsets.zero,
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
          minimumSize: const Size.fromHeight(50),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(radiusControl)),
          side: const BorderSide(color: border),
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(foregroundColor: primary),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: surface,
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
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(radiusControl),
          borderSide: const BorderSide(color: danger),
        ),
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      ),
      bottomNavigationBarTheme: const BottomNavigationBarThemeData(
        backgroundColor: surface,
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
        backgroundColor: surface,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(radiusCard)),
      ),
      bottomSheetTheme: const BottomSheetThemeData(
        backgroundColor: surface,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(radiusSheet)),
        ),
      ),
      dataTableTheme: const DataTableThemeData(
        headingTextStyle: TextStyle(color: textPrimary, fontWeight: FontWeight.w600),
        dataTextStyle: TextStyle(color: textPrimary),
      ),
      snackBarTheme: const SnackBarThemeData(backgroundColor: Color(0xFF2E3648)),
    );
  }
}
