import '../../../core/utils/json.dart';

/// `Customer` (API_CONTRACT §0.6). Only the fields the app shows today;
/// P7 can extend it.
class Customer {
  const Customer({
    required this.id,
    required this.name,
    this.email,
    this.phone,
    this.gender,
    this.emailVerified = false,
    this.phoneVerified = false,
    this.referralCode,
    this.loyaltyPoints,
    this.raw = const {},
  });

  final String id;
  final String name;
  final String? email;
  final String? phone;
  final String? gender;
  final bool emailVerified;
  final bool phoneVerified;
  final String? referralCode;
  final num? loyaltyPoints;
  final Map<String, dynamic> raw;

  factory Customer.fromJson(Map<String, dynamic> j) => Customer(
        id: asString(j['id']) ?? '',
        name: asString(j['name']) ?? '',
        email: asString(j['email']),
        phone: asString(j['phone']),
        gender: asString(j['gender']),
        emailVerified: asBool(j['email_verified']),
        phoneVerified: asBool(j['phone_verified']),
        referralCode: asString(j['referral_code']),
        loyaltyPoints: asNum(j['loyalty_points']),
        raw: j,
      );
}
