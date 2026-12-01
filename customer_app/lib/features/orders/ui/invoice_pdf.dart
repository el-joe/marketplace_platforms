import 'dart:typed_data';

import 'package:flutter/services.dart' show rootBundle;
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;

import '../../../core/utils/money.dart';
import '../../checkout/data/price_breakdown.dart';
import '../data/order_models.dart';

/// Labels the PDF needs (from the app's l10n, so EN/AR follow the app).
class InvoiceLabels {
  const InvoiceLabels({
    required this.title,
    required this.orderNumber,
    required this.date,
    required this.payment,
    required this.deliverTo,
    required this.seller,
    required this.item,
    required this.qty,
    required this.amount,
    required this.total,
    required this.lineLabel,
  });
  final String title;
  final String orderNumber;
  final String date;
  final String payment;
  final String deliverTo;
  final String Function(String) seller;
  final String item;
  final String qty;
  final String amount;
  final String total;
  final String Function(BreakdownLine) lineLabel;
}

/// Builds the invoice PDF on the device from `/api-orders/{n}/invoice` JSON
/// (the API has no PDF endpoint). Cairo is embedded so Arabic renders, and the
/// page direction follows the app language.
Future<Uint8List> buildInvoicePdf(Invoice inv, {required String lang, required InvoiceLabels labels, required String addressLine, required String paymentLabel}) async {
  final regular = pw.Font.ttf(await rootBundle.load('assets/fonts/Cairo-Regular.ttf'));
  final bold = pw.Font.ttf(await rootBundle.load('assets/fonts/Cairo-Bold.ttf'));
  final o = inv.order;
  final cur = o.currency;
  String money(num v) => Money.format(v, cur, lang: lang, keepFraction: true);
  final rtl = lang == 'ar';
  final teal = PdfColor.fromInt(0xFF06807F);
  final b = PriceBreakdown.fromOrderSummary(o.summary, currency: cur);

  final doc = pw.Document(theme: pw.ThemeData.withFont(base: regular, bold: bold));
  doc.addPage(pw.MultiPage(
    pageFormat: PdfPageFormat.a4,
    textDirection: rtl ? pw.TextDirection.rtl : pw.TextDirection.ltr,
    margin: const pw.EdgeInsets.all(32),
    build: (ctx) => [
      pw.Row(mainAxisAlignment: pw.MainAxisAlignment.spaceBetween, children: [
        pw.Text('Nawy', style: pw.TextStyle(font: bold, fontSize: 24, color: teal)),
        pw.Text(labels.title, style: pw.TextStyle(font: bold, fontSize: 20)),
      ]),
      pw.SizedBox(height: 16),
      pw.Text('${labels.orderNumber}: ${o.number}'),
      if (o.placedAt != null) pw.Text('${labels.date}: ${o.placedAt!.toLocal().toIso8601String().substring(0, 10)}'),
      pw.Text('${labels.payment}: $paymentLabel'),
      pw.SizedBox(height: 8),
      pw.Text('${labels.deliverTo}: ${o.address['recipient_name'] ?? ''}', style: pw.TextStyle(font: bold)),
      pw.Text(addressLine),
      pw.SizedBox(height: 16),
      for (final (seller, lines) in inv.lines) ...[
        pw.Text(labels.seller(seller), style: pw.TextStyle(font: bold, color: teal)),
        pw.SizedBox(height: 4),
        pw.TableHelper.fromTextArray(
          headerStyle: pw.TextStyle(font: bold),
          headerDecoration: const pw.BoxDecoration(color: PdfColor.fromInt(0xFFE6F3F3)),
          cellAlignment: pw.Alignment.centerLeft,
          headers: [labels.item, labels.qty, labels.amount],
          data: [
            for (final l in lines) [l.name.resolve(lang), '${l.quantity}', money(l.total)],
          ],
        ),
        pw.SizedBox(height: 12),
      ],
      pw.Divider(),
      for (final l in b.lines)
        pw.Row(mainAxisAlignment: pw.MainAxisAlignment.spaceBetween, children: [
          pw.Text(labels.lineLabel(l)),
          pw.Text(l.free ? '0' : '${l.isCredit ? '- ' : ''}${money(l.amount.abs())}'),
        ]),
      pw.Divider(),
      pw.Row(mainAxisAlignment: pw.MainAxisAlignment.spaceBetween, children: [
        pw.Text(labels.total, style: pw.TextStyle(font: bold, fontSize: 14)),
        pw.Text(money(b.total), style: pw.TextStyle(font: bold, fontSize: 14)),
      ]),
    ],
  ));
  return doc.save();
}
