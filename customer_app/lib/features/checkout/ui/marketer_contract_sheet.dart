import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:printing/printing.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../data/checkout_models.dart';
import '../data/checkout_repository.dart';

/// Marketer contract review (storefront `checkout/marketer-contract-modal`):
/// the customer reads the marketer's active contract (text: scrolled to the
/// end; PDF: pages shown + "I have read" ticked) and accepts it. Pops the
/// acceptance id, or null when closed.
class MarketerContractSheet extends ConsumerStatefulWidget {
  const MarketerContractSheet({super.key, required this.marketerId});
  final String marketerId;

  static Future<String?> show(BuildContext context, String marketerId) => showModalBottomSheet<String>(
        context: context,
        useRootNavigator: true,
        isScrollControlled: true,
        showDragHandle: false,
        constraints: BoxConstraints(maxHeight: MediaQuery.sizeOf(context).height * 0.9),
        builder: (_) => MarketerContractSheet(marketerId: marketerId),
      );

  @override
  ConsumerState<MarketerContractSheet> createState() => _MarketerContractSheetState();
}

class _MarketerContractSheetState extends ConsumerState<MarketerContractSheet> {
  late final Future<MarketerContract?> _contract = ref.read(checkoutRepositoryProvider).marketerContract(widget.marketerId);
  Future<List<PdfRaster>>? _pages;
  Uint8List? _pdf;
  bool _scrolledToEnd = false;
  bool _confirmed = false;
  bool _accepting = false;
  String? _error;

  Future<List<PdfRaster>> _loadPdf() async {
    final bytes = await ref.read(checkoutRepositoryProvider).contractPdf(widget.marketerId);
    _pdf = bytes;
    return Printing.raster(bytes, dpi: 110).toList();
  }

  Future<void> _accept(MarketerContract contract) async {
    final l10n = context.l10n;
    setState(() {
      _accepting = true;
      _error = null;
    });
    try {
      final id = await ref.read(checkoutRepositoryProvider).acceptMarketerContract(widget.marketerId, contract.versionId);
      if (mounted) Navigator.of(context).pop(id);
    } catch (e) {
      if (mounted) {
        setState(() {
          _accepting = false;
          _error = apiErrorText(l10n, e);
        });
      }
    }
  }


  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return FutureBuilder<MarketerContract?>(
      future: _contract,
      builder: (context, snap) {
        final contract = snap.data;
        final title = contract == null || contract.title.isEmpty ? l10n.ckContractTitle : context.tr(contract.title);
        Widget body;
        if (snap.connectionState != ConnectionState.done) {
          body = const Padding(padding: EdgeInsets.all(NawySpace.s24), child: Center(child: CircularProgressIndicator()));
        } else if (snap.hasError || contract == null) {
          body = Text(snap.hasError ? apiErrorText(l10n, snap.error!) : l10n.ckContractLoadFailed,
              style: NawyText.bodyMd.copyWith(color: c.statusError));
        } else if (contract.isPdf) {
          _pages ??= _loadPdf();
          body = Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            Text(l10n.ckContractNotice, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
            const SizedBox(height: NawySpace.s12),
            FutureBuilder<List<PdfRaster>>(
              future: _pages,
              builder: (context, pages) {
                if (pages.hasError) return Text(l10n.ckContractLoadFailed, style: NawyText.bodyMd.copyWith(color: c.statusError));
                if (!pages.hasData) return const Padding(padding: EdgeInsets.all(NawySpace.s24), child: Center(child: CircularProgressIndicator()));
                return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  for (final p in pages.data!) ...[
                    DecoratedBox(
                      decoration: BoxDecoration(border: Border.all(color: c.borderDefault)),
                      child: Image(image: PdfRasterImage(p), fit: BoxFit.fitWidth),
                    ),
                    const SizedBox(height: NawySpace.s8),
                  ],
                  Align(
                    alignment: AlignmentDirectional.centerStart,
                    child: TextButton.icon(
                      onPressed: _pdf == null ? null : () => Printing.sharePdf(bytes: _pdf!, filename: 'contract.pdf'),
                      icon: const Icon(LucideIcons.download, size: 16),
                      label: Text(l10n.ckContractDownload),
                    ),
                  ),
                ]);
              },
            ),
          ]);
        } else {
          body = Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            Text(l10n.ckContractNotice, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
            const SizedBox(height: NawySpace.s12),
            Container(
              padding: const EdgeInsets.all(NawySpace.s12),
              decoration: BoxDecoration(color: c.bgSurfaceAlt, borderRadius: BorderRadius.circular(NawyRadius.md)),
              child: Text(contract.text ?? '', style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
            ),
          ]);
        }

        final canAccept = contract != null && (contract.isPdf ? _confirmed : _scrolledToEnd) && !_accepting;
        final footer = contract == null
            ? null
            : Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                if (contract.isPdf)
                  InkWell(
                    onTap: () => setState(() => _confirmed = !_confirmed),
                    child: Row(children: [
                      NawyCheckbox(id: 'checkout.contract.read', value: _confirmed, onChanged: (v) => setState(() => _confirmed = v)),
                      Expanded(child: Text(l10n.ckContractReadConfirm, style: NawyText.bodySm.copyWith(color: c.textPrimary))),
                    ]),
                  )
                else if (!_scrolledToEnd)
                  Padding(
                    padding: const EdgeInsets.only(bottom: NawySpace.s8),
                    child: Text(l10n.ckContractScrollHint, style: NawyText.bodySm.copyWith(color: c.textTertiary)),
                  ),
                if (_error != null)
                  Padding(
                    padding: const EdgeInsets.only(bottom: NawySpace.s8),
                    child: Text(_error!, style: NawyText.bodySm.copyWith(color: c.statusError)),
                  ),
                NawyButton(
                  id: 'checkout.contract.accept',
                  label: l10n.ckContractAccept,
                  expand: true,
                  loading: _accepting,
                  onPressed: canAccept ? () => _accept(contract) : null,
                ),
              ]);

        // Text contracts: Accept unlocks once the end has been on screen.
        final gateText = contract != null && !contract.isPdf;
        return NotificationListener<ScrollNotification>(
          onNotification: (n) {
            if (gateText && !_scrolledToEnd && n.metrics.extentAfter <= 8) setState(() => _scrolledToEnd = true);
            return false;
          },
          child: NotificationListener<ScrollMetricsNotification>(
            onNotification: (n) {
              if (gateText && !_scrolledToEnd && n.metrics.extentAfter <= 8) {
                WidgetsBinding.instance.addPostFrameCallback((_) {
                  if (mounted && !_scrolledToEnd) setState(() => _scrolledToEnd = true);
                });
              }
              return false;
            },
            child: NawySheetScaffold(id: 'checkout.contract.sheet', title: title, footer: footer, child: body),
          ),
        );
      },
    );
  }
}
