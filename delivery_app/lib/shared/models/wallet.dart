import '../../core/utils/json_num.dart';

class Wallet {
  final num balance;
  final num pendingBalance;
  final String currency;
  final bool isFrozen;

  Wallet({required this.balance, required this.pendingBalance, required this.currency, required this.isFrozen});

  factory Wallet.fromJson(Map<String, dynamic> json) => Wallet(
        balance: asNum(json['balance']) ?? 0,
        pendingBalance: asNum(json['pending_balance']) ?? 0,
        currency: json['currency'] as String? ?? 'AED',
        isFrozen: json['is_frozen'] as bool? ?? false,
      );
}

class WalletTransaction {
  final String id;
  final String? type;
  final num amount;
  final num? balanceAfter;
  final String? description;
  final String? sourceType;
  final DateTime? createdAt;

  WalletTransaction({
    required this.id,
    this.type,
    required this.amount,
    this.balanceAfter,
    this.description,
    this.sourceType,
    this.createdAt,
  });

  factory WalletTransaction.fromJson(Map<String, dynamic> json) => WalletTransaction(
        id: '${json['id']}',
        type: json['type'] as String?,
        amount: asNum(json['amount']) ?? 0,
        balanceAfter: asNum(json['balance_after']),
        description: json['description'] as String?,
        sourceType: json['source_type'] as String?,
        createdAt: json['created_at'] != null ? DateTime.tryParse(json['created_at']) : null,
      );
}
