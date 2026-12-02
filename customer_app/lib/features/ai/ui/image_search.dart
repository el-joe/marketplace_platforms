import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/i18n/locale_controller.dart';
import '../../../core/models/product_summary.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/widgets.dart';
import '../../product/ui/product_actions.dart';
import '../../product/ui/shop_product_card.dart';
import '../../search/data/search_repository.dart';
import '../../wishlist/data/wishlist_repository.dart';
import '../data/ai_repository.dart';
import '../providers/ai_providers.dart';
import 'ai_widgets.dart';

/// Camera icon for the search bar (web `ai/image-search`). Hidden while the
/// feature is off; guests go to sign-in when guests are not allowed.
class ImageSearchButton extends ConsumerWidget {
  const ImageSearchButton({super.key});

  static Future<void> start(BuildContext context, WidgetRef ref) async {
    final flag = ref.read(aiFeaturesProvider).value?.imageSearch;
    if (flag == null || !flag.enabled) return;
    if (!flag.available) {
      context.push(Routes.login(from: currentLocation(context)));
      return;
    }
    final l10n = context.l10n;
    final photo = await pickAiPhoto(
      context,
      title: l10n.aiImageSearchOpen,
      subtitle: l10n.aiImageSearchSubtitle,
      note: l10n.aiImageSearchPrivacy,
      id: 'ai.imagesearch',
    );
    if (photo != null && context.mounted) context.push(Routes.aiImageSearch, extra: photo);
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final flag = ref.watch(aiFeaturesProvider).value?.imageSearch;
    if (flag == null || !flag.enabled) return const SizedBox.shrink();
    return NawyIconButton(
      id: 'search.camera',
      icon: LucideIcons.camera,
      tooltip: context.l10n.aiImageSearchOpen,
      onPressed: () => start(context, ref),
    );
  }
}

/// Search-by-photo results: uploads the photo, shows similar products (same
/// grid as the listing), a "Search for …" refine chip and "Try another photo".
class ImageSearchScreen extends ConsumerStatefulWidget {
  const ImageSearchScreen({super.key, this.photo});

  factory ImageSearchScreen.fromExtra(Object? extra) => ImageSearchScreen(photo: extra is XFile ? extra : null);

  final XFile? photo;

  @override
  ConsumerState<ImageSearchScreen> createState() => _ImageSearchScreenState();
}

class _ImageSearchScreenState extends ConsumerState<ImageSearchScreen> {
  XFile? _photo;
  Uint8List? _bytes;
  AsyncValue<ImageSearchResult>? _result;
  int _seq = 0;

  @override
  void initState() {
    super.initState();
    _photo = widget.photo;
    if (_photo != null) WidgetsBinding.instance.addPostFrameCallback((_) => _search());
  }

  Future<void> _search() async {
    final photo = _photo;
    if (photo == null) return;
    final seq = ++_seq;
    setState(() => _result = const AsyncLoading());
    try {
      final bytes = _bytes = await photo.readAsBytes();
      if (mounted) setState(() {});
      final r = await ref.read(aiRepositoryProvider).imageSearch(bytes, photo.name);
      if (mounted && seq == _seq) setState(() => _result = AsyncData(r));
    } catch (e, st) {
      if (mounted && seq == _seq) setState(() => _result = AsyncError(e, st));
    }
  }

  Future<void> _another() async {
    final l10n = context.l10n;
    final photo = await pickAiPhoto(
      context,
      title: l10n.aiImageSearchOpen,
      subtitle: l10n.aiImageSearchSubtitle,
      note: l10n.aiImageSearchPrivacy,
      id: 'ai.imagesearch',
    );
    if (photo == null || !mounted) return;
    setState(() {
      _photo = photo;
      _bytes = null;
    });
    await _search();
  }

