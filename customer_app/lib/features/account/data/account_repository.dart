import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_provider.dart';
import '../../../core/utils/json.dart';
import 'account_models.dart';

/// A picked file for multipart uploads (claim evidence).
typedef UploadFile = ({List<int> bytes, String name});

/// Account hub endpoints (API_CONTRACT §8), all JWT and site-scoped.
class AccountRepository {
  AccountRepository(this._api);
  final ApiClient _api;

  // Profile
  Future<Profile> profile() => _api.get('/profile', parse: (d) => Profile.fromJson(asMap(d) ?? const {}));
  Future<Profile> updateProfile(ProfileInput input) => _api.put('/profile', body: input.toJson(), parse: (d) => Profile.fromJson(asMap(d) ?? const {}));
  Future<void> deleteAccount() => _api.delete<void>('/profile', parse: (_) {});

  /// Multipart `avatar` (jpg/png/webp/heic ≤5 MB); stored as AVIF server-side.
  Future<Profile> uploadAvatar(UploadFile file) => _api.post(
    '/profile/avatar',
    body: FormData.fromMap({'avatar': MultipartFile.fromBytes(file.bytes, filename: file.name)}),
    parse: (d) => Profile.fromJson(asMap(d) ?? const {}),
  );

  // Addresses (list/create/update come from CheckoutRepository; these are account-only)
  Future<void> setDefaultAddress(int id) => _api.put<void>('/addresses/$id/set-default', parse: (_) {});

  // Wallet & payments
  Future<Wallet> wallet() => _api.get('/wallet', parse: (d) => Wallet.fromJson(asMap(d) ?? const {}));
  Future<Paginated<WalletTx>> walletTransactions({int page = 1}) => _api.getPage('/wallet/transactions', page: page, item: WalletTx.fromJson);

  /// `POST /wallet/withdrawal` → 201: a bank-transfer request the admin team
  /// reviews (the minimum amount and balance checks are the API's).
  Future<void> requestWithdrawal({required num amount, required String bankName, required String iban}) => _api.post(
        '/wallet/withdrawal',
        body: {'amount': amount, 'bank_name': bankName.trim(), 'bank_iban': iban.replaceAll(' ', '').toUpperCase()},
        parse: (_) {},
      );
  Future<Paginated<PaymentRecord>> paymentHistory({int page = 1}) => _api.getPage('/payment-history', page: page, item: PaymentRecord.fromJson);

  // Gift cards
  Future<GiftCardRedeemResult> redeemGiftCard(String code, String pin) =>
      _api.post('/gift-card-wallet/redeem-gift-card', body: {'code': code, 'pin': pin}, parse: (d) => GiftCardRedeemResult.fromJson(asMap(d) ?? const {}));
  Future<GiftCardBalance> giftCardBalance(String code) =>
      _api.post('/gift-card-wallet/gift-card/balance', body: {'code': code}, parse: (d) => GiftCardBalance.fromJson(asMap(d) ?? const {}));
  Future<List<OwnedGiftCard>> myGiftCards() =>
      _api.get('/gift-cards/mine', parse: (d) => asMapList(d is Map ? (d['items'] ?? d['data']) : d).map(OwnedGiftCard.fromJson).toList());
  Future<Paginated<WalletTx>> giftCardTransactions({int page = 1}) => _api.getPage('/gift-card-wallet/transactions', page: page, item: WalletTx.fromJson);

  // Warranties & claims
  Future<Paginated<Warranty>> warranties({int page = 1}) => _api.getPage('/warranties', page: page, item: Warranty.fromJson);
  Future<Warranty> warranty(String id) => _api.get('/warranties/$id', parse: (d) => Warranty.fromJson(asMap(d) ?? const {}));
  Future<Paginated<WarrantyClaim>> claims({int page = 1}) => _api.getPage('/warranty/claims', page: page, item: WarrantyClaim.fromJson);
  Future<WarrantyClaim> claim(String number) => _api.get('/warranty/claims/$number', parse: (d) => WarrantyClaim.fromJson(asMap(d) ?? const {}));
  Future<WarrantyClaim> createClaim({
    required String orderItemId,
    required String issueType,
    required String description,
    List<UploadFile> photos = const [],
  }) => _api.post(
    '/warranty/claims',
    body: FormData.fromMap({
      'order_item_id': orderItemId,
      'issue_type': issueType,
      'issue_description': description,
      for (final (i, p) in photos.indexed) 'evidence_files[$i]': MultipartFile.fromBytes(p.bytes, filename: p.name),
    }),
    parse: (d) => WarrantyClaim.fromJson(asMap(d) ?? const {}),
  );
  Future<void> sendClaimMessage(String number, String message) =>
      _api.post<void>('/warranty/claims/$number/messages', body: {'message': message}, parse: (_) {});

