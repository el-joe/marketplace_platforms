import '../../../core/utils/json.dart';
import '../../../core/utils/translated.dart';
import '../../cart/data/cart_models.dart';

/// `Address` (API_CONTRACT §6.2). `id` is an int on the API.
class Address {
  const Address({
    required this.id,
    this.label,
    this.recipientName = '',
    this.recipientPhone = '',
    this.cityId,
    this.city,
    this.area,
    this.street = '',
    this.building,
    this.floor,
    this.apartment,
    this.landmark,
    this.isDefault = false,
    this.addressType = 'home',
    this.fullAddress,
  });

  final int id;
  final String? label;
  final String recipientName;
  final String recipientPhone;
  final String? cityId;

  /// City name when the API sends it (string or `{ar,en}`).
  final Translated? city;
  final String? area;
  final String street;
  final String? building;
  final String? floor;
  final String? apartment;
  final String? landmark;
  final bool isDefault;
  final String addressType;
  final String? fullAddress;

  /// One line for cards: the API's `full_address`, else built from parts.
  String line(String lang) {
    final c = city?.resolve(lang);
    final parts = [fullAddress ?? [building, street, area].whereType<String>().where((s) => s.isNotEmpty).join(', '), if (c != null && c.isNotEmpty) c];
    return parts.where((s) => s.isNotEmpty).join(', ');
  }

  factory Address.fromJson(Map<String, dynamic> j) => Address(
        id: asInt(j['id']) ?? 0,
        label: asString(j['label']),
        recipientName: asString(j['recipient_name']) ?? '',
        recipientPhone: asString(j['recipient_phone']) ?? '',
        cityId: asString(j['city_id']),
        city: _city(j['city']),
        area: asString(j['area']),
        street: asString(j['street_address']) ?? '',
        building: asString(j['building']),
        floor: asString(j['floor']),
        apartment: asString(j['apartment']),
        landmark: asString(j['landmark']),
        isDefault: asBool(j['is_default']),
        addressType: asString(j['address_type']) ?? 'home',
        fullAddress: asString(j['full_address']),
      );
}

/// `city` is `{id, name_en, name_ar}` on `/addresses`, `{ar, en}` in order
/// snapshots, or a plain string.
Translated? _city(Object? v) {
  if (v == null) return null;
  final t = v is Map ? Translated.field(v.cast<String, dynamic>(), 'name') : Translated.parse(v);
  final r = t.isNotEmpty ? t : Translated.parse(v);
  return r.isEmpty ? null : r;
}

/// Body for `POST/PUT /addresses`.
class AddressInput {
  const AddressInput({
    required this.recipientName,
    required this.recipientPhone,
    required this.cityId,
    required this.street,
    this.label,
    this.area,
    this.building,
    this.floor,
    this.apartment,
    this.landmark,
    this.addressType = 'home',
    this.isDefault = false,
  });

  final String recipientName;
  final String recipientPhone;
  final String cityId;
  final String street;
  final String? label;
  final String? area;
  final String? building;
  final String? floor;
  final String? apartment;
  final String? landmark;

  /// home | work | shipping (the API has no "other"; "Other" maps to shipping).
  final String addressType;
  final bool isDefault;

  Map<String, dynamic> toJson() {
    String? n(String? s) => (s == null || s.trim().isEmpty) ? null : s.trim();
    return {
      'label': ?n(label),
      'recipient_name': recipientName.trim(),
      'recipient_phone': recipientPhone.replaceAll(' ', ''),
      'city_id': cityId,
      'area': ?n(area),
      'street_address': street.trim(),
      'building': ?n(building),
      'floor': ?n(floor),
      'apartment': ?n(apartment),
      'landmark': ?n(landmark),
      'address_type': addressType,
      'is_default': isDefault,
    };
  }
}

class City {
  const City({required this.id, required this.name, this.codAvailable = true});
  final String id;
  final String name;
  final bool codAvailable;

  factory City.fromJson(Map<String, dynamic> j) =>
      City(id: asString(j['id']) ?? '', name: asString(j['name']) ?? '', codAvailable: asBool(j['cod_available'], true));
}

class Receiver {
  const Receiver({required this.id, required this.name, required this.phone, this.isDefault = false});
  final String id;
  final String name;
  final String phone;
  final bool isDefault;