  void _refine(String q) {
    ref.read(recentSearchesProvider.notifier).add(q);
    context.push(Routes.listing(q: q));
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final r = _result;
    final data = r?.value;
    return Scaffold(
      backgroundColor: c.bgCanvas,
      appBar: AppBar(
        backgroundColor: c.bgSurface,
        title: Text(l10n.aiImageSearchOpen, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
      ),
      body: TestId(
        id: 'ai.imagesearch.screen',
        child: CustomScrollView(slivers: [
          SliverToBoxAdapter(child: _header(context, data)),
          if (_photo == null)
            SliverFillRemaining(
              hasScrollBody: false,
              child: EmptyState(
                illustration: Illustrations.emptySearch,
                title: l10n.aiImageSearchOpen,
                body: l10n.aiImageSearchSubtitle,
                ctaLabel: l10n.aiChooseGallery,
                onCta: _another,
                ctaId: 'ai.imagesearch.pick',
              ),
            )
          else if (r == null || r.isLoading)
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.all(NawySpace.s32),
                child: Column(children: [
                  const CircularProgressIndicator(),
                  const SizedBox(height: NawySpace.s16),
                  Text(l10n.aiImageSearchSearching, style: NawyText.bodyMd.copyWith(color: c.textSecondary)),
                ]),
              ),
            )
          else if (r.hasError)
            SliverFillRemaining(hasScrollBody: false, child: ErrorState(error: r.error!, onRetry: _search))
          else if (data!.items.isEmpty)
            SliverFillRemaining(
              hasScrollBody: false,
              child: EmptyState(
                illustration: Illustrations.emptySearch,
                title: l10n.aiImageSearchResultsTitle,
                body: l10n.aiImageSearchNoResults,
                ctaLabel: l10n.aiImageSearchTryAnother,
                onCta: _another,
                ctaId: 'ai.imagesearch.another',
              ),
            )
          else ...[
            ProductGridSliver(
              products: data.items,
              cardBuilder: (context, p) => _TrackedCard(product: p, queryId: data.queryId),
            ),
            const SliverToBoxAdapter(child: SizedBox(height: NawySpace.s24)),
          ],
        ]),
      ),
    );
  }

  Widget _header(BuildContext context, ImageSearchResult? data) {
    final c = context.colors;
    final l10n = context.l10n;
    final bytes = _bytes;
    if (_photo == null) return const SizedBox.shrink();
    return Container(
      color: c.bgSurface,
      margin: const EdgeInsets.only(bottom: NawySpace.s12),
      padding: const EdgeInsets.all(NawySpace.gutter),
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(NawyRadius.md),
          child: SizedBox(
            width: 72,
            height: 72,
            child: bytes == null ? ColoredBox(color: c.bgSkeleton) : Image.memory(bytes, fit: BoxFit.cover),
          ),
        ),
        const SizedBox(width: NawySpace.s12),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(l10n.aiImageSearchResultsTitle, style: NawyText.titleSm.copyWith(color: c.textPrimary)),
            if (data != null && data.items.isNotEmpty)
              Text(l10n.aiImageSearchResultsCount(data.items.length), style: NawyText.bodySm.copyWith(color: c.textSecondary)),
            const SizedBox(height: NawySpace.s8),
            Wrap(spacing: NawySpace.s8, runSpacing: NawySpace.s8, children: [
              if (data != null && data.refineQuery.isNotEmpty)
                NawyChip(id: 'ai.imagesearch.refine', label: l10n.aiImageSearchRefine(data.refineQuery), onTap: () => _refine(data.refineQuery)),
              if (_result?.isLoading != true)
                NawyChip(id: 'ai.imagesearch.retake', label: l10n.aiImageSearchTryAnother, onTap: _another),
            ]),
          ]),
        ),
      ]),
    );
  }
}

/// Listing card that also records which result was opened (`…/click`).
class _TrackedCard extends ConsumerWidget {
  const _TrackedCard({required this.product, required this.queryId});

  final ProductSummary product;
  final String queryId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final override = ref.watch(wishlistOverridesProvider.select((m) => m[product.listingId]));
    final wish = override ?? product.isWishlisted;
    return ProductCard(
      product: product,
      width: double.infinity,
      wishlisted: wish,
      onTap: () {
        final pid = product.productId;
        if (queryId.isNotEmpty && pid != null) ref.read(aiRepositoryProvider).imageSearchClick(queryId, pid).ignore();
        ProductActions.open(context, ref, product);
      },
      onWishlistToggle: () => ProductActions.toggleWishlist(context, ref, product, current: wish),
      onQuickAdd: () => ProductActions.quickAdd(context, ref, product),
    );
  }
}
