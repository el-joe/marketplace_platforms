import 'package:flutter/material.dart';

/// Type ramp (DESIGN.md §2.3). Cairo for both languages; letter-spacing 0;
/// `height = lineHeight / fontSize`. Colours are applied by the widget
/// (`NawyText.bodyMd.copyWith(color: context.colors.textSecondary)`).
abstract final class NawyText {
  static const String family = 'Cairo';

  static const display = TextStyle(fontFamily: family, fontSize: 28, height: 36 / 28, fontWeight: FontWeight.w800, letterSpacing: 0);
  static const titleLg = TextStyle(fontFamily: family, fontSize: 22, height: 30 / 22, fontWeight: FontWeight.w700, letterSpacing: 0);
  static const titleMd = TextStyle(fontFamily: family, fontSize: 18, height: 26 / 18, fontWeight: FontWeight.w700, letterSpacing: 0);
  static const titleSm = TextStyle(fontFamily: family, fontSize: 16, height: 24 / 16, fontWeight: FontWeight.w600, letterSpacing: 0);
  static const bodyLg = TextStyle(fontFamily: family, fontSize: 16, height: 24 / 16, fontWeight: FontWeight.w400, letterSpacing: 0);
  static const bodyMd = TextStyle(fontFamily: family, fontSize: 14, height: 20 / 14, fontWeight: FontWeight.w400, letterSpacing: 0);
  static const bodyMdStrong = TextStyle(fontFamily: family, fontSize: 14, height: 20 / 14, fontWeight: FontWeight.w600, letterSpacing: 0);
  static const bodySm = TextStyle(fontFamily: family, fontSize: 12, height: 16 / 12, fontWeight: FontWeight.w400, letterSpacing: 0);
  static const bodySmStrong = TextStyle(fontFamily: family, fontSize: 12, height: 16 / 12, fontWeight: FontWeight.w600, letterSpacing: 0);
  static const labelLg = TextStyle(fontFamily: family, fontSize: 16, height: 24 / 16, fontWeight: FontWeight.w700, letterSpacing: 0);
  static const labelMd = TextStyle(fontFamily: family, fontSize: 14, height: 20 / 14, fontWeight: FontWeight.w600, letterSpacing: 0);
  static const labelSm = TextStyle(fontFamily: family, fontSize: 12, height: 16 / 12, fontWeight: FontWeight.w600, letterSpacing: 0);
  static const caption = TextStyle(fontFamily: family, fontSize: 11, height: 14 / 11, fontWeight: FontWeight.w500, letterSpacing: 0);
  static const micro = TextStyle(fontFamily: family, fontSize: 10, height: 12 / 10, fontWeight: FontWeight.w700, letterSpacing: 0);
  static const priceLg = TextStyle(fontFamily: family, fontSize: 22, height: 28 / 22, fontWeight: FontWeight.w800, letterSpacing: 0, fontFeatures: [FontFeature.tabularFigures()]);
  static const priceMd = TextStyle(fontFamily: family, fontSize: 16, height: 22 / 16, fontWeight: FontWeight.w700, letterSpacing: 0, fontFeatures: [FontFeature.tabularFigures()]);
  static const priceSm = TextStyle(fontFamily: family, fontSize: 14, height: 20 / 14, fontWeight: FontWeight.w700, letterSpacing: 0, fontFeatures: [FontFeature.tabularFigures()]);
  static const dealTitle = TextStyle(fontFamily: family, fontSize: 18, height: 22 / 18, fontWeight: FontWeight.w800, letterSpacing: 0);

  /// Material text theme mapping so stock widgets pick up Cairo + the ramp.
  static TextTheme textTheme(Color primary, Color secondary) => TextTheme(
        displayLarge: display.copyWith(color: primary),
        displayMedium: display.copyWith(color: primary),
        displaySmall: display.copyWith(color: primary),
        headlineLarge: titleLg.copyWith(color: primary),
        headlineMedium: titleLg.copyWith(color: primary),
        headlineSmall: titleLg.copyWith(color: primary),
        titleLarge: titleLg.copyWith(color: primary),
        titleMedium: titleMd.copyWith(color: primary),
        titleSmall: titleSm.copyWith(color: primary),
        bodyLarge: bodyLg.copyWith(color: primary),
        bodyMedium: bodyMd.copyWith(color: primary),
        bodySmall: bodySm.copyWith(color: secondary),
        labelLarge: labelLg.copyWith(color: primary),
        labelMedium: labelMd.copyWith(color: primary),
        labelSmall: labelSm.copyWith(color: primary),
      );
}
