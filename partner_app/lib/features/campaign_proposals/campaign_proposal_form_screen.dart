import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/date_formatter.dart';
import '../../core/utils/money_formatter.dart';
import '../../shared/widgets/error_view.dart';
import '../../shared/widgets/loading_view.dart';
import '../../shared/widgets/p_card.dart';
import 'campaign_proposal_detail_screen.dart' show proposalProductName;
import 'campaign_proposal_strings.dart';
import 'campaign_proposals_provider.dart';

/// Create / edit a campaign proposal in the four steps of the partner web form:
/// type & dates → products & prices → fee & banner → review. "Save draft"
/// keeps it editable; "Submit to Nawy" sends it for review (also the resubmit
/// after Nawy asks for changes).
class CampaignProposalFormScreen extends ConsumerWidget {
  /// null = new proposal.
  final String? id;

  const CampaignProposalFormScreen({super.key, this.id});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final s = CpStrings.of(context);
    final formData = ref.watch(campaignProposalFormDataProvider);
    final detail = id == null ? const AsyncValue<Map<String, dynamic>?>.data(null) : ref.watch(campaignProposalDetailProvider(id!));

    Widget body;
    if (formData.hasError || detail.hasError) {
      final e = formData.error ?? detail.error;
      body = ErrorView(
        message: e is ApiException ? e.message : s.loadFailed,
        onRetry: () {
          ref.invalidate(campaignProposalFormDataProvider);
          if (id != null) ref.invalidate(campaignProposalDetailProvider(id!));
        },
      );
    } else if (!formData.hasValue || !detail.hasValue) {
      body = const LoadingView();
    } else {
      body = _ProposalWizard(id: id, formData: formData.value!, initial: detail.value);
    }

    return CpDirectionality(
      child: Scaffold(
        appBar: AppBar(title: Text(id == null ? s.newProposal : s.editProposal)),
        body: body,
      ),
    );
  }
}

class _ItemDraft {
  String? listingId;
  String discountType;
  final TextEditingController value;
  final TextEditingController maxQty;

  _ItemDraft({this.listingId, this.discountType = 'percent', String value = '', String maxQty = ''})
    : value = TextEditingController(text: value),
      maxQty = TextEditingController(text: maxQty);

  void dispose() {
    value.dispose();
    maxQty.dispose();
  }
}

class _ProposalWizard extends ConsumerStatefulWidget {
  final String? id;
  final Map<String, dynamic> formData;
  final Map<String, dynamic>? initial;

  const _ProposalWizard({required this.id, required this.formData, this.initial});

  @override
  ConsumerState<_ProposalWizard> createState() => _ProposalWizardState();
}

class _ProposalWizardState extends ConsumerState<_ProposalWizard> {
  int _step = 1;
  bool _saving = false;
  List<String> _errors = const [];

  late final TextEditingController _title;
  late final TextEditingController _days;
  late final TextEditingController _feeFixed;
  late final TextEditingController _feePercent;
  late final TextEditingController _placement;
  late final TextEditingController _notes;
  late String _type;
  late String _feeModel;
  DateTime? _start;
  bool _needsBanner = false;
  String? _bannerPricing;
  String? _bannerPeriod;
  String? _slotId;
  final List<_ItemDraft> _items = [];

  List<Map<String, dynamic>> get _listings => (widget.formData['listings'] as List? ?? []).cast<Map<String, dynamic>>();
  List<Map<String, dynamic>> get _slots => (widget.formData['slots'] as List? ?? []).cast<Map<String, dynamic>>();
  List<String> _options(String key, List<String> fallback) => (widget.formData[key] as List?)?.cast<String>() ?? fallback;
  String? get _currency => widget.formData['currency'] as String?;

  static String _num(Object? v) {
    if (v is! num) return '';
    return v == v.roundToDouble() ? v.toInt().toString() : v.toString();
  }

