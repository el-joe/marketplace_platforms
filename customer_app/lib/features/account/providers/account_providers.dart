import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_client.dart';
import '../../auth/providers/auth_controller.dart';
import '../data/account_models.dart';
import '../data/account_repository.dart';

/// Screen providers are autoDispose: each visit re-reads the server.
/// Hub summary values (wallet, badges) are keyed on the signed-in customer, so
/// they reload after a login/logout instead of showing the last user's data.

AccountRepository _repo(Ref ref) => ref.watch(accountRepositoryProvider);

/// The signed-in customer's id ('' for a guest), for keying hub data.
final _customerKey = Provider<String>((ref) => ref.watch(authProvider.select((s) => s.isLoggedIn ? (s.customer?.id ?? '?') : '')));

final profileProvider = FutureProvider.autoDispose<Profile>((ref) => _repo(ref).profile());

final walletProvider = FutureProvider<Wallet?>((ref) async {
  if (ref.watch(_customerKey).isEmpty) return null;
  return _repo(ref).wallet();
});

final unreadNotificationsProvider = FutureProvider<int>((ref) async {
  if (ref.watch(_customerKey).isEmpty) return 0;
  return _repo(ref).unreadNotifications();
});

final unreadChatsProvider = FutureProvider<int>((ref) async {
  if (ref.watch(_customerKey).isEmpty) return 0;
  return _repo(ref).chatsUnread();
});

/// Loyalty tier + points for the hub header (from `/profile`; `/account/dashboard` 500s, G35).
final hubProfileProvider = FutureProvider<Profile?>((ref) async {
  if (ref.watch(_customerKey).isEmpty) return null;
  return _repo(ref).profile();
});

/// Wallet screen (route is auth-guarded, so no customer gating here).
final walletDetailProvider = FutureProvider.autoDispose<Wallet>((ref) => _repo(ref).wallet());
final walletTxProvider = FutureProvider.autoDispose<Paginated<WalletTx>>((ref) => _repo(ref).walletTransactions());
final paymentHistoryProvider = FutureProvider.autoDispose<Paginated<PaymentRecord>>((ref) => _repo(ref).paymentHistory());
final myGiftCardsProvider = FutureProvider.autoDispose<List<OwnedGiftCard>>((ref) => _repo(ref).myGiftCards());
final warrantiesProvider = FutureProvider.autoDispose<Paginated<Warranty>>((ref) => _repo(ref).warranties());
final warrantyProvider = FutureProvider.autoDispose.family<Warranty, String>((ref, id) => _repo(ref).warranty(id));
final claimsProvider = FutureProvider.autoDispose<Paginated<WarrantyClaim>>((ref) => _repo(ref).claims());
final claimProvider = FutureProvider.autoDispose.family<WarrantyClaim, String>((ref, n) => _repo(ref).claim(n));
final ticketsProvider = FutureProvider.autoDispose<Paginated<SupportTicket>>((ref) => _repo(ref).tickets());
final ticketProvider = FutureProvider.autoDispose.family<SupportTicket, String>((ref, n) => _repo(ref).ticket(n));
final chatsProvider = FutureProvider.autoDispose<Paginated<ChatConversation>>((ref) => _repo(ref).chats());
final contractsProvider = FutureProvider.autoDispose<Paginated<CustomerContract>>((ref) => _repo(ref).contracts());
final contractProvider = FutureProvider.autoDispose.family<CustomerContract, String>((ref, id) => _repo(ref).contract(id));
final bookingsProvider = FutureProvider.autoDispose<Paginated<TravelBooking>>((ref) => _repo(ref).bookings());
final bookingProvider = FutureProvider.autoDispose.family<TravelBooking, String>((ref, id) => _repo(ref).booking(id));
final qrProvider = FutureProvider.autoDispose<QrInfo>((ref) => _repo(ref).qrCode());
final notificationPrefsProvider = FutureProvider.autoDispose<NotificationPrefs>((ref) => _repo(ref).notificationPrefs());
final sessionsProvider = FutureProvider.autoDispose<List<DeviceSession>>((ref) => _repo(ref).sessions());
final helpTreeProvider = FutureProvider.autoDispose<List<HelpCategory>>((ref) => _repo(ref).helpTree());
final staticPageProvider = FutureProvider.autoDispose.family<StaticPage, String>((ref, slug) => _repo(ref).staticPage(slug));

/// Notifications list with optimistic read state (mark one / mark all).
class NotificationsController extends AsyncNotifier<List<AppNotification>> {
  @override
  Future<List<AppNotification>> build() async => (await _repo(ref).notifications()).items;

  Future<void> markRead(String id) async {
    final list = state.value;
    if (list == null) return;
    state = AsyncData([for (final n in list) n.id == id ? n.copyWith(read: true) : n]);
    try {
      await ref.read(accountRepositoryProvider).markNotificationRead(id);
    } catch (_) {}
    ref.invalidate(unreadNotificationsProvider);
  }

  Future<void> markAll() async {
    final list = state.value;
    if (list == null) return;
    state = AsyncData([for (final n in list) n.copyWith(read: true)]);
    try {
      await ref.read(accountRepositoryProvider).markAllNotificationsRead();
    } catch (_) {}
    ref.invalidate(unreadNotificationsProvider);
  }
}

final notificationsProvider = AsyncNotifierProvider.autoDispose<NotificationsController, List<AppNotification>>(NotificationsController.new);
