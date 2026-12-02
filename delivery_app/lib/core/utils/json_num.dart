/// Tolerant JSON number parsing: the API sends money/decimal columns either as
/// numbers or as decimal strings (e.g. `"123.0000"` from `decimal:4` casts).
num? asNum(dynamic value) {
  if (value == null) return null;
  if (value is num) return value;
  return num.tryParse(value.toString());
}

int? asInt(dynamic value) => asNum(value)?.toInt();

double? asDouble(dynamic value) => asNum(value)?.toDouble();

/// Parses a typed money amount (Western or Arabic-Indic digits, `.`/`٫`/`,`
/// decimal separator) with at most [maxDecimals] fraction digits — the
/// delivery API validates money inputs as `decimal:0,2`. Whole values come
/// back as `int` so they are sent exactly as typed (`50`, not `50.0`).
num? parseMoneyInput(String? text, {int maxDecimals = 2}) {
  if (text == null) return null;
  const eastern = '٠١٢٣٤٥٦٧٨٩';
  final b = StringBuffer();
  for (final r in text.trim().runes) {
    final ch = String.fromCharCode(r);
    final i = eastern.indexOf(ch);
    b.write(i >= 0 ? '$i' : (ch == '٫' || ch == ',' ? '.' : ch));
  }
  final s = b.toString();
  if (!RegExp('^\\d+(\\.\\d{1,$maxDecimals})?\$').hasMatch(s)) return null;
  final n = num.parse(s);
  return n == n.truncate() ? n.toInt() : n;
}

/// Plain editable text for a money value (`50`, `12.5`) — no grouping/currency.
String moneyInputText(num value) => value == value.truncate() ? value.toInt().toString() : value.toString();