  @override
  void initState() {
    super.initState();
    final p = widget.initial ?? const <String, dynamic>{};
    _title = TextEditingController(text: p['title'] as String? ?? '');
    _days = TextEditingController(text: '${p['proposed_days'] ?? 7}');
    _feeFixed = TextEditingController(text: _num(p['fee_fixed_amount']));
    _feePercent = TextEditingController(text: _num(p['fee_percent']));
    _placement = TextEditingController(text: p['banner_placement'] as String? ?? '');
    _notes = TextEditingController(text: p['notes'] as String? ?? '');
    _type = p['campaign_type'] as String? ?? 'price_discount';
    _feeModel = p['fee_model'] as String? ?? 'fixed';
    _start = DateFormatter.parse(p['proposed_start_at'] as String?)?.toLocal();
    _needsBanner = p['needs_banner'] == true;
    _bannerPricing = p['banner_pricing_model'] as String?;
    _bannerPeriod = p['banner_period'] as String?;
    _slotId = p['paid_ad_slot_id']?.toString();
    if (_slotId != null && !_slots.any((slot) => '${slot['id']}' == _slotId)) _slotId = null;
    for (final item in (p['items'] as List? ?? []).cast<Map<String, dynamic>>()) {
      final listingId = item['vendor_listing_id'] as String?;
      _items.add(
        _ItemDraft(
          listingId: _listings.any((l) => l['id'] == listingId) ? listingId : null,
          discountType: item['proposed_discount_type'] as String? ?? 'percent',
          value: _num(item['proposed_discount_value']),
          maxQty: item['max_quantity'] == null ? '' : '${item['max_quantity']}',
        ),
      );
    }
  }

  @override
  void dispose() {
    for (final c in [_title, _days, _feeFixed, _feePercent, _placement, _notes]) {
      c.dispose();
    }
    for (final item in _items) {
      item.dispose();
    }
    super.dispose();
  }

  // ── Save ────────────────────────────────────────────────────────────────

  Map<String, dynamic> _body() {
    double? dbl(TextEditingController c) => double.tryParse(c.text.trim().replaceAll(',', '.'));
    int? integer(TextEditingController c) => int.tryParse(c.text.trim());
    return {
      'title': _title.text.trim(),
      'campaign_type': _type,
      if (_start != null) 'proposed_start_at': _start!.toUtc().toIso8601String(),
      'proposed_days': integer(_days),
      'items': [
        for (final item in _items.where((i) => i.listingId != null))
          {
            'vendor_listing_id': item.listingId,
            'proposed_discount_type': item.discountType,
            if (_type != 'quantity_bundle' && dbl(item.value) != null) 'proposed_discount_value': dbl(item.value),
            if (integer(item.maxQty) != null) 'max_quantity': integer(item.maxQty),
          },
      ],
      'fee_model': _feeModel,
      if (_feeModel != 'percent_of_sales') 'fee_fixed_amount': dbl(_feeFixed),
      if (_feeModel != 'fixed') 'fee_percent': dbl(_feePercent),
      'needs_banner': _needsBanner,
      if (_needsBanner) ...{
        'banner_pricing_model': _bannerPricing,
        'banner_period': _bannerPeriod,
        'paid_ad_slot_id': _slotId,
        'banner_placement': _placement.text.trim().isEmpty ? null : _placement.text.trim(),
      },
      'notes': _notes.text.trim().isEmpty ? null : _notes.text.trim(),
    };
  }

