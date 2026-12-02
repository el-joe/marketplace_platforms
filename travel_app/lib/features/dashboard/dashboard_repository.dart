import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api/api_client.dart';
import '../../core/api/endpoints.dart';
import '../../core/utils/json.dart';

class DashboardData {
  const DashboardData({
    required this.activePackages,
    required this.totalBookings,
    required this.pendingBookings,
    required this.confirmedBookings,
    required this.newInquiries,
    required this.bookingsThisMonth,
    required this.revenueByCurrency,
    required this.recentBookings,
    required this.recentPackages,
    required this.recentInquiries,
  });

  /// `package_counts` / `booking_counts` are `{status: count}` maps, sent as
  /// an empty JSON list `[]` when the agency has none yet.
  static int _count(dynamic counts, String status) {
    return asInt(asMap(counts)[status]);
  }

  factory DashboardData.fromJson(Map<String, dynamic> json) {
    final packageCounts = json['package_counts'];
    final bookingCounts = json['booking_counts'];
    return DashboardData(
      activePackages: _count(packageCounts, 'active'),
      totalBookings: (json['total_bookings'] as num?)?.toInt() ?? 0,
      pendingBookings: _count(bookingCounts, 'pending_documents'),
      confirmedBookings: _count(bookingCounts, 'confirmed'),
      newInquiries: (json['open_inquiries_count'] as num?)?.toInt() ?? 0,
      bookingsThisMonth: asInt(json['bookings_this_month']),
      // `[{currency, revenue}]` — completed bookings, all time.
      revenueByCurrency: asMapList(json['revenue_by_currency']),
      recentBookings: asMapList(json['recent_bookings']),
      recentPackages: asMapList(json['recent_packages']),
      recentInquiries: asMapList(json['recent_inquiries']),
    );
  }

  final int activePackages;
  final int totalBookings;
  final int pendingBookings;
  final int confirmedBookings;
  final int newInquiries;
  final int bookingsThisMonth;
  final List<Map<String, dynamic>> revenueByCurrency;
  final List<Map<String, dynamic>> recentBookings;
  final List<Map<String, dynamic>> recentPackages;
  final List<Map<String, dynamic>> recentInquiries;
}

class DashboardRepository {
  DashboardRepository(this._dio);

  final Dio _dio;

  Future<DashboardData> fetchDashboard() async {
    final response = await _dio.get(Endpoints.dashboard);
    final data = (response.data['data'] ?? response.data) as Map<String, dynamic>;
    return DashboardData.fromJson(data);
  }
}

final dashboardRepositoryProvider = Provider<DashboardRepository>(
  (ref) => DashboardRepository(ref.watch(apiClientProvider)),
);

final dashboardProvider = FutureProvider.autoDispose<DashboardData>((ref) {
  return ref.watch(dashboardRepositoryProvider).fetchDashboard();
});
