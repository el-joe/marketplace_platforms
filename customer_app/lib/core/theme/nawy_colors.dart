import 'package:flutter/material.dart';

/// Semantic colour tokens from docs/DESIGN.md §2.2 (values copied exactly).
///
/// Widgets read these through `context.colors` (see `theme_ext.dart`), never
/// the primitives. Only a Light mode exists in v1.
@immutable
class NawyColors extends ThemeExtension<NawyColors> {
  const NawyColors({
    required this.brandPrimary,
    required this.brandPrimaryPressed,
    required this.brandPrimarySubtle,
    required this.brandPrimaryMuted,
    required this.brandAccent,
    required this.brandAccentPressed,
    required this.brandAccentSubtle,
    required this.bgCanvas,
    required this.bgSurface,
    required this.bgSurfaceAlt,
    required this.bgHeader,
    required this.bgHeaderDeep,
    required this.bgInverse,
    required this.bgSkeleton,
    required this.bgDisabled,
    required this.bgScrim,
    required this.textPrimary,
    required this.textSecondary,
    required this.textTertiary,
    required this.textDisabled,
    required this.textOnBrand,
    required this.textOnAccent,
    required this.textLink,
    required this.textBrand,
    required this.textPositive,
    required this.textNegative,
    required this.borderDefault,
    required this.borderStrong,
    required this.borderSelected,
    required this.borderFocus,
    required this.iconPrimary,
    required this.iconSecondary,
    required this.iconOnBrand,
    required this.iconBrand,
    required this.statusSuccess,
    required this.statusSuccessSubtle,
    required this.statusError,
    required this.statusErrorSubtle,
    required this.statusWarning,
    required this.statusWarningSubtle,
    required this.statusInfo,
    required this.statusInfoSubtle,
    required this.badgeBestseller,
    required this.badgeExpress,
    required this.badgeAd,
    required this.badgeCountdown,
    required this.badgeCountdownSubtle,
  });

  final Color brandPrimary;
  final Color brandPrimaryPressed;
  final Color brandPrimarySubtle;
  final Color brandPrimaryMuted;
  final Color brandAccent;
  final Color brandAccentPressed;
  final Color brandAccentSubtle;
  final Color bgCanvas;
  final Color bgSurface;
  final Color bgSurfaceAlt;
  final Color bgHeader;
  final Color bgHeaderDeep;
  final Color bgInverse;
  final Color bgSkeleton;
  final Color bgDisabled;
  final Color bgScrim;
  final Color textPrimary;
  final Color textSecondary;
  final Color textTertiary;
  final Color textDisabled;
  final Color textOnBrand;
  final Color textOnAccent;
  final Color textLink;
  final Color textBrand;
  final Color textPositive;
  final Color textNegative;
  final Color borderDefault;
  final Color borderStrong;
  final Color borderSelected;
  final Color borderFocus;
  final Color iconPrimary;
  final Color iconSecondary;
  final Color iconOnBrand;
  final Color iconBrand;
  final Color statusSuccess;
  final Color statusSuccessSubtle;
  final Color statusError;
  final Color statusErrorSubtle;
  final Color statusWarning;
  final Color statusWarningSubtle;
  final Color statusInfo;
  final Color statusInfoSubtle;
  final Color badgeBestseller;
  final Color badgeExpress;
  final Color badgeAd;
  final Color badgeCountdown;
  final Color badgeCountdownSubtle;

