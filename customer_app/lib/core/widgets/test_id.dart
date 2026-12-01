import 'package:flutter/widgets.dart';

/// Stable test hooks (docs/handoff/P4.md "Test ids").
///
/// Every interactive widget takes an optional `id` such as `login.submit`.
/// [TestId] gives it both a `ValueKey(id)` (widget/integration tests) and a
/// semantics `identifier` (rendered on Flutter web as the
/// `flt-semantics-identifier` attribute for Playwright).
class TestId extends StatelessWidget {
  const TestId({super.key, required this.id, required this.child});

  final String? id;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    final i = id;
    if (i == null) return child;
    return KeyedSubtree(
      key: ValueKey(i),
      child: Semantics(identifier: i, container: true, child: child),
    );
  }
}

/// Parses `#RRGGBB` / `#AARRGGBB` from the API (shipping badge colours).
Color? colorFromHex(String? hex) {
  if (hex == null) return null;
  var h = hex.trim().replaceFirst('#', '');
  if (h.length == 3) h = h.split('').map((c) => '$c$c').join();
  if (h.length == 6) h = 'FF$h';
  if (h.length != 8) return null;
  final v = int.tryParse(h, radix: 16);
  return v == null ? null : Color(v);
}