  factory Receiver.fromJson(Map<String, dynamic> j) => Receiver(
        id: asString(j['id']) ?? '',
        name: asString(j['name']) ?? '',
        phone: asString(j['phone']) ?? '',
        isDefault: asBool(j['is_default']),
      );
}

/// A delivery option for a shipment (from the PDP's `delivery_options` of the
/// shipment's listings, which are the methods valid for those listings).
class ShippingOption {
  const ShippingOption({
    required this.id,
    this.name = Translated.empty,
    this.badge = Translated.empty,
    this.isExpress = false,
    this.fee = 0,
    this.isFree = false,
    this.date,
    this.isPrimary = false,
  });

  final String id;
  final Translated name;
  final Translated badge;
  final bool isExpress;
  final num fee;
  final bool isFree;
  final DateTime? date;
  final bool isPrimary;

  factory ShippingOption.fromDeliveryOption(Map<String, dynamic> j) => ShippingOption(
        id: asString(j['shipping_method_id']) ?? asString(j['id']) ?? '',
        name: Translated.field(j, 'name'),
        badge: Translated.field(j, 'badge_label'),
        isExpress: asBool(j['is_express']),
        fee: asNum(j['shipping_fee']) ?? asNum(j['fee']) ?? 0,
        isFree: asBool(j['is_free']),
        date: DateTime.tryParse(asString(j['estimated_delivery_date']) ?? ''),
        isPrimary: asBool(j['is_primary']),
      );
}

/// A payment gateway (`/payment-gateways` or `prepare.available_payment_gateways`).
class PaymentGateway {
  const PaymentGateway({
    required this.id,
    required this.code,
    this.type,
    this.name = Translated.empty,
    this.isRedirect = false,
    this.feePct = 0,
    this.feeFixed = 0,
    this.imageUrl,
  });

  final String id;

  /// wallet | cod | bank_transfer | paytabs | thawani | stripe | tabby | tamara ...
  final String code;
  final String? type;
  final Translated name;
  final bool isRedirect;
  final num feePct;
  final num feeFixed;
  final String? imageUrl;

  bool get isCod => code == 'cod';
  bool get isWallet => code == 'wallet';
  bool get isBank => code == 'bank_transfer';
  bool get isCard => isRedirect || type == 'redirect';
  bool get isBnpl => const {'tabby', 'tamara', 'postpay', 'cashew'}.contains(code);

  /// Fee the gateway adds on [amount] (0 on uae today).
  num feeFor(num amount) => ((amount * feePct / 100) + feeFixed);

  factory PaymentGateway.fromJson(Map<String, dynamic> j, {String? storageBase}) {
    var image = asString(j['image_url']) ?? asString(j['image']);
    if (image != null && !image.startsWith('http') && storageBase != null) image = '$storageBase/storage/$image';
    return PaymentGateway(
      id: asString(j['id']) ?? '',
      code: asString(j['gateway_code']) ?? '',
      type: asString(j['type']),
      name: Translated.field(j, 'display_name'),
      isRedirect: asBool(j['is_redirect']),
      feePct: asNum(j['fee_pct']) ?? 0,
      feeFixed: asNum(j['fee_fixed']) ?? 0,
      imageUrl: image,
    );
  }
}

/// `POST /checkout/prepare` → the review screen's data.
class CheckoutPreview {
  const CheckoutPreview({
    required this.summary,
    this.shipping = const {},
    this.gateways = const [],
    this.couponCode,
    this.walletBalance = 0,
    this.walletApplicable = false,
    this.receivers = const [],
    this.receiverId,
    this.shipments = const [],
    this.itemsQty = 0,
    this.contractGate,
    this.contractGates = const [],
    this.deliveryInstructions = const [],
    this.addressLine,
    this.loyalty,
    this.loyaltyDiscount = 0,
  });

  final Map<String, dynamic> summary;
  final Map<String, dynamic> shipping;
  final List<PaymentGateway> gateways;
  final String? couponCode;
  final num walletBalance;
  final bool walletApplicable;
  final List<Receiver> receivers;
  final String? receiverId;
  final List<ShipmentPreview> shipments;
  final int itemsQty;

  /// First marketer contract not yet accepted (blocks place-order).
  final Map<String, dynamic>? contractGate;

  /// Every marketer in the cart whose contract must be accepted
  /// (`marketer_contract_gates`; older payloads: the single gate).
  final List<ContractGate> contractGates;
  final List<(String, Translated)> deliveryInstructions;
  final String? addressLine;

