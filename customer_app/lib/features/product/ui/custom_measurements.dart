import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../auth/providers/auth_controller.dart';
import '../data/pdp.dart';
import '../data/product_repository.dart';
import 'pdp_sheets.dart';

/// Plausible body-measurement ranges per unit (a typo like 1600 cm is caught
/// before the cart) — same table as the storefront (`measurement-rules.ts`).
const _ranges = <String, (num, num)>{'cm': (1, 300), 'inch': (1, 120), 'in': (1, 120)};

(num, num)? _rangeOf(CustomAttributeDef a) => a.type == 'number' && a.unit != null ? _ranges[a.unit!.toLowerCase()] : null;

/// State of the "Your measurements" card (M2-34): the values typed on the
/// product page, checked before every add-to-cart of the page.
class MeasurementsController extends ChangeNotifier {
  MeasurementsController({required this.productId, required this.attributes});

  final String productId;
  final List<CustomAttributeDef> attributes;
  final Map<String, String> values = {};
  final GlobalKey cardKey = GlobalKey();

  /// The message under the fields, null when the values are fine.
  String? error;

  /// Bumped when values are replaced wholesale (text fields re-read them).
  int revision = 0;

  void set(String id, String value) {
    values[id] = value;
    if (error != null) error = null;
    notifyListeners();
  }

  void setAll(Map<String, String> next) {
    values.addAll(next);
    error = null;
    revision++;
    notifyListeners();
  }

  /// Validates; returns the cart payload, or null after showing the problem
  /// and scrolling the card into view.
  List<Map<String, String>>? collect(BuildContext context) {
    final l10n = context.l10n;
    for (final a in attributes) {
      final raw = values[a.id]?.trim() ?? '';
      final missing = a.type == 'checkbox' ? values[a.id] != '1' : raw.isEmpty;
      final label = context.tr(a.label);
      if (a.isRequired && missing) {
        return _fail(context, l10n.pdpMeasureRequired(label));
      }
      final range = _rangeOf(a);
      if (range != null && raw.isNotEmpty) {
        final v = num.tryParse(raw.replaceAll(',', '.'));
        if (v == null || v < range.$1 || v > range.$2) {
          return _fail(context, l10n.pdpMeasureRange(label, '${range.$1}', '${range.$2}', a.unit ?? ''));
        }
      }
    }
    return [
      for (final a in attributes)
        if ((values[a.id]?.trim() ?? '').isNotEmpty)
          {'product_custom_attribute_id': a.id, 'value': a.type == 'number' ? values[a.id]!.trim().replaceAll(',', '.') : values[a.id]!.trim()},
    ];
  }

  Null _fail(BuildContext context, String message) {
    error = message;
    notifyListeners();
    final ctx = cardKey.currentContext;
    if (ctx != null) Scrollable.ensureVisible(ctx, duration: const Duration(milliseconds: 300), alignment: 0.2);
    return null;
  }
}

/// "Your measurements" card on the product page (storefront
/// `productView/custom-measurements`): one field per custom attribute,
/// "Use my last measurements" for signed-in customers, and the size guide.
class MeasurementsCard extends ConsumerStatefulWidget {
  const MeasurementsCard({super.key, required this.controller, required this.detail});
  final MeasurementsController controller;
  final ProductDetail detail;

  @override
  ConsumerState<MeasurementsCard> createState() => _MeasurementsCardState();
}

class _MeasurementsCardState extends ConsumerState<MeasurementsCard> {
  final Map<String, TextEditingController> _text = {};
  int _seen = -1;
  bool _loadingLast = false;

  MeasurementsController get m => widget.controller;

  @override
  void initState() {
    super.initState();
    m.addListener(_changed);
  }

  @override
  void didUpdateWidget(covariant MeasurementsCard old) {
    super.didUpdateWidget(old);
    if (old.controller != m) {
      old.controller.removeListener(_changed);
      m.addListener(_changed);
      _seen = -1;
    }
  }

  @override
  void dispose() {
    m.removeListener(_changed);
    for (final c in _text.values) {
      c.dispose();
    }
    super.dispose();
  }

