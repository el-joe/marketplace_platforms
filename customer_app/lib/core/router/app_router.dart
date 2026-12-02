import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../features/account/data/account_models.dart';
import '../../features/ai/ui/assistant_screen.dart';
import '../../features/ai/ui/image_search.dart';
import '../../features/account/ui/account_screen.dart';
import '../../features/account/ui/activity_screens.dart';
import '../../features/account/ui/addresses_screen.dart';
import '../../features/account/ui/money_screens.dart';
import '../../features/account/ui/profile_screen.dart';
import '../../features/account/ui/settings_screens.dart';
import '../../features/auth/data/auth_repository.dart';
import '../../features/auth/providers/auth_controller.dart';
import '../../features/auth/ui/auth_screen.dart';
import '../../features/auth/ui/otp_screens.dart';
import '../../features/cart/ui/cart_tab_screen.dart';
import '../../features/checkout/data/checkout_models.dart';
import '../../features/checkout/ui/address_form_screen.dart';
import '../../features/checkout/ui/checkout_address_screen.dart';
import '../../features/checkout/ui/checkout_payment_screen.dart';
import '../../features/checkout/ui/checkout_review_screen.dart';
import '../../features/checkout/ui/checkout_shipping_screen.dart';
import '../../features/checkout/ui/order_success_screen.dart';
import '../../features/checkout/ui/payment_screen.dart';
import '../../features/orders/ui/invoice_screen.dart';
import '../../features/orders/ui/order_action_screens.dart';
import '../../features/orders/ui/order_detail_screen.dart';
import '../../features/orders/ui/order_tracking_screen.dart';
import '../../features/orders/ui/orders_screen.dart';
import '../../features/campaigns/ui/campaign_screen.dart';
import '../../features/categories/ui/categories_screen.dart';
import '../../features/categories/ui/nawy_options_screen.dart';
import '../../features/deals/ui/deals_screen.dart';
import '../../features/debug/ui/widget_gallery_screen.dart';
import '../../features/home/ui/home_screen.dart';
import '../../features/listing/ui/listing_screen.dart';
import '../../features/loyalty/ui/nawy_card_screen.dart';
import '../../features/product/ui/product_screen.dart';
import '../../features/product/ui/reviews_screen.dart';
import '../../features/search/ui/search_screen.dart';
import '../../features/seller/ui/seller_screen.dart';
import '../../features/wishlist/ui/wishlist_screen.dart';
import '../../features/verticals/ui/classifieds_screens.dart';
import '../../features/verticals/ui/giftcard_store_screens.dart';
import '../../features/verticals/ui/live_screens.dart';
import '../../features/verticals/ui/marketers_screens.dart';
import '../../features/verticals/ui/my_ads_screens.dart';
import '../../features/verticals/ui/travel_screens.dart';
import '../../features/onboarding/ui/first_run_screen.dart';
import '../../features/shell/ui/main_shell.dart';
import '../../features/splash/ui/splash_screen.dart';
import '../config/site_controller.dart';
import '../widgets/placeholder_page.dart';
import '../../features/account/ui/special_requests_screens.dart';
import '../../features/links/ui/short_link_screen.dart';
import 'app_links.dart';
import 'routes.dart';

final rootNavigatorKey = GlobalKey<NavigatorState>(debugLabel: 'root');

/// Set by the splash once its intro animation has played.
final splashDoneProvider = NotifierProvider<_Flag, bool>(_Flag.new);

class _Flag extends Notifier<bool> {
  @override
  bool build() => false;
  void set() => state = true;
}

/// Paths that need a logged-in customer (guest → login with `from`).
bool requiresAuth(String path) {
  const publicAccount = {Routes.account, Routes.language, Routes.country};
  if (path.startsWith('/account')) return !publicAccount.contains(path);
  return path.startsWith('/checkout') || path.startsWith('/order-success') || path.startsWith('/auth/verify');
}