  /// `loyalty`: the customer's Nawy points for this order's currency. Null
  /// when the API omits the block.
  final CheckoutLoyalty? loyalty;

  /// Server's points discount when `prepare` was called with
  /// `loyalty_points_to_use` ([summary] totals already subtract it).
  final num loyaltyDiscount;

  num get total => asNum(summary['total']) ?? 0;
  String get currency => asString(summary['currency']) ?? 'AED';

  factory CheckoutPreview.fromJson(Object? data) {
    final d = asMap(data) ?? const {};
    final addr = asMap(d['address']);
    return CheckoutPreview(
      summary: asMap(d['order_summary']) ?? const {},
      shipping: asMap(d['shipping']) ?? const {},
      gateways: asMapList(d['available_payment_gateways']).map(PaymentGateway.fromJson).toList(),
      couponCode: asString(asMap(d['coupon'])?['code']),
      walletBalance: asNum(asMap(d['wallet'])?['balance']) ?? asNum(d['wallet_balance']) ?? 0,
      walletApplicable: asBool(asMap(d['wallet'])?['applicable'] ?? d['wallet_applicable']),
      receivers: asMapList(d['receivers']).map(Receiver.fromJson).toList(),
      receiverId: asString(asMap(d['receiver'])?['id']),
      shipments: asMapList(d['shipment_groups']).map(ShipmentPreview.fromJson).toList(),
      itemsQty: asInt(d['total_items_qty']) ?? 0,
      contractGate: asMap(d['marketer_contract_gate']),
      contractGates: [
        for (final g in (d['marketer_contract_gates'] is List ? asMapList(d['marketer_contract_gates']) : [?asMap(d['marketer_contract_gate'])]))
          if (ContractGate.tryParse(g) case final gate?) gate,
      ],
      deliveryInstructions: [
        for (final i in asMapList(d['delivery_instructions'])) (asString(i['key']) ?? '', Translated.parse(i['value'])),
      ],
      addressLine: addr == null ? null : [asString(addr['street_address']), asString(addr['city'])].whereType<String>().join(', '),
      loyalty: CheckoutLoyalty.fromJson(d['loyalty']),
      loyaltyDiscount: asNum(d['loyalty_discount']) ?? asNum(asMap(d['order_summary'])?['loyalty_discount']) ?? 0,
    );
  }
}

/// `prepare.loyalty` (`LoyaltyService::previewInfo`): whether points can be
/// redeemed on this order and the program's redeem rules.
class CheckoutLoyalty {
  const CheckoutLoyalty({
    required this.enabled,
    this.applicable = false,
    this.balance = 0,
    this.minRedeem = 0,
    this.redeemRate = 0,
    this.maxRedeemPct = 0,
  });

  final bool enabled;

  /// Enabled and the balance reaches [minRedeem].
  final bool applicable;
  final double balance;
  final num minRedeem;

  /// Currency value of one point.
  final double redeemRate;
  final num maxRedeemPct;

  static CheckoutLoyalty? fromJson(Object? raw) {
    final j = asMap(raw);
    if (j == null) return null;
    return CheckoutLoyalty(
      enabled: asBool(j['enabled']),
      applicable: asBool(j['applicable']),
      balance: asDouble(j['balance']) ?? 0,
      minRedeem: asNum(j['min_redeem']) ?? 0,
      redeemRate: asDouble(j['redeem_rate']) ?? 0,
      maxRedeemPct: asNum(j['max_redeem_pct']) ?? 0,
    );
  }
}

/// Points redemption for one order, mirroring the server's rules
/// (`LoyaltyService::calculateRedemptionDiscount`): at least [minRedeem]
/// points, at most the balance, and the discount is capped at [maxPct] % of
/// the order's goods (subtotal − discount). The rules come from the API and
/// only validate the input; the discount itself is `prepare`'s
/// ([CheckoutPreview.loyaltyDiscount]).
class PointsRedemption {
  const PointsRedemption({required this.balance, required this.minRedeem, required this.maxPct, required this.pointValue, required this.base});

  final double balance;
  final num minRedeem;
  final num maxPct;
  final double pointValue;

  /// Amount the cap applies to: `order_summary.subtotal − discount`.
  final num base;

  /// Largest discount allowed on this order.
  num get cap {
    final pct = maxPct > 0 ? (maxPct > 100 ? 100 : maxPct) : 100;
    return ((base * pct) + 1e-9).floor() / 100;
  }

