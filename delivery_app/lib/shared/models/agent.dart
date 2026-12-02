import '../../core/utils/json_num.dart';

class TodayStats {
  final int deliveriesToday;
  final num earningsToday;
  final DateTime? shiftStartedAt;
  final String currency;

  TodayStats({
    required this.deliveriesToday,
    required this.earningsToday,
    required this.shiftStartedAt,
    required this.currency,
  });

  factory TodayStats.fromJson(Map<String, dynamic> json) => TodayStats(
        deliveriesToday: asInt(json['deliveries_today']) ?? 0,
        earningsToday: asNum(json['earnings_today']) ?? 0,
        shiftStartedAt:
            json['shift_started_at'] != null ? DateTime.tryParse(json['shift_started_at']) : null,
        currency: json['currency'] as String? ?? 'AED',
      );
}

class AgentLocation {
  final double latitude;
  final double longitude;
  final DateTime? recordedAt;

  AgentLocation({required this.latitude, required this.longitude, this.recordedAt});

  factory AgentLocation.fromJson(Map<String, dynamic> json) => AgentLocation(
        latitude: asDouble(json['latitude']) ?? 0,
        longitude: asDouble(json['longitude']) ?? 0,
        recordedAt: json['recorded_at'] != null ? DateTime.tryParse(json['recorded_at']) : null,
      );
}

class Agent {
  final String id;
  final String name;
  final String? email;
  final String? phone;
  final String status;
  final String? agentType;
  final String? vehicleType;
  final String? vehiclePlate;
  final bool isAvailable;
  final bool isOnShift;
  final double? ratingAvg;
  final int totalDeliveries;
  final num? perDeliveryFee;
  final String currency;
  final AgentLocation? currentLocation;
  final TodayStats? todayStats;

  Agent({
    required this.id,
    required this.name,
    this.email,
    this.phone,
    required this.status,
    this.agentType,
    this.vehicleType,
    this.vehiclePlate,
    required this.isAvailable,
    required this.isOnShift,
    this.ratingAvg,
    required this.totalDeliveries,
    this.perDeliveryFee,
    required this.currency,
    this.currentLocation,
    this.todayStats,
  });

  factory Agent.fromJson(Map<String, dynamic> json) => Agent(
        id: '${json['id']}',
        name: json['name'] as String? ?? '',
        email: json['email'] as String?,
        phone: json['phone'] as String?,
        status: json['status'] as String? ?? '',
        agentType: json['agent_type'] as String?,
        vehicleType: json['vehicle_type'] as String?,
        vehiclePlate: json['vehicle_plate'] as String?,
        isAvailable: json['is_available'] as bool? ?? false,
        isOnShift: json['is_on_shift'] as bool? ?? false,
        ratingAvg: asDouble(json['rating_avg']),
        totalDeliveries: asInt(json['total_deliveries']) ?? 0,
        perDeliveryFee: asNum(json['per_delivery_fee']),
        currency: json['currency'] as String? ?? 'AED',
        currentLocation: json['current_location'] != null
            ? AgentLocation.fromJson(json['current_location'] as Map<String, dynamic>)
            : null,
        todayStats:
            json['today_stats'] != null ? TodayStats.fromJson(json['today_stats'] as Map<String, dynamic>) : null,
      );
}