/// Pure redirect rules (unit-testable).
String? redirectFor({
  required Uri uri,
  required bool splashDone,
  required AuthStatus auth,
  required bool hasSite,
}) {
  final path = uri.path;
  final here = uri.toString();
  final from = uri.queryParameters['from'];

  if (!splashDone || auth == AuthStatus.unknown) {
    if (path == Routes.splash) return null;
    return Uri(path: Routes.splash, queryParameters: {'from': here}).toString();
  }
  if (path == Routes.splash) {
    final target = (from != null && from.isNotEmpty && !from.startsWith(Routes.splash)) ? from : Routes.home;
    if (!hasSite) return Uri(path: Routes.welcome, queryParameters: {'from': target}).toString();
    return target;
  }
  if (!hasSite && path != Routes.welcome && path != Routes.widgetGallery) {
    return Uri(path: Routes.welcome, queryParameters: {'from': here}).toString();
  }
  // Note: no "logged in on /auth/login" redirect — the auth screen navigates
  // itself after success (and may continue to phone OTP after sign-up).
  if (auth != AuthStatus.authenticated && requiresAuth(path)) {
    return Routes.login(from: here);
  }
  return null;
}

class _RouterRefresh extends ChangeNotifier {
  _RouterRefresh(Ref ref) {
    ref.listen(authProvider.select((s) => s.status), (_, _) => notifyListeners());
    ref.listen(siteProvider.select((s) => s?.siteCode), (_, _) => notifyListeners());
    ref.listen(splashDoneProvider, (_, _) => notifyListeners());
  }
}

