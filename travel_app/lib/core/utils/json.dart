/// Tolerant JSON readers. The travel API sends money as numbers or numeric
/// strings (`"6450.0000"`), ids as UUID strings, and empty maps as `[]`.
num? asNum(Object? v) {
  if (v is num) return v;
  if (v is String) return num.tryParse(v.trim());
  return null;
}

int asInt(Object? v) => asNum(v)?.toInt() ?? 0;

/// `{}` for null / `[]` / anything that is not a map.
Map<String, dynamic> asMap(Object? v) => v is Map ? Map<String, dynamic>.from(v) : <String, dynamic>{};

/// List of maps; non-map entries are dropped. `{}` (non-list) → empty.
List<Map<String, dynamic>> asMapList(Object? v) =>
    v is List ? v.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList() : const [];

String? asStr(Object? v) => v == null ? null : '$v';
