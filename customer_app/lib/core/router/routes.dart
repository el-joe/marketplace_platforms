/// What a gateway hand-off pays for: a checkout order or a gift-card purchase
/// (decides where the payment screen returns to).
enum PaymentKind { order, giftCard }

/// Every app path (deep-link ready). Build locations with these helpers,
/// never with string literals in features.
abstract final class Routes {
  // Shell / first run
  static const splash = '/splash';
  static const welcome = '/welcome';

  // Tabs (StatefulShellRoute branches)
  static const home = '/home';
  static const categories = '/categories';
  static const deals = '/deals';
  static const account = '/account';
  static const cart = '/cart';

  // Auth (full screen)
  static String login({String? from}) => _q('/auth/login', {'from': from});
  static String signup({String? from}) => _q('/auth/signup', {'from': from});
  static String authVerify({required String channel, String? destination, String? from}) =>
      _q('/auth/verify', {'channel': channel, 'to': destination, 'from': from});
  static String authForgot({String? prefill}) => _q('/auth/forgot', {'id': prefill});
  static String authReset(String emailOrPhone) => _q('/auth/reset', {'id': emailOrPhone});

  // Shopping (P5)
  static String search({String? q}) => _q('/search', {'q': q});
  // Nawy AI (WP3): the picked photo (XFile) is passed as `extra`; without it the screen asks for one.
  static const aiImageSearch = '/ai/image-search';
  static const aiAssistant = '/ai/assistant';
  /// Product listing. [sort] = API sort (`best_selling`...), [title] = header text
  /// when there is no category/query to name the page (e.g. "Bestsellers").
  static String listing({String? category, String? q, String? brand, String? sort, String? title}) =>
      _q('/products', {'category': category, 'q': q, 'brand': brand, 'sort': sort, 'title': title});
  static String browse(String type, String id) => '/browse/$type/$id';
  static String product(String urlParam) => '/p/${Uri.encodeComponent(urlParam)}';
  static String brand(String id) => '/brands/$id';
  static String vendor(String id) => '/vendors/$id';
  static const wishlist = '/account/wishlist';

  // Cart & checkout (P6)
  static const checkout = '/checkout';
  static const checkoutShipping = '/checkout/shipping';
  static const checkoutPayment = '/checkout/payment';
  static const checkoutReview = '/checkout/review';
  static const checkoutPay = '/checkout/pay';
  static const checkoutAddressNew = '/checkout/address/new';
  static String checkoutAddressEdit(int id) => '/checkout/address/$id/edit';
  /// Card hand-off for [orderNumber]: [url] is `payment_redirect_url`.
  static String checkoutPayFor(String orderNumber, String url, {PaymentKind kind = PaymentKind.order}) =>
      _q(checkoutPay, {'order': orderNumber, 'url': url, 'for': kind == PaymentKind.giftCard ? 'giftcard' : null});
  static String orderSuccess(String orderNumber) => '/order-success/$orderNumber';
  static const orders = '/account/orders';
  static String order(String n) => '/account/orders/$n';
  static String orderTracking(String n) => '/account/orders/$n/tracking';
  static String orderInvoice(String n) => '/account/orders/$n/invoice';
  static String orderCancel(String n) => '/account/orders/$n/cancel';
  static String orderReturn(String n) => '/account/orders/$n/return';
  static String orderReview(String n) => '/account/orders/$n/review';
  static String orderDispute(String n) => '/account/orders/$n/dispute';
  static const returns = '/account/returns';
  static String returnDetail(String n) => '/account/returns/$n';