  /// Light mode (the only mode in v1).
  static const NawyColors light = NawyColors(
    brandPrimary: NawyPalette.teal500,
    brandPrimaryPressed: NawyPalette.teal700,
    brandPrimarySubtle: NawyPalette.teal50,
    brandPrimaryMuted: NawyPalette.teal100,
    brandAccent: NawyPalette.yellow500,
    brandAccentPressed: NawyPalette.yellow600,
    brandAccentSubtle: NawyPalette.yellow50,
    bgCanvas: NawyPalette.neutral50,
    bgSurface: NawyPalette.neutral0,
    bgSurfaceAlt: NawyPalette.neutral25,
    bgHeader: NawyPalette.teal500,
    bgHeaderDeep: NawyPalette.teal700,
    bgInverse: NawyPalette.neutral900,
    bgSkeleton: NawyPalette.neutral100,
    bgDisabled: NawyPalette.neutral50,
    bgScrim: NawyPalette.scrim,
    textPrimary: NawyPalette.neutral900,
    textSecondary: NawyPalette.neutral600,
    textTertiary: NawyPalette.neutral500,
    textDisabled: NawyPalette.neutral400,
    textOnBrand: NawyPalette.neutral0,
    textOnAccent: NawyPalette.neutral900,
    textLink: NawyPalette.blue500,
    textBrand: NawyPalette.teal500,
    textPositive: NawyPalette.green600,
    textNegative: NawyPalette.red500,
    borderDefault: NawyPalette.neutral100,
    borderStrong: NawyPalette.neutral200,
    borderSelected: NawyPalette.teal500,
    borderFocus: NawyPalette.blue500,
    iconPrimary: NawyPalette.neutral900,
    iconSecondary: NawyPalette.neutral500,
    iconOnBrand: NawyPalette.neutral0,
    iconBrand: NawyPalette.teal500,
    statusSuccess: NawyPalette.green600,
    statusSuccessSubtle: NawyPalette.green50,
    statusError: NawyPalette.red500,
    statusErrorSubtle: NawyPalette.red50,
    statusWarning: NawyPalette.orange600,
    statusWarningSubtle: NawyPalette.orange50,
    statusInfo: NawyPalette.blue500,
    statusInfoSubtle: NawyPalette.blue50,
    badgeBestseller: NawyPalette.teal700,
    badgeExpress: NawyPalette.yellow500,
    badgeAd: NawyPalette.neutral50,
    badgeCountdown: NawyPalette.red500,
    badgeCountdownSubtle: NawyPalette.red50,
  );

  @override
  NawyColors copyWith() => this;

  @override
  NawyColors lerp(ThemeExtension<NawyColors>? other, double t) => this;
}

/// Primitive palette (DESIGN.md §2.1). Do not use in widgets; use [NawyColors].
abstract final class NawyPalette {
  static const teal50 = Color(0xFFE6F3F3);
  static const teal100 = Color(0xFFC2E3E2);
  static const teal200 = Color(0xFF8CCAC9);
  static const teal500 = Color(0xFF06807F);
  static const teal600 = Color(0xFF056E6D);
  static const teal700 = Color(0xFF045A59);
  static const teal900 = Color(0xFF023534);
  static const yellow50 = Color(0xFFFFF8E6);
  static const yellow100 = Color(0xFFFEECB8);
  static const yellow500 = Color(0xFFF8B200);
  static const yellow600 = Color(0xFFD69A00);
  static const neutral0 = Color(0xFFFFFFFF);
  static const neutral25 = Color(0xFFF7F7FA);
  static const neutral50 = Color(0xFFF0F2F5);
  static const neutral100 = Color(0xFFE2E5EB);
  static const neutral200 = Color(0xFFC9CDD6);
  static const neutral400 = Color(0xFF9BA0AB);
  static const neutral500 = Color(0xFF6B7080);
  static const neutral600 = Color(0xFF404553);
  static const neutral900 = Color(0xFF0E0E0E);
  static const blue50 = Color(0xFFEBF0FC);
  static const blue500 = Color(0xFF3866DF);
  static const green50 = Color(0xFFE6F0E6);
  static const green600 = Color(0xFF006300);
  static const red50 = Color(0xFFFDECEC);
  static const red500 = Color(0xFFD92D20);
  static const orange50 = Color(0xFFFFF3E6);
  static const orange600 = Color(0xFFB54708);
  static const scrim = Color(0x80000000);

  /// Logo yellow sampled from the brand files (ASSETS.md §1). Logo only.
  static const logoYellow = Color(0xFFFAB82F);
}
