import 'dart:async';

import 'package:flutter/widgets.dart';

/// Ticks every second until [endsAt]; [builder] gets the remaining time
/// (never negative). Countdowns run client-side (DESIGN §7).
class CountdownBuilder extends StatefulWidget {
  const CountdownBuilder({super.key, required this.endsAt, required this.builder});

  final DateTime endsAt;
  final Widget Function(BuildContext, Duration remaining) builder;

  /// From `seconds_remaining` at load time.
  static DateTime endsIn(int seconds) => DateTime.now().add(Duration(seconds: seconds));

  @override
  State<CountdownBuilder> createState() => _CountdownBuilderState();
}

class _CountdownBuilderState extends State<CountdownBuilder> {
  Timer? _t;

  Duration get _left {
    final d = widget.endsAt.difference(DateTime.now());
    return d.isNegative ? Duration.zero : d;
  }

  @override
  void initState() {
    super.initState();
    _t = Timer.periodic(const Duration(seconds: 1), (_) {
      if (!mounted) return;
      setState(() {});
      if (_left == Duration.zero) _t?.cancel();
    });
  }

  @override
  void dispose() {
    _t?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => widget.builder(context, _left);
}
