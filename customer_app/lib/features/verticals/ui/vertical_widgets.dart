import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/money.dart';
import '../../../core/widgets/widgets.dart';
import '../../home/ui/home_header.dart';
import '../data/vertical_models.dart';

/// Pops the vertical page, or goes Home when it was opened by URL.
void verticalBack(BuildContext context) {
  if (context.canPop()) {
    context.pop();
  } else {
    context.go(Routes.home);
  }
}

/// Teal vertical header (Figma 17 / 18 / 19 / 20 "Header (vertical)"): the
/// service pills with this vertical selected, then a search field that filters
/// the loaded list on the device (the vertical APIs have no text search, G49).
class VerticalHeader extends StatelessWidget {
  const VerticalHeader({
    super.key,
    required this.service,
    required this.idPrefix,
    this.hint = '',
    this.controller,
    this.onChanged,
  });

  final HomeService service;
  final String hint;

  /// Null hides the search field (Figma 20 has none).
  final TextEditingController? controller;
  final ValueChanged<String>? onChanged;
  final String idPrefix;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light,
      child: Container(
        decoration: BoxDecoration(
          color: c.bgHeader,
          borderRadius: const BorderRadiusDirectional.only(bottomStart: Radius.circular(24), bottomEnd: Radius.circular(24)),
        ),
        padding: EdgeInsets.only(top: MediaQuery.paddingOf(context).top + NawySpace.s8, bottom: NawySpace.s12),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            SizedBox(height: 32, child: ServicePills(selected: service, idPrefix: '$idPrefix.service')),
            if (controller != null) ...[
              const SizedBox(height: 10),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
                child: NawySearchBar(
                  id: '$idPrefix.search',
                  hint: hint,
                  controller: controller,
                  onChanged: onChanged,
                  showClear: controller!.text.isNotEmpty,
                  onBack: () => verticalBack(context),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

/// White app bar for vertical sub-pages (lists, forms).
PreferredSizeWidget verticalAppBar(BuildContext context, String title, {List<Widget>? actions, String backId = 'vertical.back'}) {
  final c = context.colors;
  return AppBar(
    backgroundColor: c.bgSurface,
    surfaceTintColor: Colors.transparent,
    elevation: 0,
    leading: TestId(
      id: backId,
      child: IconButton(icon: const Icon(LucideIcons.chevronLeftDir), tooltip: context.l10n.back, onPressed: () => verticalBack(context)),
    ),
    title: Text(title, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
    actions: actions,
  );
}

/// "AED 145,000" with the dirham sign; empty for null.
class VPrice extends StatelessWidget {
  const VPrice(this.value, this.currency, {super.key, this.style = NawyText.priceSm, this.suffix});
  final num? value;
  final String? currency;
  final TextStyle style;
  final String? suffix;

  @override
  Widget build(BuildContext context) {
    if (value == null) return const SizedBox.shrink();
    final c = context.colors;
    return Row(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.baseline,
      textBaseline: TextBaseline.alphabetic,
      children: [
        MoneyText(value, currency: currency, style: style.copyWith(color: style.color ?? c.textPrimary)),
        if (suffix != null) Text(' $suffix', style: NawyText.bodySm.copyWith(color: c.textSecondary)),
      ],
    );
  }
}

String shortDay(BuildContext context, DateTime? d) =>
    d == null ? '' : westernDigits(DateFormat('d MMM', context.lang).format(d));

String fullDay(BuildContext context, DateTime? d) =>
    d == null ? '' : westernDigits(DateFormat('d MMM y', context.lang).format(d));

/// "2 days ago" style label (falls back to a date after a week).
String agoLabel(BuildContext context, DateTime? d) {
  if (d == null) return '';
  final diff = DateTime.now().difference(d);
  final l10n = context.l10n;
  if (diff.inMinutes < 60) return l10n.agoMinutes(diff.inMinutes.clamp(1, 59));
  if (diff.inHours < 24) return l10n.agoHours(diff.inHours);
  if (diff.inDays < 7) return l10n.agoDays(diff.inDays);
  return fullDay(context, d);
}

/// Classified card (Figma 17 rail 220w / 17b full width).
class AdCard extends StatelessWidget {
  const AdCard({super.key, required this.ad, required this.onTap, this.width, this.imageHeight = 130, this.id});
  final ClassifiedAd ad;
  final VoidCallback onTap;
  final double? width;
  final double imageHeight;
  final String? id;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final rent = ad.purpose == 'rent';
    final meta = [if (ad.location != null) ad.location!, if (ad.createdAt != null) agoLabel(context, ad.createdAt)].join(' · ');
    return TestId(
      id: id ?? 'classifieds.ad.${ad.number}',
      child: SizedBox(
        width: width,
        child: Material(
          color: c.bgSurface,
          borderRadius: BorderRadius.circular(NawyRadius.lg),
          clipBehavior: Clip.antiAlias,
          child: InkWell(
            onTap: onTap,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Stack(children: [
                  NawyNetworkImage(url: ad.thumbnail, fit: BoxFit.cover, height: imageHeight, width: double.infinity),
                  if (ad.exclusive)
                    PositionedDirectional(
                      top: 12,
                      start: 12,
                      child: NawyTag(label: l10n.clsExclusive, background: c.brandAccent, foreground: c.textOnAccent),
                    ),
                  if (ad.imagesCount > 1)
                    PositionedDirectional(
                      bottom: 10,
                      start: 12,
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                        decoration: BoxDecoration(color: Colors.black54, borderRadius: BorderRadius.circular(NawyRadius.full)),
                        child: Text('1/${ad.imagesCount}', style: NawyText.caption.copyWith(color: Colors.white)),
                      ),
                    ),
                ]),
                Padding(
                  padding: const EdgeInsets.all(10),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(children: [
                        Flexible(child: VPrice(ad.price, ad.currency)),
                        const SizedBox(width: 6),
                        Text(rent ? l10n.clsForRent : l10n.clsForSale, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                      ]),
                      const SizedBox(height: 2),
                      Text(context.tr(ad.title), maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodyMd.copyWith(color: c.textPrimary)),
                      if (meta.isNotEmpty) ...[
                        const SizedBox(height: 2),
                        Row(children: [
                          Icon(LucideIcons.mapPin, size: 14, color: c.iconSecondary),
                          const SizedBox(width: 4),
                          Expanded(child: Text(meta, maxLines: 1, overflow: TextOverflow.ellipsis, style: NawyText.bodySm.copyWith(color: c.textSecondary))),
                        ]),
                      ],
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// Full-width gallery with a "1/N" counter and a round back button (Figma 17c / 18b).
class VerticalGallery extends StatefulWidget {
  const VerticalGallery({super.key, required this.images, this.height = 300, this.idPrefix = 'gallery', this.actions = const []});
  final List<String> images;
  final double height;
  final String idPrefix;
  final List<Widget> actions;

  @override
  State<VerticalGallery> createState() => _VerticalGalleryState();
}

class _VerticalGalleryState extends State<VerticalGallery> {
  int _page = 0;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final top = MediaQuery.paddingOf(context).top;
    final imgs = widget.images.isEmpty ? <String?>[null] : widget.images;
    return SizedBox(
      height: widget.height + top,
      child: Stack(children: [
        PageView.builder(
          itemCount: imgs.length,
          onPageChanged: (i) => setState(() => _page = i),
          itemBuilder: (_, i) => NawyNetworkImage(url: imgs[i], fit: BoxFit.cover, width: double.infinity, height: widget.height + top),
        ),
        PositionedDirectional(
          top: top + 8,
          start: 16,
          child: NawyIconButton(
            id: '${widget.idPrefix}.back',
            icon: LucideIcons.chevronLeftDir,
            tooltip: context.l10n.back,
            background: c.bgSurface,
            foreground: c.iconPrimary,
            onPressed: () => verticalBack(context),
          ),
        ),
        PositionedDirectional(top: top + 8, end: 16, child: Row(children: widget.actions)),
        if (imgs.length > 1)
          PositionedDirectional(
            bottom: 12,
            end: 16,
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
              decoration: BoxDecoration(color: Colors.black54, borderRadius: BorderRadius.circular(NawyRadius.full)),
              child: Text('${_page + 1}/${imgs.length}', style: NawyText.caption.copyWith(color: Colors.white)),
            ),
          ),
      ]),
    );
  }
}

/// Selectable chip row used by the vertical filters (Figma 17b / 18 / 19).
class ChipStrip extends StatelessWidget {
  const ChipStrip({super.key, required this.children});
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => SizedBox(
    height: 44,
    child: ListView.separated(
      scrollDirection: Axis.horizontal,
      padding: const EdgeInsets.symmetric(horizontal: NawySpace.gutter),
      itemCount: children.length,
      separatorBuilder: (_, _) => const SizedBox(width: NawySpace.s8),
      itemBuilder: (_, i) => Center(child: children[i]),
    ),
  );
}

/// Small labelled info chip (beds · baths style, inclusions).
class InfoPill extends StatelessWidget {
  const InfoPill(this.text, {super.key});
  final String text;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: c.bgSurfaceAlt, borderRadius: BorderRadius.circular(NawyRadius.md)),
      child: Text(text, style: NawyText.bodySm.copyWith(color: c.textPrimary)),
    );
  }
}

/// White rounded section card on the grey canvas.
class VCard extends StatelessWidget {
  const VCard({super.key, required this.child, this.title, this.id, this.padding = const EdgeInsets.all(NawySpace.s16)});
  final Widget child;
  final String? title;
  final String? id;
  final EdgeInsetsGeometry padding;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return TestId(
      id: id,
      child: Container(
        width: double.infinity,
        margin: const EdgeInsets.only(top: NawySpace.s8),
        padding: padding,
        decoration: BoxDecoration(color: c.bgSurface, borderRadius: BorderRadius.circular(NawyRadius.xl)),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (title != null) ...[
              Text(title!, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
              const SizedBox(height: NawySpace.s12),
            ],
            child,
          ],
        ),
      ),
    );
  }
}

/// Sticky bottom bar with up to two buttons (Figma 17c / 18b / 19b).
class VBottomBar extends StatelessWidget {
  const VBottomBar({super.key, required this.primary, this.secondary, this.leading});
  final Widget primary;
  final Widget? secondary;
  final Widget? leading;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Container(
      decoration: BoxDecoration(color: c.bgSurface, boxShadow: NawyShadows.e3),
      padding: EdgeInsets.fromLTRB(16, 12, 16, 12 + MediaQuery.paddingOf(context).bottom),
      child: Row(children: [
        if (leading != null) ...[Expanded(child: leading!), const SizedBox(width: 12)],
        if (secondary != null) ...[Expanded(child: secondary!), const SizedBox(width: 12)],
        Expanded(child: primary),
      ]),
    );
  }
}

/// Money label for plain strings.
String vMoney(BuildContext context, Object? v, String? cur) => Money.format(v, cur, lang: context.lang);

/// Labelled multi-line text field (messages, descriptions).
class MultiLineField extends StatelessWidget {
  const MultiLineField({super.key, required this.id, required this.label, required this.controller, this.hint, this.errorText, this.maxLength = 2000});
  final String id;
  final String label;
  final TextEditingController controller;
  final String? hint;
  final String? errorText;
  final int maxLength;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, mainAxisSize: MainAxisSize.min, children: [
      Text(label, style: NawyText.bodySmStrong.copyWith(color: c.textSecondary)),
      const SizedBox(height: NawySpace.s6),
      TestId(
        id: id,
        child: TextField(
          controller: controller,
          minLines: 3,
          maxLines: 6,
          maxLength: maxLength,
          decoration: InputDecoration(hintText: hint, errorText: errorText),
        ),
      ),
    ]);
  }
}
