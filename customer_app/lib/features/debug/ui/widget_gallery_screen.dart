import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/models/product_summary.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/translated.dart';
import '../../../core/widgets/widgets.dart';

/// Hidden debug route `/debug/widgets`: every shared widget with sample data.
/// Reached from Account (debug builds or `--dart-define=SHOW_DEBUG_TOOLS=true`)
/// or by deep link.
class WidgetGalleryScreen extends ConsumerStatefulWidget {
  const WidgetGalleryScreen({super.key});

  @override
  ConsumerState<WidgetGalleryScreen> createState() => _WidgetGalleryScreenState();
}

class _WidgetGalleryScreenState extends ConsumerState<WidgetGalleryScreen> {
  int _seg = 0;
  int _qty = 1;
  int _qtyPdp = 2;
  bool _switch = true;
  bool _check = true;
  bool _wish = false;
  String _chip = 'M';

  static const _sample = ProductSummary(
    listingId: 'demo-1',
    listingType: 'vendor',
    urlParam: 'demo-1',
    name: Translated(en: 'Wireless Noise Cancelling Headphones, 30h battery, Midnight Black', ar: 'سماعات لاسلكية بخاصية إلغاء الضوضاء، بطارية 30 ساعة، أسود'),
    imageUrl: 'https://api.nawyweb.com/storage/products/images/0wrLiGJ9BKWXzW870QunKblLdNGbGAHQPW3rVYxo.jpg',
    price: 2799,
    compareAtPrice: 5099,
    currency: 'AED',
    ratingAvg: 4.7,
    ratingCount: 53900,
    isBestSeller: true,
    isSponsored: true,
  );

  static const _sampleApiBadge = ProductSummary(
    listingId: 'demo-2',
    listingType: 'admin',
    urlParam: 'demo-2',
    name: Translated(en: 'Smart Air Fryer 5.5L', ar: 'قلاية هوائية ذكية 5.5 لتر'),
    price: 349.5,
    currency: 'AED',
    shippingBadge: ShippingBadge(label: Translated(en: 'Express Delivery', ar: 'التوصيل السريع'), colorHex: '#3866DF', textColorHex: '#FFFFFF'),
  );