  // Account hub (P7)
  static const profile = '/account/profile';
  static const addresses = '/account/addresses';
  static const addressNew = '/account/addresses/new';
  static String addressEdit(String id) => '/account/addresses/$id/edit';
  static const payments = '/account/payments';
  static const wallet = '/account/wallet';
  static const giftCards = '/account/gift-cards';
  static const warranties = '/account/warranties';
  static String warranty(String id) => '/account/warranties/$id';
  static String warrantyClaim(String n) => '/account/warranties/claims/$n';
  /// New claim for a covered order item ([warrantyId] = the purchase it falls under).
  static String warrantyClaimNew(String orderItemId, {String? warrantyId}) =>
      _q('/account/warranties/claim/new', {'item': orderItemId, 'warranty': warrantyId});
  static const disputes = '/account/disputes';
  static String dispute(String n) => '/account/disputes/$n';
  static const tickets = '/account/tickets';
  static String ticket(String n) => '/account/tickets/$n';
  static const ticketNew = '/account/tickets/new';
  static const chats = '/account/chats';
  static String chat(String id) => '/account/chats/$id';
  static const contracts = '/account/contracts';
  static String contract(String id) => '/account/contracts/$id';
  static const bookings = '/account/bookings';
  static String booking(String id) => '/account/bookings/$id';
  static const myAds = '/account/my-ads';
  static const myAdNew = '/account/my-ads/new';
  static String myAd(String n) => '/account/my-ads/$n';
  static String myAdEdit(String n) => '/account/my-ads/$n/edit';
  static const inquiries = '/account/inquiries';
  // WP4: special requests (web `(profile)/special-requests`)
  static const specialRequests = '/account/special-requests';
  static const specialRequestNew = '/account/special-requests/new';
  static String specialRequest(String id) => '/account/special-requests/${Uri.encodeComponent(id)}';
  /// WP4: tracked short link (`r` referral, `s` vendor product, `n` Nawy promo,
  /// `c` classified) — resolved by the API, then replaced by its target.
  static String shortLink(String type, String code, {String? channel}) => _q('/link/$type/${Uri.encodeComponent(code)}', {'c': channel});
  static const qrCode = '/account/qr-code';
  static const nawyCard = '/account/nawy-card';
  static String storePurchase(String saleNumber) => '/account/nawy-card/purchases/${Uri.encodeComponent(saleNumber)}';
  static const notifications = '/account/notifications';
  static const notificationPrefs = '/account/notifications/settings';
  static const security = '/account/security';
  static const language = '/account/language';
  static const country = '/account/country';
  static const help = '/help';
  static String helpArticle(String categoryId, String articleId) => '/help/$categoryId/$articleId';
  static String staticPage(String slug) => '/pages/$slug';

  // Verticals (P8)
  static const classifieds = '/classifieds';
  static String classifiedSection(String idOrSlug) => '/classifieds/section/$idOrSlug';
  static const classifiedsMap = '/classifieds/map';
  static String classifiedsMapFor(String? section) => _q(classifiedsMap, {'section': section});
  static String classified(String listingNumber) => '/classifieds/ad/$listingNumber';
  static String classifiedInquiry(String n) => '/classifieds/ad/$n/inquiry';
  static String classifiedContract(String n) => '/classifieds/ad/$n/contract';
  static const travel = '/travel';
  static String travelPackage(String slug) => '/travel/$slug';
  static String travelBook(String slug) => '/travel/$slug/book';
  static String travelBookWith(String slug, {required int travelers, String? unit}) =>
      _q(travelBook(slug), {'travelers': '$travelers', 'unit': unit});
  static const marketers = '/marketers';
  static String marketer(String slug) => '/marketers/$slug';
  static const live = '/live';
  static String liveStream(String id) => '/live/$id';
  static const giftCardStore = '/gift-cards';
  static String giftCardBatch(String id) => '/gift-cards/$id';
  static const giftCardPurchases = '/gift-cards/purchases';

  // WP2 — discovery (campaign landing, Nawy Options, category sections)
  static String campaign(String id) => '/campaigns/${Uri.encodeComponent(id)}';
  static const nawyOptions = '/nawy-options';
  /// Categories tab on a section (`all|nawy_options|general|global`) and order.
  static String categoriesWith({String? scope, String? sort}) => _q(categories, {'scope': scope, 'sort': sort});

  // Debug
  static const widgetGallery = '/debug/widgets';

  static String _q(String path, Map<String, String?> params) {
    final q = {
      for (final e in params.entries)
        if (e.value != null && e.value!.isNotEmpty) e.key: e.value!,
    };
    return q.isEmpty ? path : Uri(path: path, queryParameters: q).toString();
  }
}
