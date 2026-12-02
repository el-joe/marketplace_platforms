import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/money.dart';
import '../../../core/widgets/widgets.dart';
import '../data/vertical_models.dart';
import '../data/verticals_repository.dart';
import 'vertical_widgets.dart';

/// What the customer picked in the unit calendar: the `unit_days` payload of
/// `POST /listings/travel/{slug}/bookings` and the unit subtotal.
class UnitSelection {
  const UnitSelection({required this.days, required this.subtotal});
  final List<Map<String, Object>> days;
  final num subtotal;
}

String _ymd(DateTime d) => '${d.year}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';
String _ym(DateTime d) => '${d.year}-${d.month.toString().padLeft(2, '0')}';

/// Availability calendar of a bookable unit (web `bookable-units-client.tsx` +
/// `use-unit-booking.ts`): month grid with prev/next, a date range (or one day
/// with a time slot), the overnight toggle and the unit subtotal. Selection is
/// optional, exactly like the web: no days = the package price only.
class UnitCalendarCard extends ConsumerStatefulWidget {
  const UnitCalendarCard({super.key, required this.unitId, required this.currency, required this.onChanged});
  final String unitId;
  final String? currency;
  final ValueChanged<UnitSelection?> onChanged;

  @override
  ConsumerState<UnitCalendarCard> createState() => _UnitCalendarCardState();
}

class _UnitCalendarCardState extends ConsumerState<UnitCalendarCard> {
  late DateTime _month = DateTime(DateTime.now().year, DateTime.now().month);
  String? _from;
  String? _to;
  String _slotId = '';
  bool _overnight = true;

  void _reset() {
    _from = null;
    _to = null;
    _slotId = '';
  }

  void _changeMonth(int delta) => setState(() {
        _month = DateTime(_month.year, _month.month + delta);
        _reset();
        _emit(null);
      });

  void _tapDay(String d) => setState(() {
        if (_slotId.isNotEmpty || _from == null || _to != null || d.compareTo(_from!) < 0) {
          _from = d;
          _to = null;
        } else {
          _to = d;
        }
      });

  String? _lastEmitted = '';

