/// A translated pair `{ar, en}` (API_CONTRACT §0.5).
///
/// The API sends either a `T` object (`"name": {"ar": ..., "en": ...}`), flat
/// pairs (`name_en` / `name_ar`), or a single server-localized string. Either
/// side may be null; [resolve] falls back to the other language.
class Translated {
  const Translated({this.ar, this.en});

  /// Same text for both languages (single-string payloads).
  const Translated.same(String text)
      : ar = text,
        en = text;

  static const empty = Translated();

  final String? ar;
  final String? en;

  bool get isEmpty => _blank(ar) && _blank(en);
  bool get isNotEmpty => !isEmpty;

  /// Text for [lang] (`ar` | `en`), falling back to the other side, then ''.
  String resolve(String lang) {
    final primary = lang == 'ar' ? ar : en;
    final secondary = lang == 'ar' ? en : ar;
    if (!_blank(primary)) return primary!;
    if (!_blank(secondary)) return secondary!;
    return '';
  }

  /// Parses a raw value: a `{ar, en}` map, a string, or null.
  static Translated parse(Object? value) {
    if (value is Map) {
      return Translated(ar: _str(value['ar']), en: _str(value['en']));
    }
    if (value is String) return Translated.same(value);
    if (value is num) return Translated.same(value.toString());
    return empty;
  }

  /// Reads [key] from [json] in any of the API's shapes:
  /// `key: {ar,en}` → `key_en`/`key_ar` → `key: "string"`.
  static Translated field(Map<String, dynamic> json, String key) {
    final direct = json[key];
    if (direct is Map) {
      final t = parse(direct);
      if (t.isNotEmpty) return t;
    }
    final en = _str(json['${key}_en']);
    final ar = _str(json['${key}_ar']);
    if (en != null || ar != null) return Translated(ar: ar, en: en);
    return parse(direct);
  }

  /// First non-empty of several keys, e.g. `firstOf(json, ['name', 'product_name'])`.
  static Translated firstOf(Map<String, dynamic> json, List<String> keys) {
    for (final k in keys) {
      final t = field(json, k);
      if (t.isNotEmpty) return t;
    }
    return empty;
  }

  static String? _str(Object? v) => v is String ? v : v?.toString();
  static bool _blank(String? s) => s == null || s.trim().isEmpty;

  @override
  bool operator ==(Object other) => other is Translated && other.ar == ar && other.en == en;

  @override
  int get hashCode => Object.hash(ar, en);

  @override
  String toString() => 'Translated(en: $en, ar: $ar)';
}
