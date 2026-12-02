import '../../core/utils/json_num.dart';

class Shift {
  final String id;
  final String? shiftDate;
  final String? zoneId;
  final String status;
  final DateTime? actualStart;
  final DateTime? actualEnd;
  final int? durationMinutes;
  final int totalDeliveries;
  final num totalEarnings;

  Shift({
    required this.id,
    this.shiftDate,
    this.zoneId,
    required this.status,
    this.actualStart,
    this.actualEnd,
    this.durationMinutes,
    required this.totalDeliveries,
    required this.totalEarnings,
  });

  factory Shift.fromJson(Map<String, dynamic> json) => Shift(
        id: '${json['id']}',
        shiftDate: json['shift_date'] as String?,
        zoneId: json['zone_id']?.toString(),
        status: json['status'] as String? ?? '',
        actualStart: json['actual_start'] != null ? DateTime.tryParse(json['actual_start']) : null,
        actualEnd: json['actual_end'] != null ? DateTime.tryParse(json['actual_end']) : null,
        durationMinutes: asInt(json['duration_minutes']),
        totalDeliveries: asInt(json['total_deliveries']) ?? 0,
        totalEarnings: asNum(json['total_earnings']) ?? 0,
      );
}
