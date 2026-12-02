import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../data/checkout_models.dart';

/// Card payment hand-off (PLAN §5 G8, API_CONTRACT §6.2). Android/iOS: the
/// gateway page opens in a WebView; when it navigates to the API's
/// `/checkout/payment/success/` or `/cancel/` return URL the WebView closes
/// and the app shows the order (success) or the cancel message. Web: the page
/// opens in a new tab and the customer confirms when done (the order screen
/// then shows the real payment status). A gift-card purchase
/// ([PaymentKind.giftCard]) returns to the purchases list instead, with a
/// success or failure message.
class PaymentScreen extends StatefulWidget {
  const PaymentScreen({super.key, required this.orderNumber, required this.url, this.kind = PaymentKind.order});
  final String orderNumber;
  final String url;
  final PaymentKind kind;

  @override
  State<PaymentScreen> createState() => _PaymentScreenState();
}

class _PaymentScreenState extends State<PaymentScreen> {
  WebViewController? _web;
  int _progress = 0;
  bool _handled = false;

  @override
  void initState() {
    super.initState();
    if (kIsWeb) {
      launchUrl(Uri.parse(widget.url), webOnlyWindowName: '_blank');
      return;
    }
    _web = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setNavigationDelegate(NavigationDelegate(
        onProgress: (p) => mounted ? setState(() => _progress = p) : null,
        onNavigationRequest: (req) => _intercept(req.url) ? NavigationDecision.prevent : NavigationDecision.navigate,
        onPageStarted: (url) => _intercept(url),
      ))
      ..loadRequest(Uri.parse(widget.url));
  }

  /// True when [url] is a return URL (and the screen was closed for it).
  bool _intercept(String url) {
    final r = paymentReturnOf(url);
    if (r == PaymentReturn.none || _handled) return r != PaymentReturn.none;
    _handled = true;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      if (r == PaymentReturn.success) {
        _succeeded();
      } else {
        _cancelled();
      }
    });
    return true;
  }

  void _succeeded() {
    if (widget.kind == PaymentKind.giftCard) {
      NawyToast.show(context, context.l10n.gsPaid(widget.orderNumber), type: ToastType.success);
      context.go(Routes.giftCardPurchases);
    } else {
      context.go(Routes.orderSuccess(widget.orderNumber));
    }
  }

  void _cancelled() {
    if (widget.kind == PaymentKind.giftCard) {
      NawyToast.show(context, context.l10n.gsPaymentFailed, type: ToastType.error);
      context.go(Routes.giftCardPurchases);
    } else {
      NawyToast.show(context, context.l10n.checkoutPaymentCancelled, type: ToastType.error);
      context.go(Routes.order(widget.orderNumber));
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return Scaffold(
      backgroundColor: c.bgSurface,
      appBar: AppBar(
        backgroundColor: c.bgSurface,
        leading: TestId(
          id: 'pay.close',
          child: CloseButton(onPressed: _cancelled),
        ),
        title: Text(l10n.checkoutPaymentTitle, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
        bottom: _web == null || _progress >= 100
            ? null
            : PreferredSize(preferredSize: const Size.fromHeight(2), child: LinearProgressIndicator(value: _progress / 100, minHeight: 2)),
      ),
      body: _web != null
          ? WebViewWidget(controller: _web!)
          : Padding(
              padding: const EdgeInsets.all(NawySpace.s24),
              child: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                Text(l10n.checkoutPaymentWeb, textAlign: TextAlign.center, style: NawyText.bodyLg.copyWith(color: c.textPrimary)),
                const SizedBox(height: NawySpace.s24),
                NawyButton(
                  id: 'pay.done',
                  label: l10n.checkoutPaymentDone,
                  expand: true,
                  onPressed: _succeeded,
                ),
                const SizedBox(height: NawySpace.s12),
                NawyButton(
                  id: 'pay.open',
                  label: l10n.checkoutPaymentOpen,
                  style: NawyButtonStyle.secondary,
                  expand: true,
                  onPressed: () => launchUrl(Uri.parse(widget.url), webOnlyWindowName: '_blank'),
                ),
              ]),
            ),
    );
  }
}
