import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:printing/printing.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../checkout/data/price_breakdown.dart';
import '../../checkout/ui/commerce_widgets.dart';
import '../../checkout/ui/order_success_screen.dart';
import '../data/orders_repository.dart';
import 'invoice_pdf.dart';

/// Invoice (`/api-orders/{n}/invoice`, G4): rendered in-app, "Share PDF"
/// builds the PDF on the device and opens the system share / download.
class InvoiceScreen extends ConsumerStatefulWidget {
  const InvoiceScreen({super.key, required this.orderNumber});
  final String orderNumber;

  @override
  ConsumerState<InvoiceScreen> createState() => _InvoiceScreenState();
}

class _InvoiceScreenState extends ConsumerState<InvoiceScreen> {
  bool _sharing = false;

  Future<void> _share() async {
    final inv = ref.read(invoiceProvider(widget.orderNumber)).value;
    if (inv == null) return;
    final l10n = context.l10n;
    final lang = context.lang;
    setState(() => _sharing = true);
    try {
      final bytes = await buildInvoicePdf(
        inv,
        lang: lang,
        addressLine: inv.order.addressLine(lang),
        paymentLabel: paymentMethodLabel(context, inv.order.paymentMethod),
        labels: InvoiceLabels(
          title: l10n.invoiceTitle,
          orderNumber: l10n.orderNumber,
          date: l10n.invoiceDate,
          payment: l10n.orderPayment,
          deliverTo: l10n.invoiceBillTo,
          seller: l10n.invoiceSeller,
          item: l10n.invoiceItem,
          qty: l10n.invoiceQty,
          amount: l10n.invoiceAmount,
          total: l10n.orderTotal,
          lineLabel: (l) => breakdownLabel(l10n, l),
        ),
      );
      await Printing.sharePdf(bytes: bytes, filename: 'invoice-${widget.orderNumber}.pdf');
    } catch (e) {
      if (mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    } finally {
      if (mounted) setState(() => _sharing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final async = ref.watch(invoiceProvider(widget.orderNumber));
    final inv = async.value;
    Widget body;
    if (inv == null && async.hasError) {
      body = ErrorState(error: async.error!, onRetry: () => ref.invalidate(invoiceProvider(widget.orderNumber)));
    } else if (inv == null) {
      body = const Center(child: CircularProgressIndicator());
    } else {
      final o = inv.order;
      body = ListView(padding: const EdgeInsets.all(NawySpace.gutter), children: [
        SurfaceCard(
          id: 'invoice.header',
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(l10n.invoiceTitle, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
            const SizedBox(height: NawySpace.s8),
            Text('${l10n.orderNumber}: ${o.number}', style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
            if (o.placedAt != null) Text(dateTime(context, o.placedAt!), style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
            Text('${l10n.orderPayment}: ${paymentMethodLabel(context, o.paymentMethod)}', style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
            const SizedBox(height: NawySpace.s8),
            Text(l10n.invoiceBillTo, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
            Text('${o.address['recipient_name'] ?? ''} · ${o.addressLine(context.lang)}', style: NawyText.bodySm.copyWith(color: c.textSecondary)),
          ]),
        ),
        for (final (seller, lines) in inv.lines) ...[
          const SizedBox(height: NawySpace.s12),
          SurfaceCard(
            child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              Text(l10n.invoiceSeller(seller), style: NawyText.bodyMdStrong.copyWith(color: c.textBrand)),
              for (final l in lines)
                Padding(
                  padding: const EdgeInsets.only(top: NawySpace.s8),
                  child: Row(children: [
                    Expanded(child: Text('${context.tr(l.name)} × ${l.quantity}', style: NawyText.bodyMd.copyWith(color: c.textPrimary))),
                    MoneyText(l.total, currency: o.currency, keepFraction: true, style: NawyText.bodyMdStrong.copyWith(color: c.textPrimary)),
                  ]),
                ),
            ]),
          ),
        ],
        const SizedBox(height: NawySpace.s12),
        PriceBreakdownCard(id: 'invoice.summary', title: l10n.orderPaymentSummary, breakdown: PriceBreakdown.fromOrderSummary(o.summary, currency: o.currency)),
      ]);
    }
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(backgroundColor: c.bgSurface, title: Text(l10n.invoiceTitle, style: NawyText.titleSm.copyWith(color: c.textPrimary))),
      body: body,
      bottomNavigationBar: inv == null ? null : StickyActionBar(id: 'invoice.share', label: l10n.invoiceShare, loading: _sharing, onPressed: _share),
    );
  }
}
