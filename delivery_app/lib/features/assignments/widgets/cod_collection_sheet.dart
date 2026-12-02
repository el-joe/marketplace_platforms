import 'package:flutter/material.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/json_num.dart';
import '../../../core/utils/money_formatter.dart';
import '../../../shared/widgets/primary_button.dart';

class CodCollectionResult {
  final num amountCollected;
  final String? discrepancyNote;

  CodCollectionResult({required this.amountCollected, this.discrepancyNote});
}

/// Bottom sheet collecting the COD amount actually collected from the
/// customer. A discrepancy note is required when the collected amount
/// differs from the expected amount by more than 5%, or when the server
/// forces one via [forceDiscrepancyNote] after a 422 response.
Future<CodCollectionResult?> showCodCollectionSheet(
  BuildContext context, {
  required num expectedAmount,
  required String currency,
  bool forceDiscrepancyNote = false,
}) {
  return showModalBottomSheet<CodCollectionResult>(
    context: context,
    isScrollControlled: true,
    shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
    builder: (context) => Padding(
      padding: EdgeInsetsDirectional.fromSTEB(20, 20, 20, MediaQuery.of(context).viewInsets.bottom + 20),
      child: _CodSheetContent(
        expectedAmount: expectedAmount,
        currency: currency,
        forceDiscrepancyNote: forceDiscrepancyNote,
      ),
    ),
  );
}

class _CodSheetContent extends StatefulWidget {
  final num expectedAmount;
  final String currency;
  final bool forceDiscrepancyNote;

  const _CodSheetContent({
    required this.expectedAmount,
    required this.currency,
    required this.forceDiscrepancyNote,
  });

  @override
  State<_CodSheetContent> createState() => _CodSheetContentState();
}

class _CodSheetContentState extends State<_CodSheetContent> {
  final _amountController = TextEditingController();
  final _noteController = TextEditingController();

  @override
  void initState() {
    super.initState();
    _amountController.text = moneyInputText(widget.expectedAmount);
    _amountController.addListener(() => setState(() {}));
  }

  @override
  void dispose() {
    _amountController.dispose();
    _noteController.dispose();
    super.dispose();
  }

  num? get _collected => parseMoneyInput(_amountController.text);

  bool get _needsNote {
    final collected = _collected;
    if (collected == null) return false;
    if (widget.forceDiscrepancyNote) return true;
    if (widget.expectedAmount == 0) return collected != 0;
    final diff = (collected - widget.expectedAmount).abs();
    return diff > (widget.expectedAmount * 0.05);
  }

  bool get _canSubmit {
    final collected = _collected;
    if (collected == null || collected < 0) return false;
    if (_needsNote && _noteController.text.trim().isEmpty) return false;
    return true;
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    // Same placement as formatted amounts: code before (en), symbol after (ar).
    final currencyLabel = MoneyFormatter.label(widget.currency, context.lang);
    final symbolAfter = context.lang == 'ar';
    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(l10n.codSheetTitle, style: Theme.of(context).textTheme.titleLarge, textAlign: TextAlign.center),
        const SizedBox(height: 8),
        Text(
          l10n.codExpected(MoneyFormatter.format(widget.expectedAmount, widget.currency)),
          textAlign: TextAlign.center,
          style: TextStyle(color: Colors.grey.shade600),
        ),
        const SizedBox(height: 20),
        TextField(
          controller: _amountController,
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          decoration: InputDecoration(
            labelText: l10n.amountCollected,
            prefixText: symbolAfter ? null : '$currencyLabel ',
            suffixText: symbolAfter ? currencyLabel : null,
          ),
        ),
        if (_needsNote) ...[
          const SizedBox(height: 16),
          Text(
            l10n.amountDiffers,
            style: TextStyle(color: AppTheme.warning, fontSize: 13),
          ),
          const SizedBox(height: 8),
          TextField(
            controller: _noteController,
            maxLines: 3,
            onChanged: (_) => setState(() {}),
            decoration: InputDecoration(labelText: l10n.discrepancyNote),
          ),
        ],
        const SizedBox(height: 20),
        PrimaryButton(
          label: l10n.confirmCollection,
          onPressed: _canSubmit
              ? () => Navigator.of(context).pop(
                    CodCollectionResult(
                      amountCollected: _collected!,
                      discrepancyNote: _noteController.text.trim().isEmpty ? null : _noteController.text.trim(),
                    ),
                  )
              : null,
        ),
      ],
    );
  }
}
