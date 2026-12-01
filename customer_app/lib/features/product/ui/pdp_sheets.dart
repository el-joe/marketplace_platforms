import 'package:flutter/material.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../data/pdp.dart';

/// More offers (Figma 07c `16:3515`): one card per seller offer; choosing one
/// returns its listing id (the PDP switches to that listing).
class MoreOffersSheet extends StatelessWidget {
  const MoreOffersSheet({super.key, required this.offers, required this.currentListingId});

  final List<SellerOffer> offers;
  final String currentListingId;

  static Future<String?> show(BuildContext context, List<SellerOffer> offers, String current) => NawyBottomSheet.show<String>(
        context,
        title: context.l10n.offersForItem(offers.length),
        id: 'offers.sheet',
        child: MoreOffersSheet(offers: offers, currentListingId: current),
      );

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        for (final o in offers)
          Padding(
            padding: const EdgeInsets.only(bottom: NawySpace.s12),
            child: TestId(
              id: 'offers.${o.listingId}',
              child: Material(
                color: c.bgSurface,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(NawyRadius.lg),
                  side: BorderSide(
                    color: o.listingId == currentListingId ? c.borderSelected : c.borderDefault,
                    width: o.listingId == currentListingId ? 1.5 : 1,
                  ),
                ),
                child: InkWell(
                  borderRadius: BorderRadius.circular(NawyRadius.lg),
                  onTap: () => Navigator.of(context).pop(o.listingId),
                  child: Padding(
                    padding: const EdgeInsets.all(NawySpace.s12),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              MoneyText(o.price, currency: o.currency, keepFraction: true, style: NawyText.priceMd.copyWith(color: c.textPrimary)),
                              const SizedBox(height: 4),
                              Wrap(crossAxisAlignment: WrapCrossAlignment.center, spacing: 6, children: [
                                Text(l10n.soldBy(o.sellerName), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                                if (o.sellerRating != null && o.sellerRating! > 0)
                                  Row(mainAxisSize: MainAxisSize.min, children: [
                                    Icon(Icons.star_rounded, size: 14, color: c.brandAccent),
                                    Text(o.sellerRating!.toStringAsFixed(1), style: NawyText.bodySmStrong.copyWith(color: c.textPrimary)),
                                  ]),
                              ]),
                              const SizedBox(height: 6),
                              DeliveryTag(badge: o.shippingBadge),
                            ],
                          ),
                        ),
                        NawyRadio(selected: o.listingId == currentListingId),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
      ],
    );
  }
}

/// Size guide sheet: the guide table (`product.size_guide`) and/or image.
class SizeGuideSheet extends StatelessWidget {
  const SizeGuideSheet({super.key, this.guide, this.imageUrl});

  final SizeGuide? guide;
  final String? imageUrl;

  static Future<void> show(BuildContext context, {SizeGuide? guide, String? imageUrl}) => NawyBottomSheet.show<void>(
        context,
        title: guide != null && guide.title.isNotEmpty ? context.tr(guide.title) : context.l10n.sizeGuide,
        id: 'sizeguide.sheet',
        child: SizeGuideSheet(guide: guide, imageUrl: imageUrl),
      );

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final g = guide;
    final img = g?.imageUrl ?? imageUrl;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      mainAxisSize: MainAxisSize.min,
      children: [
        if (g != null && g.intro.isNotEmpty) ...[
          Text(context.tr(g.intro), style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
          const SizedBox(height: NawySpace.s12),
        ],
        if (g != null && g.rows.isNotEmpty)
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: DataTable(
              headingRowHeight: 40,
              dataRowMinHeight: 36,
              dataRowMaxHeight: 40,
              horizontalMargin: 8,
              columnSpacing: 20,
              headingTextStyle: NawyText.labelSm.copyWith(color: c.textPrimary),
              dataTextStyle: NawyText.bodySm.copyWith(color: c.textPrimary),
              columns: [
                DataColumn(label: Text(context.l10n.size)),
                for (final col in g.columns) DataColumn(label: Text('${context.tr(col.$2)}${g.unit != null ? ' (${g.unit})' : ''}')),
              ],
              rows: [
                for (final r in g.rows)
                  DataRow(cells: [
                    DataCell(Text(r.$1, style: NawyText.labelSm)),
                    for (final col in g.columns) DataCell(Text(r.$2[col.$1] ?? '–')),
                  ]),
              ],
            ),
          ),
        if (g != null && g.howToMeasure.isNotEmpty) ...[
          const SizedBox(height: NawySpace.s12),
          Text(context.l10n.howToMeasure, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
          const SizedBox(height: 4),
          Text(context.tr(g.howToMeasure), style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
        ],
        if (img != null) ...[
          const SizedBox(height: NawySpace.s12),
          NawyNetworkImage(url: img, borderRadius: BorderRadius.circular(NawyRadius.md), background: c.bgSurface),
        ],
      ],
    );
  }
}