  /// Points that buy the whole [cap] (rounded up), or the balance if lower.
  int get maxPoints {
    if (pointValue <= 0) return 0;
    final forCap = (cap / pointValue - 1e-9).ceil();
    final owned = balance.floor();
    return forCap < owned ? forCap : owned;
  }

  /// The balance and the cap leave room for at least [minRedeem] points.
  bool get usable => pointValue > 0 && cap > 0 && maxPoints >= minRedeem && maxPoints > 0;

  /// null when [points] are valid, else the reason.
  PointsError? check(num points) {
    if (points < minRedeem || points < 1) return PointsError.belowMin;
    if (points > balance + 1e-6) return PointsError.aboveBalance;
    if (points > maxPoints) return PointsError.aboveCap;
    return null;
  }
}

enum PointsError { belowMin, aboveBalance, aboveCap }

class ShipmentPreview {
  const ShipmentPreview({required this.group, this.images = const []});
  final ShippingGroup group;
  final List<String?> images;

  factory ShipmentPreview.fromJson(Map<String, dynamic> j) => ShipmentPreview(
        group: ShippingGroup.fromJson(j),
        images: [for (final i in asMapList(j['items'])) asString(i['primary_image']) ?? asString(asMap(i['image'])?['url'])],
      );
}

/// `prepare.marketer_contract_gates[]` = `{marketer_id, is_required, accepted}`.
/// `accepted` = an acceptance of the active version not yet used by an order.
class ContractGate {
  const ContractGate({required this.marketerId, this.isRequired = true, this.accepted = false});
  final String marketerId;
  final bool isRequired;
  final bool accepted;

  static ContractGate? tryParse(Map<String, dynamic> j) {
    final id = asString(j['marketer_id']);
    if (id == null || id.isEmpty) return null;
    return ContractGate(marketerId: id, isRequired: asBool(j['is_required'], true), accepted: asBool(j['accepted']));
  }
}

/// `GET /marketers/{id}/contract` → `contract` (null when the marketer has none).
class MarketerContract {
  const MarketerContract({
    required this.versionId,
    this.title = Translated.empty,
    this.isPdf = false,
    this.fileUrl,
    this.text,
    this.isRequired = true,
  });

  final String versionId;
  final Translated title;
  final bool isPdf;

  /// Auth-only download route of the active PDF.
  final String? fileUrl;
  final String? text;
  final bool isRequired;

  static MarketerContract? tryParse(Object? v) {
    final j = asMap(asMap(v)?['contract']);
    final id = asString(j?['version_id']);
    if (j == null || id == null) return null;
    return MarketerContract(
      versionId: id,
      title: Translated.field(j, 'title'),
      isPdf: asString(j['content_type']) == 'pdf',
      fileUrl: asString(j['file_url']),
      text: asString(j['text_content']),
      isRequired: asBool(j['is_required'], true),
    );
  }
}

/// `POST /checkout/place-order` → 201.
class PlaceOrderResult {
  const PlaceOrderResult({
    required this.orderNumber,
    this.status,
    this.total,
    this.currency,
    this.redirectUrl,
    this.requiresRedirect = false,
    this.bankTransfer,
  });

  final String orderNumber;
  final String? status;
  final num? total;
  final String? currency;
  final String? redirectUrl;
  final bool requiresRedirect;
  final Map<String, dynamic>? bankTransfer;

  bool get needsPayment => requiresRedirect && (redirectUrl?.isNotEmpty ?? false);

  factory PlaceOrderResult.fromJson(Object? data) {
    final d = asMap(data) ?? const {};
    return PlaceOrderResult(
      orderNumber: asString(d['order_number']) ?? '',
      status: asString(d['status']),
      total: asNum(d['total']),
      currency: asString(d['currency']),
      redirectUrl: asString(d['payment_redirect_url']),
      requiresRedirect: asBool(d['requires_redirect']),
      bankTransfer: asMap(d['bank_transfer_details']),
    );
  }
}

/// Where a payment WebView navigation leads (API_CONTRACT §6.2 return URLs).
enum PaymentReturn { success, cancel, none }

PaymentReturn paymentReturnOf(String url) {
  final u = url.toLowerCase();
  if (u.contains('/checkout/payment/success/')) return PaymentReturn.success;
  if (u.contains('/checkout/payment/cancel/')) return PaymentReturn.cancel;
  return PaymentReturn.none;
}
