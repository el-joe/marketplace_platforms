import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../core/api/ad_tracking.dart';
import '../../../core/api/api_exception.dart';
import '../../../core/i18n/locale_controller.dart';
import '../../../core/models/product_summary.dart';
import '../../../core/router/routes.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/translated.dart';
import '../../../core/widgets/widgets.dart';
import '../../auth/providers/auth_controller.dart';
import '../../cart/data/cart_actions.dart';
import '../../wishlist/data/wishlist_repository.dart';

/// Current location (for `login?from=`), including pushed routes.
String currentLocation(BuildContext context) {
  try {
    return GoRouter.of(context).routerDelegate.currentConfiguration.uri.toString();
  } catch (_) {
    return Routes.home;
  }
}

abstract final class ProductActions {
  static void open(BuildContext context, WidgetRef ref, ProductSummary p) {
    if (p.isSponsored) ref.read(adTrackerProvider).adClick(p.adId, p.adSig);
    context.push(Routes.product(p.pdpId));
  }

  /// Heart on a card or the PDP. Guests go to login (and come back).
  static Future<void> toggleWishlist(BuildContext context, WidgetRef ref, ProductSummary p, {required bool current}) async {
    if (!ref.read(authProvider).isLoggedIn) {
      context.push(Routes.login(from: currentLocation(context)));
      return;
    }
    final l10n = context.l10n;
    final overrides = ref.read(wishlistOverridesProvider.notifier);
    final repo = ref.read(wishlistRepositoryProvider);
    final next = !current;
    overrides.set(p.listingId, next);
    try {
      if (next) {
        await repo.add(p);
      } else {
        await repo.removeListing(p.listingId);
      }
      ref.invalidate(wishlistGroupsProvider);
      if (context.mounted) {
        NawyToast.show(
          context,
          next ? l10n.wishlistAdded : l10n.wishlistRemoved,
          type: ToastType.success,
          actionLabel: next ? l10n.view : null,
          onAction: next ? () => context.push(Routes.wishlist) : null,
        );
      }
    } catch (e) {
      overrides.set(p.listingId, current);
      if (context.mounted) NawyToast.show(context, apiErrorText(l10n, e), type: ToastType.error);
    }
  }

  /// Quick add (+) on a card: products that need input (custom attributes) open the PDP.
  static Future<void> quickAdd(BuildContext context, WidgetRef ref, ProductSummary p) async {
    if (p.raw['has_custom_attributes'] == true) {
      open(context, ref, p);
      return;
    }
    await addToCart(
      context,
      ref,
      CartLine(listingId: p.listingId, listingType: p.listingType),
      fallbackName: p.name,
      fallbackImage: p.imageUrl,
    );
  }

  /// Adds and shows the added-to-cart sheet (Figma 16:3224). Returns success.
  static Future<bool> addToCart(
    BuildContext context,
    WidgetRef ref,
    CartLine line, {
    Translated fallbackName = Translated.empty,
    String? fallbackImage,
    String? subtitle,
  }) async {
    final l10n = context.l10n;
    try {
      final r = await ref.read(cartActionsProvider).add(line);
      if (!context.mounted) return true;
      await AddedToCartSheet.show(
        context,
        name: r.name.isNotEmpty ? r.name : fallbackName,
        imageUrl: r.imageUrl ?? fallbackImage,
        subtitle: subtitle,
        cartTotal: r.cartTotal,
        currency: r.currency,
      );
      return true;
    } catch (e) {
      if (context.mounted) NawyToast.show(context, _cartError(l10n, e), type: ToastType.error);
      return false;
    }
  }

  static String _cartError(AppLocalizations l10n, Object e) {
    if (e is ApiException && e.kind == ApiErrorKind.network) return l10n.errorNetwork;
    return apiErrorText(l10n, e);
  }
}

/// Added-to-cart sheet (Figma 16:3224): thumb with check, title, item, cart
/// total; Continue shopping / View cart.
class AddedToCartSheet extends StatelessWidget {
  const AddedToCartSheet({super.key, required this.name, this.imageUrl, this.subtitle, this.cartTotal, this.currency});

  final Translated name;
  final String? imageUrl;
  final String? subtitle;
  final num? cartTotal;
  final String? currency;

  static Future<void> show(BuildContext context,
      {required Translated name, String? imageUrl, String? subtitle, num? cartTotal, String? currency}) {
    return showModalBottomSheet<void>(
      context: context,
      useRootNavigator: true,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => AddedToCartSheet(name: name, imageUrl: imageUrl, subtitle: subtitle, cartTotal: cartTotal, currency: currency),
    );
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final l10n = context.l10n;
    final line = [context.tr(name), ?subtitle].where((s) => s.isNotEmpty).join(' · ');
    return TestId(
      id: 'added.sheet',
      child: Container(
        decoration: BoxDecoration(
          color: c.bgSurface,
          borderRadius: const BorderRadius.vertical(top: Radius.circular(NawyRadius.xxl)),
          boxShadow: NawyShadows.e3,
        ),
        child: SafeArea(
          top: false,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const SizedBox(height: NawySpace.s8),
              Container(width: 40, height: 4, decoration: BoxDecoration(color: c.borderStrong, borderRadius: BorderRadius.circular(2))),
              Padding(
                padding: const EdgeInsets.fromLTRB(NawySpace.s16, NawySpace.s16, NawySpace.s16, NawySpace.s16),
                child: Row(
                  children: [
                    SizedBox(
                      width: 64,
                      height: 64,
                      child: Stack(
                        clipBehavior: Clip.none,
                        children: [
                          Container(
                            decoration: BoxDecoration(shape: BoxShape.circle, border: Border.all(color: c.statusSuccess, width: 2)),
                            padding: const EdgeInsets.all(3),
                            child: ClipOval(child: NawyNetworkImage(url: imageUrl, width: 58, height: 58)),
                          ),
                          PositionedDirectional(
                            end: -2,
                            bottom: -2,
                            child: Container(
                              decoration: BoxDecoration(color: c.statusSuccess, shape: BoxShape.circle, border: Border.all(color: c.bgSurface, width: 2)),
                              padding: const EdgeInsets.all(2),
                              child: Icon(LucideIcons.check, size: 12, color: c.textOnBrand),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: NawySpace.s16),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(l10n.addedToCart, style: NawyText.titleMd.copyWith(color: c.textPrimary)),
                          if (line.isNotEmpty)
                            Text(line, maxLines: 2, overflow: TextOverflow.ellipsis, style: NawyText.bodySm.copyWith(color: c.textSecondary)),
                          if (cartTotal != null)
                            MoneyText(cartTotal,
                                currency: currency,
                                prefix: '${l10n.cartTotal} ',
                                style: NawyText.bodySm.copyWith(color: c.textPrimary)),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const Divider(height: 1),
              Padding(
                padding: const EdgeInsets.fromLTRB(NawySpace.s16, NawySpace.s16, NawySpace.s16, NawySpace.s12),
                child: Row(
                  children: [
                    Expanded(
                      child: NawyButton(
                        id: 'added.continue',
                        label: l10n.continueShopping,
                        style: NawyButtonStyle.secondary,
                        expand: true,
                        onPressed: () => Navigator.of(context).pop(),
                      ),
                    ),
                    const SizedBox(width: NawySpace.s12),
                    Expanded(
                      child: NawyButton(
                        id: 'added.viewcart',
                        label: l10n.viewCart,
                        expand: true,
                        onPressed: () {
                          Navigator.of(context).pop();
                          context.go(Routes.cart);
                        },
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
