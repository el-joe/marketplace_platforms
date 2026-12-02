import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/json.dart';
import '../../../core/widgets/widgets.dart';
import '../../orders/data/orders_repository.dart';
import '../data/checkout_repository.dart';
import 'commerce_widgets.dart';

/// Bank-transfer instructions + receipt upload on the order success screen
/// (storefront `checkout/success/bank-transfer-card` and
/// `offline-payment-proof-card`). Details come from the order
/// (`bank_transfer_details = {details, proof_uploaded_at}`); the receipt goes
/// to `POST /orders/{n}/bank-transfer-proof` (multipart `file` + `note`).
class BankTransferCard extends ConsumerStatefulWidget {
  const BankTransferCard({super.key, required this.orderNumber});
  final String orderNumber;

  @override
  ConsumerState<BankTransferCard> createState() => _BankTransferCardState();
}

class _BankTransferCardState extends ConsumerState<BankTransferCard> {
  final _note = TextEditingController();
  XFile? _file;
  bool _uploading = false;
  bool _uploaded = false;

  @override
  void dispose() {
    _note.dispose();
    super.dispose();
  }

  Future<void> _choose() async {
    final x = await ImagePicker().pickImage(source: ImageSource.gallery, imageQuality: 85, maxWidth: 2000);
    if (x != null && mounted) setState(() => _file = x);
  }

  Future<void> _submit() async {
    final f = _file;
    if (f == null) return;
    final l10n = context.l10n;
    setState(() => _uploading = true);
    try {
      final bytes = await f.readAsBytes();
      if (bytes.length > 10 * 1024 * 1024) throw StateError(l10n.ckProofTooLarge);
      await ref.read(checkoutRepositoryProvider).uploadBankTransferProof(widget.orderNumber, fileName: f.name, bytes: bytes, note: _note.text);
      ref.invalidate(orderDetailProvider(widget.orderNumber));
      if (!mounted) return;
      setState(() => _uploaded = true);
      NawyToast.show(context, l10n.ckProofUploaded, type: ToastType.success);
    } catch (e) {
      if (mounted) NawyToast.show(context, e is StateError ? e.message : apiErrorText(l10n, e), type: ToastType.error);
    } finally {
      if (mounted) setState(() => _uploading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final order = ref.watch(orderDetailProvider(widget.orderNumber)).value;
    final bt = order?.bankTransfer;
    if (bt == null) return const SizedBox.shrink();
    final details = asMap(bt['details']) ?? bt;
    final alreadyUploaded = _uploaded || asString(bt['proof_uploaded_at']) != null;
    final fields = <(String, String)>[
      for (final (key, label) in [
        ('bank_name', l10n.ckBankName),
        ('account_name', l10n.ckBankAccountName),
        ('account_number', l10n.ckBankAccountNumber),
        ('iban', l10n.ckBankIban),
        ('swift', l10n.ckBankSwift),
        ('reference', l10n.ckBankReference),
      ])
        if ((asString(details[key]) ?? '').isNotEmpty) (label, asString(details[key])!),
    ];
    final amount = asNum(details['amount']);
    final instructions = asString(details['reference_instructions']);

    return SurfaceCard(
      id: 'success.bank',
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          Icon(LucideIcons.landmark, color: c.iconBrand),
          const SizedBox(width: NawySpace.s8),
          Expanded(child: Text(l10n.ckBankTitle, style: NawyText.titleSm.copyWith(color: c.textPrimary))),
        ]),
        const SizedBox(height: NawySpace.s4),
        Text(instructions ?? l10n.ckBankInstructions, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
        const SizedBox(height: NawySpace.s12),
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(NawySpace.s12),
          decoration: BoxDecoration(color: c.bgSurfaceAlt, borderRadius: BorderRadius.circular(NawyRadius.lg)),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            if (amount != null) _row(context, l10n.orderTotal, moneyStr(context, amount, asString(details['currency'])), copy: false),
            for (final (label, value) in fields) _row(context, label, value),
          ]),
        ),
        const SizedBox(height: NawySpace.s16),
        if (alreadyUploaded)
          TestId(
            id: 'success.bank.uploaded',
            child: Row(children: [
              Icon(LucideIcons.circleCheck, color: c.statusSuccess),
              const SizedBox(width: NawySpace.s8),
              Expanded(child: Text(l10n.ckProofUploaded, style: NawyText.bodyMdStrong.copyWith(color: c.statusSuccess))),
            ]),
          )
        else ...[
          Text(l10n.ckProofTitle, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
          Text(l10n.ckProofDesc, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
          const SizedBox(height: NawySpace.s12),
          NawyTextField(id: 'success.bank.note', label: l10n.ckProofNote, controller: _note),
          const SizedBox(height: NawySpace.s12),
          Row(children: [
            Expanded(
              child: NawyButton(
                id: 'success.bank.choose',
                label: _file?.name ?? l10n.ckProofChoose,
                icon: LucideIcons.upload,
                style: NawyButtonStyle.secondary,
                size: NawyButtonSize.medium,
                onPressed: _uploading ? null : _choose,
              ),
            ),
            const SizedBox(width: NawySpace.s8),
            NawyButton(
              id: 'success.bank.submit',
              label: l10n.ckProofSubmit,
              size: NawyButtonSize.medium,
              loading: _uploading,
              onPressed: _file == null ? null : _submit,
            ),
          ]),
        ],
      ]),
    );
  }

  Widget _row(BuildContext context, String label, String value, {bool copy = true}) {
    final c = context.colors;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: NawySpace.s4),
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Expanded(flex: 2, child: Text(label, style: NawyText.bodySm.copyWith(color: c.textTertiary))),
        Expanded(
          flex: 3,
          child: InkWell(
            onTap: !copy
                ? null
                : () {
                    Clipboard.setData(ClipboardData(text: value));
                    NawyToast.show(context, context.l10n.ckCopied, type: ToastType.success);
                  },
            child: Row(children: [
              Flexible(child: Text(value, textDirection: TextDirection.ltr, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary))),
              if (copy) ...[
                const SizedBox(width: NawySpace.s4),
                Icon(LucideIcons.copy, size: 14, color: c.iconSecondary),
              ],
            ]),
          ),
        ),
      ]),
    );
  }
}