  Widget _section(String title, List<Widget> children) => Padding(
        padding: const EdgeInsets.only(bottom: NawySpace.s24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(title, style: NawyText.titleMd.copyWith(color: context.colors.textPrimary)),
            const SizedBox(height: NawySpace.s12),
            ...children,
          ],
        ),
      );

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.widgetGallery)),
      body: ListView(
        padding: const EdgeInsets.all(NawySpace.gutter),
        children: [
          _section('Colours', [
            Wrap(spacing: 6, runSpacing: 6, children: [
              for (final col in [c.brandPrimary, c.brandPrimaryPressed, c.brandPrimarySubtle, c.brandAccent, c.bgCanvas, c.bgInverse, c.textSecondary, c.textLink, c.textPositive, c.statusError, c.statusWarning, c.badgeBestseller])
                Container(width: 36, height: 36, decoration: BoxDecoration(color: col, borderRadius: BorderRadius.circular(8), border: Border.all(color: c.borderDefault))),
            ]),
          ]),
          _section('Type', [
            for (final (n, s) in [('display', NawyText.display), ('title/lg', NawyText.titleLg), ('title/md', NawyText.titleMd), ('body/md', NawyText.bodyMd), ('caption', NawyText.caption), ('price/lg', NawyText.priceLg)])
              Text('$n  ناوي Nawy 2,799', style: s.copyWith(color: c.textPrimary)),
          ]),
          _section('Buttons', [
            Wrap(spacing: 8, runSpacing: 8, children: [
              NawyButton(label: 'Primary', onPressed: () {}, size: NawyButtonSize.medium, id: 'gallery.btn.primary'),
              NawyButton(label: 'Secondary', onPressed: () {}, style: NawyButtonStyle.secondary, size: NawyButtonSize.medium),
              NawyButton(label: 'Accent', onPressed: () {}, style: NawyButtonStyle.accent, size: NawyButtonSize.medium),
              NawyButton(label: 'Ghost', onPressed: () {}, style: NawyButtonStyle.ghost, size: NawyButtonSize.medium),
              NawyButton(label: 'Small', onPressed: () {}, size: NawyButtonSize.small),
              const NawyButton(label: 'Disabled', onPressed: null, size: NawyButtonSize.medium),
              NawyButton(label: 'Loading', onPressed: () {}, loading: true, size: NawyButtonSize.medium),
            ]),
            const SizedBox(height: 8),
            NawyButton(label: l10n.addToCart, onPressed: () {}, expand: true),
          ]),
          _section('Chips', [
            Wrap(spacing: 8, runSpacing: 8, children: [
              for (final s in ['S', 'M', 'L'])
                NawyChip(label: s, type: NawyChipType.choice, selected: _chip == s, onTap: () => setState(() => _chip = s)),
              const NawyChip(label: 'XL', type: NawyChipType.choice, enabled: false),
              NawyChip(label: 'Filter', selected: true, onTap: () {}),
              NawyChip(label: 'Sort', type: NawyChipType.dropdown, onTap: () {}),
              NawyChip(label: 'iphone 16', type: NawyChipType.trending, onTap: () {}),
            ]),
          ]),
          _section('Badges', [
            const Wrap(spacing: 8, runSpacing: 8, children: [
              DeliveryTag(),
              BestSellerBadge(),
              AdBadge(),
              DiscountBadge(pct: 45),
              CountdownPill(remaining: Duration(hours: 17, minutes: 11)),
              LowStockBadge(count: 3),
              SoldOutBadge(),
              FreeDeliveryBadge(),
              LiveBadge(),
              CountBadge(count: 3),
            ]),
            const SizedBox(height: 8),
            DeliveryTag(dayLabel: l10n.tomorrow),
            const SizedBox(height: 8),
            DeliveryTag(badge: _sampleApiBadge.shippingBadge),
          ]),
          _section('Price & rating', [
            const PriceView(price: 2799, compareAtPrice: 5099, currency: 'AED', size: PriceSize.large),
            const PriceView(price: 12.5, currency: 'KWD', size: PriceSize.small),
            const RatingView(value: 4.7, count: 53900, medium: true),
          ]),
          _section('Product cards', [
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                ProductCard(
                  product: _sample,
                  wishlisted: _wish,
                  onTap: () {},
                  onQuickAdd: () => NawyToast.show(context, l10n.addToCart, type: ToastType.success),
                  onWishlistToggle: () => setState(() => _wish = !_wish),
                  deliveryDayLabel: l10n.tomorrow,
                ),
                const SizedBox(width: 8),
                ProductCard(
                  product: _sample,
                  layout: ProductCardLayout.rail,
                  countdown: const Duration(hours: 17, minutes: 11),
                  onTap: () {},
                  onQuickAdd: () {},
                ),
                const SizedBox(width: 8),
                ProductCard(product: _sampleApiBadge, layout: ProductCardLayout.rail, onTap: () {}),
              ]),
            ),
          ]),
          _section('Stepper', [
            Row(children: [
              QuantityStepper(value: _qty, max: 3, onChanged: (v) => setState(() => _qty = v), onRemove: () {}),
              const SizedBox(width: 16),
              QuantityStepper(value: _qtyPdp, style: StepperStyle.pdp, onChanged: (v) => setState(() => _qtyPdp = v)),
            ]),
          ]),
          _section('Inputs', [
            const NawyTextField(label: 'Email', hint: 'name@example.com'),
            const SizedBox(height: 12),
            const NawyTextField(label: 'Password', obscure: true),
            const SizedBox(height: 12),
            const NawyTextField(label: 'With error', errorText: 'This field is required'),
            const SizedBox(height: 12),
            NawySegmentedControl(labels: [l10n.logIn, l10n.signUp], selectedIndex: _seg, onChanged: (i) => setState(() => _seg = i)),
            const SizedBox(height: 12),
            Row(children: [
              NawySwitch(value: _switch, onChanged: (v) => setState(() => _switch = v)),
              NawyCheckbox(value: _check, onChanged: (v) => setState(() => _check = v)),
              const NawyRadio(selected: true),
              const SizedBox(width: 8),
              const NawyRadio(selected: false),
            ]),
            const SizedBox(height: 12),
            OtpInput(onChanged: (_) {}),
            const SizedBox(height: 12),
            NawySearchBar(onTap: () {}),
          ]),
          _section('Section header & list', [
            SectionHeader(title: 'Bestsellers for you', onAction: () {}),
            const SizedBox(height: 8),
            ListGroup(children: [
              ListRow(title: 'Navigation', icon: Icons.person_outline, onTap: () {}),
              ListRow(title: 'Value', icon: Icons.language, value: 'English', onTap: () {}),
              ListRow(title: 'Toggle', icon: Icons.notifications_none, type: ListRowType.toggle, toggled: _switch, onToggle: (v) => setState(() => _switch = v)),
              ListRow(title: 'Radio', type: ListRowType.radio, toggled: true, onTap: () {}),
              ListRow(title: 'Destructive', icon: Icons.logout, type: ListRowType.destructive, divider: false, onTap: () {}),
            ]),
          ]),
          _section('Sheet & toast', [
            Wrap(spacing: 8, runSpacing: 8, children: [
              NawyButton(
                label: 'Bottom sheet',
                size: NawyButtonSize.small,
                onPressed: () => NawyBottomSheet.show<void>(
                  context,
                  title: 'Sort by',
                  child: const Text('Sheet content'),
                  footer: NawyButton(label: 'Apply', onPressed: () => Navigator.pop(context), expand: true),
                ),
              ),
              NawyButton(label: 'Toast', size: NawyButtonSize.small, onPressed: () => NawyToast.show(context, 'Added to cart', type: ToastType.success, actionLabel: 'View', onAction: () {})),
              NawyButton(label: 'Error toast', size: NawyButtonSize.small, onPressed: () => NawyToast.show(context, l10n.errorGeneric, type: ToastType.error)),
            ]),
          ]),
          _section('Skeletons', [
            const Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Skeleton(type: SkeletonType.productCard, rail: true),
              SizedBox(width: 8),
              Expanded(child: Column(children: [Skeleton(type: SkeletonType.listRow), Skeleton(type: SkeletonType.banner)])),
            ]),
            const SizedBox(height: 8),
            const Skeleton(type: SkeletonType.tilesRow),
          ]),
          _section('Network image', [
            const Row(children: [
              NawyNetworkImage(url: null, width: 100, height: 100, borderRadius: BorderRadius.all(Radius.circular(8))),
              SizedBox(width: 8),
              NawyNetworkImage(url: 'https://api.nawyweb.com/storage/does-not-exist.jpg', width: 100, height: 100, borderRadius: BorderRadius.all(Radius.circular(8))),
            ]),
          ]),
          _section('Empty state', [
            SizedBox(
              height: 380,
              child: EmptyState(
                illustration: Illustrations.emptyCart,
                title: 'Your cart is empty',
                body: 'Browse our categories and discover our best deals.',
                ctaLabel: l10n.exploreCategories,
                onCta: () {},
              ),
            ),
          ]),
        ],
      ),
    );
  }
}