/// Quantity picker for the sticky bar's QTY tile.
class QtySheet extends StatelessWidget {
  const QtySheet({super.key, required this.current, required this.max});

  final int current;
  final int max;

  static Future<int?> show(BuildContext context, {required int current, required int max}) =>
      NawyBottomSheet.show<int>(context, title: context.l10n.quantity, id: 'qty.sheet', child: QtySheet(current: current, max: max));

  @override
  Widget build(BuildContext context) => Wrap(
        spacing: NawySpace.s8,
        runSpacing: NawySpace.s8,
        children: [
          for (var i = 1; i <= max; i++)
            SizedBox(
              width: 56,
              child: NawyChip(
                id: 'qty.$i',
                label: '$i',
                type: NawyChipType.choice,
                selected: i == current,
                onTap: () => Navigator.of(context).pop(i),
              ),
            ),
        ],
      );
}

/// Full-screen gallery with pinch / double-tap zoom.
class GalleryViewer extends StatefulWidget {
  const GalleryViewer({super.key, required this.images, required this.initial});

  final List<String> images;
  final int initial;

  static Future<void> open(BuildContext context, List<String> images, int initial) => Navigator.of(context, rootNavigator: true).push(
        MaterialPageRoute<void>(fullscreenDialog: true, builder: (_) => GalleryViewer(images: images, initial: initial)),
      );

  @override
  State<GalleryViewer> createState() => _GalleryViewerState();
}

class _GalleryViewerState extends State<GalleryViewer> {
  late final _pc = PageController(initialPage: widget.initial);
  late int _i = widget.initial;
  final _tc = <int, TransformationController>{};

  TransformationController _ctrl(int i) => _tc.putIfAbsent(i, TransformationController.new);

  @override
  void dispose() {
    _pc.dispose();
    for (final t in _tc.values) {
      t.dispose();
    }
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Scaffold(
      backgroundColor: c.bgSurface,
      appBar: AppBar(
        backgroundColor: c.bgSurface,
        leading: TestId(
          id: 'gallery.close',
          child: IconButton(icon: const Icon(LucideIcons.x), tooltip: context.l10n.close, onPressed: () => Navigator.of(context).pop()),
        ),
        title: Text('${_i + 1} / ${widget.images.length}', style: NawyText.titleSm),
        centerTitle: true,
      ),
      body: Column(children: [
        Expanded(
          child: PageView.builder(
            controller: _pc,
            itemCount: widget.images.length,
            onPageChanged: (i) => setState(() => _i = i),
            itemBuilder: (context, i) => GestureDetector(
              onDoubleTap: () {
                final t = _ctrl(i);
                t.value = t.value.getMaxScaleOnAxis() > 1.01 ? Matrix4.identity() : (Matrix4.identity()..scaleByDouble(2.5, 2.5, 1, 1));
              },
              child: InteractiveViewer(
                transformationController: _ctrl(i),
                minScale: 1,
                maxScale: 5,
                child: Center(child: NawyNetworkImage(url: widget.images[i], background: c.bgSurface)),
              ),
            ),
          ),
        ),
        SizedBox(
          height: 72,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.all(NawySpace.s8),
            itemCount: widget.images.length,
            separatorBuilder: (_, _) => const SizedBox(width: 8),
            itemBuilder: (context, i) => GestureDetector(
              onTap: () => _pc.jumpToPage(i),
              child: Container(
                width: 56,
                decoration: BoxDecoration(
                  border: Border.all(color: i == _i ? c.borderSelected : c.borderDefault, width: i == _i ? 2 : 1),
                  borderRadius: BorderRadius.circular(NawyRadius.md),
                ),
                child: NawyNetworkImage(url: widget.images[i], borderRadius: BorderRadius.circular(NawyRadius.md - 1)),
              ),
            ),
          ),
        ),
        SizedBox(height: MediaQuery.paddingOf(context).bottom),
      ]),
    );
  }
}
