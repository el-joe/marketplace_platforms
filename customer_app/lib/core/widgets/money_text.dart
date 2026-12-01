import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

import '../i18n/locale_controller.dart';
import '../utils/currency_registry.dart';
import '../utils/money.dart';
import 'network_image.dart';

/// Currency mark for [code] in the style's colour (DESIGN.md §2.3).
///
/// When `/currencies` says `symbol_type: image` (AED, the UAE dirham sign) the
/// symbol is drawn at about cap height instead of the text code: from the
/// bundled vector when we have one (AED), else from `symbol_image_url`. Text
/// currencies show `Money.label` (`EGP` in EN, `ج.م` in AR).
class CurrencyLabel extends StatelessWidget {
  const CurrencyLabel({super.key, required this.code, required this.style});

  final String? code;
  final TextStyle style;

  /// True when [code] renders as an image symbol (no text baseline).
  static bool isImage(String? code) {
    final info = CurrencyRegistry.of(code);
    return info != null && info.usesImage && (CurrencyRegistry.bundledSymbolAsset(code) != null || info.symbolImageUrl != null);
  }

  /// Symbol box height for a text style: ~0.72 × font size, i.e. the cap height of Cairo.
  static double symbolHeight(TextStyle s) => (s.fontSize ?? 14) * 0.72;

  @override
  Widget build(BuildContext context) {
    final info = CurrencyRegistry.of(code);
    if (info != null && info.usesImage) {
      final h = symbolHeight(style);
      final asset = CurrencyRegistry.bundledSymbolAsset(code);
      final semantic = Money.label(code, context.lang);
      if (asset != null) {
        return SvgPicture.asset(
          asset,
          height: h,
          width: h * 330 / 288,
          colorFilter: ColorFilter.mode(style.color ?? DefaultTextStyle.of(context).style.color ?? Colors.black, BlendMode.srcIn),
          semanticsLabel: semantic,
        );
      }
      if (info.symbolImageUrl != null) {
        return SizedBox(
          height: h,
          width: h * 1.15,
          child: NawyNetworkImage(url: info.symbolImageUrl, background: Colors.transparent, semanticLabel: semantic),
        );
      }
    }
    return Text(Money.label(code, context.lang), style: style);
  }
}

/// An amount with its currency mark, e.g. `AED 1,055` / `1,055 د.إ` (or the
/// dirham sign). Use for inline money (sheet rows, totals, warranty prices);
/// product prices use `PriceView`.
class MoneyText extends StatelessWidget {
  const MoneyText(
    this.value, {
    super.key,
    required this.currency,
    required this.style,
    this.currencyStyle,
    this.keepFraction = false,
    this.prefix,
  });

  final Object? value;
  final String? currency;
  final TextStyle style;

  /// Style of the currency mark; defaults to [style].
  final TextStyle? currencyStyle;
  final bool keepFraction;

  /// Optional leading text (e.g. "Cart total: ").
  final String? prefix;

  @override
  Widget build(BuildContext context) {
    final cs = currencyStyle ?? style;
    final amount = Money.amount(value, currency, keepFraction: keepFraction);
    final label = CurrencyLabel(code: currency, style: cs);
    return Semantics(
      label: '${prefix ?? ''}${Money.format(value, currency, lang: context.lang, keepFraction: keepFraction)}',
      excludeSemantics: true,
      child: Text.rich(
        TextSpan(children: [
          if (prefix != null) TextSpan(text: prefix, style: style),
          // Image symbols sit on the baseline (they have no baseline of their own,
          // and asking for one breaks IntrinsicHeight rows); text labels align by baseline.
          WidgetSpan(
            alignment: CurrencyLabel.isImage(currency) ? PlaceholderAlignment.aboveBaseline : PlaceholderAlignment.baseline,
            baseline: TextBaseline.alphabetic,
            child: label,
          ),
          const TextSpan(text: ' '),
          TextSpan(text: amount, style: style),
        ]),
        style: style,
      ),
    );
  }
}