final routerProvider = Provider<GoRouter>((ref) {
  final refresh = _RouterRefresh(ref);
  ref.onDispose(refresh.dispose);

  return GoRouter(
    navigatorKey: rootNavigatorKey,
    initialLocation: Routes.home,
    refreshListenable: refresh,
    debugLogDiagnostics: false,
    redirect: (context, state) =>
        redirectFor(
          uri: state.uri,
          splashDone: ref.read(splashDoneProvider),
          auth: ref.read(authProvider).status,
          hasSite: ref.read(siteProvider) != null,
        ) ??
        // WP4: an incoming web link (app link / deep link) whose path is not an
        // app route → the matching in-app page (short links → /link/...).
        (state.error != null ? AppLinks.incoming(state.uri) : null),
    routes: [
      GoRoute(path: Routes.splash, builder: (_, _) => const SplashScreen()),
      GoRoute(
        path: Routes.welcome,
        builder: (_, state) => FirstRunScreen(from: state.uri.queryParameters['from']),
      ),

      // ---- Tabs: each branch keeps its own navigator stack ----
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => MainShell(shell: shell),
        branches: [
          StatefulShellBranch(routes: [
            GoRoute(path: Routes.home, builder: (_, _) => const HomeScreen()),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(
              path: Routes.categories,
              builder: (_, s) => CategoriesScreen(initialScope: s.uri.queryParameters['scope'], initialSort: s.uri.queryParameters['sort']),
            ),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(path: Routes.deals, builder: (_, _) => const DealsScreen()),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(
              path: Routes.account,
              builder: (_, _) => const AccountScreen(),
              routes: [
                GoRoute(path: 'country', builder: (_, _) => const FirstRunScreen(changeMode: true)),
                GoRoute(path: 'language', builder: (_, _) => const LanguageScreen()),
                // P6 — orders & returns
                GoRoute(path: 'orders', builder: (_, _) => const OrdersScreen(), routes: [
                  GoRoute(
                    path: ':orderNumber',
                    builder: (_, s) => OrderDetailScreen(orderNumber: s.pathParameters['orderNumber']!),
                    routes: [
                      GoRoute(path: 'tracking', builder: (_, s) => OrderTrackingScreen(orderNumber: s.pathParameters['orderNumber']!)),
                      GoRoute(path: 'invoice', builder: (_, s) => InvoiceScreen(orderNumber: s.pathParameters['orderNumber']!)),
                      GoRoute(path: 'cancel', builder: (_, s) => CancelOrderScreen(orderNumber: s.pathParameters['orderNumber']!)),
                      GoRoute(path: 'return', builder: (_, s) => ReturnRequestScreen(orderNumber: s.pathParameters['orderNumber']!)),
                      GoRoute(path: 'review', builder: (_, s) => WriteReviewScreen(orderNumber: s.pathParameters['orderNumber']!)),
                      GoRoute(path: 'dispute', builder: (_, s) => OpenDisputeScreen(orderNumber: s.pathParameters['orderNumber']!)),
                    ],
                  ),
                ]),
                GoRoute(path: 'returns', builder: (_, _) => const ReturnsScreen(), routes: [
                  GoRoute(path: ':returnNumber', builder: (_, s) => ReturnDetailScreen(returnNumber: s.pathParameters['returnNumber']!)),
                ]),
                // P5 — wishlist
                GoRoute(path: 'wishlist', builder: (_, _) => const WishlistScreen()),
                // P7 — account hub
                GoRoute(path: 'profile', builder: (_, _) => const ProfileScreen()),
                GoRoute(path: 'addresses', builder: (_, _) => const AddressesScreen(), routes: [
                  GoRoute(path: 'new', builder: (_, _) => const AddressFormScreen()),
                  GoRoute(
                    path: ':id/edit',
                    builder: (_, s) => AddressFormScreen(initial: s.extra is Address ? s.extra as Address : null, editId: int.tryParse(s.pathParameters['id'] ?? '')),
                  ),
                ]),
                GoRoute(path: 'payments', builder: (_, _) => const PaymentsScreen()),
                GoRoute(path: 'wallet', builder: (_, _) => const WalletScreen()),
                GoRoute(path: 'gift-cards', builder: (_, _) => const GiftCardsScreen()),
                GoRoute(path: 'warranties', builder: (_, _) => const WarrantiesScreen(), routes: [
                  GoRoute(path: 'claims/:n', builder: (_, s) => ClaimDetailScreen(number: s.pathParameters['n']!)),
                  GoRoute(
                    path: 'claim/new',
                    builder: (_, s) => NewClaimScreen(orderItemId: s.uri.queryParameters['item'] ?? '', warrantyId: s.uri.queryParameters['warranty']),
                  ),
                  GoRoute(path: ':id', builder: (_, s) => WarrantyDetailScreen(id: s.pathParameters['id']!)),
                ]),
                // P6 — disputes (opened from an order)
                GoRoute(path: 'disputes', builder: (_, _) => const DisputesScreen(), routes: [
                  GoRoute(path: ':disputeNumber', builder: (_, s) => DisputeScreen(disputeNumber: s.pathParameters['disputeNumber']!)),
                ]),
                GoRoute(path: 'tickets', builder: (_, _) => const TicketsScreen(), routes: [
                  GoRoute(path: 'new', builder: (_, s) => NewTicketScreen(orderNumber: s.uri.queryParameters['order'])),
                  GoRoute(
                    path: ':ticketNumber',
                    builder: (_, s) => TicketScreen(number: s.pathParameters['ticketNumber']!, fromList: s.extra is SupportTicket ? s.extra as SupportTicket : null),
                  ),
                ]),
                GoRoute(path: 'chats', builder: (_, _) => const ChatsScreen(), routes: [
                  GoRoute(path: ':id', builder: (_, s) => ChatThreadScreen(id: s.pathParameters['id']!)),
                ]),
                GoRoute(path: 'contracts', builder: (_, _) => const ContractsScreen(), routes: [
                  GoRoute(path: ':id', builder: (_, s) => ContractDetailScreen(id: s.pathParameters['id']!)),
                ]),
                GoRoute(path: 'bookings', builder: (_, _) => const BookingsScreen(), routes: [
                  GoRoute(path: ':id', builder: (_, s) => BookingDetailScreen(id: s.pathParameters['id']!)),
                ]),
                // P8 — my classified ads (as seller) + inquiries sent (as buyer)
                GoRoute(path: 'my-ads', builder: (_, _) => const MyAdsScreen(), routes: [
                  GoRoute(path: 'new', builder: (_, _) => const AdFormScreen()),
                  GoRoute(path: ':n', builder: (_, s) => MyAdDetailScreen(number: s.pathParameters['n']!), routes: [
                    GoRoute(path: 'edit', builder: (_, s) => AdFormScreen(editNumber: s.pathParameters['n'])),
                  ]),
                ]),
                GoRoute(path: 'inquiries', builder: (_, _) => const MyAdsScreen(initialTab: 1)),
                // WP4 — special requests (web `(profile)/special-requests`)
                GoRoute(path: 'special-requests', builder: (_, _) => const SpecialRequestsScreen(), routes: [
                  GoRoute(path: 'new', builder: (_, _) => const NewSpecialRequestScreen()),
                  GoRoute(path: ':id', builder: (_, s) => SpecialRequestScreen(id: s.pathParameters['id']!)),
                ]),
                GoRoute(path: 'qr-code', builder: (_, _) => const QrCodeScreen()),
                // M1-02 — Nawy card & points + in-store receipts
                GoRoute(path: 'nawy-card', builder: (_, _) => const NawyCardScreen(), routes: [
                  GoRoute(path: 'purchases/:n', builder: (_, s) => StorePurchaseScreen(saleNumber: s.pathParameters['n']!)),
                ]),
                GoRoute(path: 'notifications', builder: (_, _) => const NotificationsScreen(), routes: [
                  GoRoute(path: 'settings', builder: (_, _) => const NotificationPrefsScreen()),
                ]),
                GoRoute(path: 'security', builder: (_, _) => const SecurityScreen()),
              ],
            ),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(path: Routes.cart, builder: (_, _) => const CartTabScreen()),
          ]),
        ],
      ),

      // ---- Full-screen routes (over the tab bar) ----
      GoRoute(
        path: '/auth/login',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, s) => AuthScreen(from: s.uri.queryParameters['from']),
      ),
      GoRoute(
        path: '/auth/signup',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, s) => AuthScreen(signUp: true, from: s.uri.queryParameters['from']),
      ),
      GoRoute(
        path: '/auth/verify',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, s) => OtpVerifyScreen(
          channel: s.uri.queryParameters['channel'] == 'email' ? OtpChannel.email : OtpChannel.phone,
          destination: s.uri.queryParameters['to'],
          from: s.uri.queryParameters['from'],
        ),
      ),
      GoRoute(
        path: '/auth/forgot',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, s) => ForgotPasswordScreen(prefill: s.uri.queryParameters['id']),
      ),
      GoRoute(
        path: '/auth/reset',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, s) => ResetPasswordScreen(emailOrPhone: s.uri.queryParameters['id'] ?? ''),
      ),

      // P5 — shopping
      GoRoute(
        path: '/search',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, s) => SearchScreen(initialQuery: s.uri.queryParameters['q']),
      ),
      // WP3 — Nawy AI
      GoRoute(
        path: Routes.aiImageSearch,
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, s) => ImageSearchScreen.fromExtra(s.extra),
      ),
      GoRoute(
        path: Routes.aiAssistant,
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, _) => const AssistantScreen(),
      ),
      // WP2 — discovery
      GoRoute(
        path: '/campaigns/:id',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, s) => CampaignScreen(campaignId: s.pathParameters['id']!),
      ),
      GoRoute(
        path: Routes.nawyOptions,
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, _) => const NawyOptionsScreen(),
      ),
      GoRoute(
        path: '/products',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, s) {
          final q = s.uri.queryParameters;
          return ListingScreen(
            key: ValueKey(s.uri.toString()),
            category: q['category'],
            q: q['q'],
            brand: q['brand'],
            sort: q['sort'],
            title: q['title'],
          );
        },
      ),
      GoRoute(
        path: '/browse/:type/:id',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, s) => s.pathParameters['type'] == 'product'
            ? ListingScreen(category: s.pathParameters['id'])
            : s.pathParameters['type'] == 'classified'
                ? ClassifiedListScreen(section: s.pathParameters['id']!)
                : s.pathParameters['type'] == 'travel'
                    ? TravelScreen(categoryId: s.pathParameters['id'])
                    : const PlaceholderPage(),
      ),
      GoRoute(
        path: '/p/:urlParam',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, s) => ProductScreen(key: ValueKey(s.pathParameters['urlParam']), id: s.pathParameters['urlParam']!),
        routes: [
          GoRoute(
            path: 'reviews',
            parentNavigatorKey: rootNavigatorKey,
            builder: (_, s) => ReviewsScreen(slug: s.uri.queryParameters['slug'] ?? ''),
          ),
        ],
      ),
      GoRoute(
        path: '/brands/:id',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, s) => ListingScreen(brand: s.pathParameters['id']),
      ),
      GoRoute(
        path: '/vendors/:id',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, s) => SellerScreen(key: ValueKey(s.pathParameters['id']), id: s.pathParameters['id']!),
      ),

      // P6 — checkout
      GoRoute(
        path: '/checkout',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, _) => const CheckoutAddressScreen(),
        routes: [
          GoRoute(path: 'shipping', parentNavigatorKey: rootNavigatorKey, builder: (_, _) => const CheckoutShippingScreen()),
          GoRoute(path: 'payment', parentNavigatorKey: rootNavigatorKey, builder: (_, _) => const CheckoutPaymentScreen()),
          GoRoute(path: 'review', parentNavigatorKey: rootNavigatorKey, builder: (_, _) => const CheckoutReviewScreen()),
          GoRoute(
            path: 'pay',
            parentNavigatorKey: rootNavigatorKey,
            builder: (_, s) => PaymentScreen(
              orderNumber: s.uri.queryParameters['order'] ?? '',
              url: s.uri.queryParameters['url'] ?? '',
              kind: s.uri.queryParameters['for'] == 'giftcard' ? PaymentKind.giftCard : PaymentKind.order,
            ),
          ),
          GoRoute(path: 'address/new', parentNavigatorKey: rootNavigatorKey, builder: (_, _) => const AddressFormScreen()),
          GoRoute(
            path: 'address/:id/edit',
            parentNavigatorKey: rootNavigatorKey,
            builder: (_, s) => AddressFormScreen(initial: s.extra is Address ? s.extra as Address : null, editId: int.tryParse(s.pathParameters['id'] ?? '')),
          ),
        ],
      ),
      GoRoute(
        path: '/order-success/:orderNumber',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, s) => OrderSuccessScreen(orderNumber: s.pathParameters['orderNumber']!),
      ),

      // P7 — public help & static pages
      GoRoute(
        path: '/help',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, _) => const HelpCenterScreen(),
        routes: [
          GoRoute(
            path: ':categoryId/:articleId',
            parentNavigatorKey: rootNavigatorKey,
            builder: (_, s) => HelpArticleScreen(articleId: s.pathParameters['articleId']!, article: s.extra is HelpArticle ? s.extra as HelpArticle : null),
          ),
        ],
      ),
      GoRoute(
        path: '/pages/:slug',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, s) => StaticPageScreen(slug: s.pathParameters['slug']!),
      ),

      // P8 — verticals (full screen over the tab bar)
      GoRoute(
        path: '/classifieds',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, _) => const ClassifiedsScreen(),
        routes: [
          GoRoute(path: 'section/:id', parentNavigatorKey: rootNavigatorKey, builder: (_, s) => ClassifiedListScreen(key: ValueKey(s.pathParameters['id']), section: s.pathParameters['id']!)),
          GoRoute(path: 'map', parentNavigatorKey: rootNavigatorKey, builder: (_, s) => ClassifiedsMapScreen(section: s.uri.queryParameters['section'])),
          GoRoute(
            path: 'ad/:listingNumber',
            parentNavigatorKey: rootNavigatorKey,
            builder: (_, s) => ClassifiedDetailScreen(key: ValueKey(s.pathParameters['listingNumber']), number: s.pathParameters['listingNumber']!),
            routes: [
              GoRoute(
                path: 'inquiry',
                parentNavigatorKey: rootNavigatorKey,
                builder: (_, s) => ClassifiedDetailScreen(number: s.pathParameters['listingNumber']!),
              ),
              GoRoute(path: 'contract', parentNavigatorKey: rootNavigatorKey, builder: (_, s) => ClassifiedContractScreen(number: s.pathParameters['listingNumber']!)),
            ],
          ),
        ],
      ),
      GoRoute(
        path: '/travel',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, _) => const TravelScreen(),
        routes: [
          GoRoute(
            path: ':slug',
            parentNavigatorKey: rootNavigatorKey,
            builder: (_, s) => TravelPackageScreen(key: ValueKey(s.pathParameters['slug']), slug: s.pathParameters['slug']!),
            routes: [
              GoRoute(
                path: 'book',
                parentNavigatorKey: rootNavigatorKey,
                builder: (_, s) => TravelBookScreen(
                  slug: s.pathParameters['slug']!,
                  travelers: int.tryParse(s.uri.queryParameters['travelers'] ?? '') ?? 1,
                  unitId: s.uri.queryParameters['unit'],
                ),
              ),
            ],
          ),
        ],
      ),
      GoRoute(
        path: '/marketers',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, _) => const MarketersScreen(),
        routes: [
          GoRoute(path: ':slug', parentNavigatorKey: rootNavigatorKey, builder: (_, s) => MarketerProfileScreen(key: ValueKey(s.pathParameters['slug']), slug: s.pathParameters['slug']!)),
        ],
      ),
      GoRoute(
        path: '/live',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, _) => const LiveScreen(),
        routes: [
          GoRoute(path: ':id', parentNavigatorKey: rootNavigatorKey, builder: (_, s) => LivePlayerScreen(id: s.pathParameters['id']!)),
        ],
      ),
      GoRoute(
        path: '/gift-cards',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, _) => const GiftCardStoreScreen(),
        routes: [
          GoRoute(path: 'purchases', parentNavigatorKey: rootNavigatorKey, builder: (_, _) => const GiftCardPurchasesScreen()),
          GoRoute(path: ':batchId', parentNavigatorKey: rootNavigatorKey, builder: (_, s) => GiftCardBatchScreen(batchId: s.pathParameters['batchId']!)),
        ],
      ),

      // WP4 — tracked short links (/r, /s, /n, /c) resolved through the API.
      GoRoute(
        path: '/link/:type/:code',
        parentNavigatorKey: rootNavigatorKey,
        builder: (_, s) => ShortLinkScreen(
          key: ValueKey('${s.pathParameters['type']}/${s.pathParameters['code']}'),
          type: s.pathParameters['type']!,
          code: s.pathParameters['code']!,
          channel: s.uri.queryParameters['c'],
        ),
      ),

      // Hidden debug gallery
      GoRoute(
        path: Routes.widgetGallery,
        parentNavigatorKey: rootNavigatorKey,
        // Debug tool: not reachable in release builds (PLAN §8).
        builder: (_, s) => kReleaseMode
            ? const PlaceholderPage()
            : const WidgetGalleryScreen(),
      ),
    ],
    errorBuilder: (context, state) => const PlaceholderPage(),
  );
});