  /// Reports the selection to the parent once per change (never every build).
  void _emit(UnitSelection? s) {
    final key = s == null ? null : '${s.subtotal}|${s.days}';
    if (key == _lastEmitted) return;
    _lastEmitted = key;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) widget.onChanged(s);
    });
  }

  /// Days in the picked range (empty when any day is missing from the month).
  List<UnitDay> _selected(Map<String, UnitDay> byDate) {
    final from = _from;
    if (from == null) return const [];
    final to = _slotId.isNotEmpty ? from : (_to ?? from);
    final out = <UnitDay>[];
    for (var d = DateTime.parse(from); _ymd(d).compareTo(to) <= 0; d = DateTime(d.year, d.month, d.day + 1)) {
      final day = byDate[_ymd(d)];
      if (day == null) return const [];
      out.add(day);
    }
    return out;
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final cal = ref.watch(unitCalendarProvider((widget.unitId, _ym(_month))));
    final thisMonth = DateTime(DateTime.now().year, DateTime.now().month);

    final header = Row(children: [
      TestId(
        id: 'travel.calendar.prev',
        child: IconButton(
          tooltip: l10n.vertCalPrevMonth,
          icon: Icon(context.isRtl ? LucideIcons.chevronRight : LucideIcons.chevronLeft, color: _month.isAfter(thisMonth) ? c.iconPrimary : c.textDisabled),
          onPressed: _month.isAfter(thisMonth) ? () => _changeMonth(-1) : null,
        ),
      ),
      Expanded(
        child: Text(
          westernDigits(DateFormat.yMMMM(context.lang).format(_month)),
          textAlign: TextAlign.center,
          style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary),
        ),
      ),
      TestId(
        id: 'travel.calendar.next',
        child: IconButton(
          tooltip: l10n.vertCalNextMonth,
          icon: Icon(context.isRtl ? LucideIcons.chevronLeft : LucideIcons.chevronRight, color: c.iconPrimary),
          onPressed: () => _changeMonth(1),
        ),
      ),
    ]);

    return VCard(
      id: 'travel.calendar',
      title: l10n.vertCalSelectDates,
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        header,
        cal.when(
          loading: () => const Padding(padding: EdgeInsets.all(24), child: Center(child: CircularProgressIndicator())),
          error: (_, _) => Padding(
            padding: const EdgeInsets.symmetric(vertical: 12),
            child: Column(children: [
              Text(l10n.vertCalUnavailable, style: NawyText.bodySm.copyWith(color: c.statusError)),
              TextButton(
                onPressed: () => ref.invalidate(unitCalendarProvider((widget.unitId, _ym(_month)))),
                child: Text(l10n.retry),
              ),
            ]),
          ),
          data: (calendar) => _body(context, calendar),
        ),
      ]),
    );
  }

  Widget _body(BuildContext context, UnitCalendar calendar) {
    final c = context.colors;
    final l10n = context.l10n;
    final byDate = {for (final d in calendar.days) d.date: d};
    final today = _ymd(DateTime.now());
    final slot = calendar.slots.where((s) => s.id == _slotId).firstOrNull;
    final days = _selected(byDate);
    final valid = days.isNotEmpty && days.every((d) => d.available);
    final subtotal = slot != null
        ? (slot.price ?? 0)
        : days.fold<num>(0, (sum, d) => sum + ((_overnight ? d.priceWithOvernight : d.priceDayOnly) ?? 0));
    _emit(valid
        ? UnitSelection(
            subtotal: subtotal,
            days: [
              for (final d in days) {'date': d.date, if (slot != null) 'time_slot_id': slot.id else 'includes_overnight': _overnight},
            ],
          )
        : null);

    // Month grid, weeks starting on the locale's first weekday.
    final first = DateTime(_month.year, _month.month);
    final firstWeekday = MaterialLocalizations.of(context).firstDayOfWeekIndex; // 0 = Sunday
    final lead = (first.weekday % 7 - firstWeekday + 7) % 7;
    final count = DateTime(_month.year, _month.month + 1, 0).day;
    final weekdayNames = DateFormat.E(context.lang).dateSymbols.NARROWWEEKDAYS;
    final effectiveTo = slot != null ? _from : (_to ?? _from);

    Widget cell(int dayNum) {
      final date = _ymd(DateTime(_month.year, _month.month, dayNum));
      final info = byDate[date];
      final enabled = info != null && info.available && date.compareTo(today) >= 0;
      final inRange = _from != null && effectiveTo != null && date.compareTo(_from!) >= 0 && date.compareTo(effectiveTo) <= 0;
      final edge = date == _from || date == effectiveTo;
      return TestId(
        id: 'travel.calendar.day.$date',
        child: InkWell(
          borderRadius: BorderRadius.circular(NawyRadius.md),
          onTap: enabled ? () => _tapDay(date) : null,
          child: Container(
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: edge ? c.brandPrimary : (inRange ? c.brandPrimarySubtle : null),
              borderRadius: BorderRadius.circular(NawyRadius.md),
            ),
            child: Text(
              '$dayNum',
              style: NawyText.bodySm.copyWith(
                color: edge ? c.textOnBrand : (enabled ? c.textPrimary : c.textDisabled),
                decoration: info != null && !info.available ? TextDecoration.lineThrough : null,
              ),
            ),
          ),
        ),
      );
    }

    final hasAny = calendar.days.any((d) => d.available && d.date.compareTo(today) >= 0);

    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      GridView.count(
        crossAxisCount: 7,
        shrinkWrap: true,
        physics: const NeverScrollableScrollPhysics(),
        childAspectRatio: 1.15,
        mainAxisSpacing: 2,
        crossAxisSpacing: 2,
        children: [
          for (var i = 0; i < 7; i++)
            Center(child: Text(weekdayNames[(firstWeekday + i) % 7], style: NawyText.caption.copyWith(color: c.textSecondary))),
          for (var i = 0; i < lead; i++) const SizedBox.shrink(),
          for (var d = 1; d <= count; d++) cell(d),
        ],
      ),
      if (!hasAny)
        Padding(
          padding: const EdgeInsets.only(top: 8),
          child: Text(l10n.vertCalNoDates, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
        ),
      if (calendar.slots.isNotEmpty) ...[
        const SizedBox(height: 12),
        Text(l10n.vertCalTimeSlot, style: NawyText.bodySmStrong.copyWith(color: c.textPrimary)),
        const SizedBox(height: 6),
        Wrap(spacing: 8, runSpacing: 8, children: [
          NawyChip(
            id: 'travel.calendar.slot.full',
            label: l10n.vertCalFullDay,
            selected: _slotId.isEmpty,
            onTap: () => setState(() => _slotId = ''),
          ),
          for (final s in calendar.slots)
            NawyChip(
              id: 'travel.calendar.slot.${s.id}',
              label: _slotLabel(context, s),
              selected: _slotId == s.id,
              onTap: () => setState(() {
                _slotId = s.id;
                _to = null;
              }),
            ),
        ]),
      ],
      if (slot == null) ...[
        const SizedBox(height: 8),
        Row(children: [
          Expanded(child: Text(l10n.vertCalOvernight, style: NawyText.bodyMd.copyWith(color: c.textPrimary))),
          NawySwitch(id: 'travel.calendar.overnight', value: _overnight, onChanged: (v) => setState(() => _overnight = v)),
        ]),
      ],
      if (_from != null && !valid)
        Padding(
          padding: const EdgeInsets.only(top: 6),
          child: TestId(id: 'travel.calendar.invalid', child: Text(l10n.vertCalRangeUnavailable, style: NawyText.bodySm.copyWith(color: c.statusError))),
        ),
      if (valid) ...[
        const Divider(height: 20),
        Row(children: [
          Expanded(child: Text(l10n.vertCalSubtotal, style: NawyText.bodyMd.copyWith(color: c.textSecondary))),
          TestId(id: 'travel.calendar.subtotal', child: VPrice(subtotal, widget.currency, style: NawyText.priceSm)),
        ]),
        Text(l10n.vertCalIncluded, style: NawyText.caption.copyWith(color: c.textSecondary)),
      ],
    ]);
  }

  String _slotLabel(BuildContext context, UnitTimeSlot s) {
    final l10n = context.l10n;
    final name = switch (s.type) {
      'morning' => l10n.vertCalSlotMorning,
      'evening' => l10n.vertCalSlotEvening,
      _ => l10n.vertCalSlotCustom,
    };
    String hm(String? t) => t == null || t.length < 5 ? (t ?? '') : t.substring(0, 5);
    final times = s.startsAt == null ? '' : ' ${hm(s.startsAt)}–${hm(s.endsAt)}';
    return westernDigits('$name$times');
  }
}
