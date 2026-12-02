import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../features/auth/forgot_password_screen.dart';
import '../../features/auth/login_screen.dart';
import '../../features/auth/reset_password_screen.dart';
import '../../features/bookings/booking_detail_screen.dart';
import '../../features/bookings/bookings_list_screen.dart';
import '../../features/campaigns/campaign_detail_screen.dart';
import '../../features/campaigns/campaigns_list_screen.dart';
import '../../features/dashboard/dashboard_screen.dart';
import '../../features/finance/finance_screen.dart';
import '../../features/inquiries/inquiries_screen.dart';
import '../../features/notifications/notifications_screen.dart';
import '../../features/packages/package_detail_screen.dart';
import '../../features/packages/packages_list_screen.dart';
import '../../features/performance/performance_screen.dart';
import '../../features/profile/bank_accounts_screen.dart';
import '../../features/profile/profile_screen.dart';
import '../../features/reports/reports_screen.dart';
import '../../shared/widgets/bottom_nav.dart';
import '../auth/auth_provider.dart';

/// Reachable without a session.
const _publicPaths = {'/login', '/forgot-password', '/reset-password'};

final routerProvider = Provider<GoRouter>((ref) {
  final authState = ref.watch(authProvider);

  return GoRouter(
    initialLocation: '/login',
    redirect: (context, state) {
      final isPublic = _publicPaths.contains(state.matchedLocation);
      if (!authState.isAuthenticated && !isPublic) return '/login';
      if (authState.isAuthenticated && isPublic) return '/dashboard';
      return null;
    },
    routes: [
      GoRoute(path: '/login', builder: (context, state) => const LoginScreen()),
      GoRoute(path: '/forgot-password', builder: (context, state) => const ForgotPasswordScreen()),
      GoRoute(
        path: '/reset-password',
        builder: (context, state) => ResetPasswordScreen(
          email: state.uri.queryParameters['email'],
          token: state.uri.queryParameters['token'],
        ),
      ),
      GoRoute(path: '/notifications', builder: (context, state) => const NotificationsScreen()),
      StatefulShellRoute.indexedStack(
        builder: (context, state, navigationShell) => BottomNavShell(navigationShell: navigationShell),
        branches: [
          StatefulShellBranch(routes: [
            GoRoute(path: '/dashboard', builder: (context, state) => const DashboardScreen()),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(
              path: '/packages',
              builder: (context, state) => const PackagesListScreen(),
              routes: [
                GoRoute(
                  path: ':id',
                  builder: (context, state) => PackageDetailScreen(id: state.pathParameters['id']!),
                ),
              ],
            ),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(
              path: '/bookings',
              builder: (context, state) => const BookingsListScreen(),
              routes: [
                GoRoute(
                  path: ':id',
                  builder: (context, state) => BookingDetailScreen(id: state.pathParameters['id']!),
                ),
              ],
            ),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(path: '/finance', builder: (context, state) => const FinanceScreen()),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(
              path: '/profile',
              builder: (context, state) => const ProfileScreen(),
              routes: [
                GoRoute(path: 'bank-accounts', builder: (context, state) => const BankAccountsScreen()),
              ],
            ),
          ]),
        ],
      ),
      GoRoute(path: '/inquiries', builder: (context, state) => const InquiriesScreen()),
      GoRoute(
        path: '/campaigns',
        builder: (context, state) => const CampaignsListScreen(),
        routes: [
          GoRoute(
            path: ':id',
            builder: (context, state) => CampaignDetailScreen(id: state.pathParameters['id']!),
          ),
        ],
      ),
      GoRoute(path: '/reports', builder: (context, state) => const ReportsScreen()),
      GoRoute(path: '/performance', builder: (context, state) => const PerformanceScreen()),
    ],
  );
});
