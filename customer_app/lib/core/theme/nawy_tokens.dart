import 'package:flutter/material.dart';

/// Spacing (DESIGN.md §2.4, 4-pt grid).
abstract final class NawySpace {
  static const double s0 = 0;
  static const double s2 = 2;
  static const double s4 = 4;
  static const double s6 = 6;
  static const double s8 = 8;
  static const double s12 = 12;
  static const double s16 = 16;
  static const double s20 = 20;
  static const double s24 = 24;
  static const double s32 = 32;
  static const double s40 = 40;
  static const double s48 = 48;
  static const double s64 = 64;

  /// Screen side padding.
  static const double gutter = 16;

  /// Gap between cards, both axes.
  static const double gridGap = 8;

  /// Between blocks on secondary screens (home uses 16).
  static const double sectionGap = 24;
}

/// Radius (DESIGN.md §2.5).
abstract final class NawyRadius {
  static const double none = 0;
  static const double xs = 4;
  static const double sm = 6;
  static const double md = 8;
  static const double lg = 12;
  static const double xl = 16;
  static const double xxl = 24;
  static const double full = 999;
}

/// Sizes (DESIGN.md §2.6).
abstract final class NawySize {
  static const double iconSm = 16;
  static const double iconMd = 20;
  static const double iconLg = 24;
  static const double touch = 44;
  static const double buttonSm = 32;
  static const double buttonMd = 44;
  static const double buttonLg = 52;
  static const double search = 44;
  static const double input = 48;
  static const double appBar = 56;

  /// 60 items + 4 (plus the bottom safe area).
  static const double tabBar = 64;
}

/// Elevation effect styles (DESIGN.md §2.7). Cards on the canvas have no shadow.
abstract final class NawyShadows {
  static const e1 = [BoxShadow(offset: Offset(0, 1), blurRadius: 3, color: Color(0x14000000))];
  static const e2 = [BoxShadow(offset: Offset(0, 2), blurRadius: 8, color: Color(0x1A000000))];
  static const e3 = [BoxShadow(offset: Offset(0, -4), blurRadius: 16, color: Color(0x1F000000))];
  static const e4 = [BoxShadow(offset: Offset(0, 6), blurRadius: 20, color: Color(0x2E000000))];
}
