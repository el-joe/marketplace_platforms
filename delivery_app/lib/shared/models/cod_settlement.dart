import '../../core/utils/json_num.dart';

class CodSettlementAssignment {
  final String id;
  final String? subOrderNumber;
  final DateTime? deliveredAt;
  final num codCollected;

  CodSettlementAssignment({
    required this.id,
    this.subOrderNumber,
    this.deliveredAt,
    required this.codCollected,
  });

  factory CodSettlementAssignment.fromJson(Map<String, dynamic> json) => CodSettlementAssignment(
        id: '${json['id']}',
        subOrderNumber: json['sub_order_number'] as String?,
        deliveredAt: json['delivered_at'] != null ? DateTime.tryParse(json['delivered_at']) : null,
        codCollected: asNum(json['cod_collected']) ?? 0,
      );
}

class CodSettlement {
  final String id;
  final String? status;
  final String? periodStart;
  final String? periodEnd;
  final num totalCodCollected;
  final num totalEarningsOwed;
  final num netToRemit;
  final DateTime? settledAt;
  final List<CodSettlementAssignment> assignments;

  CodSettlement({
    required this.id,
    this.status,
    this.periodStart,
    this.periodEnd,
    required this.totalCodCollected,
    required this.totalEarningsOwed,
    required this.netToRemit,
    this.settledAt,
    this.assignments = const [],
  });

  factory CodSettlement.fromJson(Map<String, dynamic> json) => CodSettlement(
        id: '${json['id']}',
        status: json['status'] as String?,
        periodStart: json['period_start'] as String?,
        periodEnd: json['period_end'] as String?,
        totalCodCollected: asNum(json['total_cod_collected']) ?? 0,
        totalEarningsOwed: asNum(json['total_earnings_owed']) ?? 0,
        netToRemit: asNum(json['net_to_remit']) ?? 0,
        settledAt: json['settled_at'] != null ? DateTime.tryParse(json['settled_at']) : null,
        assignments: (json['assignments'] as List? ?? [])
            .map((e) => CodSettlementAssignment.fromJson(e as Map<String, dynamic>))
            .toList(),
      );
}

class CurrentCod {
  final String currency;
  final num codTotal;
  final num earningsTotal;
  final num netToRemit;
  final List<CodSettlementAssignment> deliveries;

  CurrentCod({
    required this.currency,
    required this.codTotal,
    required this.earningsTotal,
    required this.netToRemit,
    required this.deliveries,
  });

  factory CurrentCod.fromJson(Map<String, dynamic> json) => CurrentCod(
        currency: json['currency'] as String? ?? 'AED',
        codTotal: asNum(json['cod_total']) ?? 0,
        earningsTotal: asNum(json['earnings_total']) ?? 0,
        netToRemit: asNum(json['net_to_remit']) ?? 0,
        deliveries: (json['deliveries'] as List? ?? [])
            .map((e) => CodSettlementAssignment.fromJson(e as Map<String, dynamic>))
            .toList(),
      );
}