  // Support tickets
  Future<Paginated<SupportTicket>> tickets({int page = 1}) => _api.getPage('/support/tickets', page: page, item: SupportTicket.fromJson);
  Future<SupportTicket> ticket(String number) => _api.get('/support/tickets/$number', parse: (d) => SupportTicket.fromJson(asMap(d) ?? const {}));
  Future<SupportTicket> createTicket({required String category, required String subject, required String message, String? orderNumber}) => _api.post(
    '/support/tickets',
    body: {'category': category, 'subject': subject, 'message': message, if (orderNumber != null && orderNumber.isNotEmpty) 'order_number': orderNumber},
    parse: (d) => SupportTicket.fromJson(asMap(d) ?? const {}),
  );
  Future<void> sendTicketMessage(String number, String message) =>
      _api.post<void>('/support/tickets/$number/messages', body: {'message': message}, parse: (_) {});

  // Chats (marketers). Realtime is Reverb; the app polls (see ChatThreadScreen).
  Future<Paginated<ChatConversation>> chats({int page = 1}) => _api.getPage('/chats', page: page, item: ChatConversation.fromJson);
  Future<ChatConversation> chat(String id) => _api.get('/chats/$id', parse: (d) => ChatConversation.fromJson(asMap(d) ?? const {}));
  Future<ThreadMessage> sendChat(String id, String body) =>
      _api.post('/chats/$id/messages', body: {'body': body}, parse: (d) => ChatConversation.message(asMap(d) ?? const {}));
  Future<int> chatsUnread() => _api.get('/chats/unread-count', parse: (d) => asInt(asMap(d)?['count']) ?? 0);

  // Contracts & bookings (read-only + booking cancel)
  Future<Paginated<CustomerContract>> contracts({int page = 1}) => _api.getPage('/account/contracts', page: page, item: CustomerContract.fromJson);
  Future<CustomerContract> contract(String id) => _api.get('/account/contracts/$id', parse: (d) => CustomerContract.fromJson(asMap(d) ?? const {}));
  Future<Paginated<TravelBooking>> bookings({int page = 1}) => _api.getPage('/account/travel-bookings', page: page, item: TravelBooking.fromJson);
  Future<TravelBooking> booking(String id) => _api.get('/account/travel-bookings/$id', parse: (d) => TravelBooking.fromJson(asMap(d) ?? const {}));
  /// Multipart `passport_file` (jpg/png/pdf ≤10 MB); the server then confirms the booking.
  Future<void> uploadPassport(String id, UploadFile file) => _api.post<void>(
    '/account/travel-bookings/$id/passport',
    body: FormData.fromMap({'passport_file': MultipartFile.fromBytes(file.bytes, filename: file.name)}),
    parse: (_) {},
  );
  Future<void> cancelBooking(String id, String reason) => _api.post<void>('/account/travel-bookings/$id/cancel', body: {'reason': reason}, parse: (_) {});

  // QR code: no envelope (G38), so read the raw body.
  Future<QrInfo> qrCode() async => QrInfo.fromJson(await _api.raw('GET', '/profile/qr-code'));
  Future<QrInfo> regenerateQr() async => QrInfo.fromJson(await _api.raw('POST', '/profile/qr-code/regenerate'));

  // Notifications
  Future<Paginated<AppNotification>> notifications({int page = 1}) => _api.getPage('/notifications', page: page, item: AppNotification.fromJson);
  Future<int> unreadNotifications() => _api.get('/notifications/unread-count', parse: (d) => asInt(asMap(d)?['unread_count'] ?? asMap(d)?['count']) ?? 0);
  Future<void> markNotificationRead(String id) => _api.patch<void>('/notifications/$id/read', parse: (_) {});
  Future<void> markAllNotificationsRead() => _api.patch<void>('/notifications/read-all', parse: (_) {});
  Future<NotificationPrefs> notificationPrefs() => _api.get('/notifications/preferences', parse: (d) => NotificationPrefs.fromJson(asMap(d) ?? const {}));
  Future<void> updateNotificationPrefs(NotificationPrefs p) => _api.put<void>('/notifications/preferences', body: p.toJson(), parse: (_) {});

  /// Keeps the server's language (emails, SMS, push) in step with the app.
  Future<void> syncLocale(String lang) => _api.put<void>('/notifications/preferences', body: {'locale': lang}, parse: (_) {});

  // Security
  Future<List<DeviceSession>> sessions() =>
      _api.get('/security/active-sessions', parse: (d) => asMapList(asMap(d)?['devices']).map(DeviceSession.fromJson).toList());
  Future<void> revokeSession(String id) => _api.delete<void>('/security/sessions/$id', parse: (_) {});
  Future<void> revokeAllSessions() => _api.delete<void>('/security/sessions/all', parse: (_) {});
  Future<void> changePassword({required String current, required String password}) => _api.post<void>(
    '/security/change-password',
    body: {'current_password': current, 'new_password': password, 'new_password_confirmation': password},
    parse: (_) {},
  );

  // Help (public)
  Future<List<HelpCategory>> helpTree() => _api.get('/help-center/tree', parse: HelpCategory.parseTree);
  Future<StaticPage> staticPage(String slug) => _api.get('/static-pages/$slug', parse: (d) => StaticPage.fromJson(asMap(d) ?? const {}));
}

final accountRepositoryProvider = Provider((ref) => AccountRepository(ref.watch(apiClientProvider)));
