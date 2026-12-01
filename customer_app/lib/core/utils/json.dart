/// Lenient JSON readers. The API mixes numbers and decimal strings
/// (travel `price: "520000.0000"`), int/bool flags (`0|1`) and absent keys
/// (P1 fields not deployed yet), so models never cast directly.
num? asNum(Object? v) {
  if (v is num) return v;
  if (v is String) return num.tryParse(v.replaceAll(',', '').trim());
  return null;
}

double? asDouble(Object? v) => asNum(v)?.toDouble();

int? asInt(Object? v) => asNum(v)?.toInt();

bool asBool(Object? v, [bool fallback = false]) {
  if (v is bool) return v;
  if (v is num) return v != 0;
  if (v is String) {
    final s = v.toLowerCase();
    if (s == 'true' || s == '1') return true;
    if (s == 'false' || s == '0') return false;
  }
  return fallback;
}

/// Like [asBool] but keeps "unknown" as null (e.g. `in_stock` before the P1 deploy).
bool? asBoolOrNull(Object? v) => v == null ? null : asBool(v);

String? asString(Object? v) {
  if (v == null) return null;
  final s = v.toString();
  return s.isEmpty ? null : s;
}

Map<String, dynamic>? asMap(Object? v) => v is Map ? v.cast<String, dynamic>() : null;

List<Map<String, dynamic>> asMapList(Object? v) =>
    v is List ? v.whereType<Map>().map((e) => e.cast<String, dynamic>()).toList() : const [];
