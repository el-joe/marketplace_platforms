import 'order_models.dart';

/// A step of the tracking timeline (Figma 9:567 Done · Current · Upcoming).
class TimelineStep {
  const TimelineStep({required this.status, required this.done, this.current = false, this.at, this.location, this.expected});
  final String status;
  final bool done;
  final bool current;
  final DateTime? at;
  final String? location;

  /// Expected date for the final, not-yet-done step.
  final DateTime? expected;
}

const _flow = ['placed', 'confirmed', 'shipped', 'out_for_delivery', 'delivered'];

int _rank(String s) => switch (s) {
      'placed' || 'pending_payment' || 'pending' => 0,
      'confirmed' || 'accepted' || 'processing' || 'packed' || 'ready_to_ship' || 'assigned' => 1,
      'shipped' || 'picked_up' || 'in_transit' || 'partially_shipped' => 2,
      'out_for_delivery' => 3,
      'delivered' || 'completed' || 'partially_delivered' => 4,
      _ => -1,
    };

/// The fixed 5-step flow, marked done up to the sub-order's status, with dates
/// from the server timeline when it has a matching event. A cancelled
/// sub-order shows the steps reached, then "cancelled".
List<TimelineStep> buildTimeline(SubOrder s, {DateTime? placedAt}) {
  DateTime? eventAt(int rank) {
    final matches = [for (final e in s.events) if (_rank(e.status) == rank && e.at != null) e]..sort((a, b) => a.at!.compareTo(b.at!));
    return matches.isEmpty ? null : matches.first.at;
  }

  String? eventLocation(int rank) {
    for (final e in s.events) {
      if (_rank(e.status) == rank && (e.location?.isNotEmpty ?? false)) return e.location;
    }
    return null;
  }

  var current = _rank(s.status);
  // Events can be ahead of the stored status (carrier webhooks).
  for (final e in s.events) {
    final r = _rank(e.status);
    if (r > current) current = r;
  }
  final cancelled = s.status == 'cancelled';
  if (cancelled && current < 0) current = 0;

  final steps = <TimelineStep>[];
  for (var i = 0; i < _flow.length; i++) {
    if (cancelled && i > current) break;
    final at = switch (i) {
      0 => eventAt(0) ?? placedAt,
      2 => eventAt(2) ?? s.shippedAt,
      4 => eventAt(4) ?? s.deliveredAt,
      _ => eventAt(i),
    };
    steps.add(TimelineStep(
      status: _flow[i],
      done: i <= current,
      current: i == current && !cancelled,
      at: i <= current ? at : null,
      location: eventLocation(i),
      expected: i == _flow.length - 1 && i > current ? s.estimatedDate : null,
    ));
  }
  if (cancelled) steps.add(const TimelineStep(status: 'cancelled', done: true, current: true));
  return steps;
}