  void _changed() {
    if (mounted) setState(() {});
  }

  TextEditingController _ctl(String id) => _text.putIfAbsent(id, () => TextEditingController(text: m.values[id] ?? ''));

  Future<void> _useLast() async {
    final l10n = context.l10n;
    setState(() => _loadingLast = true);
    try {
      final last = await ref.read(productRepositoryProvider).lastMeasurements(m.productId);
      if (!mounted) return;
      if (last.isEmpty) {
        NawyToast.show(context, l10n.pdpMeasureNoneSaved);
      } else {
        m.setAll(last);
      }
    } catch (e) {
      if (mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    } finally {
      if (mounted) setState(() => _loadingLast = false);
    }
  }

  Future<void> _pick(CustomAttributeDef a) async {
    final chosen = await NawyBottomSheet.show<String>(
      context,
      id: 'pdp.measure.select',
      title: context.tr(a.label),
      child: Flexible(
        child: ListView(
          shrinkWrap: true,
          children: [
            for (final o in a.options)
              ListTile(
                title: Text(o),
                trailing: m.values[a.id] == o ? Icon(LucideIcons.check, color: context.colors.iconBrand) : null,
                onTap: () => Navigator.of(context, rootNavigator: true).pop(o),
              ),
          ],
        ),
      ),
    );
    if (chosen != null) m.set(a.id, chosen);
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    if (_seen != m.revision) {
      _seen = m.revision;
      for (final e in _text.entries) {
        final v = m.values[e.key] ?? '';
        if (e.value.text != v) e.value.text = v;
      }
    }
    final d = widget.detail;
    final loggedIn = ref.watch(authProvider).isLoggedIn;

    Widget label(CustomAttributeDef a) => Text.rich(
          TextSpan(children: [
            TextSpan(text: context.tr(a.label)),
            if (a.isRequired) TextSpan(text: ' *', style: TextStyle(color: c.statusError)),
            if (a.unit != null && a.unit!.isNotEmpty) TextSpan(text: '  (${a.unit})', style: NawyText.bodySm.copyWith(color: c.textTertiary)),
          ]),
          style: NawyText.labelMd.copyWith(color: c.textPrimary),
        );

    Widget field(CustomAttributeDef a) {
      final range = _rangeOf(a);
      switch (a.type) {
        case 'checkbox':
          return TestId(
            id: 'pdp.measure.${a.id}',
            child: InkWell(
              onTap: () => m.set(a.id, m.values[a.id] == '1' ? '0' : '1'),
              child: Row(children: [
                NawyCheckbox(value: m.values[a.id] == '1', onChanged: (v) => m.set(a.id, v ? '1' : '0')),
                Expanded(child: label(a)),
              ]),
            ),
          );
        case 'select':
          final v = m.values[a.id];
          return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            label(a),
            const SizedBox(height: NawySpace.s6),
            TestId(
              id: 'pdp.measure.${a.id}',
              child: InkWell(
                onTap: a.options.isEmpty ? null : () => _pick(a),
                borderRadius: BorderRadius.circular(NawyRadius.md),
                child: Container(
                  height: 48,
                  padding: const EdgeInsets.symmetric(horizontal: NawySpace.s12),
                  decoration: BoxDecoration(border: Border.all(color: c.borderDefault), borderRadius: BorderRadius.circular(NawyRadius.md)),
                  child: Row(children: [
                    Expanded(
                      child: Text(v == null || v.isEmpty ? l10n.pdpMeasureSelect : v,
                          style: NawyText.bodyMd.copyWith(color: v == null || v.isEmpty ? c.textTertiary : c.textPrimary)),
                    ),
                    Icon(LucideIcons.chevronDown, size: NawySize.iconSm, color: c.iconSecondary),
                  ]),
                ),
              ),
            ),
          ]);
        default:
          final notes = a.type == 'notes';
          final number = a.type == 'number';
          return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            label(a),
            const SizedBox(height: NawySpace.s6),
            TestId(
              id: 'pdp.measure.${a.id}',
              child: TextField(
                controller: _ctl(a.id),
                minLines: notes ? 3 : 1,
                maxLines: notes ? 5 : 1,
                maxLength: notes ? 1000 : null,
                keyboardType: number ? const TextInputType.numberWithOptions(decimal: true) : (notes ? TextInputType.multiline : TextInputType.text),
                inputFormatters: number ? [FilteringTextInputFormatter.allow(RegExp(r'[0-9.,]'))] : null,
                style: NawyText.bodyMd.copyWith(color: c.textPrimary),
                decoration: InputDecoration(
                  isDense: true,
                  counterText: '',
                  hintText: range == null ? null : '${range.$1}–${range.$2}',
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(NawyRadius.md), borderSide: BorderSide(color: c.borderDefault)),
                  enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(NawyRadius.md), borderSide: BorderSide(color: c.borderDefault)),
                  focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(NawyRadius.md), borderSide: BorderSide(color: c.borderSelected, width: 2)),
                ),
                onChanged: (v) => m.set(a.id, v),
              ),
            ),
          ]);
      }
    }

    final fields = m.attributes;
    return Container(
      key: m.cardKey,
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(color: c.brandPrimarySubtle, shape: BoxShape.circle),
            child: Icon(LucideIcons.ruler, size: NawySize.iconSm, color: c.iconBrand),
          ),
          const SizedBox(width: NawySpace.s12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(l10n.pdpMeasureTitle, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
              const SizedBox(height: NawySpace.s2),
              Text(l10n.pdpMeasureHint, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
            ]),
          ),
        ]),
        if (loggedIn || d.product.hasSizeGuide) ...[
          const SizedBox(height: NawySpace.s12),
          Wrap(spacing: NawySpace.s8, runSpacing: NawySpace.s8, children: [
            if (loggedIn)
              ActionPill(
                id: 'pdp.measure.last',
                label: l10n.pdpMeasureUseLast,
                icon: _loadingLast
                    ? const SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2))
                    : Icon(LucideIcons.history, size: 14, color: c.iconBrand),
                onTap: _loadingLast ? null : _useLast,
              ),
            if (d.product.hasSizeGuide)
              ActionPill(
                id: 'pdp.measure.guide',
                label: l10n.sizeGuide,
                icon: Icon(LucideIcons.ruler, size: 14, color: c.iconBrand),
                onTap: () => SizeGuideSheet.show(context, guide: d.product.sizeGuide, imageUrl: d.product.sizeGuideImage),
              ),
          ]),
        ],
        const SizedBox(height: NawySpace.s16),
        for (final (i, a) in fields.indexed) ...[
          if (i > 0) const SizedBox(height: NawySpace.s12),
          field(a),
        ],
        if (m.error != null) ...[
          const SizedBox(height: NawySpace.s12),
          TestId(
            id: 'pdp.measure.error',
            child: Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: NawySpace.s12, vertical: NawySpace.s8),
              decoration: BoxDecoration(color: c.statusErrorSubtle, borderRadius: BorderRadius.circular(NawyRadius.md)),
              child: Text(m.error!, style: NawyText.bodySmStrong.copyWith(color: c.statusError)),
            ),
          ),
        ],
      ]),
    );
  }
}

/// Small outlined pill with an icon (secondary actions inside PDP cards).
class ActionPill extends StatelessWidget {
  const ActionPill({super.key, required this.label, required this.icon, this.onTap, this.id});
  final String label;
  final Widget icon;
  final VoidCallback? onTap;
  final String? id;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return TestId(
      id: id,
      child: Material(
        color: c.brandPrimarySubtle,
        borderRadius: BorderRadius.circular(NawyRadius.full),
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(NawyRadius.full),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: NawySpace.s12, vertical: NawySpace.s6),
            child: Row(mainAxisSize: MainAxisSize.min, children: [
              icon,
              const SizedBox(width: NawySpace.s6),
              Text(label, style: NawyText.labelSm.copyWith(color: c.textBrand)),
            ]),
          ),
        ),
      ),
    );
  }
}
