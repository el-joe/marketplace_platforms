import 'translated.dart';

/// Keeps the reference brand out of server-driven copy (PLAN §1, §5 G9).
///
/// Admin content still carries it in places (e.g. a home `promo_tiles` AR
/// title "نوّنها ..."; `express_badge.label` = "Noon Express", which the app
/// never parses at all). Page-builder titles/labels pass through [clean]; a
/// side that contains the name is dropped, so the other language (or
/// nothing) is shown instead.
abstract final class BrandGuard {
  // Whole word "noon" (any case), or an Arabic word starting with نون / نوّن /
  // نونّ (diacritics allowed). Does not match words that merely contain the
  // letters (قانون "law", فنون "arts").
  static final RegExp _pattern = RegExp(
    r'(^|[^A-Za-z])noon([^A-Za-z]|$)|(^|[\s؀-؅"«(])نو[ً-ْ]*ن',
    caseSensitive: false,
  );

  static bool isLeak(String? text) => text != null && _pattern.hasMatch(text);

  static String? cleanString(String? text) => isLeak(text) ? null : text;

  static Translated clean(Translated t) {
    final ar = isLeak(t.ar) ? null : t.ar;
    final en = isLeak(t.en) ? null : t.en;
    if (ar == t.ar && en == t.en) return t;
    return Translated(ar: ar, en: en);
  }
}