  Future<void> _save({required bool submit}) async {
    final s = CpStrings.of(context);
    setState(() {
      _saving = true;
      _errors = const [];
    });
    try {
      final saved = await ref.read(campaignProposalsRepositoryProvider).save(_body(), id: widget.id, submit: submit);
      ref.invalidate(campaignProposalsProvider);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(submit ? s.submitted : s.saved)));
      if (widget.id == null) {
        context.pushReplacement('/campaign-proposals/${saved['id']}');
      } else {
        ref.invalidate(campaignProposalDetailProvider(widget.id!));
        context.pop(true);
      }
    } on ApiException catch (e) {
      if (!mounted) return;
      final messages = <String>[
        for (final v in (e.errors ?? const <String, dynamic>{}).values)
          if (v is List) ...v.map((m) => '$m') else '$v',
      ];
      setState(() => _errors = messages.isEmpty ? [e.message] : messages);
    } catch (_) {
      if (mounted) setState(() => _errors = [s.genericError]);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _pickStart() async {
    final now = DateTime.now();
    final initial = _start != null && _start!.isAfter(now) ? _start! : now.add(const Duration(days: 1));
    final date = await showDatePicker(
      context: context,
      initialDate: initial,
      firstDate: DateTime(now.year, now.month, now.day),
      lastDate: now.add(const Duration(days: 365)),
    );
    if (date == null || !mounted) return;
    final time = await showTimePicker(
      context: context,
      initialTime: TimeOfDay.fromDateTime(_start ?? DateTime(now.year, now.month, now.day, 10)),
    );
    if (!mounted) return;
    setState(() => _start = DateTime(date.year, date.month, date.day, time?.hour ?? 10, time?.minute ?? 0));
  }

  // ── UI ──────────────────────────────────────────────────────────────────

  @override
  Widget build(BuildContext context) {
    final s = CpStrings.of(context);
    final steps = [s.stepType, s.stepProducts, s.stepFee, s.stepReview];

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
          child: Row(
            children: [
              for (var i = 0; i < steps.length; i++) ...[
                if (i > 0) const SizedBox(width: 6),
                Expanded(
                  child: InkWell(
                    onTap: () => setState(() => _step = i + 1),
                    borderRadius: BorderRadius.circular(10),
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 8),
                      decoration: BoxDecoration(
                        color: _step == i + 1 ? AppTheme.primary.withValues(alpha: 0.14) : null,
                        border: Border.all(color: _step == i + 1 ? AppTheme.primary : const Color(0xFF333A55)),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Text(
                        '${i + 1}. ${steps[i]}',
                        maxLines: 2,
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: _step == i + 1 ? FontWeight.w700 : FontWeight.w400,
                          color: _step == i + 1 ? AppTheme.primary : AppTheme.textSecondary,
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ],
          ),
        ),
        Expanded(
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (_errors.isNotEmpty) ...[
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: AppTheme.error.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: AppTheme.error.withValues(alpha: 0.4)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [for (final e in _errors) Text('• $e', style: const TextStyle(color: AppTheme.error))],
                  ),
                ),
                const SizedBox(height: 12),
              ],
              ...switch (_step) {
                1 => _stepType(s),
                2 => _stepProducts(s),
                3 => _stepFee(s),
                _ => _stepReview(s),
              },
            ],
          ),
        ),
        _bottomBar(s),
      ],
    );
  }

  List<Widget> _stepType(CpStrings s) {
    final types = _options('campaign_types', const ['price_discount', 'quantity_bundle', 'both']);
    return [
      TextField(
        controller: _title,
        maxLength: 200,
        decoration: InputDecoration(labelText: s.fieldTitle),
      ),
      const SizedBox(height: 8),
      Text(s.fieldType, style: const TextStyle(color: AppTheme.textSecondary)),
      const SizedBox(height: 8),
      RadioGroup<String>(
        groupValue: _type,
        onChanged: (v) => setState(() => _type = v ?? _type),
        child: Column(
          children: [
            for (final type in types)
              Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: PCard(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  onTap: () => setState(() => _type = type),
                  child: Row(
                    children: [
                      Radio<String>(value: type),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(s.campaignType(type), style: const TextStyle(fontWeight: FontWeight.w600)),
                            Text(s.campaignTypeHint(type), style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
          ],
        ),
      ),
      const SizedBox(height: 8),
      InkWell(
        onTap: _pickStart,
        borderRadius: BorderRadius.circular(12),
        child: InputDecorator(
          decoration: InputDecoration(labelText: s.fieldStart, suffixIcon: const Icon(Icons.event_outlined)),
          child: Text(_start == null ? s.pickStart : DateFormatter.dateTime(_start)),
        ),
      ),
      const SizedBox(height: 16),
      TextField(
        controller: _days,
        keyboardType: TextInputType.number,
        inputFormatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(2)],
        decoration: InputDecoration(labelText: s.fieldDays, helperText: '1 – 90'),
      ),
    ];
  }

  String? _pricePreview(_ItemDraft item) {
    final listing = _listings.where((l) => l['id'] == item.listingId).firstOrNull;
    final value = double.tryParse(item.value.text.trim().replaceAll(',', '.'));
    if (listing == null || value == null || value <= 0) return null;
    final price = (listing['price'] as num?)?.toDouble() ?? 0;
    final discount = item.discountType == 'amount' ? value : price * value / 100;
    final next = (price - discount).clamp(0, double.infinity);
    final currency = listing['currency'] as String?;
    return '${MoneyFormatter.format(price, currency)} → ${MoneyFormatter.format(next, currency)}';
  }

  List<Widget> _stepProducts(CpStrings s) {
    final withPrice = _type != 'quantity_bundle';
    return [
      if (_listings.isEmpty)
        Padding(
          padding: const EdgeInsets.only(bottom: 12),
          child: Text(s.noListings, style: const TextStyle(color: AppTheme.warning)),
        ),
      for (final (index, item) in _items.indexed)
        Padding(
          key: ObjectKey(item),
          padding: const EdgeInsets.only(bottom: 10),
          child: PCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: item.listingId,
                  isExpanded: true,
                  decoration: InputDecoration(labelText: s.fieldProduct),
                  items: [
                    for (final l in _listings)
                      DropdownMenuItem(
                        value: l['id'] as String,
                        child: Text(
                          '${proposalProductName(l, s.isAr)} — ${MoneyFormatter.format(l['price'] as num?, l['currency'] as String?)}',
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                  ],
                  onChanged: (v) => setState(() => item.listingId = v),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    if (withPrice) ...[
                      SizedBox(
                        width: 110,
                        child: DropdownButtonFormField<String>(
                          initialValue: item.discountType,
                          isExpanded: true,
                          decoration: InputDecoration(labelText: s.fieldDiscountType),
                          items: [
                            const DropdownMenuItem(value: 'percent', child: Text('%')),
                            DropdownMenuItem(value: 'amount', child: Text(_currency ?? '-')),
                          ],
                          onChanged: (v) => setState(() => item.discountType = v ?? 'percent'),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: TextField(
                          controller: item.value,
                          keyboardType: const TextInputType.numberWithOptions(decimal: true),
                          decoration: InputDecoration(labelText: s.fieldDiscountValue),
                          onChanged: (_) => setState(() {}),
                        ),
                      ),
                      const SizedBox(width: 8),
                    ],
                    Expanded(
                      child: TextField(
                        controller: item.maxQty,
                        keyboardType: TextInputType.number,
                        inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                        decoration: InputDecoration(labelText: s.fieldMaxQty),
                      ),
                    ),
                  ],
                ),
                if (withPrice && _pricePreview(item) != null) ...[
                  const SizedBox(height: 6),
                  Text(_pricePreview(item)!, style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
                ],
                Align(
                  alignment: AlignmentDirectional.centerEnd,
                  child: TextButton.icon(
                    onPressed: () => setState(() => _items.removeAt(index).dispose()),
                    icon: const Icon(Icons.delete_outline, size: 18, color: AppTheme.error),
                    label: Text(s.remove, style: const TextStyle(color: AppTheme.error)),
                  ),
                ),
              ],
            ),
          ),
        ),
      OutlinedButton.icon(
        onPressed: _listings.isEmpty ? null : () => setState(() => _items.add(_ItemDraft())),
        icon: const Icon(Icons.add),
        label: Text(s.addProduct),
      ),
      if (_type != 'price_discount') ...[
        const SizedBox(height: 10),
        Text(s.quantityOfferIntro, style: const TextStyle(color: AppTheme.textSecondary, fontSize: 12)),
      ],
    ];
  }

  List<Widget> _stepFee(CpStrings s) {
    final feeModels = _options('fee_models', const ['fixed', 'percent_of_sales', 'both']);
    final pricing = _options('banner_pricing_models', const ['fixed_daily', 'fixed_weekly', 'fixed_monthly', 'cpm', 'cpc']);
    final periods = _options('banner_periods', const ['campaign', 'weekly', 'monthly']);
    return [
      DropdownButtonFormField<String>(
        initialValue: _feeModel,
        isExpanded: true,
        decoration: InputDecoration(labelText: s.fieldFeeModel),
        items: [
          for (final m in feeModels)
            DropdownMenuItem(
              value: m,
              child: Text(s.feeModel(m), overflow: TextOverflow.ellipsis),
            ),
        ],
        onChanged: (v) => setState(() => _feeModel = v ?? _feeModel),
      ),
      const SizedBox(height: 16),
      if (_feeModel != 'percent_of_sales') ...[
        TextField(
          controller: _feeFixed,
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          decoration: InputDecoration(labelText: '${s.fieldFeeFixed} (${_currency ?? ''})'),
        ),
        const SizedBox(height: 16),
      ],
      if (_feeModel != 'fixed') ...[
        TextField(
          controller: _feePercent,
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          decoration: InputDecoration(labelText: '${s.fieldFeePercent} (%)'),
        ),
        const SizedBox(height: 16),
      ],
      SwitchListTile(
        contentPadding: EdgeInsets.zero,
        value: _needsBanner,
        title: Text(s.fieldNeedsBanner),
        onChanged: (v) => setState(() => _needsBanner = v),
      ),
      if (_needsBanner) ...[
        const SizedBox(height: 8),
        DropdownButtonFormField<String>(
          initialValue: _bannerPricing,
          isExpanded: true,
          decoration: InputDecoration(labelText: s.fieldBannerPricing),
          items: [for (final m in pricing) DropdownMenuItem(value: m, child: Text(s.bannerPricing(m)))],
          onChanged: (v) => setState(() => _bannerPricing = v),
        ),
        const SizedBox(height: 16),
        DropdownButtonFormField<String>(
          initialValue: _bannerPeriod,
          isExpanded: true,
          decoration: InputDecoration(labelText: s.fieldBannerPeriod),
          items: [for (final p in periods) DropdownMenuItem(value: p, child: Text(s.bannerPeriod(p)))],
          onChanged: (v) => setState(() => _bannerPeriod = v),
        ),
        const SizedBox(height: 16),
        DropdownButtonFormField<String?>(
          initialValue: _slotId,
          isExpanded: true,
          decoration: InputDecoration(labelText: s.fieldBannerSlot),
          items: [
            const DropdownMenuItem<String?>(value: null, child: Text('—')),
            for (final slot in _slots)
              DropdownMenuItem<String?>(
                value: '${slot['id']}',
                child: Text(
                  '${(s.isAr && (slot['name_ar'] as String?)?.isNotEmpty == true ? slot['name_ar'] : slot['name']) ?? ''} (${slot['pricing_model'] ?? ''})',
                  overflow: TextOverflow.ellipsis,
                ),
              ),
          ],
          onChanged: (v) => setState(() => _slotId = v),
        ),
        const SizedBox(height: 16),
        TextField(
          controller: _placement,
          maxLength: 255,
          decoration: InputDecoration(labelText: s.fieldBannerPlacement),
        ),
      ],
    ];
  }

  List<Widget> _stepReview(CpStrings s) {
    final selected = _items.where((i) => i.listingId != null).length;
    return [
      TextField(
        controller: _notes,
        maxLength: 3000,
        minLines: 4,
        maxLines: 8,
        decoration: InputDecoration(labelText: s.fieldNotes, alignLabelWithHint: true),
      ),
      const SizedBox(height: 8),
      PCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(_title.text.isEmpty ? '—' : _title.text, style: const TextStyle(fontWeight: FontWeight.w700)),
            const SizedBox(height: 6),
            Text('${s.campaignType(_type)} · ${s.itemsCount(selected)}', style: const TextStyle(color: AppTheme.textSecondary)),
            Text(
              '${_start == null ? s.pickStart : DateFormatter.dateTime(_start)} · ${s.daysShort(_days.text.isEmpty ? '-' : _days.text)}',
              style: const TextStyle(color: AppTheme.textSecondary),
            ),
            Text(
              [
                s.feeModel(_feeModel),
                if (_feeModel != 'percent_of_sales' && _feeFixed.text.isNotEmpty)
                  MoneyFormatter.format(double.tryParse(_feeFixed.text), _currency),
                if (_feeModel != 'fixed' && _feePercent.text.isNotEmpty) '${_feePercent.text}%',
              ].join(' · '),
              style: const TextStyle(color: AppTheme.textSecondary),
            ),
            if (_needsBanner)
              Text('${s.fieldNeedsBanner}: ${s.bannerPricing(_bannerPricing)}', style: const TextStyle(color: AppTheme.textSecondary)),
          ],
        ),
      ),
    ];
  }

  Widget _bottomBar(CpStrings s) {
    return SafeArea(
      top: false,
      child: Container(
        color: AppTheme.card,
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Row(
              children: [
                if (_step > 1)
                  Expanded(
                    child: OutlinedButton(onPressed: _saving ? null : () => setState(() => _step--), child: Text(s.back)),
                  ),
                if (_step > 1 && _step < 4) const SizedBox(width: 8),
                if (_step < 4)
                  Expanded(
                    child: OutlinedButton(onPressed: _saving ? null : () => setState(() => _step++), child: Text(s.next)),
                  ),
              ],
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(onPressed: _saving ? null : () => _save(submit: false), child: Text(s.saveDraft)),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: ElevatedButton(
                    onPressed: _saving ? null : () => _save(submit: true),
                    child: _saving
                        ? const SizedBox(
                            width: 22,
                            height: 22,
                            child: CircularProgressIndicator(strokeWidth: 2.4, color: Color(0xFF1A1F2E)),
                          )
                        : Text(s.submit, style: const TextStyle(fontWeight: FontWeight.w600)),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
