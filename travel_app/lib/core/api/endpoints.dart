class Endpoints {
  Endpoints._();

  /// Override per build: `--dart-define=TRAVEL_API_BASE_URL=http://admin.noon.loc/api/travel-agency/v1`.
  static const baseUrl = String.fromEnvironment(
    'TRAVEL_API_BASE_URL',
    defaultValue: 'https://api.noon.codefanz.com/api/travel-agency/v1',
  );

  static const login = '/auth/login';
  static const logout = '/auth/logout';
  static const refresh = '/auth/refresh';
  static const me = '/auth/me';
  static const forgotPassword = '/auth/forgot-password';
  static const resetPassword = '/auth/reset-password';

  static const dashboard = '/dashboard';

  static const packages = '/packages';
  static String package(String id) => '/packages/$id';

  static const bookings = '/bookings';
  static String booking(String id) => '/bookings/$id';

  static const inquiries = '/inquiries';
  static String inquiryContacted(String id) => '/inquiries/$id/contacted';

  static const campaigns = '/campaigns';
  static String campaign(String id) => '/campaigns/$id';

  static const financeRevenue = '/finance/revenue';
  static const financePayouts = '/finance/payouts';
  static const financeWallet = '/finance/wallet';
  static const financeSalesReport = '/finance/sales-report';

  static const reportsRevenue = '/reports/revenue';
  static const reportsBookings = '/reports/bookings';
  static const reportsPackages = '/reports/packages';

  static const performance = '/performance';

  static const bankAccounts = '/bank-accounts';

  static const profile = '/profile';

  static const notifications = '/notifications';
  static const notificationsUnreadCount = '/notifications/unread-count';
  /// POST (not PUT).
  static String notificationRead(String id) => '/notifications/$id/read';
  static const notificationsMarkAllRead = '/notifications/mark-all-read';

  static const fcmRegister = '/fcm/register-device';
  static const fcmUnregister = '/fcm/unregister-device';
}
